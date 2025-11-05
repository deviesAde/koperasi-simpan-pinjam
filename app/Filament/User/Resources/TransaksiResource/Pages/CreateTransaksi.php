<?php

namespace App\Filament\User\Resources\TransaksiResource\Pages;

use App\Filament\User\Resources\TransaksiResource;
use App\Models\Transaksi;
use App\Models\Pinjaman;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTransaksi extends CreateRecord
{
    protected static string $resource = TransaksiResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // Set data secara otomatis
        $data['user_id'] = auth('web')->user()->id;
        $data['status'] = 'pending';

        // Jika angsuran, update sisa pinjaman
        if ($data['jenis_transaksi'] === 'angsuran' && isset($data['pinjaman_id'])) {
            $pinjaman = Pinjaman::find($data['pinjaman_id']);
            if ($pinjaman && $pinjaman->sisa_pinjaman > 0) {
                // Cek apakah jumlah bayar mencukupi
                if ($data['jumlah'] >= $pinjaman->angsuran_per_bulan) {
                    $data['keterangan'] = $data['keterangan'] ?? 'Pembayaran angsuran pinjaman';
                }
            }
        }

        return static::getModel()::create($data);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        $jenis = $this->form->getState()['jenis_transaksi'];
        return 'Transaksi ' . ($jenis === 'simpanan' ? 'simpanan' : 'angsuran') . ' berhasil diajukan!';
    }

    protected function getCreatedNotificationDescription(): ?string
    {
        return 'Transaksi Anda sedang menunggu konfirmasi admin.';
    }

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction()
                ->label('Ajukan Transaksi')
                ->icon('heroicon-m-paper-airplane'),

            $this->getCancelFormAction()
                ->label('Batal')
                ->color('gray'),
        ];
    }

    protected function beforeCreate(): void
    {
        $data = $this->form->getState();

        // Validasi untuk angsuran
        if ($data['jenis_transaksi'] === 'angsuran' && isset($data['pinjaman_id'])) {
            $pinjaman = Pinjaman::find($data['pinjaman_id']);

            if (!$pinjaman) {
                $this->halt();
                $this->notify('danger', 'Pinjaman tidak ditemukan.');
                return;
            }

            if ($pinjaman->sisa_pinjaman <= 0) {
                $this->halt();
                $this->notify('danger', 'Pinjaman sudah lunas.');
                return;
            }

            if ($data['jumlah'] < $pinjaman->angsuran_per_bulan) {
                $this->halt();
                $this->notify('warning', 'Jumlah angsuran minimal Rp ' . number_format($pinjaman->angsuran_per_bulan, 0, ',', '.'));
                return;
            }
        }
    }
}
