<?php
session_start();
header('Content-Type: application/json');

// Security Check: Ensure user is logged in as a Pelayan
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Pelayan') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses tidak sah.']);
    exit();
}

require '../config/database.php';

// Validate incoming data
$tableId = $_POST['nomor_meja'] ?? null;
$newStatus = $_POST['status'] ?? null;
$allowedStatuses = ['Tersedia', 'Terisi', 'Reservasi'];

if (!$tableId || !$newStatus || !in_array($newStatus, $allowedStatuses)) {
    echo json_encode(['success' => false, 'message' => 'Data yang dikirim tidak valid.']);
    exit();
}

try {
    $sql = "UPDATE meja SET status = ? WHERE nomor_meja = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$newStatus, $tableId]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true]);
    } else {
        // This can happen if the status is already set to the new value
        echo json_encode(['success' => true, 'message' => 'Status meja sudah sesuai.']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>