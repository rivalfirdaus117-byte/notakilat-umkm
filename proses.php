<?php
// Mengatur zona waktu Indonesia Barat
date_default_timezone_set('Asia/Jakarta');

// Nama file penyimpanan data (otomatis dibuat jika belum ada)
define('DATA_FILE', __DIR__ . '/data_invoice.json');

// Fungsi untuk membaca seluruh data dari file JSON
function bacaData() {
    if (!file_exists(DATA_FILE)) {
        return [];
    }
    $isi = file_get_contents(DATA_FILE);
    $data = json_decode($isi, true);
    return is_array($data) ? $data : [];
}

// Fungsi untuk menyimpan data ke file JSON dengan aman
function simpanData($data) {
    $json = json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents(DATA_FILE, $json, LOCK_EX);
}

// Fungsi keamanan untuk mencegah celah XSS saat menampilkan teks ke HTML
function aman($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

// Fungsi format Rupiah
function rupiah($angka) {
    return 'Rp ' . number_format((int)$angka, 0, ',', '.');
}

// Menangani permintaan POST dari form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $semuaData = bacaData();

    // 1. AKSI TAMBAH NOTA BARU
    if ($aksi === 'tambah') {
        $pelanggan = trim($_POST['pelanggan'] ?? 'Pelanggan Umum');
        $no_wa     = preg_replace('/[^0-9]/', '', $_POST['no_wa'] ?? '');
        // Ubah awalan 0 menjadi 62 agar sesuai format link WhatsApp
        if (strpos($no_wa, '0') === 0) {
            $no_wa = '62' . substr($no_wa, 1);
        }

        $status  = ($_POST['status'] ?? '') === 'Lunas' ? 'Lunas' : 'Belum Lunas';
        $catatan = trim($_POST['catatan'] ?? '');

        $nama_items = $_POST['nama_item'] ?? [];
        $qtys       = $_POST['qty'] ?? [];
        $hargas     = $_POST['harga'] ?? [];

        $items = [];
        $total = 0;

        for ($i = 0; $i < count($nama_items); $i++) {
            $nama  = trim($nama_items[$i]);
            $qty   = max(1, (int)($qtys[$i] ?? 1));
            $harga = max(0, (int)($hargas[$i] ?? 0));

            if ($nama !== '') {
                $subtotal = $qty * $harga;
                $total += $subtotal;
                $items[] = [
                    'nama'     => $nama,
                    'qty'      => $qty,
                    'harga'    => $harga,
                    'subtotal' => $subtotal
                ];
            }
        }

        if (!empty($items)) {
            $id = 'INV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
            $notaBaru = [
                'id'        => $id,
                'tanggal'   => date('d/m/Y H:i'),
                'pelanggan' => $pelanggan !== '' ? $pelanggan : 'Pelanggan Umum',
                'no_wa'     => $no_wa,
                'status'    => $status,
                'catatan'   => $catatan,
                'items'     => $items,
                'total'     => $total
            ];

            // Masukkan nota terbaru ke urutan paling atas
            array_unshift($semuaData, $notaBaru);
            simpanData($semuaData);

            header('Location: cetak.php?id=' . urlencode($id));
            exit;
        } else {
            header('Location: index.php?pesan=kosong');
            exit;
        }
    }

    // 2. AKSI UBAH STATUS LUNAS / BELUM LUNAS
    if ($aksi === 'ubah_status') {
        $idTarget = $_POST['id'] ?? '';
        foreach ($semuaData as &$nota) {
            if ($nota['id'] === $idTarget) {
                $nota['status'] = ($nota['status'] === 'Lunas') ? 'Belum Lunas' : 'Lunas';
                break;
            }
        }
        unset($nota);
        simpanData($semuaData);
        header('Location: index.php?pesan=diubah');
        exit;
    }

    // 3. AKSI HAPUS NOTA
    if ($aksi === 'hapus') {
        $idTarget = $_POST['id'] ?? '';
        $semuaData = array_filter($semuaData, function ($nota) use ($idTarget) {
            return $nota['id'] !== $idTarget;
        });
        simpanData($semuaData);
        header('Location: index.php?pesan=dihapus');
        exit;
    }
}