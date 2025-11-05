<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pinjamans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->decimal('jumlah_pinjaman', 15, 2);
            $table->decimal('sisa_pinjaman', 15, 2);
            $table->integer('tenor'); // dalam bulan
            $table->decimal('bunga', 5, 2); // persentase bunga
            $table->decimal('angsuran_per_bulan', 15, 2);
            $table->text('tujuan_pinjaman');
            $table->enum('status', ['pending', 'approved', 'rejected', 'active', 'lunas'])->default('pending');
            $table->date('tanggal_pengajuan');
            $table->date('tanggal_disetujui')->nullable();
            $table->date('tanggal_lunas')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pinjamans');
    }
};
