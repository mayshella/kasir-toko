<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Pelanggan;
use App\Models\DetilPenjualan;

class Penjualan extends Model
{
    use HasFactory;

    protected $table = 'penjualans';
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'pelanggan_id',
        'nomor_transaksi',
        'tanggal',
        'total',
        'tunai',
        'kembalian',
        'pajak',
        'subtotal',
        'status',
    ];

    protected $casts = [
        'tanggal'   => 'datetime',
        'total'     => 'integer',
        'tunai'     => 'integer',
        'kembalian' => 'integer',
        'pajak'     => 'integer',
        'subtotal'  => 'integer',
    ];

    /**
     * Relasi ke kasir (user yang melakukan transaksi)
     */
    public function kasir()
    {
        return $this->belongsTo(User::class, 'user_id')->withDefault([
            'nama' => '-',
        ]);
    }

    /**
     * Relasi ke pelanggan (boleh null)
     */
    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id')->withDefault([
            'nama' => '-',
        ]);
    }

    /**
     * Relasi ke detil penjualan (jamak)
     */
    public function detilPenjualans()
    {
        return $this->hasMany(DetilPenjualan::class, 'penjualan_id');
    }
}
