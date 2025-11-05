<?php

namespace App\Filament\User\Resources\PinjamanResource\Pages;

use App\Filament\User\Resources\PinjamanResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPinjamans extends ListRecords
{
    protected static string $resource = PinjamanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Ajukan Pinjaman Baru')
                ->icon('heroicon-m-plus')
                ->color('primary'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            PinjamanResource\Widgets\PinjamanOverview::class,
        ];
    }
}
