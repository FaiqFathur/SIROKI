<?php
session_start();
header('Content-Type: application/json');

// Keamanan: Pastikan hanya pelayan yang login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Pelayan') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses tidak sah.']);
    exit();
}

require '../config/database.php';

$reservationId = $_POST['id_reservasi'] ?? null;

if (!$reservationId) {
    echo json_encode(['success' => false, 'message' => 'ID Reservasi tidak valid.']);
    exit();
}

// Mulai transaksi untuk memastikan semua query berhasil atau gagal bersamaan
$pdo->beginTransaction();

try {
    // 1. Ambil info reservasi (nomor meja & tanggal) sebelum dihapus
    $sql_info = "SELECT nomor_meja, tanggal_reservasi FROM reservasi WHERE id_reservasi = ?";
    $stmt_info = $pdo->prepare($sql_info);
    $stmt_info->execute([$reservationId]);
    $reservation_details = $stmt_info->fetch(PDO::FETCH_ASSOC);

    if (!$reservation_details) {
        throw new Exception("Reservasi tidak ditemukan.");
    }

    // 2. Hapus reservasi dari tabel reservasi
    $sql_delete = "DELETE FROM reservasi WHERE id_reservasi = ?";
    $stmt_delete = $pdo->prepare($sql_delete);
    $stmt_delete->execute([$reservationId]);

    // 3. Jika reservasi yang dihapus adalah untuk HARI INI, ubah status mejanya
    $today = date('Y-m-d');
    if ($reservation_details['tanggal_reservasi'] == $today) {
        $sql_update_meja = "UPDATE meja SET status = 'Tersedia' WHERE nomor_meja = ? AND status = 'Reservasi'";
        $stmt_update_meja = $pdo->prepare($sql_update_meja);
        $stmt_update_meja->execute([$reservation_details['nomor_meja']]);
    }

    // Jika semua berhasil, commit transaksi
    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Reservasi #' . $reservationId . ' berhasil dihapus.']);

} catch (Exception $e) {
    // Jika ada error, batalkan semua perubahan
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Gagal menghapus reservasi: ' . $e->getMessage()]);
}
?>