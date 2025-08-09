<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

// Protect the page, only for 'Owner'
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Owner') {
    header('Location: index.php');
    exit();
}

// Connect to the database using PDO
require 'config/database.php'; 

$current_sql_date = date('Y-m-d');

// TOTAL TRANSACTIONS (Paid Orders)
$sql_transactions = "
SELECT COUNT(id_pesanan) AS total_transactions
FROM pesanan
WHERE DATE(tanggal_pesanan) = ? AND status_pesanan = 'Dibayar'
";
$stmt_transactions = $pdo->prepare($sql_transactions);
$stmt_transactions->execute([$current_sql_date]);
$total_transactions = $stmt_transactions->fetchColumn() ?? 0;

// TOTAL REVENUE
$sql_revenue = "
SELECT SUM(dp.harga_saat_pesan * dp.jumlah) AS todays_revenue
FROM detail_pesanan dp
JOIN pesanan p ON dp.id_pesanan = p.id_pesanan
WHERE DATE(p.tanggal_pesanan) = ? AND p.status_pesanan = 'Dibayar'
";
$stmt_revenue = $pdo->prepare($sql_revenue);
$stmt_revenue->execute([$current_sql_date]);
$todays_revenue = $stmt_revenue->fetchColumn() ?? 0;

// DINE IN COUNT (Paid Orders with a table)
$sql_dine_in = "
SELECT COUNT(id_pesanan) AS total_dine_in
FROM pesanan
WHERE DATE(tanggal_pesanan) = ?
AND nomor_meja IS NOT NULL AND nomor_meja != '' AND status_pesanan = 'Dibayar'
";
$stmt_dine_in = $pdo->prepare($sql_dine_in);
$stmt_dine_in->execute([$current_sql_date]);
$total_dine_in = $stmt_dine_in->fetchColumn() ?? 0;

// =================== CORRECTED QUERY ===================
// RESERVATION COUNT (Confirmed reservations for the day)
$sql_reservation = "
SELECT COUNT(id_reservasi) AS total_reservations
FROM reservasi
WHERE tanggal_reservasi = ? AND status = 'Dikonfirmasi'
";
$stmt_reservation = $pdo->prepare($sql_reservation);
$stmt_reservation->execute([$current_sql_date]);
$total_reservations = $stmt_reservation->fetchColumn() ?? 0;
// =======================================================

// TOTAL ORDERED ITEMS (From paid orders)
$sql_total_order = "
SELECT SUM(dp.jumlah) AS total_items_ordered
FROM detail_pesanan dp
JOIN pesanan p ON dp.id_pesanan = p.id_pesanan
WHERE DATE(p.tanggal_pesanan) = ? AND p.status_pesanan = 'Dibayar'
";
$stmt_total_order = $pdo->prepare($sql_total_order);
$stmt_total_order->execute([$current_sql_date]);
$total_items_ordered = $stmt_total_order->fetchColumn() ?? 0;

?>
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>SIROKI - Owner Reports</title>
        <link rel="stylesheet" href="assets/css/dashboard-style.css">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
        <link href="https://fonts.googleapis.com/css2?family=Kaisei+HarunoUmi:wght@400;500;700&display=swap" rel="stylesheet">
    </head>
    <body>
        
        <div class="dashboard-container">
            <header class="dashboard-header">
                <div class="logo-area">
                    <img src="assets/images/logo-ijo-nobg.png" alt="Logo" class="logo">
                    <div class="logo-text">
                        <h1>SIROKI</h1>
                        <p>Sistem Informasi Restoran, Operasional dan Koki</p>
                    </div>
                </div>
                <div class="user-area">
                    <div class="notification-bell">
                        <i class="fas fa-bell"></i>
                    </div>
                    <div class="separator"></div>
                    <div class="avatar-frame">
                        <img src="assets/images/avatar.jpeg" alt="Avatar" class="avatar">
                    </div>
                    <div class="user-info">
                        <strong class="user-name"><?= htmlspecialchars($_SESSION['username'] ?? 'Hadi') ?></strong>
                        <small class="user-role"><?= htmlspecialchars($_SESSION['role'] ?? 'Owner') ?></small>
                    </div>
                </div>
            </header>
        </div>

        <div class="main-dashboard-box">
            <div class="box-header-dots">
                <span class="dot red"></span>
                <span class="dot yellow"></span>
                <span class="dot green"></span>
            </div>

            <div class="dashboard-content">
                <div class="left-stats">
                    <div class="stat-card total-transaction-card">
                        <div class="card-icon-title">
                            <i class="fas fa-shopping-basket"></i>
                            <p class="card-title">Total Transaction</p>
                        </div>
                        <p class="card-value"><?= $total_transactions ?></p>
                        <hr class="card-divider">
                        <div class="sub-stats">
                            <div class="sub-stat-item">
                                <p class="sub-stat-label">Dine In</p>
                                <p class="sub-stat-value"><?= $total_dine_in ?></p>
                            </div>
                            <div class="sub-stat-item">
                                <p class="sub-stat-label">Reservation</p>
                                <p class="sub-stat-value"><?= $total_reservations ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card total-order-card">
                        <div class="card-icon-title">
                            <i class="fas fa-shopping-cart"></i>
                            <p class="card-title">Total Order Item</p>
                        </div>
                        <p class="card-value"><?= $total_items_ordered ?></p>
                    </div>
                </div>

                <div class="right-stat">
                    <p class="main-stat-title">Today Revenues</p>
                    <p class="main-stat-value">Rp <?= number_format($todays_revenue, 0, ',', '.') ?></p>
                </div>
            </div>
        </div>

        <div class="navigation-buttons-footer">
            <a href="owner-dashboard.php" class="nav-btn-footer-link active">
                <button class="nav-btn-footer">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </button>
            </a>
            <a href="owner-reports.php" class="nav-btn-footer-link">
                <button class="nav-btn-footer">
                    <i class="fas fa-file-alt"></i>
                    <span>Reports</span>
                </button>
            </a>
        </div>
    </body>
</html>