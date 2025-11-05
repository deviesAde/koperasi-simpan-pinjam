<?php

namespace App\Filament\User\Resources\SimpananResource\Pages;

use App\Filament\User\Resources\SimpananResource;
use App\Models\Simpanan;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateSimpanan extends CreateRecord
{
    protected static string $resource = SimpananResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // Set user_id dan status secara otomatis
        $data['user_id'] = optional(auth('web')->user())->getAuthIdentifier();
        $data['status'] = 'pending';

        return static::getModel()::create($data);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Pengajuan simpanan berhasil dikirim!';
    }

    protected function getCreatedNotificationDescription(): ?string
    {
        return 'Pengajuan simpanan Anda sedang menunggu persetujuan admin.';
    }

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction()
                ->label('Ajukan Simpanan')
                ->icon('heroicon-m-paper-airplane'),

            $this->getCancelFormAction()
                ->label('Batal')
                ->color('gray'),
        ];
    }
}
