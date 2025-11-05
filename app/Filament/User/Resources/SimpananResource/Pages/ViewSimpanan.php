<?php

namespace App\Filament\User\Resources\SimpananResource\Pages;

use App\Filament\User\Resources\SimpananResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewSimpanan extends ViewRecord
{
    protected static string $resource = SimpananResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('kembali')
                ->label('Kembali ke Daftar')
                ->url(route('filament.user.resources.simpanans.index'))
                ->color('gray'),

            Actions\Action::make('cetak')
                ->label('Cetak Bukti')
                ->icon('heroicon-m-printer')
                ->color('success')
                ->url(fn () => route('filament.user.resources.simpanans.view', ['record' => $this->record]))
                ->openUrlInNewTab(),
        ];
    }
}
