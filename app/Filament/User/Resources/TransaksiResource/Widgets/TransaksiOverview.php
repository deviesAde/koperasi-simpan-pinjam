<?php

namespace App\Filament\User\Resources\TransaksiResource\Widgets;

use App\Models\Transaksi;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class TransaksiOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $user = Auth::user()->id;

        $totalTransaksiBulanIni = Transaksi::where('user_id', $user)
            ->where('status', 'success')
            ->whereMonth('tanggal', now()->month)
            ->whereYear('tanggal', now()->year)
            ->sum('jumlah');

        $totalPending = Transaksi::where('user_id', $user)
            ->where('status', 'pending')
            ->count();

        $totalSimpanan = Transaksi::where('user_id', $user)
            ->where('jenis_transaksi', 'simpanan')
            ->where('status', 'success')
            ->sum('jumlah');

        $totalAngsuran = Transaksi::where('user_id', $user)
            ->where('jenis_transaksi', 'angsuran')
            ->where('status', 'success')
            ->sum('jumlah');

        return [
            Stat::make('Transaksi Bulan Ini', 'Rp ' . number_format($totalTransaksiBulanIni, 0, ',', '.'))
                ->description(now()->translatedFormat('F Y'))
                ->color('primary')
                ->icon('heroicon-o-arrow-path-rounded-square'),

            Stat::make('Menunggu Konfirmasi', $totalPending . ' Transaksi')
                ->description('Sedang diproses')
                ->color('warning')
                ->icon('heroicon-o-clock'),

            Stat::make('Total Simpanan', 'Rp ' . number_format($totalSimpanan, 0, ',', '.'))
                ->description('Seluruh waktu')
                ->color('success')
                ->icon('heroicon-o-banknotes'),

            Stat::make('Total Angsuran', 'Rp ' . number_format($totalAngsuran, 0, ',', '.'))
                ->description('Seluruh waktu')
                ->color('warning')
                ->icon('heroicon-o-credit-card'),
        ];
    }
}
