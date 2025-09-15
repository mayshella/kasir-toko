<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DetilPenjualan;
use App\Models\Pelanggan;
use App\Models\Penjualan;
use App\Models\Produk;
use Cart;

class TransaksiController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;

        $penjualans = Penjualan::with(['kasir', 'pelanggan'])
            ->orderBy('id', 'desc')
            ->when($search, function ($q, $search) {
                return $q->where('nomor_transaksi', 'like', "%{$search}%");
            })
            ->paginate();

        if ($search) $penjualans->appends(['search' => $search]);

        return view('transaksi.index', [
            'penjualans' => $penjualans
        ]);
    }

    public function create(Request $request)
    {
        return view('transaksi.create', [
            'nama_kasir' => $request->user()->nama,
            'tanggal'    => date('d F Y')
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'cash' => ['required', 'numeric', 'gte:total_bayar']
        ]);

        $user = $request->user();
        $lastPenjualan = Penjualan::orderBy('id', 'desc')->first();

        $cart = Cart::name($user->id);
        $cartDetails = $cart->getDetails();

        $total     = $cartDetails->get('total');
        $kembalian = $request->cash - $total;

        $no = $lastPenjualan ? $lastPenjualan->id + 1 : 1;
        $no = sprintf("%04d", $no);

        $penjualan = Penjualan::create([
            'user_id'         => $user->id,
            'pelanggan_id'    => $cart->getExtraInfo('pelanggan.id') ?? null,
            'nomor_transaksi' => date('Ymd') . $no,
            'tanggal'         => now(),
            'total'           => $total,
            'tunai'           => $request->cash,
            'kembalian'       => $kembalian,
            'pajak'           => $cartDetails->get('tax_amount'),
            'subtotal'        => $cartDetails->get('subtotal'),
            'status'          => 'selesai'
        ]);

        $allItems = $cartDetails->get('items');

        foreach ($allItems as $item) {
            $produk = Produk::find($item->id);
            if ($produk) {
                if ($produk->stok < $item->quantity) {
                    return back()->withErrors([
                        'stok' => "Stok {$produk->nama_produk} tidak mencukupi! (Tersedia: {$produk->stok}, Diminta: {$item->quantity})"
                    ]);
                }

                $hargaAsli = $produk->harga_produk;
                $hargaJual = $item->price;
                $diskon    = $hargaAsli - $hargaJual;

                DetilPenjualan::create([
                    'penjualan_id' => $penjualan->id,
                    'produk_id'    => $item->id,
                    'jumlah'       => $item->quantity,
                    'harga_produk' => $hargaAsli,
                    'diskon'       => $diskon,
                    'subtotal'     => $hargaJual * $item->quantity,
                ]);

                $produk->decrement('stok', $item->quantity);
            }
        }

        $cart->destroy();

        return redirect()->route('transaksi.show', ['transaksi' => $penjualan->id]);
    }

    public function show(Request $request, Penjualan $transaksi)
    {
        $transaksi->load(['kasir', 'pelanggan']);

        $detilPenjualan = DetilPenjualan::join('produks', 'produks.id', 'detil_penjualans.produk_id')
            ->select('detil_penjualans.*', 'nama_produk')
            ->where('penjualan_id', $transaksi->id)
            ->get();

        return view('transaksi.invoice', [
            'penjualan'       => $transaksi,
            'pelanggan'       => $transaksi->pelanggan,
            'user'            => $transaksi->kasir,
            'detilPenjualan'  => $detilPenjualan
        ]);
    }

    public function destroy(Request $request, Penjualan $transaksi)
    {
        if ($transaksi->status === 'batal') {
            return back()->with('error', 'Transaksi ini sudah dibatalkan');
        }

        // ✅ perbaikan: pakai relasi detilPenjualans, bukan detail
        foreach ($transaksi->detilPenjualans as $detil) {
            $produk = Produk::find($detil->produk_id);
            if ($produk) {
                $produk->increment('stok', $detil->jumlah);
            }
        }

        $transaksi->status = 'batal';
        $transaksi->save();

        return back()->with('success', 'Transaksi berhasil dibatalkan dan stok dikembalikan');
    }

    public function produk(Request $request)
    {
        $search = $request->search;

        $produks = Produk::select('id', 'kode_produk', 'nama_produk')
            ->when($search, function ($q, $search) {
                return $q->where('nama_produk', 'like', "%{$search}%");
            })
            ->orderBy('nama_produk')
            ->take(15)
            ->get();

        return response()->json($produks);
    }

    public function addPelanggan(Request $request)
    {
        $request->validate([
            'id' => ['required', 'exists:pelanggans,id']
        ]);

        $pelanggan = Pelanggan::find($request->id);
        $cart = Cart::name($request->user()->id);

        $cart->setExtraInfo([
            'pelanggan' => [
                'id'   => $pelanggan->id,
                'nama' => $pelanggan->nama,
            ]
        ]);

        return response()->json(['message' => 'Berhasil.']);
    }

    public function pelanggan(Request $request)
    {
        $search = $request->search;

        $pelanggans = Pelanggan::select('id', 'nama')
            ->when($search, function ($query, $search) {
                return $query->where('nama', 'like', "%{$search}%");
            })
            ->orderBy('nama')
            ->take(15)
            ->get();

        return response()->json($pelanggans);
    }

    public function cetak(Penjualan $transaksi)
    {
        $transaksi->load(['kasir', 'pelanggan']);

        $detilPenjualan = DetilPenjualan::join('produks', 'produks.id', 'detil_penjualans.produk_id')
            ->select('detil_penjualans.*', 'nama_produk')
            ->where('penjualan_id', $transaksi->id)
            ->get();

        return view('transaksi.cetak', [
            'penjualan'      => $transaksi,
            'pelanggan'      => $transaksi->pelanggan,
            'user'           => $transaksi->kasir,
            'detilPenjualan' => $detilPenjualan
        ]);
    }
}
