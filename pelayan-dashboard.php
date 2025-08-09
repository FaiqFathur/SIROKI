    <?php
session_start();

// Lindungi halaman, hanya untuk 'Pelayan'
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Pelayan') {
    header('Location: index.php');
    exit();
}

// Hubungkan ke database
require 'config/database.php';

$active_view = $_GET['view'] ?? 'dashboard';

// Formatnya YYYY-MM-DD, contoh: 2025-08-06
$selected_date_str = $_GET['tanggal'] ?? date('Y-m-d');
$selected_date_obj = new DateTime($selected_date_str);

// Dapatkan hari pertama (Minggu) dan terakhir (Sabtu) dari minggu ini
$day_of_week = $selected_date_obj->format('w'); // 0 (Minggu) sampai 6 (Sabtu)
$start_of_week = clone $selected_date_obj;
$start_of_week->modify('-' . $day_of_week . ' days');

$week_dates = [];
for ($i = 0; $i < 7; $i++) {
    $current_day = clone $start_of_week;
    $current_day->modify('+' . $i . ' days');
    $week_dates[] = $current_day;
}

// Query untuk menghitung jumlah reservasi untuk setiap hari dalam minggu ini
$start_date_sql = $start_of_week->format('Y-m-d');
$end_date_sql = (clone $start_of_week)->modify('+6 days')->format('Y-m-d');

$sql_counts = "SELECT 
                    tanggal_reservasi, 
                    COUNT(id_reservasi) as total 
                FROM reservasi
                WHERE status = 'Dikonfirmasi' AND tanggal_reservasi BETWEEN ? AND ?
                GROUP BY tanggal_reservasi";

$stmt_counts = $pdo->prepare($sql_counts);
$stmt_counts->execute([$start_date_sql, $end_date_sql]);
$reservation_counts_raw = $stmt_counts->fetchAll(PDO::FETCH_KEY_PAIR);

// Format ulang array agar mudah digunakan: [ 'YYYY-MM-DD' => total ]
$reservation_counts = [];
foreach($reservation_counts_raw as $date => $total) {
    $reservation_counts[$date] = $total;
}


// --- Query untuk menampilkan daftar reservasi HANYA untuk tanggal yang dipilih ---
$sql_reservasi = "SELECT 
                        id_reservasi,
                        nama_pelanggan,
                        jumlah_orang,
                        jam_reservasi,
                        nomor_meja
                    FROM reservasi
                    WHERE status = 'Dikonfirmasi' AND tanggal_reservasi = ?
                    ORDER BY jam_reservasi ASC";
$stmt_reservasi = $pdo->prepare($sql_reservasi);
$stmt_reservasi->execute([$selected_date_str]); // Gunakan tanggal yang dipilih
$reservation_list = $stmt_reservasi->fetchAll(PDO::FETCH_ASSOC);


// --- Query untuk Order List (Diproses & Selesai) ---
$sql_order_list = "SELECT
                        p.id_pesanan,
                        p.nomor_meja,
                        p.status_pesanan,
                        SUM(dp.jumlah) as jumlah_item
                    FROM pesanan p
                    JOIN detail_pesanan dp ON p.id_pesanan = dp.id_pesanan
                    WHERE p.status_pesanan IN ('Diproses', 'Selesai')
                    GROUP BY p.id_pesanan, p.nomor_meja, p.status_pesanan
                    -- ================== PERBAIKAN DI SINI ==================
                    ORDER BY FIELD(p.status_pesanan, 'Selesai', 'Diproses'), p.tanggal_pesanan ASC";
$stmt_order_list = $pdo->query($sql_order_list);
$order_list = $stmt_order_list->fetchAll(PDO::FETCH_ASSOC);
// Data untuk Table Management
$tables_with_status = [];
$week_dates_tables = [];
$table_view_date = '';

// --- Query untuk mengambil semua data meja ---
$sql_meja = "SELECT nomor_meja, jumlah_kursi, status FROM meja ORDER BY nomor_meja ASC";
$stmt_meja = $pdo->query($sql_meja);
$daftar_meja = $stmt_meja->fetchAll(PDO::FETCH_ASSOC);

$all_reservations = [];
if ($active_view === 'reservations') {
    $search_term_res = $_GET['search'] ?? '';
    // PERBAIKAN: Default tanggal kosong, artinya "semua tanggal"
    $selected_date_res = $_GET['tanggal'] ?? ''; 

    $sql_res_base = "SELECT id_reservasi, nama_pelanggan, jumlah_orang, jam_reservasi, nomor_meja, status, tanggal_reservasi FROM reservasi";
    $where_clauses = [];
    $params = [];

    // PERBAIKAN: Filter tanggal hanya ditambahkan jika tanggal dipilih
    if (!empty($selected_date_res)) {
        $where_clauses[] = "tanggal_reservasi = ?";
        $params[] = $selected_date_res;
    }

    if (!empty($search_term_res)) {
        $where_clauses[] = "nama_pelanggan LIKE ?";
        $params[] = '%' . $search_term_res . '%';
    }

    if (!empty($where_clauses)) {
        $sql_res_base .= " WHERE " . implode(" AND ", $where_clauses);
    }
    
    $sql_res_base .= " ORDER BY tanggal_reservasi DESC, jam_reservasi ASC";
    
    $stmt_res = $pdo->prepare($sql_res_base);
    $stmt_res->execute($params);
    $all_reservations = $stmt_res->fetchAll(PDO::FETCH_ASSOC);
}
elseif ($active_view === 'tables') {
    $table_view_date = $_GET['tanggal'] ?? date('Y-m-d');
    
    $start_date_tables = new DateTime();
    for ($i = 0; $i < 7; $i++) {
        $current_day = clone $start_date_tables;
        $current_day->modify('+' . $i . ' days');
        $week_dates_tables[] = $current_day;
    }

    $sql_res = "SELECT nomor_meja, nama_pelanggan FROM reservasi WHERE tanggal_reservasi = ? AND status = 'Dikonfirmasi'";
    $stmt_res = $pdo->prepare($sql_res);
    $stmt_res->execute([$table_view_date]);
    $reservations_for_date = $stmt_res->fetchAll(PDO::FETCH_KEY_PAIR);

    // Ambil SEMUA meja beserta status TERBARU mereka dari database
    $daftar_meja = $pdo->query("SELECT nomor_meja, jumlah_kursi, status FROM meja ORDER BY nomor_meja ASC")->fetchAll(PDO::FETCH_ASSOC);
    
    // Ambil data reservasi untuk tanggal yang dipilih untuk menampilkan nama
    $sql_res = "SELECT nomor_meja, nama_pelanggan FROM reservasi WHERE tanggal_reservasi = ? AND status = 'Dikonfirmasi'";
    $stmt_res = $pdo->prepare($sql_res);
    $stmt_res->execute([$table_view_date]);
    $reservations_for_date = $stmt_res->fetchAll(PDO::FETCH_KEY_PAIR);

    // Proses data untuk tampilan
    foreach ($daftar_meja as $meja) {
        $nomor_meja = $meja['nomor_meja'];
        $status_final = $meja['status']; // Gunakan status langsung dari tabel meja
        $nama_pelanggan = null;

        // Jika statusnya reservasi, coba cari nama pelanggannya
        if ($status_final === 'Reservasi' && isset($reservations_for_date[$nomor_meja])) {
            $nama_pelanggan = $reservations_for_date[$nomor_meja];
        }

        $tables_with_status[$nomor_meja] = [
            'status' => $status_final,
            'nama_pelanggan' => $nama_pelanggan,
            'jumlah_kursi' => $meja['jumlah_kursi']
        ];
    }
}


$table_layout = [
    'indoor' => [
        'M01' => ['area' => '1 / 2 / 5 / 5', 'orientation' => 'vertical', 'chairs' => 4],
        'M02' => ['area' => '1 / 6 / 5 / 9', 'orientation' => 'vertical', 'chairs' => 4],
        'M03' => ['area' => '1 / 11 / 4 / 14', 'orientation' => 'vertical', 'chairs' => 4],
        'M04' => ['area' => '1 / 15 / 5 / 18', 'orientation' => 'vertical', 'chairs' => 4],
        'M05' => ['area' => '7 / 2 / 10 / 8', 'orientation' => 'horizontal', 'chairs' => 6],
        'M06' => ['area' => '7 / 9 / 10 / 15', 'orientation' => 'horizontal', 'chairs' => 6],
        'M07' => ['area' => '7 / 16 / 10 / 22', 'orientation' => 'horizontal', 'chairs' => 6],
        'M08' => ['area' => '12 / 2 / 15 / 6', 'orientation' => 'horizontal', 'chairs' => 4],
        'M09' => ['area' => '12 / 7 / 15 / 11', 'orientation' => 'horizontal', 'chairs' => 4],
        'M10' => ['area' => '12 / 12 / 15 / 16', 'orientation' => 'horizontal', 'chairs' => 4],
        'M11' => ['area' => '12 / 17 / 15 / 21', 'orientation' => 'horizontal', 'chairs' => 4],
        'M12' => ['area' => '17 / 2 / 20 / 4', 'orientation' => 'vertical', 'chairs' => 2],
        'M13' => ['area' => '17 / 6 / 20 / 8', 'orientation' => 'vertical', 'chairs' => 2],
        'M14' => ['area' => '17 / 10 / 20 / 12', 'orientation' => 'vertical', 'chairs' => 2],
    ],
    'outdoor' => [
        'V01' => ['area' => '3 / 3 / 7 / 7', 'orientation' => 'horizontal', 'chairs' => 8],
        'V02' => ['area' => '3 / 10 / 7 / 14', 'orientation' => 'horizontal', 'chairs' => 6],
        'V03' => ['area' => '9 / 3 / 13 / 7', 'orientation' => 'horizontal', 'chairs' => 8],
        'V04' => ['area' => '9 / 10 / 13 / 14', 'orientation' => 'horizontal', 'chairs' => 6],
    ]
];

//--- Query meja reservasi  


// --- LOGIKA ID PESANAN DIPERBARUI: Dijamin unik ---
$tanggal_sekarang = date('Ymd');
$next_num = 1;

// Pertama, dapatkan nomor urut terakhir untuk hari ini sebagai titik awal
$sql_last_order = "SELECT id_pesanan FROM pesanan WHERE id_pesanan LIKE 'PSN-{$tanggal_sekarang}-%' ORDER BY id_pesanan DESC LIMIT 1";
$stmt_last_order = $pdo->query($sql_last_order);
$last_order = $stmt_last_order->fetchColumn();

if ($last_order) {
    $last_num = (int) substr($last_order, -4);
    $next_num = $last_num + 1;
}

// Loop untuk memastikan ID unik, meskipun kemungkinannya kecil terjadi duplikasi
do {
    $order_id_baru = 'PSN-' . $tanggal_sekarang . '-' . str_pad($next_num, 4, '0', STR_PAD_LEFT);
    
    $sql_check = "SELECT COUNT(*) FROM pesanan WHERE id_pesanan = ?";
    $stmt_check = $pdo->prepare($sql_check);
    $stmt_check->execute([$order_id_baru]);
    $is_duplicate = $stmt_check->fetchColumn() > 0;

    if ($is_duplicate) {
        $next_num++; // Jika ID sudah ada, naikkan nomornya dan coba lagi
    }
} while ($is_duplicate);

$sql_menu = "SELECT id_menu, nama_menu, kategori, harga, stok FROM menu ORDER BY kategori, nama_menu ASC";
$stmt_menu = $pdo->query($sql_menu);
$daftar_menu = $stmt_menu->fetchAll(PDO::FETCH_ASSOC);

// Mengelompokkan menu berdasarkan kategori
$menu_per_kategori = [];
foreach ($daftar_menu as $menu) {
    $menu_per_kategori[$menu['kategori']][] = $menu;
}

$selected_date_str = $_GET['tanggal'] ?? date('Y-m-d');
$selected_date_obj = new DateTime($selected_date_str);
$day_of_week = $selected_date_obj->format('w');
$start_of_week = clone $selected_date_obj;
$start_of_week->modify('-' . $day_of_week . ' days');
$week_dates = [];
for ($i = 0; $i < 7; $i++) {
    $current_day = clone $start_of_week;
    $current_day->modify('+' . $i . ' days');
    $week_dates[] = $current_day;
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pelayan - SIROKI</title>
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
                <div class="notification-bell">
                    <i class="fas fa-bell"></i>
                </div>
                <div class="avatar-frame">
                    <img src="assets/images/avatar.jpeg" alt="Avatar" class="avatar">
                </div>
                <div class="user-info">
                    <strong class="user-name"><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></strong>
                    <small class="user-role"><?= htmlspecialchars($_SESSION['role'] ?? 'Pelayan') ?></small>
                </div>
            </div>
        </header>

        <main class="dashboard-content" id='dashboardView'>

            <section class="order-container">
                <div class="container-header">
                    <h2>Reservation Order</h2>
                    <i class="fas fa-expand-alt"></i>
                </div>
                <div class="calendar-view">
                <?php foreach ($week_dates as $date_obj): ?>
                    <?php
                        // Format tanggal untuk perbandingan dan tampilan
                        $current_date_str = $date_obj->format('Y-m-d');
                        $day_name = $date_obj->format('D'); // Sun, Mon, Tue
                        $day_number = $date_obj->format('j'); // 1, 2, 3

                        // Cek apakah hari ini adalah hari yang sedang dipilih
                        $is_active = ($current_date_str == $selected_date_str);
                        
                        // Ambil jumlah reservasi untuk hari ini dari array
                        $count = $reservation_counts[$current_date_str] ?? 0;
                    ?>
                    <a href="?tanggal=<?= $current_date_str ?>" class="day <?= $is_active ? 'active' : '' ?>">
                        <span><?= $day_name ?></span>
                        <span class="date"><?= $day_number ?></span>
                        <?php if ($count > 0): ?>
                            <span class="reservation-count"><?= $count ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>

                
                <div class="card-list">
                    <?php if (empty($reservation_list)): ?>
                        <p class="no-orders">Tidak ada reservasi dikonfirmasi untuk hari ini.</p>
                    <?php else: ?>
                        <?php foreach ($reservation_list as $reservasi): ?>
                            <div class="reservation-card">
                                <div class="card-main">
                                    <div class="table-id"><?= htmlspecialchars($reservasi['nomor_meja']) ?></div>
                                    <div class="guest-avatar"><?= htmlspecialchars(strtoupper(substr($reservasi['nama_pelanggan'], 0, 2))) ?></div>
                                    <div class="guest-info">
                                        <strong><?= htmlspecialchars($reservasi['nama_pelanggan']) ?></strong>
                                        <small><?= htmlspecialchars($reservasi['jumlah_orang']) ?> Persons</small>
                                    </div>
                                    <div class="time-info"><?= htmlspecialchars(date('H:i A', strtotime($reservasi['jam_reservasi']))) ?></div>
                                    <i class="fas fa-ellipsis-v"></i>
                                </div>
                                <div class="card-sub">
                                    <span class="order-id">Reservasi #<?= htmlspecialchars($reservasi['id_reservasi']) ?></span>
                                    <button class="btn-delete-dashboard" data-id="<?= htmlspecialchars($reservasi['id_reservasi']) ?>" >
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <button class="btn-process">✔ Process Order</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

           <section class="order-container">
                <div class="container-header">
                    <h2>Order List</h2>
                    <i class="fas fa-expand-alt"></i>
                </div>
                <div class="card-list">
                    <?php if (empty($order_list)): ?>
                        <p class="no-orders">Tidak ada pesanan yang sedang diproses atau siap disajikan.</p>
                    <?php else: ?>
                        <?php foreach ($order_list as $order): ?>
                            <?php
                                // Menyiapkan variabel untuk kelas CSS dan teks status
                                $is_cooking = ($order['status_pesanan'] == 'Diproses');
                                $is_ready = ($order['status_pesanan'] == 'Selesai');
                                $is_ordered = ($order['status_pesanan'] == 'Dipesan');

                                $status_class = 'ordered'; // default
                                if ($is_cooking) $status_class = 'cooking';
                                if ($is_ready) $status_class = 'ready';

                                $status_text = 'Just Ordered'; // default
                                if ($is_cooking) $status_text = 'Cooking Process';
                                if ($is_ready) $status_text = 'Ready to Serve';
                            ?>
                            <div class="order-list-card">
                                <div class="card-icon <?= $status_class ?>">
                                    <?php if ($is_cooking): ?>
                                        <i class="fas fa-fire-burner"></i>
                                    <?php elseif($is_ready): ?>
                                        <i class="fas fa-bell-concierge"></i>
                                    <?php else: ?>
                                        <i class="fas fa-clipboard-list"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="card-info">
                                    <strong>Meja <?= htmlspecialchars($order['nomor_meja']) ?></strong>
                                    <small><?= htmlspecialchars($order['jumlah_item']) ?> Items</small>
                                </div>
                                <div class="card-status">
                                    <?php if ($is_ready): ?>
                                        <button class="btn-serve-confirm" data-id="<?= htmlspecialchars($order['id_pesanan']) ?>" title="Selesaikan Pesanan">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    <?php endif; ?>
                                    <span class="status-label <?= $status_class ?>"><?= $status_text ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>

    <main class="choose-menu-content" id="chooseMenuView" style="display: none;">
        
        <section class="menu-list-container">
            <div class="menu-header">
                <div class="menu-categories">
                    <button class="category-tab active" data-kategori="all">All Menus</button>
                    <?php foreach (array_keys($menu_per_kategori) as $kategori): ?>
                        <button class="category-tab" data-kategori="<?= htmlspecialchars($kategori) ?>"><?= htmlspecialchars($kategori) ?></button>
                    <?php endforeach; ?>
                </div>
                <div class="menu-search-view">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Search" id="menuSearchInput">
                    </div>
                </div>
            </div>

            <div class="menu-grid">
                <?php foreach ($daftar_menu as $menu): ?>
                    <div class="menu-item <?= $menu['stok'] <= 0 ? 'out-of-stock' : '' ?>" 
                         data-id="<?= htmlspecialchars($menu['id_menu']) ?>" 
                         data-nama="<?= htmlspecialchars($menu['nama_menu']) ?>" 
                         data-harga="<?= htmlspecialchars($menu['harga']) ?>" 
                         data-kategori="<?= htmlspecialchars($menu['kategori']) ?>"
                         data-stok="<?= htmlspecialchars($menu['stok']) ?>">
                        <div class="menu-item-info">
                            <strong><?= htmlspecialchars($menu['nama_menu']) ?></strong>
                            <small><?= htmlspecialchars($menu['kategori']) ?></small>
                        </div>
                        <div class="menu-item-price">
                            <span>Rp <?= number_format($menu['harga'], 0, ',', '.') ?></span>
                            <?php if ($menu['stok'] <= 0): ?>
                                <span class="out-of-stock-label">Out of Stock</span>
                            <?php else: ?>
                                <small>Ready Stock: <?= htmlspecialchars($menu['stok']) ?> pcs</small>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <aside class="order-detail-sidebar">
            <div class="order-detail-header">
                <h3>Order Detail</h3>
                <span id="orderIdDisplay" class="order-id-display-small" data-order-id="<?= htmlspecialchars($order_id_baru) ?>">
                    Order ID: <strong><?= htmlspecialchars($order_id_baru) ?></strong>
                </span>
            </div>
            <div class="order-info">
                <div class="customer-info">
                    <div class="table-id" id="detailTableIdDisplay">T?</div>
                    <span id="detailCustomerNameDisplay">Customer</span>
                    <i class="fas fa-pen"></i>
                </div>
            </div>

            <div class="order-items-list" id="orderItemsList">
                </div>

            <div class="order-summary">
                <div class="summary-row">
                    <span>Total Bill</span>
                    <strong id="totalBillDisplay">Rp 0</strong>
                </div>
            </div>

            <div class="order-actions">
                <button class="btn-save-order">Save Order</button>
            </div>
        </aside>
    </main>

    <main class="dashboard-content" id="reservationView" style="display: none; flex-direction: column;">
        <div class="order-container" style="width: 85%; box-sizing: border-box; align-self: center;">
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

            <div class="card-list" style="max-height: 45vh;">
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
                                <div class="card-actions">
                                        <button class="btn-delete-reservation" data-id="<?= htmlspecialchars($reservasi['id_reservasi']) ?>" title="Hapus Reservasi">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <main id="tableManagementView" style="display: none;">
        <div class="tm-container">
            <section class="tm-sidebar">
                <div class="tm-calendar">
                    <div class="tm-month-year"><?= date('F Y') ?></div>
                    <?php if (!empty($week_dates_tables)): ?>
                        <?php foreach ($week_dates_tables as $date): ?>
                        <a href="?view=tables&tanggal=<?= $date->format('Y-m-d') ?>" class="tm-date-item <?= $date->format('Y-m-d') == $table_view_date ? 'active' : '' ?>">
                            <span class="tm-day"><?= $date->format('D') ?></span>
                            <span class="tm-date"><?= $date->format('j') ?></span>
                            <span class="tm-indicator"></span>
                        </a>
                        <?php endforeach; ?>
                    <?php endif; ?> 
                </div>
            </section>
            
            <section class="tm-main-content">
                <div class="tm-header">
                    <h2>Table Management</h2>
                    <div class="tm-legends">
                        <span class="legend-item available">Available</span>
                        <span class="legend-item booked">Booked</span>
                        <span class="legend-item occupied">Occupied</span>
                    </div>
                </div>
                
                <div class="tm-layout-wrapper">
                    <div class="tm-floor-tabs">
                        <button class="tm-floor-btn active" data-target="indoor-map"><i class="fas fa-store"></i> Indoor Area</button>
                        <button class="tm-floor-btn" data-target="outdoor-map"><i class="fas fa-sun"></i> Outdoor Area</button>
                    </div>

                    <div class="tm-table-map-container">
                        <div class="tm-table-map active" id="indoor-map">
                            <?php foreach($table_layout['indoor'] as $nomor_meja => $layout): 
                                if (isset($tables_with_status[$nomor_meja])) {
                                    $info = $tables_with_status[$nomor_meja];
                                    $status_class = strtolower($info['status']);
                            ?>
                            <div class="tm-table-wrapper" style="grid-area: <?= $layout['area'] ?>;">
                                <div class="tm-table <?= $status_class ?> <?= $layout['orientation'] ?>">
                                    <div class="tm-table-name"><?= htmlspecialchars($nomor_meja) ?></div>
                                    <?php if($info['status'] === 'Reservasi'): ?>
                                    <div class="tm-table-booking"><?= htmlspecialchars($info['nama_pelanggan']) ?></div>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = 0; $i < $layout['chairs']; $i++): ?>
                                        <div class="chair"></div>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <?php } endforeach; ?>
                        </div>
                        <div class="tm-table-map" id="outdoor-map">
                             <?php foreach($table_layout['outdoor'] as $nomor_meja => $layout): 
                                if (isset($tables_with_status[$nomor_meja])) {
                                    $info = $tables_with_status[$nomor_meja];
                                    $status_class = strtolower($info['status']);
                            ?>
                            <div class="tm-table-wrapper" style="grid-area: <?= $layout['area'] ?>;">
                                <div class="tm-table <?= $status_class ?> <?= $layout['orientation'] ?>">
                                    <div class="tm-table-name"><?= htmlspecialchars($nomor_meja) ?></div>
                                    <?php if($info['status'] === 'Reservasi'): ?>
                                    <div class="tm-table-booking"><?= htmlspecialchars($info['nama_pelanggan']) ?></div>
                                    <?php endif; ?>

                                    <?php for ($i = 0; $i < $layout['chairs']; $i++): ?>
                                        <div class="chair"></div>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <?php } endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>


    <div class="bottom-nav-wrapper">
        <nav class="bottom-nav" >
            <a href="#" class="nav-item active" id='dashboard'>
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="#" class="nav-item" id="navTableBtn">
                <i class="fas fa-couch"></i> 
                <span>Table Management</span>
            </a>
            <a href="#" class="nav-item" id="newOrderBtn">
                <div class="new-order-circle">
                    <i class="fas fa-plus"></i>
                </div>
                <span class="new-order-text" >New Order</span>
            </a>
            <a href="#" class="nav-item" id="navReservationsBtn">
                <i class="fas fa-book-bookmark"></i>
                <span>Reservations</span>
            </a>
        </nav>
    </div>

    <div class="modal-overlay" id="confirmModalOverlay">
        <div class="modal-box" id="confirmModalBox">
            <h3 class="modal-title">Konfirmasi Tindakan</h3>
            <p class="modal-text" id="confirmModalText">Apakah Anda yakin?</p>
            <div class="modal-actions">
                <button class="modal-btn cancel" id="confirmModalCancel">Batal</button>
                <button class="modal-btn confirm" id="confirmModalOk">OK</button>
            </div>
        </div>
    </div>

    <div class="modal-overlay" id="statusModalOverlay">
        <div class="modal-box">
            <h3 class="modal-title">Ubah Status Meja: <span id="modalTableName"></span></h3>
            <p class="modal-text">Pilih status baru untuk meja ini.</p>
            <div class="status-options">
                <button class="status-option available" data-status="Tersedia">
                    <i class="fas fa-check-circle"></i> Tersedia
                </button>
                <button class="status-option occupied" data-status="Terisi">
                    <i class="fas fa-users"></i> Terisi
                </button>
                <button class="status-option booked" data-status="Reservasi">
                    <i class="fas fa-bookmark"></i> Reservasi
                </button>
            </div>
            <div class="modal-actions" style="margin-top: 20px;">
                <button class="modal-btn cancel" id="statusModalCancel">Batal</button>
            </div>
        </div>
    </div>
    
    <aside class="slide-in-panel" id="newOrderPanel">
        <div class="panel-header">
            <h2>New Order</h2>
            <button class="panel-close-btn" id="closeNewOrderPanel">&times;</button>
        </div>
        <div class="panel-body">
            <div class="order-type-selector">
                <button class="type-btn active" data-type="dine-in">Dine In</button>
                <button class="type-btn" data-type="reservation">Reservation</button>
            </div>
            <div class="order-content active" id="dineInContent">
                <div class="order-id-display">
                    Order ID: <strong><?= htmlspecialchars($order_id_baru) ?></strong>
                </div>
                <div class="customer-inputs">
                    <div class="input-group">
                        <label for="customerName">Customer Name</label>
                        <input type="text" id="customerName" placeholder="Enter Name">
                    </div>
                    <div class="input-group qty">
                        <label for="customerQty">Customer Qty</label>
                        <input type="number" id="customerQty" value="1" min="1">
                    </div>
                </div>
                <div class="table-area-selector">
                    <button class="area-tab active" data-area="indoor">Indoor</button>
                    <button class="area-tab" data-area="outdoor">Outdoor </button>
                </div>
                <div class="table-selection-area">
                    <div class="table-filters">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="tableSearchInput" placeholder="Search tables...">
                        </div>
                        <div class="status-filters">
                            <button class="status-filter active" data-status="all">All</button>
                            <button class="status-filter" data-status="Tersedia">Available</button>
                        </div>
                    </div>
                    <div class="table-grid-container">
                        <?php foreach ($daftar_meja as $meja): ?>
                            <?php
                                $tipe_meja = (strpos($meja['nomor_meja'], 'M') === 0) ? 'indoor' : 'outdoor';
                            ?>
                            <div class="table-item" 
                                data-table-id="<?= htmlspecialchars($meja['nomor_meja']) ?>"
                                data-table-type="<?= $tipe_meja ?>"
                                data-table-status="<?= htmlspecialchars($meja['status']) ?>">
                                <div class="table-name"><?= htmlspecialchars($meja['nomor_meja']) ?></div>
                                <div class="table-capacity"><?= htmlspecialchars($meja['jumlah_kursi']) ?> Persons</div>
                                <div class="table-radio">
                                    <input type="radio" name="selected_table" value="<?= htmlspecialchars($meja['nomor_meja']) ?>" id="table_<?= htmlspecialchars($meja['nomor_meja']) ?>" <?= $meja['status'] !== 'Tersedia' ? 'disabled' : '' ?>>
                                    <label for="table_<?= htmlspecialchars($meja['nomor_meja']) ?>"></label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="order-content" id="reservationContent" style="display: none;">
                <div class="customer-inputs">
                    <div class="input-group">
                        <label for="resCustomerName">Customer Name</label>
                        <input type="text" id="resCustomerName" placeholder="Enter Name">
                    </div>
                    <div class="input-group qty">
                        <label for="resCustomerQty">Customer Qty</label>
                        <input type="number" id="resCustomerQty" value="1" min="1">
                    </div>
                </div>

                <div class="input-group">
                    <label for="resPhoneNumber">Phone Number</label>
                    <input type="tel" id="resPhoneNumber" placeholder="e.g., 08123456789">
                </div>
                
                <div class="customer-inputs" style="margin-top: 15px;">
                    <div class="input-group">
                        <label for="resDate">Date</label>
                        <input type="date" id="resDate" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="input-group">
                        <label for="resTime">Time</label>
                        <input type="time" id="resTime">
                    </div>
                </div>
                
                <div class="table-area-selector">
                    <button class="area-tab active" data-area="indoor">Indoor</button>
                    <button class="area-tab" data-area="outdoor">Outdoor </button>
                </div>
                <div class="table-selection-area">
                    <div class="table-filters">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="tableSearchInput" placeholder="Search tables...">
                        </div>
                        <div class="status-filters">
                            <button class="status-filter active" data-status="all">All</button>
                            <button class="status-filter" data-status="Tersedia">Available</button>
                        </div>
                    </div>
                    <div class="table-grid-container" id='reservationTableGrid'>
                        <?php foreach ($daftar_meja as $meja): ?>
                            <?php
                                $tipe_meja = (strpos($meja['nomor_meja'], 'M') === 0) ? 'indoor' : 'outdoor';
                            ?>
                            <div class="table-item" 
                                data-table-id="<?= htmlspecialchars($meja['nomor_meja']) ?>"
                                data-table-type="<?= $tipe_meja ?>"
                                data-table-status="<?= htmlspecialchars($meja['status']) ?>">
                                <div class="table-name"><?= htmlspecialchars($meja['nomor_meja']) ?></div>
                                <div class="table-capacity"><?= htmlspecialchars($meja['jumlah_kursi']) ?> Persons</div>
                                <div class="table-radio">
                                    <input type="radio" name="selected_reservation_table" value="<?= htmlspecialchars($meja['nomor_meja']) ?>" id="res_table_<?= htmlspecialchars($meja['nomor_meja']) ?>">
                                    <label for="res_table_<?= htmlspecialchars($meja['nomor_meja']) ?>"></label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="panel-footer">
            <button class="panel-btn cancel" id="cancelNewOrder">Cancel</button>
            <button class="panel-btn confirm" id='btnChoose'>Choose Menu</button>
            <button class="panel-btn confirm" id="btnSaveReservation" style="display: none;">Save Reservation</button>
        </div>
    </aside>


    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- Variabel Global ---
        let currentOrder = {};      // Daftar item menu yang dipesan

        // --- Elemen DOM ---
        const dashboardButton = document.getElementById('dashboard');
        const newOrderButton = document.getElementById('newOrderBtn');
        const btnChoose = document.getElementById('btnChoose');
        const saveOrderBtn = document.querySelector('.btn-save-order'); // Tombol Save Order
        const confirmModalOverlay = document.getElementById('confirmModalOverlay');
        const confirmModalText = document.getElementById('confirmModalText');
        const confirmModalCancel = document.getElementById('confirmModalCancel');
        const confirmModalOk = document.getElementById('confirmModalOk');
        const serveButtons = document.querySelectorAll('.btn-serve-confirm');
        const newOrderPanel = document.getElementById('newOrderPanel');
        const closeNewOrderPanel = document.getElementById('closeNewOrderPanel');
        const dashboardView = document.getElementById('dashboardView');
        const chooseMenuView = document.getElementById('chooseMenuView');
        const orderItemsList = document.getElementById('orderItemsList');
        const totalBillDisplay = document.getElementById('totalBillDisplay');
        const menuItems = document.querySelectorAll('.menu-item');
        const detailTableIdDisplay = document.getElementById('detailTableIdDisplay');
        const detailCustomerNameDisplay = document.getElementById('detailCustomerNameDisplay');
        const customerNameInput = document.getElementById('customerName');
        const dineInForm = document.getElementById('dineInContent');
        const orderIdDisplaySmall = document.getElementById('orderIdDisplay');
        const areaTabs = document.querySelectorAll('.area-tab');
        const statusFilters = document.querySelectorAll('.status-filters button');
        const searchInput = document.getElementById('tableSearchInput');
        const allTableItems = document.querySelectorAll('.table-item');
        const cancelOrder = document.getElementById('cancelNewOrder');
        const dineInBtn = document.querySelector('.type-btn[data-type="dine-in"]');
        const reservationBtn = document.querySelector('.type-btn[data-type="reservation"]');
        const reservationContent = document.getElementById('reservationContent');
        const btnSaveReservation = document.getElementById('btnSaveReservation');
        const reservationView = document.getElementById('reservationView');
        const navReservationsBtn = document.getElementById('navReservationsBtn');
        const viewAllReservationsBtn = document.getElementById('viewAllReservationsBtn');
        const tableManagementView = document.getElementById('tableManagementView'); 
        const statusModalOverlay = document.getElementById('statusModalOverlay');
        const modalTableName = document.getElementById('modalTableName');
        const statusModalCancel = document.getElementById('statusModalCancel');
        const statusOptions = document.querySelectorAll('.status-option');

        // --- Fungsi Utilitas ---
        const formatRupiah = (number) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(number);
        const closePanel = () => newOrderPanel.classList.remove('active');  
        const showChooseMenuView = () => {
            dashboardView.style.display = 'none';
            chooseMenuView.style.display = 'flex';
        };

        const showDashboardView = () => {
            if (dashboardView) dashboardView.style.display = 'flex';
            if (chooseMenuView) chooseMenuView.style.display = 'none';

            // Mengosongkan detail pesanan yang belum disimpan
            currentOrder = {}; 
            // Anda bisa panggil fungsi update sidebar jika ada, untuk membersihkan tampilan
            if (typeof updateOrderSidebar === "function") {
                updateOrderSidebar();
            }
        };

        function showView(viewToShow) {
                dashboardView.style.display = 'none';
                chooseMenuView.style.display = 'none';
                reservationView.style.display = 'none';
                tableManagementView.style.display = 'none'; 
                
                if (viewToShow === 'dashboard') dashboardView.style.display = 'flex';
                if (viewToShow === 'chooseMenu') chooseMenuView.style.display = 'flex';
                if (viewToShow === 'reservations') reservationView.style.display = 'flex';
                if (viewToShow === 'tables') tableManagementView.style.display = 'block';
        }

        function showConfirmationModal(orderId) {
        if (!confirmModalOverlay) return;
        confirmModalText.innerHTML = `Anda yakin ingin menyelesaikan pesanan <strong>#${orderId}</strong>?<br>Pesanan akan hilang dari daftar ini.`;
        confirmModalOverlay.classList.add('active');
        confirmModalOk.onclick = () => {
            hideConfirmationModal();
            processServeOrder(orderId);
            };
        }
        function showConfirmDeleteReservationModal(text, onConfirm) {
            confirmModalText.innerHTML = text;
            actionToConfirm = onConfirm;
            confirmModalOverlay.classList.add('active');
        }
        function hideConfirmationModal() {
            if (confirmModalOverlay) confirmModalOverlay.classList.remove('active');
        }

        function processServeOrder(orderId) {
            const formData = new FormData();
            formData.append('id_pesanan', orderId);

            fetch('actions/serve_order.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Gunakan alert biasa untuk notifikasi sukses
                    alert(data.message);
                    location.reload();
                } else {
                    alert('Gagal: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Tidak dapat terhubung ke server.');
            });
        }

        function updateOrderSidebar() {
            orderItemsList.innerHTML = '';
            let totalBill = 0;

            for (const menuId in currentOrder) {
                const item = currentOrder[menuId];
                const subtotal = item.price * item.quantity;
                totalBill += subtotal;

                const itemCard = document.createElement('div');
                itemCard.className = 'order-item-card';
                itemCard.setAttribute('data-id', menuId);
                
                itemCard.innerHTML = `
                    <div class="item-info">
                        <strong>${item.name}</strong>
                        <span>${formatRupiah(item.price)}</span>
                    </div>
                    <div class="item-controls">
                        <button class="btn-qty minus" data-id="${menuId}">-</button>
                        <span class="qty">${item.quantity}</span>
                        <button class="btn-qty plus" data-id="${menuId}">+</button>
                    </div>
                    <strong class="item-subtotal">${formatRupiah(subtotal)}</strong>
                    <button class="btn-remove-item" data-id="${menuId}">&times;</button>
                `;
                orderItemsList.appendChild(itemCard);
            }
            totalBillDisplay.textContent = formatRupiah(totalBill);
        }

        function filterTables() {
            const activeArea = document.querySelector('.area-tab.active').dataset.area;
            const activeStatus = document.querySelector('.status-filters button.active').dataset.status;
            const searchTerm = searchInput.value.toLowerCase();
            
            let outdoorAvailableCount = 0;

            allTableItems.forEach(item => {
                const tableType = item.dataset.tableType;
                const tableStatus = item.dataset.tableStatus;
                const tableName = item.querySelector('.table-name').textContent.toLowerCase();

                const isAreaMatch = tableType === activeArea;
                const isStatusMatch = activeStatus === 'all' || tableStatus === activeStatus;
                const isSearchMatch = tableName.includes(searchTerm);

                if (isAreaMatch && isStatusMatch && isSearchMatch) {
                    item.style.display = 'flex';
                    if (tableType === 'outdoor' && tableStatus === 'Tersedia') {
                        outdoorAvailableCount++;
                    }
                } else {
                    item.style.display = 'none';
                }
            });

        }

        // BARU: Fungsi untuk memproses penghapusan reservasi
        function processDeleteReservation(reservationId) {
            const formData = new FormData();
            formData.append('id_reservasi', reservationId);

            fetch('actions/delete_reservation.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message); // Tampilkan pesan dari server
                if (data.success) {
                    window.location.reload(); // Muat ulang halaman untuk update daftar
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan koneksi.');
            });
        }

        function showStatusModal(tableId) {
            selectedTableId = tableId;
            modalTableName.textContent = tableId;
            statusModalOverlay.classList.add('active');
        }

        function hideStatusModal() {
            statusModalOverlay.classList.remove('active');
            selectedTableId = null;
        }

        function updateTableStatus(tableId, newStatus) {
            const formData = new FormData();
            formData.append('nomor_meja', tableId);
            formData.append('status', newStatus);

            fetch('actions/update_table_status.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // === PERBAIKAN DI SINI ===
                    // Ambil tanggal yang sedang aktif dari URL
                    const urlParams = new URLSearchParams(window.location.search);
                    const activeDate = urlParams.get('tanggal');

                    // Refresh halaman dengan menyertakan kembali parameter view dan tanggal
                    let reloadUrl = 'pelayan-dashboard.php?view=tables';
                    if (activeDate) {
                        reloadUrl += '&tanggal=' + activeDate;
                    }
                    window.location.href = reloadUrl;

                } else {
                    alert('Gagal mengubah status: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan koneksi.');
            });
        }


        
        // --- Event Listeners ---
        dashboardButton.addEventListener('click', (e) => {
            e.preventDefault();
            window.location.href = 'pelayan-dashboard.php'; // Kembali ke dashboard utama
        });
        
        navReservationsBtn.addEventListener('click', (e) => {
            e.preventDefault();
            // Arahkan ke halaman dengan parameter view=reservations
            window.location.href = 'pelayan-dashboard.php?view=reservations';
        });

        navTableBtn.addEventListener('click', (e) => {
            e.preventDefault();
            window.location.href = 'pelayan-dashboard.php?view=tables';
        }); 

        if (tableManagementView) {
            const floorTabs = tableManagementView.querySelectorAll('.tm-floor-btn');
            const maps = tableManagementView.querySelectorAll('.tm-table-map');
            floorTabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    floorTabs.forEach(t => t.classList.remove('active'));
                    maps.forEach(m => m.classList.remove('active'));
                    this.classList.add('active');
                    const targetMapId = this.dataset.target;
                    document.getElementById(targetMapId).classList.add('active');
                });
            });
            tableManagementView.addEventListener('click', function(e) {
                const tableWrapper = e.target.closest('.tm-table-wrapper');
                if (tableWrapper) {
                    const tableDiv = tableWrapper.querySelector('.tm-table');
                    const tableName = tableDiv.querySelector('.tm-table-name').textContent;
                    showStatusModal(tableName);
                }
            });
        }   

        statusModalCancel.addEventListener('click', hideStatusModal);

        statusOptions.forEach(button => {
            button.addEventListener('click', function() {
                const newStatus = this.dataset.status;
                if (selectedTableId) {
                    updateTableStatus(selectedTableId, newStatus);
                }
                hideStatusModal();
            });
        });

        

        // Listener untuk tab Dine In
        dineInBtn.addEventListener('click', () => {
            dineInBtn.classList.add('active');
            reservationBtn.classList.remove('active');
            dineInContent.style.display = 'block';
            reservationContent.style.display = 'none';
            
            // Tampilkan tombol yang sesuai
            btnChoose.style.display = 'block';
            btnSaveReservation.style.display = 'none';
        });
        // Listener untuk tab Reservation
        reservationBtn.addEventListener('click', () => {
            reservationBtn.classList.add('active');
            dineInBtn.classList.remove('active');
            reservationContent.style.display = 'block';
            dineInContent.style.display = 'none';

            // Tampilkan tombol yang sesuai
            btnChoose.style.display = 'none';
            btnSaveReservation.style.display = 'block';
        });
        btnSaveReservation.addEventListener('click', function() {
            const resName = document.getElementById('resCustomerName').value.trim();
            const resQty = document.getElementById('resCustomerQty').value;
            const resPhone = document.getElementById('resPhoneNumber').value.trim();
            const resDate = document.getElementById('resDate').value;
            const resTime = document.getElementById('resTime').value;
            
            // Ambil meja yang dipilih dari form reservasi
            const selectedTableRadio = reservationContent.querySelector('input[name="selected_reservation_table"]:checked');

            if (!resName || !resQty || !resPhone || !resDate || !resTime || !selectedTableRadio) {
                alert('Semua field harus diisi, termasuk memilih meja!');
                return;
            }

            const resTable = selectedTableRadio.value;

            const formData = new FormData();
            formData.append('nama_pelanggan', resName);
            formData.append('jumlah_orang', resQty);
            formData.append('nomor_telepon', resPhone);
            formData.append('tanggal_reservasi', resDate);
            formData.append('jam_reservasi', resTime);
            formData.append('nomor_meja', resTable); // Kirim nomor meja
            
            fetch('actions/save_reservation.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message); // Tampilkan pesan dari server
                if (data.success) {
                    document.getElementById('newOrderPanel').classList.remove('active');
                    window.location.reload();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan koneksi.');
            });
        });

        newOrderButton.addEventListener('click', (e) => { e.preventDefault(); newOrderPanel.classList.add('active'); });
        closeNewOrderPanel.addEventListener('click', closePanel);
        cancelOrder.addEventListener('click',closePanel);
        serveButtons.forEach(button => {
        button.addEventListener('click', function() {
            const orderId = this.dataset.id;

            // Tampilkan modal kustom
            showConfirmationModal(orderId);
        });
        });
        if (confirmModalCancel) confirmModalCancel.addEventListener('click', hideConfirmationModal);
        if (confirmModalOverlay) confirmModalOverlay.addEventListener('click', (e) => {
            if (e.target === confirmModalOverlay) hideConfirmationModal();
        });

        


        menuItems.forEach(item => {
            item.addEventListener('click', function() {
                if (this.classList.contains('out-of-stock')) return;
                const menuId = this.dataset.id;
                const menuName = this.dataset.nama;
                const menuPrice = parseFloat(this.dataset.harga);

                if (!currentOrder[menuId]) {
                    currentOrder[menuId] = { name: menuName, price: menuPrice, quantity: 1 };
                } else {
                    currentOrder[menuId].quantity++;
                }
                updateOrderSidebar();
            });
        });

        orderItemsList.addEventListener('click', function(e) {
            const target = e.target;
            const menuId = target.dataset.id;

            if (!menuId || !currentOrder[menuId]) return;

            if (target.classList.contains('plus')) {
                currentOrder[menuId].quantity++;
            } else if (target.classList.contains('minus')) {
                currentOrder[menuId].quantity--;
                if (currentOrder[menuId].quantity <= 0) {
                    delete currentOrder[menuId];
                }
            } else if (target.classList.contains('btn-remove-item')) {
                delete currentOrder[menuId];
            }
            
            updateOrderSidebar();
        });
        
        btnChoose.addEventListener('click', (e) => {
            const customerName = customerNameInput.value.trim();
            const selectedTableRadio = dineInForm.querySelector('input[name="selected_table"]:checked');

            if (!customerName) {
                alert('Silakan masukkan nama pelanggan.');
                return;
            }
            if (!selectedTableRadio) {
                alert('Silakan pilih meja.');
                return;
            }
            
            detailCustomerNameDisplay.textContent = customerName;
            detailTableIdDisplay.textContent = selectedTableRadio.value;

            showChooseMenuView();
            closePanel();
        });

        // Event listener untuk tab area (Indoor/Outdoor)
        areaTabs.forEach(tab => {
            tab.addEventListener('click', () => {
                areaTabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                filterTables();
            });
        });

        // Event listener untuk filter status (All/Available)
        statusFilters.forEach(filter => {
            filter.addEventListener('click', () => {
                statusFilters.forEach(f => f.classList.remove('active'));
                filter.classList.add('active');
                filterTables();
            });
        });

        // Event listener untuk kotak pencarian
        searchInput.addEventListener('keyup', filterTables);

        // Panggil filter sekali saat halaman dimuat untuk inisialisasi
        filterTables();
        saveOrderBtn.addEventListener('click', function() {
            // Cek jika tidak ada item di pesanan
            if (Object.keys(currentOrder).length === 0) {
                alert('Tidak ada item dalam pesanan. Silakan pilih menu.');
                return;
            }

            // Kumpulkan semua data yang akan dikirim
            const orderData = {
                orderId: orderIdDisplaySmall.dataset.orderId,
                tableId: detailTableIdDisplay.textContent,
                customerName: detailCustomerNameDisplay.textContent,
                items: currentOrder
            };

            // Kirim data ke server menggunakan fetch
            fetch('actions/save_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(orderData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message); // Tampilkan pesan sukses
                    window.location.href = 'pelayan-dashboard.php'; // Kembali ke dashboard
                } else {
                    alert('Gagal menyimpan pesanan: ' + data.message); // Tampilkan pesan error
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan saat menghubungi server.');
            });
        });

        const initialView = '<?= $active_view ?>';
        showView(initialView);
        document.querySelectorAll('.nav-item').forEach(btn => btn.classList.remove('active'));
        if (initialView === 'dashboard') navDashboardBtn.classList.add('active');
        if (initialView === 'reservations') navReservationsBtn.classList.add('active');
        if (initialView === 'tables') navTableBtn.classList.add('active');

        reservationView.addEventListener('click', function(e) {
            const deleteButton = e.target.closest('.btn-delete-reservation');
            if (deleteButton) {
                const reservationId = deleteButton.dataset.id;
                const confirmationText = `Anda yakin ingin menghapus reservasi <strong>#${reservationId}</strong>? Tindakan ini tidak dapat dibatalkan.`;
                showConfirmDeleteReservationModal(confirmationText, () => processDeleteReservation(reservationId));
            }
        });

        confirmModalOk.addEventListener('click', () => {
            if (typeof actionToConfirm === 'function') {
                actionToConfirm();
            }
            hideConfirmationModal();
        });
        confirmModalCancel.addEventListener('click', hideConfirmationModal);
        
        
        // =======================================================
        // ========= FUNGSI BARU: SAVE ORDER =====================
        // =======================================================
    });
    </script>

</body>
</html>