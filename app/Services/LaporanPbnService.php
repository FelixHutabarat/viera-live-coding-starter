<?php

namespace App\Services;

use App\Enums\PbnStatus;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LaporanPbnService
{
    /**
     * Mengambil data laporan PBN.
     */
    public function getReport(array $filters, User $user): array
    {
        $startDate = $filters['start_date']
            ?? now()->startOfMonth()->toDateString();

        $endDate = $filters['end_date']
            ?? now()->toDateString();

        $period = $filters['period'] ?? 'monthly';

        // Validasi jenis periode.
        if (! in_array($period, ['weekly', 'monthly'], true)) {
            $period = 'monthly';
        }

        // Validasi rentang tanggal.
        if ($startDate > $endDate) {
            throw ValidationException::withMessages([
                'start_date' => 'Tanggal mulai tidak boleh melebihi tanggal akhir.',
            ]);
        }

        // Menggunakan tanggal persetujuan.
        // Jika approved_at kosong, gunakan tanggal permintaan.
        $dateExpression = '
            DATE(
                COALESCE(
                    permintaan_barang_nasionals.approved_at,
                    permintaan_barang_nasionals.tanggal_permintaan
                )
            )
        ';

        $baseQuery = $this->baseQuery(
            $user,
            $filters,
            $startDate,
            $endDate,
            $dateExpression
        );

        // Ringkasan keseluruhan.
        $summary = (clone $baseQuery)
            ->selectRaw(
                'COUNT(DISTINCT permintaan_barang_nasionals.id) as total_pbn'
            )
            ->selectRaw(
                'COALESCE(SUM(permintaan_barang_nasional_items.qty_approved), 0) as total_qty'
            )
            ->selectRaw(
                'COALESCE(
                    SUM(
                        COALESCE(permintaan_barang_nasional_items.qty_approved, 0)
                        * permintaan_barang_nasional_items.harga_satuan
                    ),
                    0
                ) as total_nilai'
            )
            ->first();

        // Pengelompokan berdasarkan periode.
        if ($period === 'weekly') {
            $periodExpression = "YEARWEEK({$dateExpression}, 3)";

            $labelExpression = "CONCAT(
                'Minggu ',
                LPAD(WEEK({$dateExpression}, 3), 2, '0'),
                ' - ',
                FLOOR(YEARWEEK({$dateExpression}, 3) / 100)
            )";
        } else {
            $periodExpression = "DATE_FORMAT({$dateExpression}, '%Y-%m')";

            $labelExpression = "DATE_FORMAT({$dateExpression}, '%m/%Y')";
        }

        // Rekapitulasi per minggu atau bulan.
        $rows = (clone $baseQuery)
            ->selectRaw("{$periodExpression} as period_key")
            ->selectRaw("{$labelExpression} as period_label")
            ->selectRaw(
                'COUNT(DISTINCT permintaan_barang_nasionals.id) as total_pbn'
            )
            ->selectRaw(
                'COALESCE(SUM(permintaan_barang_nasional_items.qty_approved), 0) as total_qty'
            )
            ->selectRaw(
                'COALESCE(
                    SUM(
                        COALESCE(permintaan_barang_nasional_items.qty_approved, 0)
                        * permintaan_barang_nasional_items.harga_satuan
                    ),
                    0
                ) as total_nilai'
            )
            ->groupByRaw($periodExpression)
            ->orderBy('period_key')
            ->get();

        return [
            'summary' => $summary,
            'rows' => $rows,
        ];
    }

    /**
     * Query dasar laporan PBN.
     */
    private function baseQuery(
        User $user,
        array $filters,
        string $startDate,
        string $endDate,
        string $dateExpression
    ): Builder {
        $query = DB::table('permintaan_barang_nasionals')
            ->join(
                'permintaan_barang_nasional_items',
                'permintaan_barang_nasionals.id',
                '=',
                'permintaan_barang_nasional_items.permintaan_barang_nasional_id'
            )
            ->where(
                'permintaan_barang_nasionals.status',
                PbnStatus::Approved->value
            )
            ->whereRaw(
                "{$dateExpression} BETWEEN ? AND ?",
                [$startDate, $endDate]
            );

        // User managerial dapat memilih semua outlet
        // atau outlet tertentu.
        if ($user->isManagerial()) {
            $outletId = $filters['outlet_id'] ?? null;

            if ($outletId) {
                $query->where(
                    'permintaan_barang_nasionals.outlet_id',
                    $outletId
                );
            }
        } else {
            // User non-managerial hanya dapat melihat outlet sendiri.
            // Pembatasan dilakukan di backend.
            $outletId = session('current_outlet_id')
                ?? $user->outlet_id;

            if ($outletId) {
                $query->where(
                    'permintaan_barang_nasionals.outlet_id',
                    $outletId
                );
            } else {
                // Jika tidak memiliki outlet, jangan tampilkan data.
                $query->whereRaw('1 = 0');
            }
        }

        return $query;
    }
}
