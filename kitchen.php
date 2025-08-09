<?php
session_start();
// Lindungi halaman ini, hanya untuk Koki
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Koki') {
    header('Location: index.php');
    exit();
}

require 'config/database.php';

// Menentukan filter status berdasarkan tab yang aktif
$filter_status_sql = "";
$status_aktif = $_GET['status'] ?? 'all'; // Default 'all'
$status_array = [];

if ($status_aktif == 'cooking') {
    $filter_status_sql = "WHERE p.status_pesanan = 'Diproses'";
    $status_array = ['Diproses'];
} elseif ($status_aktif == 'ready') {
    $filter_status_sql = "WHERE p.status_pesanan = 'Selesai'";
    $status_array = ['Selesai'];
} else {
    $filter_status_sql = "WHERE p.status_pesanan IN ('Dipesan', 'Diproses')";
    $status_array = ['Dipesan', 'Diproses'];
}

// Query 1: Mengambil data pesanan utama (FIFO)
$sql_pesanan = "SELECT 
                    p.id_pesanan,
                    p.nomor_meja,
                    p.status_pesanan,
                    SUM(dp.jumlah) as total_item
                FROM pesanan p
                JOIN detail_pesanan dp ON p.id_pesanan = dp.id_pesanan
                {$filter_status_sql}
                GROUP BY p.id_pesanan
                ORDER BY p.tanggal_pesanan ASC";
$stmt_pesanan = $pdo->query($sql_pesanan);
$daftar_pesanan = $stmt_pesanan->fetchAll();

// Query 2: Mengambil SEMUA item detail untuk pesanan yang relevan
$order_ids = array_column($daftar_pesanan, 'id_pesanan');
$semua_item = [];

if (!empty($order_ids)) {
    // Membuat placeholder untuk query IN (...)
    $placeholders = implode(',', array_fill(0, count($order_ids), '?'));
    
    $sql_items = "SELECT 
                    dp.id_pesanan,
                    m.nama_menu,
                    dp.jumlah
                  FROM detail_pesanan dp
                  JOIN menu m ON dp.id_menu = m.id_menu
                  WHERE dp.id_pesanan IN ($placeholders)";
                  
    $stmt_items = $pdo->prepare($sql_items);
    $stmt_items->execute($order_ids);
    $items_result = $stmt_items->fetchAll();

    // Mengelompokkan item berdasarkan id_pesanan
    foreach ($items_result as $item) {
        $semua_item[$item['id_pesanan']][] = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dapur Koki - SIROKI</title>
    <link rel="stylesheet" href="assets/css/kitchen-style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Kaisei+HarunoUmi:wght@400;500;700&display=swap" rel="stylesheet">
    </head>
<body>
    <div class="koki-container">
        <header class="koki-header">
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
                    <strong class="user-name"><?= htmlspecialchars($_SESSION['username'] ?? 'Steven William') ?></strong>
                    <small class="user-role"><?= htmlspecialchars($_SESSION['role'] ?? 'Koki') ?></small>
                </div>
            </div>
        </header>

        <nav class="koki-nav">
            <a href="?status=all" class="<?= $status_aktif == 'all' ? 'active' : '' ?>">All Order</a>
            <a href="?status=cooking" class="<?= $status_aktif == 'cooking' ? 'active' : '' ?>">Cooking Process</a>
            <a href="?status=ready" class="<?= $status_aktif == 'ready' ? 'active' : '' ?>">Ready to Serve</a>
        </nav>
        <div class="koki-main-content">
            <main class="order-grid">
                <?php
                    // Menghitung jumlah pesanan yang ada di dalam antrian
                    $jumlah_antrian = count($daftar_pesanan);
                ?>
                <h2 class="queue-title"><?= $jumlah_antrian ?> ORDER ON QUEUE</h2>
                <div class="grid-container">
                    <?php if (empty($daftar_pesanan)): ?>
                        <p class="no-orders">Tidak ada pesanan dalam antrian.</p>
                    <?php else: ?>
                        <?php foreach ($daftar_pesanan as $pesanan): ?>
                            <div class="order-card-wrapper">
                                <?php
                                // Logika untuk menentukan status berikutnya
                                $current_status = $pesanan['status_pesanan'];
                                $next_status = '';
                                if ($current_status == 'Dipesan') {
                                    $next_status = 'Diproses';
                                } elseif ($current_status == 'Diproses') {
                                    $next_status = 'Selesai';
                                }
                                ?>

                                <?php if ($next_status != ''): // Tampilkan tombol Update hanya jika ada status berikutnya ?>
                                    <div class="update-form"> <button type="button" class="btn-update"
                                                data-order-id="<?= htmlspecialchars($pesanan['id_pesanan']) ?>"
                                                data-table-name="<?= htmlspecialchars($pesanan['nomor_meja']) ?>"
                                                data-current-status="<?= htmlspecialchars($pesanan['status_pesanan']) ?>">
                                            Update
                                        </button>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="order-card">
                                    <div class="card-header">
                                        <div class="table-info">
                                            <div class="table-icon">
                                                <span><?= htmlspecialchars(substr($pesanan['nomor_meja'], 0, 3)) ?></span>
                                            </div>
                                            <h3>Meja <?= htmlspecialchars($pesanan['nomor_meja']) ?></h3>
                                        </div>
                                        <button class="btn-detail" 
                                                data-order-id="<?= htmlspecialchars($pesanan['id_pesanan']) ?>"
                                                data-table-name="<?= htmlspecialchars($pesanan['nomor_meja']) ?>"
                                                data-items='<?= json_encode($semua_item[$pesanan['id_pesanan']] ?? []) ?>'>
                                            Detail
                                        </button>
                                    </div>
                                    <div class="card-body">
                                        <p class="item-count"><?= $pesanan['total_item'] ?> Items</p>
                                        <div class="item-list">
                                            <?php
                                            // Ambil daftar item untuk pesanan saat ini
                                            $items_pesanan_ini = $semua_item[$pesanan['id_pesanan']] ?? [];
                                            
                                            // Ambil 2 item pertama untuk ditampilkan
                                            $items_to_show = array_slice($items_pesanan_ini, 0, 2);
                                            
                                            foreach ($items_to_show as $item):
                                            ?>
                                                <span>▶ <?= htmlspecialchars($item['nama_menu']) ?> (<?= $item['jumlah'] ?>x)</span><br>
                                            <?php 
                                            endforeach; 

                                            // Tampilkan pesan jika ada lebih dari 2 item
                                            $sisa_item = count($items_pesanan_ini) - 2;
                                            if ($sisa_item > 0) {
                                                echo "<em>... dan $sisa_item menu lainnya</em>";
                                            }
                                            ?>
                                        </div>
                                    </div>
                                    <div class="card-footer">
                                        <span class="order-id-label"><?= htmlspecialchars($pesanan['id_pesanan']) ?></span>
                                        
                                        <?php
                                        // Mengatur class untuk label status berdasarkan status pesanan
                                        $status_class = '';
                                        if ($current_status == 'Diproses') {
                                            $status_class = 'cooking';
                                        } elseif ($current_status == 'Selesai') {
                                            $status_class = 'ready';
                                        }
                                        ?>
                                        <span class="order-status-label <?= $status_class ?>">
                                            <?= $current_status == 'Diproses' ? 'Cooking Process' : ($current_status == 'Selesai' ? 'Ready to Serve' : 'New Order') ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </main>
            <aside class="detail-panel" id="detailPanel">
                <button class="panel-close" id="panelCloseBtn">&times;</button>
                <h2 class="panel-title">ORDER DETAIL</h2>
                <div class="panel-content">
                    <div class="modal-header">
                        <span class="order-id-label" id="detailPanelOrderId"></span>
                    </div>
                    <div class="modal-body">
                        <div class="modal-table-info">
                            <div class="table-icon" id="detailPanelTableIcon"></div>
                            <h3 id="detailPanelTableName"></h3>
                        </div>
                        <div id="detailPanelItemList" class="modal-item-list">
                            </div>
                        <div class="notes-section">
                            <label for="catatan">Catatan :</label>
                            <textarea id="catatan" rows="4" readonly></textarea>
                        </div>
                    </div>
                </div>
            </aside>
            <aside class="detail-panel" id="updatePanel">
                <button class="panel-close" id="updatePanelCloseBtn">&times;</button>
                <h2 class="panel-title">UPDATE STATUS</h2>

                <form action="actions/update_status_pesanan.php" method="POST" class="panel-content">

                    <div class="modal-header">
                        <span class="order-id-label" id="updatePanelOrderId"></span>
                    </div>

                    <div class="modal-body">
                        <div class="modal-table-info">
                            <div class="table-icon" id="updatePanelTableIcon"></div>
                            <h3 id="updatePanelTableName"></h3>
                        </div>

                        <div class="status-options">
                            <p>Pilih status berikutnya:</p>
                            <label>
                                <input type="radio" name="status_baru" value="Diproses" required>
                                Cooking Process
                            </label>
                            <label>
                                <input type="radio" name="status_baru" value="Selesai" required>
                                Ready To Serve
                            </label>
                        </div>
                    </div>

                    <div class="panel-footer">
                        <input type="hidden" name="id_pesanan" id="id_pesanan_update" value="">

                        <button type="submit" class="btn-submit-update">UPDATE</button>
                    </div>
                </form>
            </aside>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // --- Referensi Elemen ---
            const mainContent = document.querySelector('.koki-main-content'); 
            
            // Elemen Panel Detail
            const detailPanel = document.getElementById('detailPanel');
            const panelCloseBtn = document.getElementById('panelCloseBtn');
            const detailButtons = document.querySelectorAll('.btn-detail');

            // Elemen Panel Update (BARU)
            const updatePanel = document.getElementById('updatePanel');
            const updatePanelCloseBtn = document.getElementById('updatePanelCloseBtn');
            const updateButtons = document.querySelectorAll('.btn-update'); // Target tombol update baru
            const updateFormOrderId = document.getElementById('id_pesanan_update');
            const updatePanelOrderId = document.getElementById('updatePanelOrderId');
            const updatePanelTableIcon = document.getElementById('updatePanelTableIcon');
            const updatePanelTableName = document.getElementById('updatePanelTableName');
            const radioStatusOptions = document.querySelectorAll('.status-options input[name="status_baru"]');


            // --- Fungsi Buka/Tutup Panel ---

            function closeAllPanels() {
                mainContent.classList.remove('show-detail-panel');
                detailPanel.classList.remove('active');
                updatePanel.classList.remove('active'); // Pastikan panel update juga tertutup
            }

            // --- Logika untuk Tombol Detail ---
            detailButtons.forEach(button => {
                button.addEventListener('click', function() {
                    closeAllPanels(); // Tutup panel lain jika terbuka

                    // Logika untuk mengisi panel detail (kode Anda yang sudah ada)
                    // ... (Kode untuk mengisi panel detail tidak perlu diubah) ...
                    const panelOrderId = document.getElementById('detailPanelOrderId');
                    const panelTableIcon = document.getElementById('detailPanelTableIcon');
                    const panelTableName = document.getElementById('detailPanelTableName');
                    const panelItemList = document.getElementById('detailPanelItemList');
                    
                    panelOrderId.textContent = this.dataset.orderId;
                    panelTableIcon.textContent = this.dataset.tableName.substring(0, 3);
                    panelTableName.textContent = 'Meja ' + this.dataset.tableName;
                    const items = JSON.parse(this.dataset.items);
                    panelItemList.innerHTML = '';
                    items.forEach(item => {
                        const itemElement = document.createElement('span');
                        itemElement.innerHTML = `▶ ${item.nama_menu} <strong>${item.jumlah}x</strong>`;
                        panelItemList.appendChild(itemElement);
                    });
                    
                    mainContent.classList.add('show-detail-panel');
                    detailPanel.classList.add('active');
                });
            });

            // --- Logika untuk Tombol Update (BARU) ---
            updateButtons.forEach(button => {
                button.addEventListener('click', function() {
                    closeAllPanels(); // Tutup panel lain jika terbuka

                    // 1. Ambil data dari tombol update yang diklik
                    const orderId = this.dataset.orderId;
                    const tableName = this.dataset.tableName;
                    const currentStatus = this.dataset.currentStatus;

                    // 2. Isi info di panel update
                    updateFormOrderId.value = orderId; // PENTING: Mengisi hidden input di form
                    updatePanelOrderId.textContent = orderId;
                    updatePanelTableIcon.textContent = tableName.substring(0, 3);
                    updatePanelTableName.textContent = 'Meja ' + tableName;

                    // 3. Atur radio button mana yang harus dipilih
                    if (currentStatus === 'Dipesan') {
                        // Pilih 'Cooking Process'
                        document.querySelector('.status-options input[value="Diproses"]').checked = true;
                    } else if (currentStatus === 'Diproses') {
                        // Pilih 'Ready To Serve'
                        document.querySelector('.status-options input[value="Selesai"]').checked = true;
                    }

                    // 4. Tampilkan panel update
                    mainContent.classList.add('show-detail-panel');
                    updatePanel.classList.add('active');
                });
            });
            
            // --- Event Listener untuk Tombol Close ---
            panelCloseBtn.addEventListener('click', closeAllPanels);
            updatePanelCloseBtn.addEventListener('click', closeAllPanels);

            const updateForm = document.querySelector('#updatePanel form');
    
            updateForm.addEventListener('submit', function(event) {
                // 1. Hentikan perilaku default form (agar halaman tidak reload)
                event.preventDefault(); 
                
                const submitButton = this.querySelector('.btn-submit-update');
                const originalButtonText = submitButton.textContent;

                // Beri feedback visual ke pengguna bahwa proses sedang berjalan
                submitButton.textContent = 'MEMPERBARUI...';
                submitButton.disabled = true;

                // 2. Kumpulkan data dari form secara otomatis
                const formData = new FormData(this);

                // 3. Kirim data ke backend menggunakan Fetch API
                fetch(this.action, {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    // Periksa apakah respon dari server OK (status 200-299)
                    if (!response.ok) {
                        // Jika tidak, coba baca pesan error dari server
                        return response.json().then(err => { throw new Error(err.message || 'Terjadi kesalahan pada server.') });
                    }
                    return response.json(); // Ubah respon menjadi objek JSON
                })
                .then(data => {
                    // 4. Proses respon JSON dari server
                    if (data.success) {
                        // Jika server merespon sukses
                        alert(data.message); // Tampilkan pesan sukses
                        location.reload();   // Muat ulang halaman untuk melihat perubahan
                    } else {
                        // Jika server merespon gagal
                        alert('Gagal: ' + data.message);
                    }
                })
                .catch(error => {
                    // 5. Tangani jika ada error jaringan atau error lainnya
                    console.error('Error:', error);
                    alert('Tidak dapat terhubung ke server. ' + error.message);
                })
                .finally(() => {
                    // 6. Kembalikan tombol ke keadaan semula, baik berhasil maupun gagal
                    submitButton.textContent = originalButtonText;
                    submitButton.disabled = false;
                });
            });
        });
        </script>
</body>
</html>