<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\TransaksiResource\Pages;
use App\Models\Transaksi;
use App\Models\Pinjaman;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TransaksiResource extends Resource
{
    protected static ?string $model = Transaksi::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-path-rounded-square';

    protected static ?string $navigationLabel = 'Transaksi';

    protected static ?string $modelLabel = 'Transaksi';

    protected static ?string $slug = 'transaksis';

    protected static ?string $navigationGroup = 'Transaksi';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Transaksi')
                    ->description('Isi form untuk melakukan transaksi')
                    ->schema([
                        Forms\Components\Select::make('jenis_transaksi')
                            ->options([
                                'simpanan' => 'Simpanan',
                                'angsuran' => 'Angsuran Pinjaman',
                            ])
                            ->required()
                            ->live()
                            ->default(request()->get('jenis_transaksi') ?? 'simpanan')
                            ->disabled(fn ($context) => $context === 'edit'),

                        Forms\Components\Select::make('pinjaman_id')
                            ->label('Pinjaman')
                            ->options(function (Forms\Get $get) {
                                $userId = auth()->id();
                                if ($get('jenis_transaksi') === 'angsuran') {
                                    return Pinjaman::where('user_id', $userId)
                                        ->whereIn('status', ['approved', 'active'])
                                        ->where('sisa_pinjaman', '>', 0)
                                        ->get()
                                        ->mapWithKeys(function ($pinjaman) {
                                            return [
                                                $pinjaman->id => "Pinjaman Rp " . number_format($pinjaman->jumlah_pinjaman, 0, ',', '.') .
                                                " (Sisa: Rp " . number_format($pinjaman->sisa_pinjaman, 0, ',', '.') . ")" .
                                                " - Angsuran: Rp " . number_format($pinjaman->angsuran_per_bulan, 0, ',', '.')
                                            ];
                                        });
                                }
                                return [];
                            })
                            ->searchable()
                            ->required(fn (Forms\Get $get) => $get('jenis_transaksi') === 'angsuran')
                            ->visible(fn (Forms\Get $get) => $get('jenis_transaksi') === 'angsuran')
                            ->default(request()->get('pinjaman_id'))
                            ->disabled(fn ($context) => $context === 'edit'),

                        Forms\Components\TextInput::make('jumlah')
                            ->numeric()
                            ->required()
                            ->prefix('Rp')
                            ->minValue(1000)
                            ->default(function (Forms\Get $get) {
                                if ($get('jenis_transaksi') === 'angsuran' && $get('pinjaman_id')) {
                                    $pinjaman = Pinjaman::find($get('pinjaman_id'));
                                    return $pinjaman?->angsuran_per_bulan ?? 0;
                                }
                                return 0;
                            })
                            ->disabled(fn ($context) => $context === 'edit')
                            ->helperText(function (Forms\Get $get) {
                                if ($get('jenis_transaksi') === 'angsuran' && $get('pinjaman_id')) {
                                    $pinjaman = Pinjaman::find($get('pinjaman_id'));
                                    if ($pinjaman) {
                                        return "Angsuran yang harus dibayar: Rp " . number_format($pinjaman->angsuran_per_bulan, 0, ',', '.');
                                    }
                                }
                                return 'Minimal transaksi Rp 1.000';
                            }),

                        Forms\Components\DatePicker::make('tanggal')
                            ->required()
                            ->default(now())
                            ->maxDate(now())
                            ->disabled(fn ($context) => $context === 'edit')
                            ->helperText('Tanggal transaksi'),

                        Forms\Components\Textarea::make('keterangan')
                            ->maxLength(255)
                            ->columnSpanFull()
                            ->rows(3)
                            ->disabled(fn ($context) => $context === 'edit')
                            ->placeholder(function (Forms\Get $get) {
                                if ($get('jenis_transaksi') === 'angsuran') {
                                    return 'Pembayaran angsuran pinjaman';
                                }
                                return 'Keterangan transaksi (contoh: Simpanan sukarela, dll)';
                            })
                            ->helperText('Berikan keterangan jelas mengenai transaksi ini'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Informasi Pinjaman')
                    ->schema([
                        Forms\Components\Placeholder::make('info_pinjaman')
                            ->label('Detail Pinjaman')
                            ->content(function (Forms\Get $get) {
                                if ($get('jenis_transaksi') === 'angsuran' && $get('pinjaman_id')) {
                                    $pinjaman = Pinjaman::find($get('pinjaman_id'));
                                    if ($pinjaman) {
                                        return "Pinjaman: Rp " . number_format($pinjaman->jumlah_pinjaman, 0, ',', '.') .
                                               "\nSisa: Rp " . number_format($pinjaman->sisa_pinjaman, 0, ',', '.') .
                                               "\nAngsuran/Bulan: Rp " . number_format($pinjaman->angsuran_per_bulan, 0, ',', '.');
                                    }
                                }
                                return 'Pilih pinjaman untuk melihat detail';
                            }),
                    ])
                    ->visible(fn (Forms\Get $get) => $get('jenis_transaksi') === 'angsuran' && !empty($get('pinjaman_id'))),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->where('user_id', auth()->id())->latest())
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('tanggal')
                    ->date('d M Y')
                    ->sortable()
                    ->searchable()
                    ->label('Tanggal'),

                Tables\Columns\TextColumn::make('jenis_transaksi')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'simpanan' => 'success',
                        'angsuran' => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'simpanan' => 'Simpanan',
                        'angsuran' => 'Angsuran',
                    })
                    ->searchable()
                    ->label('Jenis'),

                Tables\Columns\TextColumn::make('jumlah')
                    ->money('IDR')
                    ->sortable()
                    ->color('success')
                    ->label('Jumlah'),

                Tables\Columns\TextColumn::make('pinjaman.jumlah_pinjaman')
                    ->label('Pinjaman')
                    ->formatStateUsing(fn ($state) => $state ? 'Rp ' . number_format($state, 0, ',', '.') : '-')
                    ->toggleable(isToggledHiddenByDefault: true),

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
                    ->searchable()
                    ->limit(40)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= 40) {
                            return null;
                        }
                        return $state;
                    })
                    ->label('Keterangan'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Dibuat Pada'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('jenis_transaksi')
                    ->options([
                        'simpanan' => 'Simpanan',
                        'angsuran' => 'Angsuran',
                    ])
                    ->label('Jenis Transaksi'),

                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'success' => 'Berhasil',
                        'pending' => 'Menunggu',
                        'failed' => 'Gagal',
                    ])
                    ->label('Status'),

                Tables\Filters\Filter::make('tanggal')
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
                                fn (Builder $query, $date): Builder => $query->whereDate('tanggal', '>=', $date),
                            )
                            ->when(
                                $data['sampai_tanggal'],
                                fn (Builder $query, $date): Builder => $query->whereDate('tanggal', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('Detail')
                    ->color('primary')
                    ->modalHeading('Detail Transaksi'),

                Tables\Actions\Action::make('batalkan')
                    ->label('Batalkan')
                    ->color('danger')
                    ->icon('heroicon-o-x-mark')
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan Transaksi')
                    ->modalDescription('Apakah Anda yakin ingin membatalkan transaksi ini?')
                    ->action(function (Transaksi $record) {
                        if ($record->status === 'pending') {
                            $record->delete();
                        }
                    })
                    ->visible(fn (Transaksi $record): bool => $record->status === 'pending'),
            ])
            ->bulkActions([
                // Nonaktifkan bulk actions untuk user
            ])
            ->emptyStateHeading('Belum ada transaksi')
            ->emptyStateDescription('Mulai dengan melakukan transaksi pertama Anda.')
            ->emptyStateIcon('heroicon-o-arrow-path-rounded-square')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->label('Buat Transaksi Baru')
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
            'index' => Pages\ListTransaksis::route('/'),
            'create' => Pages\CreateTransaksi::route('/create'),
            'view' => Pages\ViewTransaksi::route('/{record}'),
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
