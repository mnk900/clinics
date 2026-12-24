<?php

namespace App\Domain\Camps;

use App\Models\Camp;

/**
 * Pure-PHP PDF 1.4 printable camp poster generator (zero Composer dependencies).
 * Includes MAXCARE branding, camp logistics, instructions, and public registration URL (zero DB IDs or PII).
 */
class CampPosterPdfService
{
    public function renderPosterPdf(Camp $camp, ?string $campaign = null): string
    {
        $regUrl = $camp->publicRegistrationUrl($campaign);

        $lines = [
            'MAXCARE CLINICS — MEDICAL & DENTAL OUTREACH CAMP',
            'Care Comes First, Confidence Follows.',
            str_repeat('=', 80),
            strtoupper($camp->title),
            sprintf('Camp Reference: %s    |    Category: %s', $camp->code, strtoupper($camp->camp_type)),
            str_repeat('-', 80),
            sprintf('City: %s', $camp->city),
            sprintf('Venue: %s', $camp->venue_name),
            sprintf('Address: %s', mb_substr((string) $camp->venue_address, 0, 72)),
            sprintf('Dates: %s to %s', $camp->start_date->format('M d, Y'), $camp->end_date->format('M d, Y')),
            sprintf('Daily Hours: %s – %s (PKT)', date('g:i A', strtotime($camp->start_time)), date('g:i A', strtotime($camp->end_time))),
            str_repeat('-', 80),
            'PRE-REGISTER ONLINE BEFORE ARRIVING:',
            $regUrl,
            '',
            'Present your generated QR Check-In Pass at the MAXCARE registration desk.',
            'Note: Camp registration represents camp screening attendance, not a clinic booking.',
            str_repeat('-', 80),
        ];

        if ($camp->visitor_instructions) {
            $lines[] = 'VISITOR INSTRUCTIONS:';
            foreach (str_split(preg_replace('/\s+/', ' ', $camp->visitor_instructions), 78) as $chunk) {
                $lines[] = '  ' . trim($chunk);
            }
        }

        if ($camp->contact_details) {
            $lines[] = '';
            $lines[] = 'CAMP CONTACT: ' . $camp->contact_details;
        }

        if ($campaign || $camp->campaign_tracking_code) {
            $lines[] = 'Campaign Code: ' . ($campaign ?: $camp->campaign_tracking_code);
        }

        return $this->buildPdf($lines);
    }

    private function buildPdf(array $lines): string
    {
        $escape = fn (string $s): string => str_replace(
            ['\\', '(', ')'],
            ['\\\\', '\\(', '\\)'],
            preg_replace('/[^\x20-\x7E]/', '-', $s) ?? ''
        );

        $stream = "BT\n/F1 10 Tf\n44 790 Td\n15 TL\n";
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

        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        return $pdf;
    }
}
