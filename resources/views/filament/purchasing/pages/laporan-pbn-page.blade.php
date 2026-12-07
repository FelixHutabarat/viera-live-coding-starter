
<x-filament-panels::page>
    <div class="space-y-6">

        {{-- FILTER LAPORAN --}}
        <x-filament::section>
            <x-slot name="heading">
                Filter Laporan
            </x-slot>

            <form wire:submit.prevent="$refresh">
                {{ $this->form }}

                <div class="flex justify-end mt-4">
                    <x-filament::button
                        type="submit"
                        icon="heroicon-o-funnel"
                    >
                        Terapkan Filter
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        @php
            $report = $this->getReportData();
            $summary = $report['summary'];
            $rows = $report['rows'];
        @endphp

        {{-- RINGKASAN --}}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">

            {{-- TOTAL PBN --}}
            <x-filament::section>
                <div class="text-sm font-medium text-gray-500">
                    Total PBN Disetujui
                </div>

                <div class="mt-2 text-3xl font-bold">
                    {{ number_format($summary->total_pbn ?? 0, 0, ',', '.') }}
                </div>
            </x-filament::section>

            {{-- TOTAL QTY --}}
            <x-filament::section>
                <div class="text-sm font-medium text-gray-500">
                    Total Qty Disetujui
                </div>

                <div class="mt-2 text-3xl font-bold">
                    {{ number_format($summary->total_qty ?? 0, 0, ',', '.') }}
                </div>
            </x-filament::section>

            {{-- TOTAL NILAI --}}
            <x-filament::section>
                <div class="text-sm font-medium text-gray-500">
                    Total Nilai
                </div>

                <div class="mt-2 text-3xl font-bold">
                    {{ $this->getCurrencyFormat($summary->total_nilai ?? 0) }}
                </div>
            </x-filament::section>

        </div>

        {{-- TABEL REKAP --}}
        <x-filament::section>

            {{-- JUDUL DAN TOMBOL EXPORT --}}
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center mb-4">

                <h2 class="text-lg font-bold">
                    Rekapitulasi PBN
                </h2>

                <x-filament::button
                    color="success"
                    icon="heroicon-o-arrow-down-tray"
                    wire:click="export"
                >
                    Export Excel
                </x-filament::button>

            </div>

            {{-- TABEL DATA --}}
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">

                    <thead>
                        <tr class="border-b dark:border-gray-700">
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Periode</th>
                            <th class="px-4 py-3">Total PBN</th>
                            <th class="px-4 py-3">Total Qty Disetujui</th>
                            <th class="px-4 py-3">Total Nilai</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($rows as $index => $row)
                            <tr class="border-b dark:border-gray-700">

                                <td class="px-4 py-3">
                                    {{ $index + 1 }}
                                </td>

                                <td class="px-4 py-3 font-medium">
                                    {{ $row->period_label }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ number_format($row->total_pbn, 0, ',', '.') }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ number_format($row->total_qty, 0, ',', '.') }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ $this->getCurrencyFormat($row->total_nilai) }}
                                </td>

                            </tr>

                        @empty
                            <tr>
                                <td
                                    colspan="5"
                                    class="px-4 py-6 text-center text-gray-500"
                                >
                                    Tidak ada data PBN yang disetujui pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    {{-- TOTAL KESELURUHAN --}}
                    @if ($rows->isNotEmpty())
                        <tfoot>
                            <tr class="font-bold border-t dark:border-gray-700">

                                <td colspan="2" class="px-4 py-3">
                                    Total
                                </td>

                                <td class="px-4 py-3">
                                    {{ number_format($summary->total_pbn ?? 0, 0, ',', '.') }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ number_format($summary->total_qty ?? 0, 0, ',', '.') }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ $this->getCurrencyFormat($summary->total_nilai ?? 0) }}
                                </td>

                            </tr>
                        </tfoot>
                    @endif

                </table>
            </div>

        </x-filament::section>

    </div>
</x-filament-panels::page>
