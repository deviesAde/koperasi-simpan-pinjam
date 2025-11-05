<?php

namespace App\Filament\User\Resources\LaporanSimpananResource\Pages;

use App\Filament\User\Resources\LaporanSimpananResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListLaporanSimpanans extends ListRecords
{
    protected static string $resource = LaporanSimpananResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('ajukanSimpanan')
                ->label('Ajukan Simpanan Baru')
                ->url(route('filament.user.resources.simpanans.create'))
                ->icon('heroicon-m-plus')
                ->color('primary'),

            Actions\Action::make('export')
                ->label('Export Laporan')
                ->icon('heroicon-m-arrow-down-tray')
                ->color('success')
                ->action(function () {
                    // Logic untuk export laporan
                    return redirect()->back()->with('success', 'Laporan berhasil diexport!');
                }),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            LaporanSimpananResource\Widgets\SimpananStatsWidget::class,
        ];
    }
}
