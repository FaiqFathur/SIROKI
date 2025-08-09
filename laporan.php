<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIROKI - Owner Reports</title>
    <link rel="stylesheet" href="assets/css/reports-style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Kaisei+HarunoUmi:wght@400;500;700&display=swap" rel="stylesheet">
</head>
<body>
    <?php
        date_default_timezone_set('Asia/Jakarta');
        $selected_date = isset($_GET['report_date']) ? $_GET['report_date'] : date('Y-m-d');
        $current_display_date = date('d/m/Y', strtotime($selected_date));
        $current_sql_date = $selected_date;

        include 'config/database.php';

        if (!isset($conn) || $conn->connect_error) {
            die("Koneksi database gagal atau objek koneksi tidak tersedia dari database.php: " . ($conn->connect_error ?? ''));
        }

        // --- QUERY FOR TODAY'S REVENUE ---
        $sql_revenue = "
            SELECT SUM(dp.harga_saat_pesan) AS todays_revenue
            FROM detail_pesanan dp
            JOIN pesanan p ON dp.id_pesanan = p.id_pesanan
            WHERE DATE(p.tanggal_pesanan) = ? AND p.status_pesanan = 'Dibayar'
        ";
        $stmt_revenue = $conn->prepare($sql_revenue);
        if ($stmt_revenue === false) { $conn->close(); die("Prepare statement for revenue failed: " . $conn->error); }
        $stmt_revenue->bind_param("s", $current_sql_date); // <--- Make sure this uses $current_sql_date
        $stmt_revenue->execute();
        $result_revenue = $stmt_revenue->get_result();
        $row_revenue = $result_revenue->fetch_assoc();
        $todays_revenue = $row_revenue['todays_revenue'] ?? 0;
        $stmt_revenue->close();

        // --- QUERY FOR TOTAL TRANSACTION ---
        $sql_transactions = "
            SELECT COUNT(id_pesanan) AS total_transactions
            FROM pesanan
            WHERE DATE(tanggal_pesanan) = ? AND status_pesanan = 'Dibayar'
        ";
        $stmt_transactions = $conn->prepare($sql_transactions);
        if ($stmt_transactions === false) { $conn->close(); die("Prepare statement for transactions failed: " . $conn->error); }
        $stmt_transactions->bind_param("s", $current_sql_date); // <--- Make sure this uses $current_sql_date
        $stmt_transactions->execute();
        $result_transactions = $stmt_transactions->get_result();
        $row_transactions = $result_transactions->fetch_assoc();
        $total_transactions = $row_transactions['total_transactions'] ?? 0;
        $stmt_transactions->close();

        // --- QUERY FOR TRANSACTION DETAILS ---
        $sql_table_details = "
            SELECT
                p.id_pesanan AS Kode_Pesanan,
                pg.nama_pegawai AS Nama_Pelayan,
                SUM(dp.harga_saat_pesan) AS Total_Pesanan_Per_Order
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
        $stmt_table_details = $conn->prepare($sql_table_details);
        if ($stmt_table_details === false) { $conn->close(); die("Prepare statement for table details failed: " . $conn->error); }
        $stmt_table_details->bind_param("s", $current_sql_date); // <--- Make sure this uses $current_sql_date
        $stmt_table_details->execute();
        $result_table_details = $stmt_table_details->get_result();
        $conn->close();
    ?>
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
            <h2>Laporan Hari Ini (<?= $current_display_date ?>)</h2>
        </div>
        <div class="dashboard-stats">
            <div class="stat-box">
                <p class="stat-title">Todays Revenue</p>
                <p class="stat-value">Rp <?= number_format($todays_revenue, 0, ',', '.') ?>,00</p>
            </div>
            <div class="stat-box">
                <p class="stat-title">Total Transaction</p>
                <p class="stat-value"><?= $total_transactions ?></p>
            </div>
        </div>
        <div class="green-bar2">
            <h2>Rincian Transaksi Hari Ini</h2>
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
                    <?php
                    if ($result_table_details->num_rows > 0) { //
                        while($row_detail = $result_table_details->fetch_assoc()) { //
                            $kode_pesanan_display = htmlspecialchars($row_detail['Kode_Pesanan']);
                            $pelayan_display = htmlspecialchars($row_detail['Nama_Pelayan']);
                            $total_pesanan_display = "Rp " . number_format($row_detail['Total_Pesanan_Per_Order'], 0, ',', '.') . ",00";
                    ?>
                            <tr>
                                <td><?= $kode_pesanan_display ?></td>
                                <td><?= $pelayan_display ?></td>
                                <td><?= $total_pesanan_display ?></td>
                            </tr>
                    <?php
                        }
                    } else {
                        echo "<tr><td colspan='3' class='no-transaction-message' style='text-align: center;'>Belum ada transaksi hari ini</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
        <div class="green-bar3">
            <h2>Arsip Laporan</h2>
        </div>
        <div class="report-selection-container">
            <div class="date-picker-area">
                <label for="reportDate">Pilih Tanggal:</label>
                <div class="date-input-wrapper">
                    <input type="date" id="reportDate" name="reportDate" value="<?= htmlspecialchars($selected_date); ?>">
                    <span class="date-format-hint">MM/DD/YYYY</span>
                </div>
                <button class="lihat-laporan-btn" id="lihatLaporanBtn">Lihat Laporan</button>
            </div>
            <div class="navigation-buttons-footer">
                <a href="owner-dashboard.php" class="nav-btn-footer-link">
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
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const lihatLaporanBtn = document.getElementById('lihatLaporanBtn');
            const reportDateInput = document.getElementById('reportDate');
            lihatLaporanBtn.addEventListener('click', function() {
                const selectedDate = reportDateInput.value;
                if (selectedDate) {
                    const reportUrl = `owner-reports.php?report_date=${selectedDate}`;
                    window.location.href = reportUrl;
                } else {
                    alert('Mohon pilih tanggal terlebih dahulu.');
                }
            });
        });
    </script>
</body>
</html>