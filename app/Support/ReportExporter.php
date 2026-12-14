<?php

declare(strict_types=1);

namespace App\Support;

use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Streams report exports as CSV, PDF (DomPDF) or Excel (PhpSpreadsheet).
 */
final class ReportExporter
{
    /**
     * @param string[] $headers
     * @param array<int, array<int, mixed>> $rows
     */
    public static function csv(string $filename, array $headers, array $rows): never
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, $headers);
        foreach ($rows as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
        exit;
    }

    /**
     * @param string[] $headers
     * @param array<int, array<int, mixed>> $rows
     */
    public static function pdf(string $filename, string $title, string $period, array $headers, array $rows): never
    {
        $appName = (string) config('app.name', 'EventTix');
        $html = self::pdfHtml($appName, $title, $period, $headers, $rows);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
        echo $dompdf->output();
        exit;
    }

    /**
     * @param string[] $headers
     * @param array<int, array<int, mixed>> $rows
     */
    public static function xlsx(string $filename, string $title, string $period, array $headers, array $rows): never
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan');

        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells('A1:' . self::columnLetter(count($headers)) . '1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->setCellValue('A2', 'Periode: ' . $period . '  |  Dibuat: ' . date('d/m/Y H:i'));
        $sheet->mergeCells('A2:' . self::columnLetter(count($headers)) . '2');

        $sheet->fromArray($headers, null, 'A4');
        $sheet->fromArray($rows, null, 'A5');

        self::styleHeader($sheet, count($headers));
        foreach (range(1, count($headers)) as $column) {
            $sheet->getColumnDimension(self::columnLetter($column))->setAutoSize(true);
        }
        $sheet->freezePane('A5');

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '.xlsx"');
        header('Cache-Control: max-age=0');
        (new Xlsx($spreadsheet))->save('php://output');
        exit;
    }

    /**
     * @param string[] $headers
     * @param array<int, array<int, mixed>> $rows
     */
    private static function pdfHtml(string $appName, string $title, string $period, array $headers, array $rows): string
    {
        $head = '';
        foreach ($headers as $header) {
            $head .= '<th>' . e($header) . '</th>';
        }

        $body = '';
        foreach ($rows as $row) {
            $body .= '<tr>';
            foreach ($row as $cell) {
                $body .= '<td>' . e((string) $cell) . '</td>';
            }
            $body .= '</tr>';
        }
        if ($rows === []) {
            $body = '<tr><td colspan="' . count($headers) . '" class="empty">Tidak ada data pada periode ini.</td></tr>';
        }

        return '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>
            @page { margin: 26px 30px; }
            body { font-family: "DejaVu Sans", sans-serif; color: #1f2937; font-size: 10px; }
            .brand { font-size: 11px; color: #0f766e; letter-spacing: .08em; text-transform: uppercase; }
            h1 { font-size: 18px; margin: 4px 0 2px; }
            .meta { color: #6b7280; margin-bottom: 14px; }
            table { width: 100%; border-collapse: collapse; }
            th { background: #0f766e; color: #ffffff; text-align: left; padding: 7px 8px; font-size: 10px; }
            td { border-bottom: 1px solid #e5e7eb; padding: 6px 8px; }
            tr:nth-child(even) td { background: #f8fafc; }
            .empty { text-align: center; color: #6b7280; padding: 18px; }
            .footer { margin-top: 16px; color: #9ca3af; font-size: 9px; }
        </style></head><body>
            <div class="brand">' . e($appName) . '</div>
            <h1>' . e($title) . '</h1>
            <div class="meta">Periode: ' . e($period) . ' &middot; Dibuat: ' . e(date('d/m/Y H:i')) . '</div>
            <table><thead><tr>' . $head . '</tr></thead><tbody>' . $body . '</tbody></table>
            <div class="footer">Laporan dihasilkan otomatis oleh ' . e($appName) . '.</div>
        </body></html>';
    }

    private static function styleHeader(Worksheet $sheet, int $columns): void
    {
        $last = self::columnLetter($columns);
        $sheet->getStyle('A4:' . $last . '4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
    }

    private static function columnLetter(int $column): string
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column);
    }
}
