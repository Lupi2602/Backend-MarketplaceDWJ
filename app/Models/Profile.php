<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $fillable = [
        'judul',
        'isi',
        'tanggal',
        'gambar',
        'tipe', // field baru
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    // otomatis tambahkan 'gambar_url' saat model dikonversi ke array/json
    protected $appends = ['gambar_url'];

    // accessor untuk gambar
    public function getGambarUrlAttribute()
    {
        return $this->gambar ? asset('storage/' . $this->gambar) : null;
    }
}
