<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Repositories\EventRepository;
use App\Repositories\ReportRepository;

class ReportController extends Controller
{
    public function sales(): void
    {
        [$from, $to] = $this->range();
        $reports = new ReportRepository();
        $this->adminView('admin.reports.sales', [
            'title' => 'Laporan Penjualan',
            'from' => $from,
            'to' => $to,
            'rows' => $reports->salesByDate($from, $to),
            'summary' => $reports->summary(),
        ]);
    }

    public function events(): void
    {
        [$from, $to] = $this->range();
        $reports = new ReportRepository();
        $this->adminView('admin.reports.events', [
            'title' => 'Laporan Event',
            'from' => $from,
            'to' => $to,
            'rows' => $reports->eventSales($from, $to),
            'ticketTypes' => $reports->ticketTypeSales($from, $to),
        ]);
    }

    public function payments(): void
    {
        [$from, $to] = $this->range();
        $reports = new ReportRepository();
        $this->adminView('admin.reports.payments', [
            'title' => 'Laporan Pembayaran',
            'from' => $from,
            'to' => $to,
            'rows' => $reports->paymentBreakdown($from, $to),
            'cashiers' => $reports->cashierSales($from, $to),
        ]);
    }

    public function checkins(): void
    {
        $reports = new ReportRepository();
        $this->adminView('admin.reports.checkins', [
            'title' => 'Laporan Check-in',
            'rows' => $reports->checkinReport(),
            'events' => (new EventRepository())->all(),
        ]);
    }

    public function export(): void
    {
        [$from, $to] = $this->range();
        $type = (string) input('type', 'sales');
        $reports = new ReportRepository();

        [$headers, $rows, $filename] = match ($type) {
            'events' => [
                ['Event', 'Tanggal Mulai', 'Pesanan', 'Tiket', 'Pendapatan'],
                array_map(static fn ($r) => [$r['title'], $r['start_date'], $r['order_count'], $r['ticket_qty'], $r['revenue']], $reports->eventSales($from, $to)),
                'laporan-event',
            ],
            'payments' => [
                ['Metode', 'Status', 'Jumlah Transaksi', 'Nominal'],
                array_map(static fn ($r) => [$r['method'], $r['status'], $r['payment_count'], $r['amount']], $reports->paymentBreakdown($from, $to)),
                'laporan-pembayaran',
            ],
            'checkins' => [
                ['Event', 'Check-in Valid', 'Duplikat', 'Tidak Valid'],
                array_map(static fn ($r) => [$r['event_title'], $r['valid_count'], $r['duplicate_count'], $r['invalid_count']], $reports->checkinReport()),
                'laporan-checkin',
            ],
            'ticket-types' => [
                ['Jenis Tiket', 'Event', 'Terjual', 'Pendapatan'],
                array_map(static fn ($r) => [$r['name'], $r['event_title'], $r['qty'], $r['revenue']], $reports->ticketTypeSales($from, $to)),
                'laporan-jenis-tiket',
            ],
            default => [
                ['Tanggal', 'Pesanan', 'Tiket', 'Pendapatan'],
                array_map(static fn ($r) => [$r['day'], $r['order_count'], $r['ticket_qty'], $r['revenue']], $reports->salesByDate($from, $to)),
                'laporan-penjualan',
            ],
        };

        $this->logActivity('report.exported', 'Ekspor laporan ' . $type . ' (' . $from . ' s/d ' . $to . ')');

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '-' . $from . '-' . $to . '.csv"');
        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, $headers);
        foreach ($rows as $row) {
            fputcsv($output, $row);
        }
        fclose($output);
        exit;
    }

    private function range(): array
    {
        $from = (string) input('from', date('Y-m-01'));
        $to = (string) input('to', date('Y-m-d'));
        if (strtotime($from) === false) {
            $from = date('Y-m-01');
        }
        if (strtotime($to) === false) {
            $to = date('Y-m-d');
        }
        return [$from, $to];
    }
}
