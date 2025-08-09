<?php
session_start();

// Lindungi halaman, hanya untuk 'Pelayan'
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Pelayan') {
    header('Location: index.php');
    exit();
}

require 'config/database.php';

// Ambil nilai filter dari URL, jika tidak ada, gunakan default
$search_term = $_GET['search'] ?? '';
$selected_date = $_GET['tanggal'] ?? date('Y-m-d');

// Persiapkan query SQL dinamis
$sql = "SELECT id_reservasi, nama_pelanggan, jumlah_orang, jam_reservasi, nomor_meja, status 
        FROM reservasi";

$where_clauses = [];
$params = [];

// Tambahkan filter tanggal (selalu ada)
$where_clauses[] = "tanggal_reservasi = ?";
$params[] = $selected_date;

// Tambahkan filter nama jika ada input pencarian
if (!empty($search_term)) {
    $where_clauses[] = "nama_pelanggan LIKE ?";
    $params[] = '%' . $search_term . '%';
}

// Gabungkan semua kondisi WHERE
if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}

$sql .= " ORDER BY jam_reservasi ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reservation_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Reservasi - SIROKI</title>
    <link rel="stylesheet" href="assets/css/pelayan-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Kaisei+HarunoUmi:wght@400;500;700&display=swap" rel="stylesheet">
</head>
<body>

    <div class="waiter-dashboard">
        <header class="main-header">
            <div class="logo-area">
                <img src="assets/images/logo-ijo-nobg.png" alt="Logo" class="logo">
                <div class="logo-text">
                    <h1>SIROKI</h1>
                    <p>Sistem Informasi Restoran, Operasional dan Koki</p>
                </div>
            </div>
            <div class="user-area">
                <div class="notification-bell"><i class="fas fa-bell"></i></div>
                <div class="avatar-frame"><img src="assets/images/avatar.jpeg" alt="Avatar" class="avatar"></div>
                <div class="user-info">
                    <strong class="user-name"><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></strong>
                    <small class="user-role"><?= htmlspecialchars($_SESSION['role'] ?? 'Pelayan') ?></small>
                </div>
            </div>
        </header>

        <main class="dashboard-content" style="display: block;">
            <div class="order-container">
                <div class="container-header">
                    <h2>Reservatin List</h2>
                </div>

                <form action="reservation.php" method="GET" class="filter-form">
                    <div class="filter-item">
                        <label for="tanggal">Pilih Tanggal:</label>
                        <input type="date" id="tanggal" name="tanggal" value="<?= htmlspecialchars($selected_date) ?>">
                    </div>
                    <div class="filter-item">
                        <label for="search">Cari Nama:</label>
                        <input type="text" id="search" name="search" placeholder="Nama Pelanggan..." value="<?= htmlspecialchars($search_term) ?>">
                    </div>
                    <button type="submit" class="filter-btn">
                        <i class="fas fa-search"></i> Cari
                    </button>
                </form>

                <div class="card-list" style="max-height: 65vh;">
                    <?php if (empty($reservation_list)): ?>
                        <p class="no-orders">Tidak ada reservasi ditemukan untuk kriteria yang dipilih.</p>
                    <?php else: ?>
                        <?php foreach ($reservation_list as $reservasi): ?>
                            <div class="reservation-card">
                                <div class="card-main">
                                    <div class="table-id" style="background-color: #555;"><?= htmlspecialchars($reservasi['nomor_meja']) ?></div>
                                    <div class="guest-info">
                                        <strong><?= htmlspecialchars($reservasi['nama_pelanggan']) ?></strong>
                                        <small><?= htmlspecialchars($reservasi['jumlah_orang']) ?> Persons</small>
                                    </div>
                                    <div class="time-info"><?= htmlspecialchars(date('H:i A', strtotime($reservasi['jam_reservasi']))) ?></div>
                                    <div class="status-badge status-<?= strtolower(htmlspecialchars($reservasi['status'])) ?>">
                                        <?= htmlspecialchars($reservasi['status']) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>

        <main class="dashboard-content" id="reservationView" style="display: none; flex-direction: column;">
            <div class="order-container" style="width: 100%; box-sizing: border-box;">
                <div class="container-header"><h2>Manajemen Reservasi</h2></div>
                
                <form action="pelayan-dashboard.php" method="GET" class="filter-form">
                    <input type="hidden" name="view" value="reservations">
                    <div class="filter-item">
                        <label for="tanggal_res">Pilih Tanggal:</label>
                        <input type="date" id="tanggal_res" name="tanggal" value="<?= htmlspecialchars($_GET['tanggal'] ?? '') ?>">
                    </div>
                    <div class="filter-item">
                        <label for="search_res">Cari Nama:</label>
                        <input type="text" id="search_res" name="search" placeholder="Nama Pelanggan..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                    </div>
                    <button type="submit" class="filter-btn"><i class="fas fa-search"></i> Cari</button>
                    <a href="pelayan-dashboard.php?view=reservations" class="view-all-btn">Lihat Semua</a>
                </form>

                <div class="card-list" style="max-height: 65vh;">
                    <?php if (empty($all_reservations)): ?>
                        <p class="no-orders">Tidak ada reservasi ditemukan.</p>
                    <?php else: ?>
                        <?php foreach ($all_reservations as $reservasi): ?>
                            <div class="reservation-card">
                                <div class="card-main">
                                    <div class="table-id" style="background-color: #555;"><?= htmlspecialchars($reservasi['nomor_meja']) ?></div>
                                    <div class="guest-info">
                                        <strong><?= htmlspecialchars($reservasi['nama_pelanggan']) ?></strong>
                                        <small>
                                            <?= htmlspecialchars($reservasi['jumlah_orang']) ?> Persons 
                                            <?php if (empty($_GET['tanggal'])): ?>
                                                - <span style="font-weight: bold; color: #004D40;"><?= htmlspecialchars(date('d M Y', strtotime($reservasi['tanggal_reservasi']))) ?></span>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                    <div class="time-info"><?= htmlspecialchars(date('H:i A', strtotime($reservasi['jam_reservasi']))) ?></div>
                                    <div class="status-badge status-<?= strtolower(htmlspecialchars($reservasi['status'])) ?>">
                                        <?= htmlspecialchars($reservasi['status']) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>

    </div>

    <div class="bottom-nav-wrapper">
        <nav class="bottom-nav">
            <a href="pelayan-dashboard.php" class="nav-item">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="#" class="nav-item">
                <i class="fas fa-couch"></i> 
                <span>Table Management</span>
            </a>
            <a href="#" class="nav-item" id="newOrderBtn">
                <div class="new-order-circle">
                    <i class="fas fa-plus"></i>
                </div>
                <span class="new-order-text">New Order</span>
            </a>
            <a href="#" class="nav-item active" id='navReservationBtn'>
                <i class="fas fa-book-bookmark"></i>
                <span>Reservations</span>
            </a>
        </nav>
    </div>

</body>
</html>