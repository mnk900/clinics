<?php

namespace App\Domain\International;

use App\Models\Quotation;

/**
 * Pure-PHP standards-compliant PDF 1.4 generator for MAXCARE INTERNATIONAL preliminary quotations.
 * Zero external library dependency; generates real downloadable `application/pdf` binary output.
 */
class QuotationPdfService
{
    public function renderPdfBytes(Quotation $quotation): string
    {
        $quotation->loadMissing(['internationalCase.patient', 'internationalCase.specialist', 'items', 'clinicalVerifier', 'approver']);
        $case = $quotation->internationalCase;
        $patient = $case?->patient;

        $lines = [
            'MAXCARE CLINICS — MAXCARE INTERNATIONAL',
            'Plot #153B, 4th Road, Satellite Town, Chandni Chowk, Rawalpindi, Pakistan',
            str_repeat('-', 84),
            'PRELIMINARY TREATMENT QUOTATION (CLINICALLY REVIEWED)',
            sprintf('Quotation No: %s    |    Version: %d    |    Status: %s', $quotation->quote_no, $quotation->version_number, strtoupper(str_replace('_', ' ', $quotation->status))),
            sprintf('Case Reference: %s    |    Valid Until: %s', $case?->case_no ?? '-', $quotation->valid_until?->format('M d, Y') ?? '-'),
            str_repeat('-', 84),
            sprintf('Patient Name: %s    |    MRN: %s', $patient?->full_name ?? '-', $patient?->mrn ?? '-'),
            sprintf('Country of Residence: %s    |    Currency: %s (1 %s = %s PKR)', $case?->origin_country_code ?? '-', $quotation->currency_code, $quotation->currency_code, number_format((float) $quotation->exchange_rate_to_pkr, 2)),
            sprintf('Clinical Verifier: %s', $quotation->clinicalVerifier?->name ?? 'Pending Clinical Approval'),
            sprintf('Commercial Approver: %s', $quotation->approver?->name ?? 'Pending Commercial Approval'),
            str_repeat('-', 84),
            'ITEMIZED PRELIMINARY ESTIMATE',
            sprintf('%-44s %5s %14s %16s', 'Description', 'Qty', 'Unit (' . $quotation->currency_code . ')', 'Total (' . $quotation->currency_code . ')'),
            str_repeat('-', 84),
        ];

        foreach ($quotation->items as $item) {
            $desc = mb_substr((string) $item->description, 0, 44);
            $lines[] = sprintf(
                '%-44s %5d %14s %16s',
                $desc,
                (int) $item->quantity,
                number_format((float) $item->unit_price, 2),
                number_format((float) $item->line_total, 2)
            );
        }

        $lines[] = str_repeat('-', 84);
        $lines[] = sprintf('%65s %16s', 'Subtotal (' . $quotation->currency_code . '):', number_format((float) $quotation->subtotal, 2));
        if ((float) $quotation->discount_amount > 0) {
            $lines[] = sprintf('%65s -%15s', 'Discount (' . $quotation->currency_code . '):', number_format((float) $quotation->discount_amount, 2));
        }
        $lines[] = sprintf('%65s %16s', 'PRELIMINARY TOTAL (' . $quotation->currency_code . '):', number_format((float) $quotation->total_amount, 2));
        $lines[] = str_repeat('-', 84);

        if ($quotation->clinical_assumptions) {
            $lines[] = 'Clinical Assumptions:';
            foreach (str_split(preg_replace('/\s+/', ' ', $quotation->clinical_assumptions), 82) as $chunk) {
                $lines[] = '  ' . trim($chunk);
            }
        }
        if ($quotation->inclusions_exclusions) {
            $lines[] = 'Inclusions & Exclusions:';
            foreach (str_split(preg_replace('/\s+/', ' ', $quotation->inclusions_exclusions), 82) as $chunk) {
                $lines[] = '  ' . trim($chunk);
            }
        }

        $lines[] = '';
        $lines[] = 'IMPORTANT CLINICAL NOTICE:';
        $lines[] = 'This preliminary quotation is subject to in-person clinical examination and diagnostic';
        $lines[] = 'imaging at MAXCARE Clinics Rawalpindi. It is not a diagnosis or guaranteed final fee.';
        $lines[] = 'Generated: ' . now('Asia/Karachi')->format('Y-m-d H:i') . ' PKT (UTC+5)';

        return $this->buildSinglePagePdf($lines);
    }

    private function buildSinglePagePdf(array $lines): string
    {
        $escape = fn (string $s): string => str_replace(
            ['\\', '(', ')'],
            ['\\\\', '\\(', '\\)'],
            preg_replace('/[^\x20-\x7E]/', '-', $s) ?? ''
        );

        $stream = "BT\n/F1 9 Tf\n42 795 Td\n13 TL\n";
        foreach ($lines as $idx => $line) {
            $escaped = $escape($line);
            $stream .= ($idx === 0 ? "({$escaped}) Tj\n" : "T* ({$escaped}) Tj\n");
        }
        $stream .= "ET\n";

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>',
            5 => "<< /Length " . strlen($stream) . " >>\nstream\n{$stream}endstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
