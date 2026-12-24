<?php

namespace App\Domain\Camps;

use App\Domain\Governance\CsvSanitizer;
use Illuminate\Support\Collection;

/**
 * Generates formula-injection-safe CSV and Microsoft Excel SpreadsheetML (.xls) exports for authorized camp reports.
 */
class CampExportService
{
    public function headers(): array
    {
        return [
            'Registration No', 'Camp Code', 'Camp Title', 'City',
            'Visitor Name', 'MRN', 'Phone', 'Specialty', 'Service',
            'Registration Source', 'Campaign', 'Attendance Status',
            'Queue #', 'Checked-In At', 'Checked-In By', 'Doctor',
            'Follow-Up Outcome', 'Registered At',
        ];
    }

    public function mapRow($reg): array
    {
        return CsvSanitizer::row([
            $reg->registration_no,
            $reg->camp?->code,
            $reg->camp?->title,
            $reg->camp?->city,
            $reg->patient?->full_name,
            $reg->patient?->mrn,
            $reg->patient?->phone_e164,
            $reg->serviceCategory?->title ?? '-',
            $reg->service?->title ?? '-',
            $reg->registration_source,
            $reg->campaign_code ?? '-',
            $reg->status,
            $reg->queue_number ?? '-',
            $reg->checked_in_at?->toDateTimeString() ?? '-',
            $reg->checkedInByUser?->name ?? '-',
            $reg->screening?->specialist?->name ?? $reg->screening?->clinician?->name ?? '-',
            $reg->follow_up_status ?? 'none',
            $reg->created_at?->toDateTimeString(),
        ]);
    }

    public function renderExcelXml(Collection $registrations): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<?mso-application progid="Excel.Sheet"?>' . "\n";
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">' . "\n";
        $xml .= '  <Worksheet ss:Name="Camp Visitors">' . "\n";
        $xml .= "    <Table>\n";
        $xml .= "      <Row>\n";
        foreach ($this->headers() as $h) {
            $xml .= '        <Cell><Data ss:Type="String">' . htmlspecialchars($h, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</Data></Cell>\n";
        }
        $xml .= "      </Row>\n";

        foreach ($registrations as $reg) {
            $xml .= "      <Row>\n";
            foreach ($this->mapRow($reg) as $cell) {
                $xml .= '        <Cell><Data ss:Type="String">' . htmlspecialchars((string) $cell, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</Data></Cell>\n";
            }
            $xml .= "      </Row>\n";
        }

        $xml .= "    </Table>\n";
        $xml .= "  </Worksheet>\n";
        $xml .= "</Workbook>\n";

        return $xml;
    }
}
