<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

// Lindungi halaman, hanya untuk 'Owner'
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Owner') {
    header('Location: index.php');
    exit();
}

// Hubungkan ke database menggunakan PDO
require 'config/database.php';

// Ambil tanggal dari parameter GET, jika tidak ada gunakan tanggal hari ini
$selected_date = $_GET['report_date'] ?? date('Y-m-d');
$display_date = date('d/m/Y', strtotime($selected_date));

// QUERY FOR REVENUE
$sql_revenue = "
    SELECT SUM(dp.harga_saat_pesan * dp.jumlah) AS total_revenue
    FROM detail_pesanan dp
    JOIN pesanan p ON dp.id_pesanan = p.id_pesanan
    WHERE DATE(p.tanggal_pesanan) = ? AND p.status_pesanan = 'Dibayar'
";
$stmt_revenue = $pdo->prepare($sql_revenue);
$stmt_revenue->execute([$selected_date]);
$total_revenue = $stmt_revenue->fetchColumn() ?? 0;

// QUERY FOR TOTAL TRANSACTION
$sql_transactions = "
    SELECT COUNT(id_pesanan) AS total_transactions
    FROM pesanan
    WHERE DATE(tanggal_pesanan) = ? AND status_pesanan = 'Dibayar'
";
$stmt_transactions = $pdo->prepare($sql_transactions);
$stmt_transactions->execute([$selected_date]);
$total_transactions = $stmt_transactions->fetchColumn() ?? 0;

// QUERY FOR TRANSACTION DETAILS
$sql_table_details = "
    SELECT
        p.id_pesanan AS Kode_Pesanan,
        pg.nama_pegawai AS Nama_Pelayan,
        SUM(dp.harga_saat_pesan * dp.jumlah) AS Total_Pesanan_Per_Order
    FROM
        pesanan p
    JOIN
        detail_pesanan dp ON p.id_pesanan = dp.id_pesanan
    JOIN
        pegawai pg ON p.id_pegawai = pg.id_pegawai
    WHERE
        DATE(p.tanggal_pesanan) = ?
        AND p.status_pesanan = 'Dibayar'
        AND pg.jabatan = 'Pelayan'
    GROUP BY
        p.id_pesanan, pg.nama_pegawai
    ORDER BY
        p.id_pesanan DESC
";
$stmt_table_details = $pdo->prepare($sql_table_details);
$stmt_table_details->execute([$selected_date]);
$transaction_details = $stmt_table_details->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIROKI - Laporan Penjualan</title>
    <link rel="stylesheet" href="assets/css/reports-style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Kaisei+HarunoUmi:wght@400;500;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="owner-container">
        <header class="owner-header">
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

        <div class="green-bar">
            <h2>Laporan Penjualan (<?= htmlspecialchars($display_date) ?>)</h2>
        </div>
        <div class="dashboard-stats">
            <div class="stat-box">
                <p class="stat-title">Total Revenue</p>
                <p class="stat-value">Rp <?= number_format($total_revenue, 0, ',', '.') ?></p>
            </div>
            <div class="stat-box">
                <p class="stat-title">Total Transaction</p>
                <p class="stat-value"><?= $total_transactions ?></p>
            </div>
        </div>
        <div class="green-bar2">
            <h2>Rincian Transaksi</h2>
        </div>
        <div class="transaction-raw-text-container">
            <table>
                <thead>
                    <tr>
                        <th>Kode Pesanan</th>
                        <th>Pelayan</th>
                        <th>Total Pesanan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transaction_details)): ?>
                        <tr>
                            <td colspan="3" class="no-transaction-message">
                                Belum ada transaksi pada tanggal yang dipilih.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transaction_details as $row_detail): ?>
                            <tr>
                                <td><?= htmlspecialchars($row_detail['Kode_Pesanan']) ?></td>
                                <td><?= htmlspecialchars($row_detail['Nama_Pelayan']) ?></td>
                                <td>Rp <?= number_format($row_detail['Total_Pesanan_Per_Order'], 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="green-bar3">
            <h2>Arsip Laporan</h2>
        </div>
        <div class="report-selection-container">
            <form action="owner-reports.php" method="GET" class="date-picker-area">
                <label for="reportDate">Pilih Tanggal:</label>
                <div class="date-input-wrapper">
                    <input type="date" id="reportDate" name="report_date" value="<?= htmlspecialchars($selected_date); ?>">
                    <span class="date-format-hint">MM/DD/YYYY</span>
                </div>
                <button type="submit" class="lihat-laporan-btn">Lihat Laporan</button>
            </form>
        </div>
         <div class="navigation-buttons-footer">
            <a href="owner-dashboard.php" class="nav-btn-footer-link">
                <button class="nav-btn-footer">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </button>
            </a>
            <a href="owner-reports.php" class="nav-btn-footer-link active">
                <button class="nav-btn-footer">
                    <i class="fas fa-file-alt"></i>
                    <span>Reports</span>
                </button>
            </a>
        </div>
    </div>
</body>
</html>