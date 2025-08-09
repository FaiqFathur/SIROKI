<?php
session_start();
header('Content-Type: application/json');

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

if (isset($_POST['nama_pelanggan'], $_POST['nomor_telepon'], $_POST['tanggal_reservasi'], $_POST['jam_reservasi'], $_POST['jumlah_orang'], $_POST['nomor_meja'])) {
    
    $nama_pelanggan = trim($_POST['nama_pelanggan']);
    $nomor_telepon = trim($_POST['nomor_telepon']);
    $tanggal_reservasi = trim($_POST['tanggal_reservasi']);
    $jam_reservasi = trim($_POST['jam_reservasi']);
    $jumlah_orang = (int) $_POST['jumlah_orang'];
    $nomor_meja = trim($_POST['nomor_meja']);

    if (empty($nama_pelanggan) || empty($nomor_telepon) || empty($tanggal_reservasi) || empty($jam_reservasi) || empty($nomor_meja) || $jumlah_orang <= 0) {
        echo json_encode(['success' => false, 'message' => 'Data tidak lengkap atau tidak valid.']);
        exit();
    }

    $pdo->beginTransaction();

    try {
        // Cek apakah sudah ada reservasi di waktu & meja yang sama (logika ini tetap penting)
        // Pengecekan overlap dalam rentang 2 jam (7199 detik)
        $sql_check = "SELECT id_reservasi FROM reservasi 
                      WHERE nomor_meja = ? 
                      AND tanggal_reservasi = ? 
                      AND ABS(TIME_TO_SEC(TIMEDIFF(jam_reservasi, ?))) < 7199
                      AND status = 'Dikonfirmasi'";
        $stmt_check = $pdo->prepare($sql_check);
        $stmt_check->execute([$nomor_meja, $tanggal_reservasi, $jam_reservasi]);
        
        if ($stmt_check->fetch()) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Meja sudah direervasi pada tanggal dan jam yang berdekatan. Silakan pilih waktu atau meja lain.']);
            exit();
        }

        // Lanjutkan menyimpan reservasi
        $sql_insert = "INSERT INTO reservasi (nama_pelanggan, nomor_telepon, tanggal_reservasi, jam_reservasi, jumlah_orang, nomor_meja, status) 
                       VALUES (?, ?, ?, ?, ?, ?, 'Dikonfirmasi')";
        $stmt_insert = $pdo->prepare($sql_insert);
        $stmt_insert->execute([$nama_pelanggan, $nomor_telepon, $tanggal_reservasi, $jam_reservasi, $jumlah_orang, $nomor_meja]);

        // ===================================================================================
        // PERBAIKAN: Hanya ubah status meja jika tanggal reservasi adalah HARI INI
        // ===================================================================================
        $today = date('Y-m-d');
        if ($tanggal_reservasi == $today) {
            $sql_update_meja = "UPDATE meja SET status = 'Reservasi' WHERE nomor_meja = ?";
            $stmt_update_meja = $pdo->prepare($sql_update_meja);
            $stmt_update_meja->execute([$nomor_meja]);
        }
        
        $pdo->commit();
        
        echo json_encode(['success' => true, 'message' => 'Reservasi berhasil disimpan!']);

    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan pada server.']);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Data yang dikirim tidak lengkap.']);
}
?>