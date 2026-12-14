<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Repositories\EventRepository;
use App\Repositories\ReportRepository;
use App\Support\ReportExporter;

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
            'cashiers' => $reports->cashierReport($from, $to),
        ]);
    }

    public function checkins(): void
    {
        [$from, $to] = $this->range();
        $reports = new ReportRepository();
        $this->adminView('admin.reports.checkins', [
            'title' => 'Laporan Check-in',
            'from' => $from,
            'to' => $to,
            'rows' => $reports->checkinReport(),
            'events' => (new EventRepository())->all(),
        ]);
    }

    public function cashiers(): void
    {
        [$from, $to] = $this->range();
        $reports = new ReportRepository();
        $cashiers = $reports->cashierReport($from, $to);

        $selectedId = (int) input('user_id', 0);
        $selected = null;
        foreach ($cashiers as $row) {
            if ((int) $row['id'] === $selectedId) {
                $selected = $row;
                break;
            }
        }

        $this->adminView('admin.reports.cashiers', [
            'title' => 'Laporan per Kasir',
            'from' => $from,
            'to' => $to,
            'cashiers' => $cashiers,
            'selected' => $selected,
            'orders' => $selected ? $reports->cashierOrders($from, $to, $selectedId) : [],
        ]);
    }

    public function ticketTypes(): void
    {
        [$from, $to] = $this->range();
        $this->adminView('admin.reports.ticket-types', [
            'title' => 'Laporan Jenis Tiket',
            'from' => $from,
            'to' => $to,
            'rows' => (new ReportRepository())->ticketTypeSales($from, $to),
        ]);
    }

    public function export(): void
    {
        [$from, $to] = $this->range();
        $type = (string) input('type', 'sales');
        $format = (string) input('format', 'csv');
        if (!in_array($format, ['csv', 'pdf', 'xlsx'], true)) {
            $format = 'csv';
        }

        [$title, $headers, $rows, $filename] = $this->dataset($type, $from, $to);
        $period = date_id($from) . ' s/d ' . date_id($to);
        $suffix = $filename . '-' . $from . '-' . $to;

        $this->logActivity(
            'report.exported',
            'Ekspor laporan ' . $type . ' (' . $format . ') ' . $from . ' s/d ' . $to
        );

        match ($format) {
            'pdf' => ReportExporter::pdf($suffix, $title, $period, $headers, $rows),
            'xlsx' => ReportExporter::xlsx($suffix, $title, $period, $headers, $rows),
            default => ReportExporter::csv($suffix, $headers, $rows),
        };
    }

    /**
     * @return array{0: string, 1: string[], 2: array<int, array<int, mixed>>, 3: string}
     */
    private function dataset(string $type, string $from, string $to): array
    {
        $reports = new ReportRepository();

        return match ($type) {
            'events' => [
                'Laporan Penjualan Event',
                ['Event', 'Tanggal Mulai', 'Pesanan', 'Tiket', 'Pendapatan'],
                array_map(
                    static fn ($r) => [$r['title'], $r['start_date'], $r['order_count'], $r['ticket_qty'], $r['revenue']],
                    $reports->eventSales($from, $to)
                ),
                'laporan-event',
            ],
            'payments' => [
                'Laporan Pembayaran',
                ['Metode', 'Status', 'Jumlah Transaksi', 'Nominal'],
                array_map(
                    static fn ($r) => [$r['method'], $r['status'], $r['payment_count'], $r['amount']],
                    $reports->paymentBreakdown($from, $to)
                ),
                'laporan-pembayaran',
            ],
            'checkins' => [
                'Laporan Check-in',
                ['Event', 'Check-in Valid', 'Duplikat', 'Tidak Valid'],
                array_map(
                    static fn ($r) => [$r['event_title'], $r['valid_count'], $r['duplicate_count'], $r['invalid_count']],
                    $reports->checkinReport()
                ),
                'laporan-checkin',
            ],
            'cashiers' => [
                'Laporan Penjualan per Kasir',
                ['Kasir', 'Pesanan', 'Tiket', 'Pendapatan'],
                array_map(
                    static fn ($r) => [$r['name'], $r['order_count'], $r['ticket_qty'], $r['revenue']],
                    $reports->cashierReport($from, $to)
                ),
                'laporan-kasir',
            ],
            'ticket-types' => [
                'Laporan Penjualan per Jenis Tiket',
                ['Jenis Tiket', 'Event', 'Terjual', 'Pendapatan'],
                array_map(
                    static fn ($r) => [$r['name'], $r['event_title'], $r['qty'], $r['revenue']],
                    $reports->ticketTypeSales($from, $to)
                ),
                'laporan-jenis-tiket',
            ],
            default => [
                'Laporan Penjualan',
                ['Tanggal', 'Pesanan', 'Tiket', 'Pendapatan'],
                array_map(
                    static fn ($r) => [$r['day'], $r['order_count'], $r['ticket_qty'], $r['revenue']],
                    $reports->salesByDate($from, $to)
                ),
                'laporan-penjualan',
            ],
        };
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
