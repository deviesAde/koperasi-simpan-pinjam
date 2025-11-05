<?php

namespace App\Filament\User\Resources\PinjamanResource\Pages;

use App\Filament\User\Resources\PinjamanResource;
use App\Filament\User\Resources\PinjamanResource\Widgets\RiwayatAngsuranWidget;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewPinjaman extends ViewRecord
{
    protected static string $resource = PinjamanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('bayar_angsuran')
                ->label('Bayar Angsuran')
                ->icon('heroicon-o-currency-dollar')
                ->color('success')
                ->url(fn () => \App\Filament\User\Resources\TransaksiResource::getUrl('create', [
                    'pinjaman_id' => $this->record->id,
                    'jenis_transaksi' => 'angsuran'
                ]))
                ->visible(fn (): bool => in_array($this->record->status, ['approved', 'active']) && $this->record->sisa_pinjaman > 0),

            Actions\Action::make('kembali')
                ->label('Kembali ke Daftar')
                ->url(route('filament.user.resources.pinjamans.index'))
                ->color('gray'),
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            RiwayatAngsuranWidget::make([
                'record' => $this->record, // Pass record ke widget
            ]),
        ];
    }
}
