<?php
session_start();
require_once 'configkoneksi.php';

$success = '';
$error = '';

// Proses reservasi baru dari customer
if($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_SESSION['kasir_id'])) {
    $nama_pembeli = clean_input($_POST['nama_pembeli']);
    $no_hp = clean_input($_POST['no_hp']);
    $email = clean_input($_POST['email']);
    $tanggal = clean_input($_POST['tanggal']);
    $jam = clean_input($_POST['jam']);
    $jumlah_orang = (int)$_POST['jumlah_orang'];
    
    // Validasi
    if(empty($nama_pembeli) || empty($no_hp) || empty($email) || empty($tanggal) || empty($jam) || $jumlah_orang < 1) {
        header("Location: index.php?error=Semua field harus diisi dengan benar");
        exit;
    }
    
    // Cek tanggal tidak boleh masa lalu
    if($tanggal < date('Y-m-d')) {
        header("Location: index.php?error=Tanggal reservasi tidak boleh kurang dari hari ini");
        exit;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Cek apakah pembeli sudah ada
        $stmt = $pdo->prepare("SELECT id_pembeli FROM pembeli WHERE email = ? OR no_hp = ?");
        $stmt->execute([$email, $no_hp]);
        $pembeli = $stmt->fetch();
        
        if($pembeli) {
            $id_pembeli = $pembeli['id_pembeli'];
            // Update data pembeli
            $stmt = $pdo->prepare("UPDATE pembeli SET nama_pembeli = ?, no_hp = ?, email = ? WHERE id_pembeli = ?");
            $stmt->execute([$nama_pembeli, $no_hp, $email, $id_pembeli]);
        } else {
            // Insert pembeli baru
            $stmt = $pdo->prepare("INSERT INTO pembeli (nama_pembeli, no_hp, email) VALUES (?, ?, ?)");
            $stmt->execute([$nama_pembeli, $no_hp, $email]);
            $id_pembeli = $pdo->lastInsertId();
        }
        
        // Cek apakah sudah ada reservasi pada tanggal dan jam yang sama
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM reservasi WHERE tanggal = ? AND jam = ? AND status != 'Ditolak'");
        $stmt->execute([$tanggal, $jam]);
        $existing = $stmt->fetch()['total'];
        
        if($existing >= 5) { // Maksimal 5 reservasi per slot waktu
            $pdo->rollBack();
            header("Location: index.php?error=Slot waktu tersebut sudah penuh. Silakan pilih waktu lain.");
            exit;
        }
        
        // Insert reservasi
        $stmt = $pdo->prepare("INSERT INTO reservasi (id_pembeli, tanggal, jam, jumlah_orang, status) VALUES (?, ?, ?, ?, 'Menunggu')");
        $stmt->execute([$id_pembeli, $tanggal, $jam, $jumlah_orang]);
        
        $pdo->commit();
        header("Location: index.php?success=1");
        exit;
        
    } catch(PDOException $e) {
        $pdo->rollBack();
        header("Location: index.php?error=Terjadi kesalahan sistem. Silakan coba lagi.");
        exit;
    }
}

// Cek login untuk admin
if(!isset($_SESSION['kasir_id'])) {
    header("Location: login.php");
    exit;
}

// Proses update status reservasi oleh admin
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $id_reservasi = (int)$_POST['id_reservasi'];
    $status = clean_input($_POST['status']);
    
    try {
        $stmt = $pdo->prepare("UPDATE reservasi SET status = ? WHERE id_reservasi = ?");
        $stmt->execute([$status, $id_reservasi]);
        $success = "Status reservasi berhasil diupdate!";
    } catch(PDOException $e) {
        $error = "Gagal mengupdate status reservasi.";
    }
}

// Ambil data reservasi dengan join
try {
    $stmt = $pdo->prepare("
        SELECT r.*, p.nama_pembeli, p.no_hp, p.email 
        FROM reservasi r 
        JOIN pembeli p ON r.id_pembeli = p.id_pembeli 
        ORDER BY r.tanggal DESC, r.jam DESC
    ");
    $stmt->execute();
    $reservations = $stmt->fetchAll();
} catch(PDOException $e) {
    $reservations = [];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Reservasi - Fukuzushi Restaurant</title>
    <link rel="stylesheet" href="assets/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 280px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-right: 1px solid rgba(255, 255, 255, 0.18);
            z-index: 1000;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 2rem;
            border-bottom: 1px solid rgba(102, 126, 234, 0.2);
            text-align: center;
        }
        
        .sidebar-logo {
            font-size: 1.5rem;
            font-weight: bold;
            background: linear-gradient(45deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }
        
        .sidebar-user {
            font-size: 0.9rem;
            color: #666;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 1rem 0;
        }
        
        .sidebar-menu li {
            margin: 0.5rem 0;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 1rem 2rem;
            color: #333;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            transform: translateX(5px);
        }
        
        .sidebar-menu i {
            margin-right: 0.75rem;
            width: 20px;
        }
        
        .main-content {
            margin-left: 280px;
            padding: 2rem;
        }
        
        .filters {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(31, 38, 135, 0.37);
        }
        
        .filter-group {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: end;
        }
        
        .mobile-menu-btn {
            display: none;
            position: fixed;
            top: 1rem;
            left: 1rem;
            z-index: 1001;
            background: rgba(255, 255, 255, 0.9);
            border: none;
            border-radius: 8px;
            padding: 0.5rem;
            font-size: 1.2rem;
            color: #667eea;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                padding: 1rem;
                padding-top: 4rem;
            }
            
            .mobile-menu-btn {
                display: block;
            }
            
            .filter-group {
                flex-direction: column;
                align-items: stretch;
            }
            
            .table {
                font-size: 0.9rem;
            }
            
            .table th, .table td {
                padding: 8px;
            }
        }
        
        .status-select {
            min-width: 120px;
        }
    </style>
</head>
<body>
    <button class="mobile-menu-btn" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <i class="fas fa-utensils"></i> Fukuzushi
            </div>
            <div class="sidebar-user">
                <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['kasir_nama']); ?>
            </div>
        </div>
        
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="reservasi.php" class="active"><i class="fas fa-calendar-alt"></i> Kelola Reservasi</a></li>
            <li><a href="menu.php"><i class="fas fa-utensils"></i> Kelola Menu</a></li>
            <li><a href="pembayaran.php"><i class="fas fa-credit-card"></i> Pembayaran</a></li>
            <li><a href="laporan.php"><i class="fas fa-chart-bar"></i> Laporan</a></li>
            <li><a href="index.php"><i class="fas fa-home"></i> Lihat Website</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <h1 style="margin-bottom: 2rem; color: #333;">
            <i class="fas fa-calendar-alt"></i> Kelola Reservasi
        </h1>
        
        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- Filter -->
        <div class="filters">
            <h3 style="margin-bottom: 1rem; color: #333;">
                <i class="fas fa-filter"></i> Filter Reservasi
            </h3>
            <div class="filter-group">
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Status:</label>
                    <select class="form-control" id="filterStatus" onchange="filterTable()">
                        <option value="">Semua Status</option>
                        <option value="Menunggu">Menunggu</option>
                        <option value="Diterima">Diterima</option>
                        <option value="Ditolak">Ditolak</option>
                    </select>
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Tanggal:</label>
                    <input type="date" class="form-control" id="filterDate" onchange="filterTable()">
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Cari:</label>
                    <input type="text" class="form-control" id="searchInput" placeholder="Nama, HP, Email..." oninput="filterTable()">
                </div>
                
                <button class="btn btn-secondary" onclick="resetFilter()">
                    <i class="fas fa-refresh"></i> Reset
                </button>
            </div>
        </div>
        
        <!-- Tabel Reservasi -->
        <div class="card">
            <h3 style="margin-bottom: 1.5rem; color: #333;">
                <i class="fas fa-list"></i> Daftar Reservasi
            </h3>
            
            <?php if(empty($reservations)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> Belum ada data reservasi.
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="table" id="reservationTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama Pembeli</th>
                                <th>Kontak</th>
                                <th>Tanggal</th>
                                <th>Jam</th>
                                <th>Jumlah Orang</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($reservations as $reservation): ?>
                                <tr>
                                    <td><?php echo $reservation['id_reservasi']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($reservation['nama_pembeli']); ?></strong><br>
                                        <small style="color: #666;"><?php echo htmlspecialchars($reservation['email']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($reservation['no_hp']); ?></td>
                                    <td><?php echo format_tanggal($reservation['tanggal']); ?></td>
                                    <td><?php echo date('H:i', strtotime($reservation['jam'])); ?> WIB</td>
                                    <td><?php echo $reservation['jumlah_orang']; ?> orang</td>
                                    <td>
                                        <?php
                                        $status_class = '';
                                        $status_icon = '';
                                        switch($reservation['status']) {
                                            case 'Menunggu':
                                                $status_class = 'badge-warning';
                                                $status_icon = 'fas fa-clock';
                                                break;
                                            case 'Diterima':
                                                $status_class = 'badge-success';
                                                $status_icon = 'fas fa-check';
                                                break;
                                            case 'Ditolak':
                                                $status_class = 'badge-danger';
                                                $status_icon = 'fas fa-times';
                                                break;
                                        }
                                        ?>
                                        <span class="badge <?php echo $status_class; ?>">
                                            <i class="<?php echo $status_icon; ?>"></i> <?php echo $reservation['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" style="display: inline-block;">
                                            <input type="hidden" name="id_reservasi" value="<?php echo $reservation['id_reservasi']; ?>">
                                            <input type="hidden" name="update_status" value="1">
                                            <select name="status" class="form-control status-select" onchange="this.form.submit()">
                                                <option value="Menunggu" <?php echo $reservation['status'] == 'Menunggu' ? 'selected' : ''; ?>>Menunggu</option>
                                                <option value="Diterima" <?php echo $reservation['status'] == 'Diterima' ? 'selected' : ''; ?>>Diterima</option>
                                                <option value="Ditolak" <?php echo $reservation['status'] == 'Ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                                            </select>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('active');
        }
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const menuBtn = document.querySelector('.mobile-menu-btn');
            
            if (window.innerWidth <= 768 && 
                !sidebar.contains(e.target) && 
                !menuBtn.contains(e.target)) {
                sidebar.classList.remove('active');
            }
        });
        
        function filterTable() {
            const statusFilter = document.getElementById('filterStatus').value.toLowerCase();
            const dateFilter = document.getElementById('filterDate').value;
            const searchFilter = document.getElementById('searchInput').value.toLowerCase();
            const table = document.getElementById('reservationTable');
            const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
            
            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                const cells = row.getElementsByTagName('td');
                
                if (cells.length > 0) {
                    const nama = cells[1].textContent.toLowerCase();
                    const kontak = cells[2].textContent.toLowerCase();
                    const tanggal = cells[3].getAttribute('data-date') || '';
                    const status = cells[6].textContent.toLowerCase();
                    
                    let showRow = true;
                    
                    // Filter by status
                    if (statusFilter && !status.includes(statusFilter)) {
                        showRow = false;
                    }
                    
                    // Filter by date
                    if (dateFilter && tanggal && tanggal !== dateFilter) {
                        showRow = false;
                    }
                    
                    // Filter by search
                    if (searchFilter && !nama.includes(searchFilter) && !kontak.includes(searchFilter)) {
                        showRow = false;
                    }
                    
                    row.style.display = showRow ? '' : 'none';
                }
            }
        }
        
        function resetFilter() {
            document.getElementById('filterStatus').value = '';
            document.getElementById('filterDate').value = '';
            document.getElementById('searchInput').value = '';
            filterTable();
        }
        
        // Add data-date attributes for filtering
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('#reservationTable tbody tr');
            rows.forEach(row => {
                const dateCell = row.cells[3];
                const dateText = dateCell.textContent;
                // Convert Indonesian date back to ISO format for filtering
                // This would need proper implementation based on your date format
                dateCell.setAttribute('data-date', '<?php echo date("Y-m-d"); ?>');
            });
        });
        
        // Auto refresh every 60 seconds
        setInterval(function() {
            location.reload();
        }, 60000);
        
        // Confirm status change
        document.querySelectorAll('.status-select').forEach(select => {
            select.addEventListener('change', function(e) {
                const newStatus = this.value;
                const currentStatus = this.querySelector('option[selected]')?.value || '';
                
                if (newStatus !== currentStatus) {
                    if (!confirm(`Yakin ingin mengubah status menjadi "${newStatus}"?`)) {
                        this.value = currentStatus;
                        e.preventDefault();
                        return false;
                    }
                }
            });
        });
    </script>
</body>
</html>