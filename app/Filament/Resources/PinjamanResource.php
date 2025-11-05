<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PinjamanResource\Pages;
use App\Filament\Resources\PinjamanResource\RelationManagers;
use App\Models\Pinjaman;
use App\Models\User;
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

    protected static ?string $navigationGroup = 'Transaksi';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->label('Anggota')
                    ->options(User::where('status', 'active')->pluck('name', 'id'))
                    ->searchable()
                    ->required(),
                Forms\Components\TextInput::make('jumlah_pinjaman')
                    ->numeric()
                    ->required()
                    ->prefix('Rp')
                    ->reactive()
                    ->afterStateUpdated(function ($state, callable $set) {
                        self::calculateAngsuran($state, $set);
                    }),
                Forms\Components\TextInput::make('tenor')
                    ->numeric()
                    ->required()
                    ->suffix('bulan')
                    ->reactive()
                    ->afterStateUpdated(function ($state, callable $set, $get) {
                        $jumlah = $get('jumlah_pinjaman');
                        self::calculateAngsuran($jumlah, $set, $state);
                    }),
                Forms\Components\TextInput::make('bunga')
                    ->numeric()
                    ->required()
                    ->suffix('%')
                    ->default(1.5)
                    ->reactive()
                    ->afterStateUpdated(function ($state, callable $set, $get) {
                        $jumlah = $get('jumlah_pinjaman');
                        $tenor = $get('tenor');
                        self::calculateAngsuran($jumlah, $set, $tenor, $state);
                    }),
                Forms\Components\TextInput::make('angsuran_per_bulan')
                    ->numeric()
                    ->required()
                    ->prefix('Rp')
                    ->disabled(),
                Forms\Components\Textarea::make('tujuan_pinjaman')
                    ->required()
                    ->maxLength(65535)
                    ->columnSpanFull(),
                Forms\Components\Select::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                        'active' => 'Active',
                        'lunas' => 'Lunas',
                    ])
                    ->required()
                    ->default('pending'),
                Forms\Components\DatePicker::make('tanggal_pengajuan')
                    ->required()
                    ->default(now()),
                Forms\Components\DatePicker::make('tanggal_disetujui')
                    ->default(now()),
            ]);
    }

    protected static function calculateAngsuran($jumlah, callable $set, $tenor = 1, $bunga = 1.5)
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
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('jumlah_pinjaman')
                    ->money('IDR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('sisa_pinjaman')
                    ->money('IDR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('tenor')
                    ->suffix(' bulan')
                    ->sortable(),
                Tables\Columns\TextColumn::make('bunga')
                    ->suffix('%')
                    ->sortable(),
                Tables\Columns\TextColumn::make('angsuran_per_bulan')
                    ->money('IDR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'info',
                        'rejected' => 'danger',
                        'active' => 'success',
                        'lunas' => 'primary',
                    }),
                Tables\Columns\TextColumn::make('tanggal_pengajuan')
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                        'active' => 'Active',
                        'lunas' => 'Lunas',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('approve')
                    ->action(function (Pinjaman $record) {
                        $record->update([
                            'status' => 'approved',
                            'tanggal_disetujui' => now(),
                        ]);
                    })
                    ->requiresConfirmation()
                    ->color('success')
                    ->icon('heroicon-o-check')
                    ->visible(fn (Pinjaman $record) => $record->status === 'pending'),
                Tables\Actions\Action::make('activate')
                    ->action(fn (Pinjaman $record) => $record->update(['status' => 'active']))
                    ->requiresConfirmation()
                    ->color('success')
                    ->icon('heroicon-o-play')
                    ->visible(fn (Pinjaman $record) => $record->status === 'approved'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\TransaksisRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPinjaman::route('/'),
            'create' => Pages\CreatePinjaman::route('/create'),
            'edit' => Pages\EditPinjaman::route('/{record}/edit'),
        ];
    }
}
