<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran</title>
    <style>
        @media print {
            @page { size: 80mm auto; margin: 0; }
            body {
                font-family: monospace, Arial, sans-serif;
                font-size: 12px;
                margin: 0;
                padding: 0;
            }
            .invoice { width: 80mm; margin: 0 auto; padding: 5px; }
            .center { text-align: center; }
            .right { text-align: right; }
            hr { border-top: 1px dashed #000; margin: 4px 0; }
            table { width: 100%; border-collapse: collapse; }
            td { padding: 2px 0; vertical-align: top; }
        }

        body { font-family: monospace, Arial, sans-serif; font-size: 12px; }
        .invoice { width: 300px; margin: auto; }
        .center { text-align: center; }
        .right { text-align: right; }
        hr { border-top: 1px dashed #000; margin: 4px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 2px 0; vertical-align: top; }
    </style>
</head>
<body onload="window.print()">
    <div class="invoice">
        <h3 class="center">{{ config('app.name') }}</h3>
        <p class="center">
            JL. Raya Padaherang km.1, Desa Padaherang<br>
            Kec. Padaherang - Kab. Pangandaran
        </p>
        <hr>
        <p>
            Kode Transaksi : {{ $penjualan->nomor_transaksi }}<br>
            Tanggal : {{ date('d/m/Y H:i:s', strtotime($penjualan->tanggal)) }}<br>
            Pelanggan : {{ $pelanggan->nama ?? '-' }}<br>
            Kasir : {{ $user->nama ?? '-' }}
        </p>
        <hr>

        {{-- Daftar item --}}
        <table>
            @foreach ($detilPenjualan as $row)
                @php
                    $hargaAsli   = $row->produk->harga_produk; // harga sebelum diskon
                    $hargaJual   = $row->harga_produk; // harga setelah diskon (disimpan di detil_penjualan)
                    $totalAsli   = $row->jumlah * $hargaAsli;
                @endphp
                <tr>
                    <td>
                        {{ $row->jumlah }} x {{ $row->produk->nama_produk ?? '-' }} 
                        {{ number_format($hargaAsli, 0, ',', '.') }}
                    </td>
                    <td class="right">
                        {{ number_format($totalAsli, 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach
        </table>

        <hr>

        @php
            // Subtotal harga asli
            $subtotal = $detilPenjualan->sum(function($item){
                return $item->jumlah * $item->produk->harga_produk;
            });

            // Total diskon sesuai persen produk
            $totalDiskon = $detilPenjualan->sum(function($item){
                return round(($item->jumlah * $item->produk->harga_produk) * ($item->produk->diskon / 100));
            });

            // Pajak dihitung dari setelah diskon
            $pajak = round(($subtotal - $totalDiskon) * 0.10);

            // Total akhir
            $totalSetelahDiskon = ($subtotal - $totalDiskon) + $pajak;

            // Kembalian
            $kembalian = $penjualan->tunai - $totalSetelahDiskon;
        @endphp

        {{-- Ringkasan --}}
        <table>
            <tr>
                <td>Sub Total</td>
                <td class="right">{{ number_format($subtotal, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Diskon</td>
                <td class="right">-{{ number_format($totalDiskon, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Pajak PPN (0%)</td>
                <td class="right">{{ number_format($pajak, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td><strong>Total</strong></td>
                <td class="right"><strong>{{ number_format($totalSetelahDiskon, 0, ',', '.') }}</strong></td>
            </tr>
            <tr>
                <td>Tunai</td>
                <td class="right">{{ number_format($penjualan->tunai, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Kembalian</td>
                <td class="right">{{ number_format($kembalian, 0, ',', '.') }}</td>
            </tr>
        </table>

        <hr>
        <p class="center"><strong>Terima Kasih</strong></p>
    </div>
</body>
</html>