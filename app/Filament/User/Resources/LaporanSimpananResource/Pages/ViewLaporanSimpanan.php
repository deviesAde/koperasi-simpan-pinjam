<?php

namespace App\Filament\User\Resources\LaporanSimpananResource\Pages;

use App\Filament\User\Resources\LaporanSimpananResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewLaporanSimpanan extends ViewRecord
{
    protected static string $resource = LaporanSimpananResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('kembali')
                ->label('Kembali ke Daftar')
                ->url(route('filament.user.resources.laporan-simpanans.index'))
                ->color('gray'),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Format data sebelum ditampilkan
        $data['jumlah'] = number_format($data['jumlah'], 0, ',', '.');
        return $data;
    }
}
