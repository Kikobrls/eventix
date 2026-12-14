<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Order;
use App\Models\Ticket;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Builds downloadable e-ticket PDFs with an inline QR image.
 */
final class TicketPdf
{
    /**
     * @param array<int, array<string, mixed>> $tickets rows from TicketRepository::byOrder()
     */
    public static function download(Order $order, array $tickets, string $filename): never
    {
        $appName = (string) config('app.name', 'EventTix');
        $html = self::html($appName, $order, $tickets);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
        echo $dompdf->output();
        exit;
    }

    /**
     * @param array<int, array<string, mixed>> $tickets
     */
    private static function html(string $appName, Order $order, array $tickets): string
    {
        $cards = '';
        foreach ($tickets as $row) {
            $ticket = Ticket::fromRow($row);
            $qr = 'data:image/png;base64,' . base64_encode(QrCode::render($ticket->qrPayload())->png(8));
            $cards .= '<div class="ticket">
                <div class="top">
                    <div class="brand">' . e($appName) . ' &middot; E-TICKET</div>
                    <div class="status">' . e(status_label($ticket->status)) . '</div>
                </div>
                <h1>' . e($row['event_title'] ?? '-') . '</h1>
                <div class="when">' . e(!empty($row['start_date']) ? datetime_id($row['start_date']) : '-') . '</div>
                <div class="where">' . e($row['venue_name'] ?? '-') . (!empty($row['city']) ? ', ' . e($row['city']) : '') . '</div>
                <table class="data">
                    <tr><td>Nama Pemegang</td><td>' . e($ticket->attendeeName) . '</td></tr>
                    <tr><td>Jenis Tiket</td><td>' . e($row['type_name'] ?? '-') . '</td></tr>
                    <tr><td>Kode Tiket</td><td class="mono">' . e($ticket->code) . '</td></tr>
                    <tr><td>Kode Pesanan</td><td class="mono">' . e($order->code) . '</td></tr>
                    <tr><td>Diterbitkan</td><td>' . e(datetime_id($ticket->issuedAt)) . '</td></tr>
                </table>
                <table class="footer"><tr>
                    <td class="note">Tunjukkan QR code ini kepada petugas di pintu masuk.<br>Satu tiket hanya berlaku untuk satu kali check-in.<br><span class="small">Kode QR tidak memuat data pribadi.</span></td>
                    <td class="qr"><img src="' . $qr . '" width="120" height="120" alt="QR"><div class="mono">' . e($ticket->code) . '</div></td>
                </tr></table>
            </div>';
        }

        return '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>
            @page { margin: 28px 34px; }
            body { font-family: "DejaVu Sans", sans-serif; color: #111827; font-size: 11px; }
            .ticket { border: 1px solid #d1d5db; border-radius: 10px; padding: 18px 20px; margin-bottom: 18px; page-break-inside: avoid; }
            .top { display: flex; justify-content: space-between; }
            .brand { color: #0f766e; font-weight: bold; letter-spacing: .1em; font-size: 10px; }
            .status { color: #4b5563; font-size: 10px; }
            h1 { font-size: 19px; margin: 10px 0 4px; }
            .when, .where { color: #4b5563; margin-bottom: 2px; }
            .data { width: 100%; margin-top: 14px; border-collapse: collapse; }
            .data td { padding: 4px 0; border-bottom: 1px dashed #e5e7eb; }
            .data td:first-child { color: #6b7280; width: 34%; }
            .mono { font-family: "DejaVu Sans Mono", monospace; font-size: 10px; letter-spacing: .04em; }
            .footer { width: 100%; margin-top: 14px; }
            .footer td { vertical-align: middle; }
            .note { color: #4b5563; font-size: 9px; line-height: 1.5; }
            .note .small { color: #9ca3af; }
            .qr { text-align: right; width: 140px; }
            .qr img { display: block; margin-left: auto; }
            .qr .mono { margin-top: 4px; text-align: center; }
        </style></head><body>' . $cards . '</body></html>';
    }
}
