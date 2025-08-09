<?php
session_start();
header('Content-Type: application/json');

// Keamanan: Pastikan metode POST dan pengguna adalah Pelayan
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode request tidak diizinkan.']);
    exit();
}
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Pelayan') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Anda tidak memiliki izin.']);
    exit();
}

require '../config/database.php';

// Validasi input
$id_pesanan = trim($_POST['id_pesanan'] ?? '');
if (empty($id_pesanan)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID Pesanan tidak ditemukan.']);
    exit();
}

// PERBAIKAN: Query diubah untuk mengupdate status menjadi 'Disajikan'
// Logika status meja dihapus, karena meja masih terisi setelah disajikan.
$sql = "UPDATE pesanan SET status_pesanan = 'Disajikan' WHERE id_pesanan = ? AND status_pesanan = 'Selesai'";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_pesanan]);

    // Cek apakah ada baris yang berhasil diupdate
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Pesanan telah disajikan!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Pesanan tidak dapat diupdate. Mungkin statusnya bukan "Selesai".']);
    }

} catch (PDOException $e) {
    http_response_code(500);
    // Tampilkan pesan error yang lebih spesifik jika dalam mode development
    // error_log($e->getMessage()); 
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan pada server.']);
}