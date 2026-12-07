<?php
require_once __DIR__ . '/proses.php';

$daftarNota = bacaData();

// Hitung ringkasan keuangan
$totalOmzetLunas = 0;
$totalPiutang    = 0;
foreach ($daftarNota as $nota) {
    if ($nota['status'] === 'Lunas') {
        $totalOmzetLunas += (int)$nota['total'];
    } else {
        $totalPiutang += (int)$nota['total'];
    }
}

// Fitur pencarian sederhana berdasarkan nama pelanggan atau nomor nota
$cari = trim($_GET['cari'] ?? '');
if ($cari !== '') {
    $daftarNota = array_filter($daftarNota, function ($nota) use ($cari) {
        return stripos($nota['pelanggan'], $cari) !== false ||
               stripos($nota['id'], $cari) !== false;
    });
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NotaKilat - Pembuat Nota & Rekap UMKM</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <header class="header">
        <div>
            <h1>NotaKilat UMKM</h1>
            <p class="subtitle">Buat nota digital, cetak PDF, dan kirim tagihan ke WhatsApp dalam hitungan detik.</p>
        </div>
    </header>

    <?php if (isset($_GET['pesan'])): ?>
        <div class="alert">
            <?php
            if ($_GET['pesan'] === 'kosong') echo 'Gagal: Minimal masukkan 1 barang atau jasa.';
            elseif ($_GET['pesan'] === 'diubah') echo 'Status pembayaran berhasil diperbarui.';
            elseif ($_GET['pesan'] === 'dihapus') echo 'Nota berhasil dihapus.';
            ?>
        </div>
    <?php endif; ?>

    <!-- Ringkasan Omzet -->
    <section class="stats-grid">
        <div class="stat-card stat-green">
            <span class="stat-label">Pemasukan (Lunas)</span>
            <strong class="stat-value"><?= rupiah($totalOmzetLunas) ?></strong>
        </div>
        <div class="stat-card stat-orange">
            <span class="stat-label">Menunggu Pembayaran</span>
            <strong class="stat-value"><?= rupiah($totalPiutang) ?></strong>
        </div>
        <div class="stat-card stat-blue">
            <span class="stat-label">Total Transaksi</span>
            <strong class="stat-value"><?= count(bacaData()) ?> Nota</strong>
        </div>
    </section>

    <div class="main-grid">
        <!-- Form Buat Nota Baru -->
        <section class="card">
            <h2>+ Buat Nota Baru</h2>
            <form method="POST" action="proses.php">
                <input type="hidden" name="aksi" value="tambah">

                <div class="form-group">
                    <label>Nama Pelanggan / Pembeli</label>
                    <input type="text" name="pelanggan" placeholder="Contoh: Budi Santoso" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>No. WhatsApp (Opsional)</label>
                        <input type="text" name="no_wa" placeholder="081234567890">
                    </div>
                    <div class="form-group">
                        <label>Status Pembayaran</label>
                        <select name="status">
                            <option value="Lunas">Lunas</option>
                            <option value="Belum Lunas">Belum Lunas</option>
                        </select>
                    </div>
                </div>

                <label class="label-section">Daftar Barang / Jasa</label>
                <div id="daftar-item">
                    <div class="item-row">
                        <input type="text" name="nama_item[]" placeholder="Nama barang / jasa" required>
                        <input type="number" name="qty[]" value="1" min="1" class="input-qty" placeholder="Qty" required>
                        <input type="number" name="harga[]" min="0" class="input-harga" placeholder="Harga (Rp)" required>
                    </div>
                </div>

                <button type="button" class="btn btn-secondary btn-sm" onclick="tambahBaris()">+ Tambah Baris</button>

                <div class="form-group" style="margin-top: 15px;">
                    <label>Catatan Tambahan (Opsional)</label>
                    <input type="text" name="catatan" placeholder="Contoh: Transfer ke BCA 12345678 a.n. Toko Maju">
                </div>

                <button type="submit" class="btn btn-primary btn-full">Simpan &amp; Buat Nota</button>
            </form>
        </section>

        <!-- Riwayat Nota -->
        <section class="card">
            <div class="card-header-flex">
                <h2>Riwayat Nota</h2>
                <form method="GET" action="index.php" class="search-form">
                    <input type="text" name="cari" value="<?= aman($cari) ?>" placeholder="Cari nama / no. nota...">
                    <button type="submit" class="btn btn-secondary btn-sm">Cari</button>
                </form>
            </div>

            <?php if (empty($daftarNota)): ?>
                <p class="empty-state">Belum ada nota yang tersimpan. Silakan buat nota pertama Anda di sebelah kiri.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>No. Nota &amp; Tanggal</th>
                                <th>Pelanggan</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daftarNota as $nota): ?>
                                <tr>
                                    <td>
                                        <strong><?= aman($nota['id']) ?></strong><br>
                                        <small class="text-muted"><?= aman($nota['tanggal']) ?></small>
                                    </td>
                                    <td><?= aman($nota['pelanggan']) ?></td>
                                    <td><strong><?= rupiah($nota['total']) ?></strong></td>
                                    <td>
                                        <span class="badge <?= $nota['status'] === 'Lunas' ? 'badge-success' : 'badge-warning' ?>">
                                            <?= aman($nota['status']) ?>
                                        </span>
                                    </td>
                                    <td class="aksi-group">
                                        <a href="cetak.php?id=<?= urlencode($nota['id']) ?>" class="btn btn-primary btn-xs">Lihat / WA</a>

                                        <form method="POST" action="proses.php" style="display:inline;">
                                            <input type="hidden" name="aksi" value="ubah_status">
                                            <input type="hidden" name="id" value="<?= aman($nota['id']) ?>">
                                            <button type="submit" class="btn btn-secondary btn-xs" title="Ubah status pembayaran">
                                                <?= $nota['status'] === 'Lunas' ? 'Batal Lunas' : 'Tandai Lunas' ?>
                                            </button>
                                        </form>

                                        <form method="POST" action="proses.php" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus nota ini?');">
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id" value="<?= aman($nota['id']) ?>">
                                            <button type="submit" class="btn btn-danger btn-xs">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<script>
// JavaScript sederhana untuk menambah baris barang baru secara dinamis
function tambahBaris() {
    const wadah = document.getElementById('daftar-item');
    const baris = document.createElement('div');
    baris.className = 'item-row';
    baris.innerHTML = `
        <input type="text" name="nama_item[]" placeholder="Nama barang / jasa" required>
        <input type="number" name="qty[]" value="1" min="1" class="input-qty" placeholder="Qty" required>
        <input type="number" name="harga[]" min="0" class="input-harga" placeholder="Harga (Rp)" required>
        <button type="button" class="btn btn-danger btn-xs" onclick="this.parentElement.remove()">x</button>
    `;
    wadah.appendChild(baris);
}
</script>

</body>
</html>