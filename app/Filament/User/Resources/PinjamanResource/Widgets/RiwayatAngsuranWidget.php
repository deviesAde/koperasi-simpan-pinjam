<?php

namespace App\Filament\User\Resources\PinjamanResource\Widgets;

use App\Models\Transaksi;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class RiwayatAngsuranWidget extends BaseWidget
{
    protected int | string | array $columnSpan = 'full';

    public $record; // Tambahkan property ini

    public function table(Table $table): Table
    {
        $pinjamanId = $this->record?->id; // Gunakan $this->record

        return $table
            ->query(
                Transaksi::where('pinjaman_id', $pinjamanId)
                    ->where('jenis_transaksi', 'angsuran')
                    ->orderBy('tanggal', 'desc')
            )
            ->columns([
                Tables\Columns\TextColumn::make('tanggal')
                    ->date('d M Y')
                    ->sortable()
                    ->label('Tanggal Bayar'),

                Tables\Columns\TextColumn::make('jumlah')
                    ->money('IDR')
                    ->sortable()
                    ->color('success')
                    ->label('Jumlah Bayar'),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'success' => 'success',
                        'pending' => 'warning',
                        'failed' => 'danger',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'success' => 'Berhasil',
                        'pending' => 'Menunggu',
                        'failed' => 'Gagal',
                    })
                    ->label('Status'),

                Tables\Columns\TextColumn::make('keterangan')
                    ->limit(30)
                    ->label('Keterangan'),
            ])
            ->heading('Riwayat Angsuran')
            ->emptyStateHeading('Belum ada riwayat angsuran')
            ->emptyStateDescription('Setelah pinjaman disetujui, Anda bisa membayar angsuran di sini.');
    }
}
