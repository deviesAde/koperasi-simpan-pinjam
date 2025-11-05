<?php

namespace App\Filament\User\Resources\SimpananResource\Widgets;

use App\Models\Simpanan;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class SimpananOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $user = Auth::user();

        $totalDisetujui = Simpanan::where('user_id', $user->id)
            ->where('status', 'approved')
            ->sum('jumlah');

        $totalPending = Simpanan::where('user_id', $user->id)
            ->where('status', 'pending')
            ->count();

        $totalDitolak = Simpanan::where('user_id', $user->id)
            ->where('status', 'rejected')
            ->count();

        $simpananBulanIni = Simpanan::where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereMonth('tanggal', now()->month)
            ->whereYear('tanggal', now()->year)
            ->sum('jumlah');

        return [
            Stat::make('Total Disetujui', 'Rp ' . number_format($totalDisetujui, 0, ',', '.'))
                ->description('Seluruh simpanan yang disetujui')
                ->color('success')
                ->icon('heroicon-o-check-badge'),

            Stat::make('Menunggu Persetujuan', $totalPending . ' Pengajuan')
                ->description('Sedang diproses')
                ->color('warning')
                ->icon('heroicon-o-clock'),

            Stat::make('Simpanan Bulan Ini', 'Rp ' . number_format($simpananBulanIni, 0, ',', '.'))
                ->description(now()->translatedFormat('F Y'))
                ->color('primary')
                ->icon('heroicon-o-calendar'),

            Stat::make('Ditolak', $totalDitolak . ' Pengajuan')
                ->description('Tidak disetujui')
                ->color('danger')
                ->icon('heroicon-o-x-circle'),
        ];
    }
}
