<?php

namespace App\Domain\International;

use App\Domain\Governance\AuditLogger;
use App\Domain\Notifications\NotificationDispatchService;
use App\Models\ClinicSetting;
use App\Models\InternationalCase;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class QuotationService
{
    public function __construct(
        private readonly NotificationDispatchService $notifications
    ) {}

    public function exchangeRateFor(string $currency): float
    {
        return match (strtoupper($currency)) {
            'PKR' => 1.0,
            'USD' => (float) ClinicSetting::getValue('usd_to_pkr_rate', '278.00'),
            'GBP' => (float) ClinicSetting::getValue('gbp_to_pkr_rate', '352.00'),
            'AED' => (float) ClinicSetting::getValue('aed_to_pkr_rate', '75.70'),
            'SAR' => (float) ClinicSetting::getValue('sar_to_pkr_rate', '74.10'),
            'EUR' => (float) ClinicSetting::getValue('eur_to_pkr_rate', '300.00'),
            default => 278.00,
        };
    }

    public function createDraft(InternationalCase $case, array $data, array $items, User $preparer): array
    {
        return DB::transaction(function () use ($case, $data, $items, $preparer) {
            $version = ((int) $case->quotations()->max('version_number')) + 1;
            $rawToken = Str::random(48);
            $currency = strtoupper((string) ($data['currency_code'] ?? $case->preferred_currency ?? 'USD'));

            $subtotal = 0;
            $preparedItems = [];
            foreach ($items as $idx => $item) {
                $qty = max(1, (int) ($item['quantity'] ?? 1));
                $unit = max(0, (float) ($item['unit_price'] ?? 0));
                $lineTotal = round($qty * $unit, 2);
                $subtotal += $lineTotal;

                $preparedItems[] = [
                    'service_id' => ! empty($item['service_id']) ? (int) $item['service_id'] : null,
                    'item_type' => $item['item_type'] ?? 'procedure',
                    'description' => trim((string) $item['description']),
                    'quantity' => $qty,
                    'unit_price' => $unit,
                    'line_total' => $lineTotal,
                    'display_order' => $idx,
                ];
            }

            $discount = max(0, min($subtotal, (float) ($data['discount_amount'] ?? 0)));
            $total = round($subtotal - $discount, 2);

            $quotation = Quotation::create([
                'quote_no' => sprintf('QT-%s-V%d', $case->case_no, $version),
                'international_case_id' => $case->id,
                'version_number' => $version,
                'access_token_hash' => hash('sha256', $rawToken),
                'currency_code' => $currency,
                'exchange_rate_to_pkr' => $this->exchangeRateFor($currency),
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'total_amount' => $total,
                'valid_until' => $data['valid_until'] ?? now()->addDays(30)->toDateString(),
                'clinical_assumptions' => $data['clinical_assumptions'] ?? null,
                'inclusions_exclusions' => $data['inclusions_exclusions'] ?? null,
                'status' => 'draft',
                'prepared_by' => $preparer->id,
            ]);

            foreach ($preparedItems as $pi) {
                $quotation->items()->create($pi);
            }

            $case->recordStatusChange('clinical_review_pending', $preparer->id, "Preliminary quotation {$quotation->quote_no} drafted; awaiting clinical review.");
            AuditLogger::record('quotation_created', $quotation, null, ['quote_no' => $quotation->quote_no, 'total' => $total, 'currency' => $currency], $preparer->id);

            return ['quotation' => $quotation, 'raw_token' => $rawToken];
        });
    }

    public function verifyClinically(Quotation $quotation, User $clinician): Quotation
    {
        if (! in_array($quotation->status, ['draft', 'pending_clinical_review'], true)) {
            throw new InvalidArgumentException('Quotation cannot be clinically verified in its current state.');
        }

        $quotation->update([
            'status' => 'pending_approval',
            'clinically_verified_by' => $clinician->id,
            'clinically_verified_at' => now(),
        ]);

        AuditLogger::record('quotation_verified', $quotation, null, ['clinician_id' => $clinician->id], $clinician->id);

        return $quotation->fresh();
    }

    public function approveAndIssue(Quotation $quotation, User $approver): array
    {
        if (! $quotation->clinically_verified_at) {
            throw new InvalidArgumentException('Clinical verification by a Doctor/Clinician or Medical Director is required before approval.');
        }

        // Rotate fresh shareable token on issuance so coordinator gets exact link
        $rawToken = Str::random(48);

        $quotation->update([
            'access_token_hash' => hash('sha256', $rawToken),
            'status' => 'sent',
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);

        $case = $quotation->internationalCase;
        $case->recordStatusChange('proposal_sent', $approver->id, "Preliminary quotation {$quotation->quote_no} approved and issued.");

        $quoteUrl = route('international.quote.show', $rawToken);
        $patient = $case->patient;

        if ($patient?->email) {
            $this->notifications->send('international_quotation_sent', $patient->email, [
                'patient_name' => $patient->full_name,
                'quote_no' => $quotation->quote_no,
                'total' => $quotation->currency_code . ' ' . number_format((float) $quotation->total_amount, 2),
                'valid_until' => $quotation->valid_until?->format('M d, Y') ?? '',
                'quote_url' => $quoteUrl,
                'fallback_body' => "Dear {$patient->full_name}, your Maxcare International treatment quotation ({$quotation->quote_no}) is ready: {$quoteUrl}",
            ], $patient, $quotation);
        }

        AuditLogger::record('quotation_approved', $quotation, null, ['approved_by' => $approver->id], $approver->id);

        return ['quotation' => $quotation->fresh(), 'raw_token' => $rawToken, 'url' => $quoteUrl];
    }

    public function recordPatientResponse(Quotation $quotation, string $decision, ?string $notes = null): Quotation
    {
        if ($quotation->isExpired()) {
            $quotation->update(['status' => 'expired']);
            throw new InvalidArgumentException('This quotation has expired. Please request an updated quotation.');
        }

        if (! in_array($decision, ['accepted', 'revision_requested', 'rejected'], true)) {
            throw new InvalidArgumentException('Invalid decision.');
        }

        $quotation->update([
            'status' => $decision,
            'patient_responded_at' => now(),
            'patient_response_notes' => $notes,
        ]);

        if ($decision === 'accepted') {
            $quotation->internationalCase->recordStatusChange('consultation_requested', null, "Patient accepted preliminary quotation {$quotation->quote_no}.");
        }

        AuditLogger::record('quotation_patient_response', $quotation, null, ['decision' => $decision]);

        return $quotation->fresh();
    }
}
