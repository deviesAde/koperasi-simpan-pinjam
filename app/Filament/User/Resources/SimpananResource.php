<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\SimpananResource\Pages;
use App\Models\Simpanan;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SimpananResource extends Resource
{
    protected static ?string $model = Simpanan::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Pengajuan Simpanan';

    protected static ?string $modelLabel = 'Simpanan';

    protected static ?string $slug = 'simpanans';

    protected static ?string $navigationGroup = 'Transaksi';
public static function form(Form $form): Form
{
    return $form
        ->schema([
            Forms\Components\Section::make('Informasi Pengajuan Simpanan')
                ->description('Isi form berikut untuk mengajukan simpanan')
                ->schema([
                    Forms\Components\Select::make('jenis_simpanan')
                        ->label('Jenis Simpanan')
                        ->options([
                            'pokok' => 'Simpanan Pokok',
                            'wajib' => 'Simpanan Wajib',
                            'sukarela' => 'Simpanan Sukarela',
                        ])
                        ->required()
                        ->live()
                        ->afterStateUpdated(function ($state, Forms\Set $set) {
                            // Set jumlah default berdasarkan jenis simpanan
                            $jumlah = match($state) {
                                'pokok' => 50000,
                                'wajib' => 20000,
                                'sukarela' => 0,
                                default => 0
                            };
                            $set('jumlah', $jumlah);

                            // Set keterangan default
                            $keterangan = match($state) {
                                'pokok' => 'Simpanan pokok anggota',
                                'wajib' => 'Simpanan wajib bulan ' . now()->translatedFormat('F Y'),
                                'sukarela' => 'Simpanan sukarela',
                                default => ''
                            };
                            $set('keterangan', $keterangan);
                        })
                        ->helperText('Pilih jenis simpanan yang ingin diajukan'),

                    Forms\Components\TextInput::make('jumlah')
                        ->label('Jumlah Simpanan')
                        ->numeric()
                        ->required()
                        ->prefix('Rp')
                        ->minValue(1000)
                        ->step(1000)
                        ->rules([
                            function (Forms\Get $get) {
                                return function (string $attribute, $value, \Closure $fail) use ($get) {
                                    $jenis = $get('jenis_simpanan');
                                    $minimal = match($jenis) {
                                        'pokok' => 50000,
                                        'wajib' => 20000,
                                        'sukarela' => 1000,
                                        default => 1000
                                    };

                                    if ($value < $minimal) {
                                        $fail("Jumlah simpanan {$jenis} minimal Rp " . number_format($minimal, 0, ',', '.'));
                                    }
                                };
                            },
                        ])
                        ->helperText(function (Forms\Get $get) {
                            $jenis = $get('jenis_simpanan');
                            $minimal = match($jenis) {
                                'pokok' => 'Minimal Rp 50.000',
                                'wajib' => 'Minimal Rp 20.000',
                                'sukarela' => 'Minimal Rp 1.000',
                                default => 'Minimal Rp 1.000'
                            };
                            return $minimal;
                        }),

                    Forms\Components\DatePicker::make('tanggal')
                        ->label('Tanggal Simpanan')
                        ->required()
                        ->default(now())
                        ->maxDate(now())
                        ->helperText('Tanggal efektif simpanan'),

                    Forms\Components\Textarea::make('keterangan')
                        ->label('Keterangan')
                        ->maxLength(65535)
                        ->columnSpanFull()
                        ->rows(3)
                        ->placeholder('Contoh: Simpanan wajib bulan Januari 2024, Simpanan pokok baru, dll.')
                        ->helperText('Berikan keterangan jelas mengenai tujuan simpanan ini'),
                ])
                ->columns(2),

            Forms\Components\Section::make('Informasi Simpanan')
                ->schema([
                    Forms\Components\Placeholder::make('info_jenis')
                        ->label('Informasi Jenis Simpanan')
                        ->content(function (Forms\Get $get) {
                            $jenis = $get('jenis_simpanan');
                            return match($jenis) {
                                'pokok' => 'Simpanan pokok dibayar sekali saat menjadi anggota',
                                'wajib' => 'Simpanan wajib dibayar setiap bulan',
                                'sukarela' => 'Simpanan sukarela dapat disetor kapan saja',
                                default => 'Pilih jenis simpanan untuk melihat informasi'
                            };
                        }),

                    Forms\Components\Placeholder::make('total_simpanan')
                        ->label('Total Simpanan Disetujui')
                        ->content(function () {
                            $total = \App\Models\Simpanan::where('user_id', auth()->id())
                                ->where('status', 'approved')
                                ->sum('jumlah');
                            return 'Rp ' . number_format($total, 0, ',', '.');
                        }),
                ])
                ->columns(2)
                ->visible(fn (Forms\Get $get) => !empty($get('jenis_simpanan'))),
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
                    ->label('Tgl Simpanan'),

                Tables\Columns\TextColumn::make('jenis_simpanan')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pokok' => 'primary',
                        'wajib' => 'success',
                        'sukarela' => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pokok' => 'Pokok',
                        'wajib' => 'Wajib',
                        'sukarela' => 'Sukarela',
                    })
                    ->searchable()
                    ->label('Jenis'),

                Tables\Columns\TextColumn::make('jumlah')
                    ->money('IDR')
                    ->sortable()
                    ->color('success')
                    ->label('Jumlah'),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Menunggu',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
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
                    ->label('Diajukan Pada'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('jenis_simpanan')
                    ->options([
                        'pokok' => 'Simpanan Pokok',
                        'wajib' => 'Simpanan Wajib',
                        'sukarela' => 'Simpanan Sukarela',
                    ])
                    ->label('Jenis Simpanan'),

                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Menunggu Persetujuan',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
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
                    ->modalHeading('Detail Pengajuan Simpanan'),

                Tables\Actions\Action::make('batalkan')
                    ->label('Batalkan')
                    ->color('danger')
                    ->icon('heroicon-o-x-mark')
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan Pengajuan Simpanan')
                    ->modalDescription('Apakah Anda yakin ingin membatalkan pengajuan simpanan ini?')
                    ->action(function (Simpanan $record) {
                        if ($record->status === 'pending') {
                            $record->delete();
                        }
                    })
                    ->visible(fn (Simpanan $record): bool => $record->status === 'pending'),
            ])
            ->bulkActions([
                // Nonaktifkan bulk actions untuk user
            ])
            ->emptyStateHeading('Belum ada pengajuan simpanan')
            ->emptyStateDescription('Mulai dengan mengajukan simpanan pertama Anda.')
            ->emptyStateIcon('heroicon-o-banknotes')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->label('Ajukan Simpanan Baru')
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
            'index' => Pages\ListSimpanans::route('/'),
            'create' => Pages\CreateSimpanan::route('/create'),
            'view' => Pages\ViewSimpanan::route('/{record}'),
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
