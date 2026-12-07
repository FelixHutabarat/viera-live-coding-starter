<?php

namespace App\Filament\Purchasing\Pages;

use App\Exports\LaporanPbnExport;
use App\Models\Outlet;
use App\Models\User;
use App\Services\LaporanPbnService;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;

class LaporanPbnPage extends Page implements HasForms
{
    use HasPageShield;
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?string $navigationLabel = 'Laporan PBN';

    protected static ?string $title = 'Laporan PBN Mingguan & Bulanan';

    protected static ?string $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'laporan-pbn';

    protected static string $view = 'filament.purchasing.pages.laporan-pbn-page';

    public array $filters = [];

    /**
     * Memeriksa hak akses halaman.
     */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return false;
        }

        // Super admin selalu mendapatkan akses.
        if ($user->roles()->where('name', 'super_admin')->exists()) {
            return true;
        }

        // Memeriksa permission halaman.
        return Gate::forUser($user)->allows('page_LaporanPbnPage');
    }

    /**
     * Memeriksa apakah user memiliki hak managerial.
     */
    protected function isUserManagerial(): bool
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return false;
        }

        $managerialRoles = [
            'super_admin',
            'direktur',
            'manager_operasional',
            'manager_purchasing',
            'manager_accounting',
            'audit',
        ];

        return $user->roles()
            ->whereIn('name', $managerialRoles)
            ->exists();
    }

    /**
     * Filter awal.
     */
    public function mount(): void
    {
        $this->filters = [
            'period' => 'monthly',
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->toDateString(),
            'outlet_id' => null,
        ];

        $this->form->fill($this->filters);
    }

    /**
     * Form filter laporan.
     */
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('period')
                    ->label('Periode Rekap')
                    ->options([
                        'weekly' => 'Mingguan',
                        'monthly' => 'Bulanan',
                    ])
                    ->required()
                    ->live(),

                DatePicker::make('start_date')
                    ->label('Tanggal Mulai')
                    ->required()
                    ->native(false)
                    ->displayFormat('d/m/Y'),

                DatePicker::make('end_date')
                    ->label('Tanggal Akhir')
                    ->required()
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->afterOrEqual('start_date'),

                Select::make('outlet_id')
                    ->label('Outlet')
                    ->options(
                        fn () => Outlet::query()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                    )
                    ->placeholder('Semua Outlet')
                    ->searchable()
                    ->preload()
                    ->visible(fn () => $this->isUserManagerial()),
            ])
            ->columns(4)
            ->statePath('filters');
    }

    /**
     * Mengambil data laporan.
     */
    public function getReportData(): array
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return app(LaporanPbnService::class)->getReport(
            $this->filters,
            $user
        );
    }

    /**
     * Format mata uang.
     */
    public function getCurrencyFormat(
        float|int|string|null $value
    ): string {
        return 'Rp ' . number_format(
            (float) $value,
            0,
            ',',
            '.'
        );
    }

    /**
     * Export laporan PBN ke Excel.
     */
    public function export()
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return Excel::download(
            new LaporanPbnExport(
                $this->filters,
                $user
            ),
            'laporan-pbn-' . now()->format('Y-m-d-His') . '.xlsx'
        );
    }
}
