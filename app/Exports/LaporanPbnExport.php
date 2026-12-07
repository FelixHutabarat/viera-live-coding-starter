<?php

namespace App\Exports;

use App\Models\User;
use App\Services\LaporanPbnService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class LaporanPbnExport implements FromArray, ShouldAutoSize
{
    protected array $filters;

    protected User $user;

    public function __construct(array $filters, User $user)
    {
        $this->filters = $filters;
        $this->user = $user;
    }

    /**
     * Menyiapkan data Excel.
     */
    public function array(): array
    {
        $report = app(LaporanPbnService::class)->getReport(
            $this->filters,
            $this->user
        );

        $summary = $report['summary'];
        $rows = $report['rows'];

        $data = [
            ['LAPORAN PBN MINGGUAN DAN BULANAN'],
            ['Periode Rekap', $this->filters['period'] === 'weekly' ? 'Mingguan' : 'Bulanan'],
            ['Tanggal Mulai', $this->filters['start_date'] ?? '-'],
            ['Tanggal Akhir', $this->filters['end_date'] ?? '-'],
            [],
            ['RINGKASAN LAPORAN'],
            ['Total PBN Disetujui', $summary->total_pbn ?? 0],
            ['Total Qty Disetujui', $summary->total_qty ?? 0],
            ['Total Nilai', $summary->total_nilai ?? 0],
            [],
            [
                'No',
                'Periode',
                'Total PBN Disetujui',
                'Total Qty Disetujui',
                'Total Nilai',
            ],
        ];

        foreach ($rows as $index => $row) {
            $data[] = [
                $index + 1,
                $row->period_label,
                $row->total_pbn,
                $row->total_qty,
                $row->total_nilai,
            ];
        }

        return $data;
    }
}
