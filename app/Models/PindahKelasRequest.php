<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PindahKelasRequest extends Model
{
    protected $table = 'pindah_kelas_requests';

    protected $fillable = [
        'mahasiswa_id',
        'kelas_asal_id',
        'kelas_tujuan_id',
        'alasan',
        'status',
        'catatan_admin',
        'processed_by',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'processed_at' => 'datetime',
        ];
    }

    public function mahasiswa()
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function kelasAsal()
    {
        return $this->belongsTo(Kelas::class, 'kelas_asal_id');
    }

    public function kelasTujuan()
    {
        return $this->belongsTo(Kelas::class, 'kelas_tujuan_id');
    }

    public function processor()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
