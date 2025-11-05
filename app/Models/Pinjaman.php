<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pinjaman extends Model
{
    use HasFactory;

    // Pastikan nama tabel sesuai dengan migration
    protected $table = 'pinjamans'; // <- INI HARUS 'pinjamans'

    protected $fillable = [
        'user_id',
        'jumlah_pinjaman',
        'sisa_pinjaman',
        'tenor',
        'bunga',
        'angsuran_per_bulan',
        'tujuan_pinjaman',
        'status',
        'tanggal_pengajuan',
        'tanggal_disetujui',
        'tanggal_lunas',
    ];

    protected $casts = [
        'tanggal_pengajuan' => 'date',
        'tanggal_disetujui' => 'date',
        'tanggal_lunas' => 'date',
        'jumlah_pinjaman' => 'decimal:2',
        'sisa_pinjaman' => 'decimal:2',
        'angsuran_per_bulan' => 'decimal:2',
        'bunga' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transaksis()
    {
        return $this->hasMany(Transaksi::class);
    }

    public function getTotalAngsuranDibayarAttribute()
    {
        return $this->transaksis()
            ->where('jenis_transaksi', 'angsuran')
            ->where('status', 'success')
            ->sum('jumlah');
    }
}
