<?php
require_once __DIR__ . '/proses.php';

// Ubah identitas toko di bawah ini sesuai kebutuhan Anda atau klien
$namaToko   = 'TOKO MAJU JAYA';
$alamatToko = 'Jl. Merdeka No. 10, Indonesia | WA: 0812-0000-0000';

$id = $_GET['id'] ?? '';
$semuaData = bacaData();
$notaDitemukan = null;

foreach ($semuaData as $item) {
    if ($item['id'] === $id) {
        $notaDitemukan = $item;
        break;
    }
}

if (!$notaDitemukan) {
    die('Nota tidak ditemukan. <a href="index.php">Kembali ke beranda</a>');
}

// Susun teks otomatis untuk dikirim lewat WhatsApp
$pesanWA  = "*NOTA PEMBAYARAN - {$namaToko}*\n";
$pesanWA .= "No. Nota: {$notaDitemukan['id']}\n";
$pesanWA .= "Tanggal: {$notaDitemukan['tanggal']}\n";
$pesanWA .= "Pelanggan: {$notaDitemukan['pelanggan']}\n";
$pesanWA .= "------------------------\n";
foreach ($notaDitemukan['items'] as $brg) {
    $pesanWA .= "- {$brg['nama']} ({$brg['qty']}x) = " . rupiah($brg['subtotal']) . "\n";
}
$pesanWA .= "------------------------\n";
$pesanWA .= "*TOTAL: " . rupiah($notaDitemukan['total']) . "*\n";
$pesanWA .= "Status: *{$notaDitemukan['status']}*\n";
if ($notaDitemukan['catatan'] !== '') {
    $pesanWA .= "Catatan: {$notaDitemukan['catatan']}\n";
}
$pesanWA .= "\nTerima kasih atas kepercayaan Anda!";

$nomorTujuan = $notaDitemukan['no_wa'] !== '' ? $notaDitemukan['no_wa'] : '';
$linkWA = 'https://wa.me/' . $nomorTujuan . '?text=' . urlencode($pesanWA);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota <?= aman($notaDitemukan['id']) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-print-area">

<!-- Tombol Aksi (Otomatis hilang saat dicetak ke PDF) -->
<div class="no-print action-bar">
    <a href="index.php" class="btn btn-secondary">&larr; Kembali</a>
    <div>
        <button onclick="window.print()" class="btn btn-primary">Cetak / Simpan PDF</button>
        <a href="<?= aman($linkWA) ?>" target="_blank" class="btn btn-wa">Kirim ke WhatsApp</a>
    </div>
</div>

<!-- Kertas Nota -->
<div class="invoice-box">
    <div class="invoice-header">
        <div>
            <h2><?= aman($namaToko) ?></h2>
            <p class="text-muted"><?= aman($alamatToko) ?></p>
        </div>
        <div class="invoice-meta">
            <h3>INVOICE</h3>
            <p><strong>No:</strong> <?= aman($notaDitemukan['id']) ?></p>
            <p><strong>Tgl:</strong> <?= aman($notaDitemukan['tanggal']) ?></p>
        </div>
    </div>

    <hr class="divider">

    <div class="invoice-customer">
        <div>
            <small class="text-muted">Ditagihkan Kepada:</small>
            <h4><?= aman($notaDitemukan['pelanggan']) ?></h4>
            <?php if ($notaDitemukan['no_wa'] !== ''): ?>
                <p>WA: <?= aman($notaDitemukan['no_wa']) ?></p>
            <?php endif; ?>
        </div>
        <div>
            <span class="badge <?= $notaDitemukan['status'] === 'Lunas' ? 'badge-success' : 'badge-warning' ?>">
                <?= aman(strtoupper($notaDitemukan['status'])) ?>
            </span>
        </div>
    </div>

    <table class="invoice-table">
        <thead>
            <tr>
                <th>Deskripsi Barang / Jasa</th>
                <th class="text-center">Qty</th>
                <th class="text-right">Harga Satuan</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($notaDitemukan['items'] as $brg): ?>
                <tr>
                    <td><?= aman($brg['nama']) ?></td>
                    <td class="text-center"><?= (int)$brg['qty'] ?></td>
                    <td class="text-right"><?= rupiah($brg['harga']) ?></td>
                    <td class="text-right"><?= rupiah($brg['subtotal']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="text-right"><strong>TOTAL TAGIHAN</strong></td>
                <td class="text-right"><strong><?= rupiah($notaDitemukan['total']) ?></strong></td>
            </tr>
        </tfoot>
    </table>

    <?php if ($notaDitemukan['catatan'] !== ''): ?>
        <div class="invoice-note">
            <strong>Catatan:</strong> <?= aman($notaDitemukan['catatan']) ?>
        </div>
    <?php endif; ?>

    <p class="invoice-footer">Terima kasih telah bertransaksi dengan kami.</p>
</div>

</body>
</html>