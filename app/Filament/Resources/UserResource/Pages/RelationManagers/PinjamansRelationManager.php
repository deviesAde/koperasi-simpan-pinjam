<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PinjamansRelationManager extends RelationManager
{
    protected static string $relationship = 'pinjamans';

    protected static ?string $title = 'Data Pinjaman';

    protected static ?string $label = 'Pinjaman';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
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
                Forms\Components\TextInput::make('sisa_pinjaman')
                    ->numeric()
                    ->required()
                    ->prefix('Rp')
                    ->default(0),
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
                Forms\Components\DatePicker::make('tanggal_disetujui'),
                Forms\Components\DatePicker::make('tanggal_lunas'),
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

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('jumlah_pinjaman')
            ->columns([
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
                Tables\Columns\TextColumn::make('tujuan_pinjaman')
                    ->limit(50),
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
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Ajukan Pinjaman'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\Action::make('approve')
                    ->action(function ($record) {
                        $record->update([
                            'status' => 'approved',
                            'tanggal_disetujui' => now(),
                        ]);
                    })
                    ->requiresConfirmation()
                    ->color('success')
                    ->icon('heroicon-o-check')
                    ->visible(fn ($record) => $record->status === 'pending'),
                Tables\Actions\Action::make('activate')
                    ->action(fn ($record) => $record->update(['status' => 'active']))
                    ->requiresConfirmation()
                    ->color('success')
                    ->icon('heroicon-o-play')
                    ->visible(fn ($record) => $record->status === 'approved'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
