<?php
// Mulai session untuk memeriksa login
session_start();

// Panggil file koneksi database Anda
require '../config/database.php';

// Atur header untuk merespon dengan format JSON (wajib untuk AJAX)
header('Content-Type: application/json');

// --- Pemeriksaan Keamanan ---

// 1. Cek apakah metode request adalah POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Jika bukan POST, kirim error dan hentikan skrip
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'message' => 'Metode request tidak diizinkan.']);
    exit();
}

// 2. Cek apakah pengguna sudah login dan memiliki peran 'Koki'
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Koki') {
    // Jika tidak, kirim error autentikasi
    http_response_code(403); // Forbidden
    echo json_encode(['success' => false, 'message' => 'Anda tidak memiliki izin untuk melakukan aksi ini.']);
    exit();
}

// --- Validasi Input ---
if (!isset($_POST['id_pesanan']) || empty($_POST['id_pesanan']) || !isset($_POST['status_baru']) || empty($_POST['status_baru'])) {
    // Jika data yang dibutuhkan tidak lengkap
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap. ID Pesanan dan Status Baru diperlukan.']);
    exit();
}

// --- Proses Database ---

$id_pesanan = $_POST['id_pesanan'];
$status_baru = $_POST['status_baru'];

// Gunakan prepared statements untuk keamanan dari SQL Injection
$sql = "UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ?";

try {
    $stmt = $pdo->prepare($sql);
    // Eksekusi query dengan data yang sudah divalidasi
    $stmt->execute([$status_baru, $id_pesanan]);

    // Jika berhasil, kirim respon sukses
    echo json_encode(['success' => true, 'message' => 'Status pesanan berhasil diperbarui.']);

} catch (PDOException $e) {
    // Jika terjadi error pada database, kirim pesan error
    http_response_code(500); // Internal Server Error
    // Untuk development, Anda bisa menampilkan error asli: 'message' => $e->getMessage()
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan pada server database.']);
}