<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota Sewa #{{ $transaksi->id }} - JasKita</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #f3f4f6;
            color: #111;
            font-family: Arial, sans-serif;
            font-size: 12px;
        }
        .receipt {
            width: 76mm;
            margin: 24px auto;
            padding: 5mm;
            background: #fff;
        }
        .center { text-align: center; }
        .brand { margin: 0; font-size: 20px; letter-spacing: 1px; }
        .muted { color: #555; }
        .rule { border: 0; border-top: 1px dashed #333; margin: 10px 0; }
        .row { display: flex; justify-content: space-between; gap: 8px; margin: 4px 0; }
        .row span:last-child { text-align: right; }
        .items { width: 100%; border-collapse: collapse; }
        .items th { padding: 4px 0; border-bottom: 1px dashed #333; text-align: left; }
        .items td { padding: 5px 0; vertical-align: top; }
        .items th:last-child, .items td:last-child { text-align: right; }
        .item-name { font-weight: bold; }
        .total { font-size: 15px; font-weight: bold; }
        .actions { display: flex; justify-content: center; gap: 8px; margin: 16px auto; }
        .actions a, .actions button {
            border: 0;
            border-radius: 6px;
            padding: 10px 14px;
            background: #16283f;
            color: white;
            font-size: 14px;
            text-decoration: none;
            cursor: pointer;
        }
        @media print {
            @page { size: 80mm auto; margin: 0; }
            body { width: 80mm; margin: 0; background: #fff; }
            .receipt { width: 76mm; margin: 0; padding: 3mm 2mm; }
            .actions { display: none !important; }
        }
    </style>
</head>
<body>
    <main class="receipt">
        <header class="center">
            <h1 class="brand">JASKITA</h1>
            <p class="muted">NOTA PENYEWAAN</p>
        </header>

        <hr class="rule">
        <div class="row"><span>No. transaksi</span><strong>#{{ $transaksi->id }}</strong></div>
        <div class="row"><span>Tanggal nota</span><span>{{ $transaksi->created_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i') }}</span></div>

        <hr class="rule">
        <div class="row"><span>Penyewa</span><strong>{{ $transaksi->namaPenyewa() }}</strong></div>
        @if($transaksi->no_hp_manual || $transaksi->penyewa?->no_hp)
            <div class="row"><span>No. HP</span><span>{{ $transaksi->no_hp_manual ?: $transaksi->penyewa?->no_hp }}</span></div>
        @endif
        <div class="row"><span>Jaminan</span><span>{{ $transaksi->jenis_jaminan ?: '-' }}</span></div>
        <div class="row"><span>Tanggal sewa</span><span>{{ $transaksi->tanggal_sewa?->format('d/m/Y') ?: '-' }}</span></div>
        <div class="row"><span>Batas kembali</span><span>{{ $transaksi->tanggal_kembali_rencana?->format('d/m/Y') ?: '-' }}</span></div>

        <hr class="rule">
        <table class="items">
            <thead>
                <tr><th>Barang</th><th>Harga</th></tr>
            </thead>
            <tbody>
                @forelse($transaksi->barang as $item)
                    <tr>
                        <td>
                            <span class="item-name">{{ $item->barang?->nama_barang ?? 'Barang dihapus' }}</span><br>
                            <span class="muted">{{ $item->barang?->kode_barang ?? '-' }} · {{ $item->barang?->ukuran ?: 'Tanpa ukuran' }}</span>
                        </td>
                        <td>Rp{{ number_format($item->harga_item ?? 0, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="muted">Detail barang tidak tersedia.</td></tr>
                @endforelse
            </tbody>
        </table>

        <hr class="rule">
        <div class="row total"><span>Total sewa</span><span>Rp{{ number_format($transaksi->harga_sewa ?? 0, 0, ',', '.') }}</span></div>
        @if($transaksi->status === 'selesai')
            <div class="row"><span>Status</span><span>Selesai{{ $transaksi->tanggal_kembali_aktual ? ' · '.$transaksi->tanggal_kembali_aktual->format('d/m/Y') : '' }}</span></div>
        @else
            <div class="row"><span>Status</span><span>Berjalan</span></div>
        @endif
        @if($transaksi->keterangan)
            <hr class="rule">
            <p><strong>Catatan:</strong> {{ $transaksi->keterangan }}</p>
        @endif

        <hr class="rule">
        <p class="center">Terima kasih telah menyewa di JasKita.</p>
        <p class="center muted">Mohon simpan nota ini sebagai bukti penyewaan.</p>
    </main>

    <nav class="actions" aria-label="Aksi nota">
        <button type="button" onclick="window.print()">Cetak nota</button>
        <a href="{{ route('transaksi.index') }}">Kembali</a>
    </nav>
</body>
</html>
