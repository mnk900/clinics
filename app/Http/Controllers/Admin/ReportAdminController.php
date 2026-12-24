<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Domain\Governance\CsvSanitizer;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Camp;
use App\Models\CampRegistration;
use App\Models\Inquiry;
use App\Models\InternationalCase;
use App\Models\Quotation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportAdminController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $canOperational = $user->can('reports.operational_aggregated');
        $canMarketing = $user->can('reports.marketing_utm_funnels');

        // Aggregated non-PHI KPIs
        $appointmentsByStatus = Appointment::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $enquiriesByChannel = Inquiry::select('source_channel', DB::raw('COUNT(*) as total'))
            ->groupBy('source_channel')
            ->pluck('total', 'source_channel')
            ->toArray();

        $utmFunnels = Inquiry::whereNotNull('utm_source')
            ->select('utm_source', 'utm_campaign', DB::raw('COUNT(*) as total'))
            ->groupBy('utm_source', 'utm_campaign')
            ->get();

        $internationalByCountry = InternationalCase::select('origin_country_code', DB::raw('COUNT(*) as total'))
            ->groupBy('origin_country_code')
            ->pluck('total', 'origin_country_code')
            ->toArray();

        $quotationMetrics = [
            'total_issued' => Quotation::whereIn('status', ['sent', 'viewed', 'accepted', 'rejected', 'expired'])->count(),
            'accepted' => Quotation::where('status', 'accepted')->count(),
            'pipeline_value_usd' => (float) Quotation::where('currency_code', 'USD')->whereIn('status', ['sent', 'viewed', 'accepted'])->sum('total_amount'),
        ];

        $campMetrics = Camp::withCount([
            'registrations',
            'registrations as checked_in_count' => fn ($q) => $q->whereNotNull('checked_in_at'),
            'registrations as referred_count' => fn ($q) => $q->whereNotNull('referral_enquiry_id'),
        ])->get();

        return view('admin.reports.index', compact(
            'canOperational',
            'canMarketing',
            'appointmentsByStatus',
            'enquiriesByChannel',
            'utmFunnels',
            'internationalByCountry',
            'quotationMetrics',
            'campMetrics'
        ));
    }

    public function exportAnonymized(Request $request)
    {
        $rows = Appointment::with('service:id,title')
            ->select('appointment_date', 'service_id', 'booking_source', 'status', DB::raw('COUNT(*) as total'))
            ->groupBy('appointment_date', 'service_id', 'booking_source', 'status')
            ->orderByDesc('appointment_date')
            ->get();

        AuditLogger::record('report_exported', null, null, ['type' => 'anonymized_operational_summary', 'rows' => $rows->count()]);

        $filename = 'maxcare_anonymized_report_' . date('Y-m-d') . '.csv';

        return response()->stream(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Treatment', 'Channel', 'Status', 'Count'], ',', '"', '');
            foreach ($rows as $r) {
                fputcsv($out, CsvSanitizer::row([
                    $r->appointment_date,
                    $r->service?->title ?? 'N/A',
                    $r->booking_source ?? 'web',
                    strtoupper($r->status),
                    $r->total,
                ]), ',', '"', '');
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename={$filename}",
        ]);
    }
}
