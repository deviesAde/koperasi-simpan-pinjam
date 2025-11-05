<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TransaksiResource\Pages;
use App\Filament\Resources\TransaksiResource\RelationManagers;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\Pinjaman;
use App\Models\Simpanan;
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

    protected static ?string $navigationGroup = 'Transaksi';

    protected static ?string $navigationLabel = 'Manajemen Transaksi';

    protected static ?string $modelLabel = 'Transaksi';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Transaksi')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('Anggota')
                            ->options(User::where('status', 'active')->pluck('name', 'id'))
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                $set('pinjaman_id', null);
                            }),

                        Forms\Components\Select::make('jenis_transaksi')
                            ->options([
                                'simpanan' => 'Simpanan',
                                'angsuran' => 'Angsuran Pinjaman',
                            ])
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($state === 'simpanan') {
                                    $set('pinjaman_id', null);
                                }
                            }),

                        Forms\Components\Select::make('pinjaman_id')
                            ->label('Pinjaman')
                            ->options(function (callable $get) {
                                $userId = $get('user_id');
                                if (!$userId) {
                                    return Pinjaman::whereIn('status', ['approved', 'active'])
                                        ->where('sisa_pinjaman', '>', 0)
                                        ->get()
                                        ->mapWithKeys(function ($pinjaman) {
                                            return [
                                                $pinjaman->id => "PINJ-{$pinjaman->id} - Rp " . number_format($pinjaman->jumlah_pinjaman, 0, ',', '.') .
                                                " (Sisa: Rp " . number_format($pinjaman->sisa_pinjaman, 0, ',', '.') . ")"
                                            ];
                                        });
                                }
                                return Pinjaman::where('user_id', $userId)
                                    ->whereIn('status', ['approved', 'active'])
                                    ->where('sisa_pinjaman', '>', 0)
                                    ->get()
                                    ->mapWithKeys(function ($pinjaman) {
                                        return [
                                            $pinjaman->id => "PINJ-{$pinjaman->id} - Rp " . number_format($pinjaman->jumlah_pinjaman, 0, ',', '.') .
                                            " (Sisa: Rp " . number_format($pinjaman->sisa_pinjaman, 0, ',', '.') . ")"
                                        ];
                                    });
                            })
                            ->searchable()
                            ->nullable()
                            ->visible(fn (callable $get) => $get('jenis_transaksi') === 'angsuran')
                            ->required(fn (callable $get) => $get('jenis_transaksi') === 'angsuran'),

                        Forms\Components\TextInput::make('jumlah')
                            ->numeric()
                            ->required()
                            ->prefix('Rp')
                            ->minValue(1000)
                            ->helperText(function (callable $get) {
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
                            ->maxDate(now()),

                        Forms\Components\Textarea::make('keterangan')
                            ->maxLength(255)
                            ->columnSpanFull()
                            ->rows(3)
                            ->placeholder(function (callable $get) {
                                if ($get('jenis_transaksi') === 'angsuran') {
                                    return 'Pembayaran angsuran pinjaman';
                                }
                                return 'Keterangan transaksi';
                            }),

                        Forms\Components\Select::make('status')
                            ->options([
                                'success' => 'Success',
                                'pending' => 'Pending',
                                'failed' => 'Failed',
                            ])
                            ->required()
                            ->default('pending')
                            ->disabled(fn ($context) => $context === 'edit'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Informasi Tambahan')
                    ->schema([
                        Forms\Components\Placeholder::make('info_pinjaman')
                            ->label('Detail Pinjaman')
                            ->content(function (callable $get) {
                                if ($get('jenis_transaksi') === 'angsuran' && $get('pinjaman_id')) {
                                    $pinjaman = Pinjaman::find($get('pinjaman_id'));
                                    if ($pinjaman) {
                                        return "Pinjaman: Rp " . number_format($pinjaman->jumlah_pinjaman, 0, ',', '.') .
                                               "\nSisa: Rp " . number_format($pinjaman->sisa_pinjaman, 0, ',', '.') .
                                               "\nAngsuran/Bulan: Rp " . number_format($pinjaman->angsuran_per_bulan, 0, ',', '.');
                                    }
                                }
                                return '-';
                            }),

                        Forms\Components\Placeholder::make('total_simpanan')
                            ->label('Total Simpanan User')
                            ->content(function (callable $get) {
                                $userId = $get('user_id');
                                if ($userId) {
                                    $total = Simpanan::where('user_id', $userId)
                                        ->where('status', 'approved')
                                        ->sum('jumlah');
                                    return 'Rp ' . number_format($total, 0, ',', '.');
                                }
                                return '-';
                            }),
                    ])
                    ->columns(2)
                    ->visible(fn (callable $get) => $get('user_id')),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->searchable()
                    ->sortable()
                    ->label('Anggota'),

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

                Tables\Columns\TextColumn::make('pinjaman.id')
                    ->label('ID Pinjaman')
                    ->formatStateUsing(fn ($state) => $state ? "PINJ-{$state}" : '-')
                    ->searchable(),

                Tables\Columns\TextColumn::make('tanggal')
                    ->date('d M Y')
                    ->sortable()
                    ->label('Tanggal'),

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
                    ->limit(30)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= 30) {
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

                Tables\Filters\SelectFilter::make('user_id')
                    ->label('Anggota')
                    ->options(User::where('status', 'active')->pluck('name', 'id'))
                    ->searchable(),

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
                Tables\Actions\Action::make('approve')
                    ->label('Setujui')
                    ->color('success')
                    ->icon('heroicon-o-check')
                    ->requiresConfirmation()
                    ->modalHeading('Setujui Transaksi')
                    ->modalDescription('Apakah Anda yakin ingin menyetujui transaksi ini?')
                    ->action(function (Transaksi $record) {
                        $record->update(['status' => 'success']);

                        // Jika transaksi angsuran, kurangi sisa pinjaman
                        if ($record->jenis_transaksi === 'angsuran' && $record->pinjaman_id) {
                            self::updateSisaPinjaman($record->pinjaman_id, $record->jumlah);
                        }

                        // Jika transaksi simpanan, auto approve simpanan terkait
                        if ($record->jenis_transaksi === 'simpanan') {
                            self::autoApproveSimpanan($record);
                        }
                    })
                    ->visible(fn (Transaksi $record) => $record->status === 'pending'),

                Tables\Actions\Action::make('reject')
                    ->label('Tolak')
                    ->color('danger')
                    ->icon('heroicon-o-x-mark')
                    ->requiresConfirmation()
                    ->modalHeading('Tolak Transaksi')
                    ->modalDescription('Apakah Anda yakin ingin menolak transaksi ini?')
                    ->action(function (Transaksi $record) {
                        $record->update(['status' => 'failed']);
                    })
                    ->visible(fn (Transaksi $record) => $record->status === 'pending'),

                Tables\Actions\EditAction::make()
                    ->visible(fn (Transaksi $record) => $record->status === 'pending'),

                Tables\Actions\ViewAction::make()
                    ->color('primary'),

                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Transaksi $record) => $record->status === 'pending'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),

                    Tables\Actions\BulkAction::make('approveSelected')
                        ->label('Setujui Selected')
                        ->color('success')
                        ->icon('heroicon-o-check')
                        ->action(function ($records) {
                            foreach ($records as $record) {
                                $record->update(['status' => 'success']);

                                if ($record->jenis_transaksi === 'angsuran' && $record->pinjaman_id) {
                                    self::updateSisaPinjaman($record->pinjaman_id, $record->jumlah);
                                }

                                if ($record->jenis_transaksi === 'simpanan') {
                                    self::autoApproveSimpanan($record);
                                }
                            }
                        })
                        ->deselectRecordsAfterCompletion(),

                    Tables\Actions\BulkAction::make('rejectSelected')
                        ->label('Tolak Selected')
                        ->color('danger')
                        ->icon('heroicon-o-x-mark')
                        ->action(function ($records) {
                            foreach ($records as $record) {
                                $record->update(['status' => 'failed']);
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->emptyStateHeading('Belum ada transaksi')
            ->emptyStateDescription('Transaksi akan muncul di sini setelah diajukan oleh anggota.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->label('Buat Transaksi Manual'),
            ])
            ->deferLoading()
            ->striped();
    }
protected static function updateSisaPinjaman($pinjamanId, $jumlah)
    {
        $pinjaman = Pinjaman::find($pinjamanId);

        if ($pinjaman && $pinjaman->sisa_pinjaman > 0) {
            $sisaBaru = $pinjaman->sisa_pinjaman - $jumlah;

            // Pastikan sisa tidak minus
            if ($sisaBaru < 0) {
                $sisaBaru = 0;
            }

            $updateData = [
                'sisa_pinjaman' => $sisaBaru,
                'status' => $sisaBaru <= 0 ? 'lunas' : 'active'
            ];

            // Update tanggal lunas jika sudah lunas
            if ($sisaBaru <= 0) {
                $updateData['tanggal_lunas'] = now();
            }

            $pinjaman->update($updateData);

            // Log perubahan
        
        }
    }

    protected static function autoApproveSimpanan(Transaksi $transaksi)
    {
        // Cari simpanan pending yang sesuai dengan transaksi
        $simpanan = Simpanan::where('user_id', $transaksi->user_id)
            ->where('jumlah', $transaksi->jumlah)
            ->where('status', 'pending')
            ->whereDate('tanggal', $transaksi->tanggal)
            ->first();

        if ($simpanan) {
            $simpanan->update(['status' => 'approved']);

        } else {
            // Jika tidak ada simpanan pending, buat baru
            Simpanan::create([
                'user_id' => $transaksi->user_id,
                'jenis_simpanan' => 'sukarela',
                'jumlah' => $transaksi->jumlah,
                'tanggal' => $transaksi->tanggal,
                'keterangan' => $transaksi->keterangan ?? 'Simpanan dari transaksi',
                'status' => 'approved',
            ]);

        }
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
            'edit' => Pages\EditTransaksi::route('/{record}/edit'),

        ];
    }
}
