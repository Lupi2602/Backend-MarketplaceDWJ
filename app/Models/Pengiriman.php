<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengiriman extends Model
{
    protected $table = 'pengirimans';
    protected $fillable = [
        'pesanan_id',
        'metode_pengiriman',
        'ongkir',
        'status_pengiriman',
        'kurir',
        'nomor_resi',
        'catatan_admin',
    ];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class);
    }
}
