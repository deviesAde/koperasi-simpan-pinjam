<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\PinjamanResource\Pages;
use App\Models\Pinjaman;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PinjamanResource extends Resource
{
    protected static ?string $model = Pinjaman::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationLabel = 'Pengajuan Pinjaman';

    protected static ?string $modelLabel = 'Pinjaman';

    protected static ?string $slug = 'pinjamans';

    protected static ?string $navigationGroup = 'Transaksi';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Pinjaman')
                    ->description('Isi form berikut untuk mengajukan pinjaman')
                    ->schema([
                        Forms\Components\TextInput::make('jumlah_pinjaman')
                            ->label('Jumlah Pinjaman')
                            ->numeric()
                            ->required()
                            ->prefix('Rp')
                            ->minValue(100000)
                            ->step(50000)
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                self::calculateAngsuran($state, $set, $get('tenor'), $get('bunga'));
                            })
                            ->helperText('Minimal pinjaman Rp 100.000'),

                        Forms\Components\TextInput::make('tenor')
                            ->label('Tenor (Bulan)')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->maxValue(36)
                            ->default(12)
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                self::calculateAngsuran($get('jumlah_pinjaman'), $set, $state, $get('bunga'));
                            })
                            ->suffix('bulan')
                            ->helperText('Maksimal 36 bulan (3 tahun)'),

                        Forms\Components\TextInput::make('bunga')
                            ->label('Bunga (%)')
                            ->numeric()
                            ->required()
                            ->minValue(0.5)
                            ->maxValue(5)
                            ->default(1.5)
                            ->step(0.1)
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                                self::calculateAngsuran($get('jumlah_pinjaman'), $set, $get('tenor'), $state);
                            })
                            ->suffix('% per bulan')
                            ->helperText('Bunga pinjaman per bulan'),

                        Forms\Components\TextInput::make('angsuran_per_bulan')
                            ->label('Estimasi Angsuran per Bulan')
                            ->numeric()
                            ->required()
                            ->prefix('Rp')
                            ->disabled()
                            ->dehydrated()
                            ->helperText('Jumlah yang harus dibayar setiap bulan'),

                        Forms\Components\Textarea::make('tujuan_pinjaman')
                            ->label('Tujuan Pinjaman')
                            ->required()
                            ->maxLength(65535)
                            ->columnSpanFull()
                            ->rows(3)
                            ->placeholder('Contoh: Untuk modal usaha, biaya pendidikan, renovasi rumah, dll.')
                            ->helperText('Jelaskan secara detail tujuan penggunaan pinjaman'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Ringkasan Pinjaman')
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\Placeholder::make('total_pinjaman')
                                    ->label('Total Pinjaman')
                                    ->content(function (Forms\Get $get) {
                                        $jumlah = $get('jumlah_pinjaman') ?: 0;
                                        return 'Rp ' . number_format($jumlah, 0, ',', '.');
                                    }),

                                Forms\Components\Placeholder::make('total_bunga')
                                    ->label('Total Bunga')
                                    ->content(function (Forms\Get $get) {
                                        $jumlah = $get('jumlah_pinjaman') ?: 0;
                                        $tenor = $get('tenor') ?: 1;
                                        $bunga = $get('bunga') ?: 1.5;
                                        $totalBunga = $jumlah * ($bunga / 100) * $tenor;
                                        return 'Rp ' . number_format($totalBunga, 0, ',', '.');
                                    }),

                                Forms\Components\Placeholder::make('total_pengembalian')
                                    ->label('Total Pengembalian')
                                    ->content(function (Forms\Get $get) {
                                        $jumlah = $get('jumlah_pinjaman') ?: 0;
                                        $tenor = $get('tenor') ?: 1;
                                        $bunga = $get('bunga') ?: 1.5;
                                        $totalBunga = $jumlah * ($bunga / 100) * $tenor;
                                        $totalPengembalian = $jumlah + $totalBunga;
                                        return 'Rp ' . number_format($totalPengembalian, 0, ',', '.');
                                    }),

                                Forms\Components\Placeholder::make('angsuran_per_bulan_display')
                                    ->label('Angsuran per Bulan')
                                    ->content(function (Forms\Get $get) {
                                        $angsuran = $get('angsuran_per_bulan') ?: 0;
                                        return 'Rp ' . number_format($angsuran, 0, ',', '.');
                                    }),
                            ]),
                    ])
                    ->visible(fn (Forms\Get $get) => !empty($get('jumlah_pinjaman'))),
            ]);
    }

    protected static function calculateAngsuran($jumlah, Forms\Set $set, $tenor = 1, $bunga = 1.5)
    {
        if ($jumlah && $tenor && $bunga) {
            $bungaPerBulan = $bunga / 100;
            $pokokPerBulan = $jumlah / $tenor;
            $bungaPerBulanAmount = $jumlah * $bungaPerBulan;
            $angsuran = $pokokPerBulan + $bungaPerBulanAmount;

            $set('angsuran_per_bulan', round($angsuran, 2));
            $set('sisa_pinjaman', $jumlah);
        }
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->where('user_id', auth()->id())->latest())
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('tanggal_pengajuan')
                    ->date('d M Y')
                    ->sortable()
                    ->searchable()
                    ->label('Tgl Pengajuan'),

                Tables\Columns\TextColumn::make('jumlah_pinjaman')
                    ->money('IDR')
                    ->sortable()
                    ->color('primary')
                    ->label('Jumlah Pinjaman'),

                Tables\Columns\TextColumn::make('sisa_pinjaman')
                    ->money('IDR')
                    ->sortable()
                    ->color('warning')
                    ->label('Sisa Pinjaman'),

                Tables\Columns\TextColumn::make('tenor')
                    ->formatStateUsing(fn ($state) => $state . ' bulan')
                    ->sortable()
                    ->label('Tenor'),

                Tables\Columns\TextColumn::make('bunga')
                    ->formatStateUsing(fn ($state) => $state . '%')
                    ->sortable()
                    ->label('Bunga'),

                Tables\Columns\TextColumn::make('angsuran_per_bulan')
                    ->money('IDR')
                    ->sortable()
                    ->color('success')
                    ->label('Angsuran/Bulan'),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'info',
                        'rejected' => 'danger',
                        'active' => 'success',
                        'lunas' => 'primary',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Menunggu',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        'active' => 'Aktif',
                        'lunas' => 'Lunas',
                    })
                    ->label('Status'),

                Tables\Columns\TextColumn::make('tujuan_pinjaman')
                    ->searchable()
                    ->limit(40)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= 40) {
                            return null;
                        }
                        return $state;
                    })
                    ->label('Tujuan'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Menunggu Persetujuan',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        'active' => 'Aktif',
                        'lunas' => 'Lunas',
                    ])
                    ->label('Status Pinjaman'),

                Tables\Filters\Filter::make('tanggal_pengajuan')
                    ->form([
                        Forms\Components\DatePicker::make('dari_tanggal')
                            ->label('Dari Tanggal'),
                        Forms\Components\DatePicker::make('sampai_tanggal')
                            ->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['dari_tanggal'],
                                fn (Builder $query, $date): Builder => $query->whereDate('tanggal_pengajuan', '>=', $date),
                            )
                            ->when(
                                $data['sampai_tanggal'],
                                fn (Builder $query, $date): Builder => $query->whereDate('tanggal_pengajuan', '<=', $date),
                            );
                    }),
            ])
           ->actions([
    Tables\Actions\ViewAction::make()
        ->label('Detail')
        ->color('primary')
        ->modalHeading('Detail Pengajuan Pinjaman'),

    Tables\Actions\Action::make('bayar_angsuran')
        ->label('Bayar Angsuran')
        ->color('success')
        ->icon('heroicon-o-currency-dollar')
        ->url(fn (Pinjaman $record) => \App\Filament\User\Resources\TransaksiResource::getUrl('create', [
            'pinjaman_id' => $record->id,
            'jenis_transaksi' => 'angsuran'
        ]))
        ->visible(fn (Pinjaman $record): bool => in_array($record->status, ['approved', 'active']) && $record->sisa_pinjaman > 0),

    Tables\Actions\Action::make('batalkan')
        ->label('Batalkan')
        ->color('danger')
        ->icon('heroicon-o-x-mark')
        ->requiresConfirmation()
        ->modalHeading('Batalkan Pengajuan Pinjaman')
        ->modalDescription('Apakah Anda yakin ingin membatalkan pengajuan pinjaman ini?')
        ->action(function (Pinjaman $record) {
            if ($record->status === 'pending') {
                $record->delete();
            }
        })
        ->visible(fn (Pinjaman $record): bool => $record->status === 'pending'),
])
            ->bulkActions([
                // Nonaktifkan bulk actions untuk user
            ])
            ->emptyStateHeading('Belum ada pengajuan pinjaman')
            ->emptyStateDescription('Ajukan pinjaman pertama Anda untuk kebutuhan yang mendesak.')
            ->emptyStateIcon('heroicon-o-credit-card')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->label('Ajukan Pinjaman Baru')
                    ->icon('heroicon-m-plus'),
            ])
            ->deferLoading()
            ->striped();
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPinjamans::route('/'),
            'create' => Pages\CreatePinjaman::route('/create'),
            'view' => Pages\ViewPinjaman::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return true;
    }

    public static function canEdit($record): bool
    {
        // User hanya bisa edit jika status masih pending
        return $record->status === 'pending' && $record->user_id === auth()->id();
    }

    public static function canDelete($record): bool
    {
        // User hanya bisa delete jika status masih pending
        return $record->status === 'pending' && $record->user_id === auth()->id();
    }
}
