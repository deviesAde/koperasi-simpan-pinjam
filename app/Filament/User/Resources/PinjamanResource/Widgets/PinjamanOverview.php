<?php

namespace App\Filament\User\Resources\PinjamanResource\Widgets;

use App\Models\Pinjaman;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PinjamanOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $user = \Illuminate\Support\Facades\Auth::user()->id;

        $totalPinjamanAktif = Pinjaman::where('user_id', $user)
            ->whereIn('status', ['approved', 'active'])
            ->sum('sisa_pinjaman');

        $totalPending = Pinjaman::where('user_id', $user)
            ->where('status', 'pending')
            ->count();

        $totalLunas = Pinjaman::where('user_id', $user)
            ->where('status', 'lunas')
            ->count();

        $totalDitolak = Pinjaman::where('user_id', $user)
            ->where('status', 'rejected')
            ->count();

        return [
            Stat::make('Pinjaman Aktif', 'Rp ' . number_format($totalPinjamanAktif, 0, ',', '.'))
                ->description('Masih berjalan')
                ->color($totalPinjamanAktif > 0 ? 'warning' : 'success')
                ->icon('heroicon-o-credit-card'),

            Stat::make('Menunggu Persetujuan', $totalPending . ' Pengajuan')
                ->description('Sedang diproses')
                ->color('warning')
                ->icon('heroicon-o-clock'),

            Stat::make('Pinjaman Lunas', $totalLunas . ' Pinjaman')
                ->description('Sudah dilunasi')
                ->color('success')
                ->icon('heroicon-o-check-badge'),

            Stat::make('Ditolak', $totalDitolak . ' Pengajuan')
                ->description('Tidak disetujui')
                ->color('danger')
                ->icon('heroicon-o-x-circle'),
        ];
    }
}
