<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kuis extends Model
{
    public const DEFAULT_KKM = 75;

    protected $table = 'kuis';

    protected $fillable = ['kelas_id', 'pertemuan_id', 'judul', 'deskripsi', 'durasi_menit', 'kkm', 'deadline', 'is_active', 'acak_soal'];

    protected function casts(): array
    {
        return [
            'kkm' => 'integer',
            'deadline' => 'datetime',
            'is_active' => 'boolean',
            'acak_soal' => 'boolean',
        ];
    }

    public function effectiveKkm(): int
    {
        return (int) ($this->kkm ?? self::DEFAULT_KKM);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function pertemuan()
    {
        return $this->belongsTo(Pertemuan::class);
    }

    public function soal()
    {
        return $this->hasMany(KuisSoal::class)->orderBy('nomor');
    }

    public function hasil()
    {
        return $this->hasMany(KuisHasil::class);
    }

    public function isExpired(): bool
    {
        return $this->deadline && $this->deadline->isPast();
    }
}
