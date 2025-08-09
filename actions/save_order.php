<?php
session_start();
header('Content-Type: application/json');

// Pastikan hanya pelayan yang login yang bisa mengakses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Pelayan') {
    echo json_encode(['success' => false, 'message' => 'Akses tidak sah.']);
    exit();
}

require '../config/database.php';

// Ambil data JSON yang dikirim dari JavaScript
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid.']);
    exit();
}

// Ekstrak data
$orderId = $data['orderId'];
$tableId = $data['tableId'];
// $customerName = $data['customerName']; // Tidak digunakan lagi di query utama
$items = $data['items'];
$waiterId = $_SESSION['user_id'];

// Mulai transaksi database
$pdo->beginTransaction();

try {
    // 1. Simpan ke tabel 'pesanan' (TANPA nama_pelanggan dan total_harga)
    $sql_pesanan = "INSERT INTO pesanan (id_pesanan, nomor_meja, id_pegawai, tanggal_pesanan, status_pesanan) 
                    VALUES (?, ?, ?, NOW(), 'Dipesan')";
    $stmt_pesanan = $pdo->prepare($sql_pesanan);
    // Bind parameter sesuai kolom yang ada
    $stmt_pesanan->execute([$orderId, $tableId, $waiterId]);

    // 2. Simpan setiap item ke tabel 'detail_pesanan'
    $sql_detail = "INSERT INTO detail_pesanan (id_pesanan, id_menu, jumlah, harga_saat_pesan) 
                   VALUES (?, ?, ?, ?)";
    $stmt_detail = $pdo->prepare($sql_detail);

    foreach ($items as $menuId => $item) {
        $stmt_detail->execute([
            $orderId,
            $menuId,
            $item['quantity'],
            $item['price']
        ]);
    }

    // 3. Update status meja menjadi 'Terisi'
    $sql_update_meja = "UPDATE meja SET status = 'Terisi' WHERE nomor_meja = ?";
    $stmt_update_meja = $pdo->prepare($sql_update_meja);
    $stmt_update_meja->execute([$tableId]);

    // Jika semua query berhasil, commit transaksi
    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Pesanan berhasil disimpan!']);

} catch (Exception $e) {
    // Jika terjadi error, batalkan semua perubahan (rollback)
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}