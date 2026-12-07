<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pindah_kelas_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('kelas_asal_id')->constrained('kelas')->onDelete('cascade');
            $table->foreignId('kelas_tujuan_id')->constrained('kelas')->onDelete('cascade');
            $table->text('alasan');
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->text('catatan_admin')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pindah_kelas_requests');
    }
};
