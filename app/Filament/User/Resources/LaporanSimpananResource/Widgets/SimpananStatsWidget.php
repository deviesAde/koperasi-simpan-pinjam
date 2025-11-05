<?php

namespace App\Filament\User\Resources\LaporanSimpananResource\Widgets;

use App\Models\Simpanan;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class SimpananStatsWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $user = Auth::user();

        $totalSimpanan = Simpanan::where('user_id', $user->id)
            ->where('status', 'approved')
            ->sum('jumlah');

        $simpananBulanIni = Simpanan::where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereMonth('tanggal', now()->month)
            ->whereYear('tanggal', now()->year)
            ->sum('jumlah');

        $totalPending = Simpanan::where('user_id', $user->id)
            ->where('status', 'pending')
            ->count();

        $totalApproved = Simpanan::where('user_id', $user->id)
            ->where('status', 'approved')
            ->count();

        return [
            Stat::make('Total Simpanan Disetujui', 'Rp ' . number_format($totalSimpanan, 0, ',', '.'))
                ->description('Seluruh waktu')
                ->color('success')
                ->icon('heroicon-o-banknotes')
                ->chart([7, 2, 10, 3, 15, 4, 17]),

            Stat::make('Simpanan Bulan Ini', 'Rp ' . number_format($simpananBulanIni, 0, ',', '.'))
                ->description(now()->format('F Y'))
                ->color('primary')
                ->icon('heroicon-o-calendar'),

            Stat::make('Status Pengajuan', $totalApproved . ' Disetujui / ' . $totalPending . ' Pending')
                ->description('Total pengajuan')
                ->color($totalPending > 0 ? 'warning' : 'success')
                ->icon('heroicon-o-document-check'),
        ];
    }
}
