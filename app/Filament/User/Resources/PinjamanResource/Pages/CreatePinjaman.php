<?php

namespace App\Filament\User\Resources\PinjamanResource\Pages;

use App\Filament\User\Resources\PinjamanResource;
use App\Models\Pinjaman;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePinjaman extends CreateRecord
{
    protected static string $resource = PinjamanResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // Set data secara otomatis
        $data['user_id'] = optional(auth('web')->user())->getAuthIdentifier();
        $data['status'] = 'pending';
        $data['tanggal_pengajuan'] = now();
        $data['sisa_pinjaman'] = $data['jumlah_pinjaman'];

        return static::getModel()::create($data);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Pengajuan pinjaman berhasil dikirim!';
    }

    protected function getCreatedNotificationDescription(): ?string
    {
        return 'Pengajuan pinjaman Anda sedang menunggu persetujuan admin.';
    }

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction()
                ->label('Ajukan Pinjaman')
                ->icon('heroicon-m-paper-airplane'),

            $this->getCancelFormAction()
                ->label('Batal')
                ->color('gray'),
        ];
    }

    protected function beforeCreate(): void
    {
        // Validasi tambahan sebelum create
        $data = $this->form->getState();

        // Cek apakah user sudah memiliki pinjaman aktif
        $pinjamanAktif = Pinjaman::where('user_id', auth()->id())
            ->whereIn('status', ['pending', 'approved', 'active'])
            ->exists();

        if ($pinjamanAktif) {
            $this->halt();
            $this->notify('danger', 'Anda sudah memiliki pinjaman yang aktif atau sedang diproses.');
        }
    }
}
