<?php

namespace App\Filament\User\Resources\TransaksiResource\Pages;

use App\Filament\User\Resources\TransaksiResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewTransaksi extends ViewRecord
{
    protected static string $resource = TransaksiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('kembali')
                ->label('Kembali ke Daftar')
                ->url(route('filament.user.resources.transaksis.index'))
                ->color('gray'),

            Actions\Action::make('cetak')
                ->label('Cetak Bukti')
                ->icon('heroicon-m-printer')
                ->color('success')
                ->visible(fn (): bool => $this->record->status === 'success'),
        ];
    }
}
