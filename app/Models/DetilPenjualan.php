<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetilPenjualan extends Model
{
    use HasFactory;

    protected $table = 'detil_penjualans';
    public $timestamps = false;

    protected $fillable = [
        'penjualan_id',
        'produk_id',
        'jumlah',
        'harga_produk', // harga asli sebelum diskon
        'diskon',       // potongan harga per item
        'subtotal',     // total setelah diskon
    ];

    protected $casts = [
        'jumlah'       => 'integer',
        'harga_produk' => 'integer',
        'diskon'       => 'float',
        'subtotal'     => 'integer',
    ];

    public function penjualan()
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id')->withDefault();
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id')->withDefault([
            'nama' => '-',
        ]);
    }

    // Aksesori tambahan jika ingin hitung subtotal manual
    public function getHitungSubtotalAttribute()
    {
        return ($this->harga_produk - $this->diskon) * $this->jumlah;
    }
}