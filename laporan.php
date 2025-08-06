<?php
session_start();
require_once 'configkoneksi.php';

// Cek login
if(!isset($_SESSION['kasir_id'])) {
    header("Location: login.php");
    exit;
}

// Set default periode laporan
$tanggal_mulai = $_GET['tanggal_mulai'] ?? date('Y-m-01'); // Awal bulan ini
$tanggal_selesai = $_GET['tanggal_selesai'] ?? date('Y-m-t'); // Akhir bulan ini

// Ambil statistik umum
try {
    // Total reservasi dalam periode
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM reservasi WHERE tanggal BETWEEN ? AND ?");
    $stmt->execute([$tanggal_mulai, $tanggal_selesai]);
    $total_reservasi = $stmt->fetch()['total'];
    
    // Reservasi berdasarkan status
    $stmt = $pdo->prepare("SELECT status, COUNT(*) as jumlah FROM reservasi WHERE tanggal BETWEEN ? AND ? GROUP BY status");
    $stmt->execute([$tanggal_mulai, $tanggal_selesai]);
    $reservasi_status = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Total pendapatan dalam periode
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_bayar), 0) as total FROM pembayaran WHERE tanggal BETWEEN ? AND ?");
    $stmt->execute([$tanggal_mulai, $tanggal_selesai]);
    $total_pendapatan = $stmt->fetch()['total'];
    
    // Pendapatan per hari
    $stmt = $pdo->prepare("
        SELECT DATE(tanggal) as tanggal, SUM(total_bayar) as pendapatan, COUNT(*) as transaksi
        FROM pembayaran 
        WHERE tanggal BETWEEN ? AND ? 
        GROUP BY DATE(tanggal)
        ORDER BY tanggal ASC
    ");
    $stmt->execute([$tanggal_mulai, $tanggal_selesai]);
    $pendapatan_harian = $stmt->fetchAll();
    
    // Metode pembayaran terpopuler
    $stmt = $pdo->prepare("
        SELECT metode_bayar, COUNT(*) as jumlah, SUM(total_bayar) as total
        FROM pembayaran 
        WHERE tanggal BETWEEN ? AND ? 
        GROUP BY metode_bayar
        ORDER BY jumlah DESC
    ");
    $stmt->execute([$tanggal_mulai, $tanggal_selesai]);
    $metode_bayar = $stmt->fetchAll();
    
    // Reservasi per bulan (6 bulan terakhir)
    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(tanggal, '%Y-%m') as bulan, COUNT(*) as jumlah
        FROM reservasi 
        WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(tanggal, '%Y-%m')
        ORDER BY bulan ASC
    ");
    $stmt->execute();
    $reservasi_bulanan = $stmt->fetchAll();
    
    // Jam tersibuk
    $stmt = $pdo->prepare("
        SELECT TIME_FORMAT(jam, '%H:%i') as jam, COUNT(*) as jumlah
        FROM reservasi 
        WHERE tanggal BETWEEN ? AND ? AND status = 'Diterima'
        GROUP BY jam
        ORDER BY jumlah DESC
        LIMIT 5
    ");
    $stmt->execute([$tanggal_mulai, $tanggal_selesai]);
    $jam_tersibuk = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $total_reservasi = 0;
    $reservasi_status = [];
    $total_pendapatan = 0;
    $pendapatan_harian = [];
    $metode_bayar = [];
    $reservasi_bulanan = [];
    $jam_tersibuk = [];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Fukuzushi Restaurant</title>
    <link rel="stylesheet" href="assets/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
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
        
        .report-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .chart-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(31, 38, 135, 0.37);
            border: 1px solid rgba(255, 255, 255, 0.18);
        }
        
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-box {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 5px 15px rgba(31, 38, 135, 0.37);
            border: 1px solid rgba(255, 255, 255, 0.18);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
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
        
        .date-filter {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(31, 38, 135, 0.37);
        }
        
        .filter-row {
            display: flex;
            gap: 1rem;
            align-items: end;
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
            
            .filter-row {
                flex-direction: column;
                align-items: stretch;
            }
            
            .report-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-row {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media print {
            .sidebar, .mobile-menu-btn, .date-filter {
                display: none !important;
            }
            
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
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
            <li><a href="reservasi.php"><i class="fas fa-calendar-alt"></i> Kelola Reservasi</a></li>
            <li><a href="menu.php"><i class="fas fa-utensils"></i> Kelola Menu</a></li>
            <li><a href="pembayaran.php"><i class="fas fa-credit-card"></i> Pembayaran</a></li>
            <li><a href="laporan.php" class="active"><i class="fas fa-chart-bar"></i> Laporan</a></li>
            <li><a href="index.php"><i class="fas fa-home"></i> Lihat Website</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h1 style="color: #333; margin: 0;">
                <i class="fas fa-chart-bar"></i> Laporan
            </h1>
            <button onclick="window.print()" class="btn btn-secondary">
                <i class="fas fa-print"></i> Print Laporan
            </button>
        </div>
        
        <!-- Filter Tanggal -->
        <div class="date-filter">
            <form method="GET" class="filter-row">
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Tanggal Mulai:</label>
                    <input type="date" class="form-control" name="tanggal_mulai" value="<?php echo $tanggal_mulai; ?>">
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Tanggal Selesai:</label>
                    <input type="date" class="form-control" name="tanggal_selesai" value="<?php echo $tanggal_selesai; ?>">
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Filter
                </button>
                
                <button type="button" onclick="resetFilter()" class="btn btn-secondary">
                    <i class="fas fa-undo"></i> Reset
                </button>
            </form>
        </div>
        
        <!-- Periode Laporan -->
        <div class="alert alert-info">
            <i class="fas fa-calendar"></i> 
            Periode Laporan: <?php echo format_tanggal($tanggal_mulai); ?> - <?php echo format_tanggal($tanggal_selesai); ?>
        </div>
        
        <!-- Statistics Overview -->
        <div class="stats-row">
            <div class="stat-box">
                <div class="stat-number" style="color: #667eea;"><?php echo $total_reservasi; ?></div>
                <div class="stat-label">Total Reservasi</div>
            </div>
            
            <div class="stat-box">
                <div class="stat-number" style="color: #28a745;"><?php echo $reservasi_status['Diterima'] ?? 0; ?></div>
                <div class="stat-label">Reservasi Diterima</div>
            </div>
            
            <div class="stat-box">
                <div class="stat-number" style="color: #ffc107;"><?php echo $reservasi_status['Menunggu'] ?? 0; ?></div>
                <div class="stat-label">Reservasi Menunggu</div>
            </div>
            
            <div class="stat-box">
                <div class="stat-number" style="color: #dc3545;"><?php echo $reservasi_status['Ditolak'] ?? 0; ?></div>
                <div class="stat-label">Reservasi Ditolak</div>
            </div>
            
            <div class="stat-box">
                <div class="stat-number" style="color: #17a2b8; font-size: 1.5rem;"><?php echo format_rupiah($total_pendapatan); ?></div>
                <div class="stat-label">Total Pendapatan</div>
            </div>
        </div>
        
        <!-- Charts -->
        <div class="report-grid">
            <!-- Chart Pendapatan Harian -->
            <div class="chart-container">
                <h4 style="margin-bottom: 1rem; color: #333;">
                    <i class="fas fa-chart-line"></i> Pendapatan Harian
                </h4>
                <canvas id="pendapatanChart"></canvas>
            </div>
            
            <!-- Chart Status Reservasi -->
            <div class="chart-container">
                <h4 style="margin-bottom: 1rem; color: #333;">
                    <i class="fas fa-chart-pie"></i> Status Reservasi
                </h4>
                <canvas id="statusChart"></canvas>
            </div>
            
            <!-- Chart Metode Pembayaran -->
            <div class="chart-container">
                <h4 style="margin-bottom: 1rem; color: #333;">
                    <i class="fas fa-chart-doughnut"></i> Metode Pembayaran
                </h4>
                <canvas id="metodeBayarChart"></canvas>
            </div>
            
            <!-- Chart Reservasi Bulanan -->
            <div class="chart-container">
                <h4 style="margin-bottom: 1rem; color: #333;">
                    <i class="fas fa-chart-bar"></i> Tren Reservasi (6 Bulan)
                </h4>
                <canvas id="trendChart"></canvas>
            </div>
        </div>
        
        <!-- Tables -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-top: 2rem;">
            <!-- Jam Tersibuk -->
            <div class="card">
                <h4 style="margin-bottom: 1rem; color: #333;">
                    <i class="fas fa-clock"></i> Jam Tersibuk
                </h4>
                
                <?php if(!empty($jam_tersibuk)): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Jam</th>
                                <th>Jumlah Reservasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($jam_tersibuk as $jam): ?>
                                <tr>
                                    <td><?php echo $jam['jam']; ?> WIB</td>
                                    <td><?php echo $jam['jumlah']; ?> reservasi</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Tidak ada data untuk periode ini.
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Metode Pembayaran Detail -->
            <div class="card">
                <h4 style="margin-bottom: 1rem; color: #333;">
                    <i class="fas fa-payment"></i> Detail Metode Pembayaran
                </h4>
                
                <?php if(!empty($metode_bayar)): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Metode</th>
                                <th>Transaksi</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($metode_bayar as $metode): ?>
                                <tr>
                                    <td><?php echo $metode['metode_bayar']; ?></td>
                                    <td><?php echo $metode['jumlah']; ?>x</td>
                                    <td><?php echo format_rupiah($metode['total']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Tidak ada data pembayaran untuk periode ini.
                    </div>
                <?php endif; ?>
            </div>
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
        
        function resetFilter() {
            const now = new Date();
            const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
            const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0);
            
            document.querySelector('input[name="tanggal_mulai"]').value = firstDay.toISOString().split('T')[0];
            document.querySelector('input[name="tanggal_selesai"]').value = lastDay.toISOString().split('T')[0];
        }
        
        // Chart configurations
        const chartOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        };
        
        // Pendapatan Harian Chart
        const pendapatanData = <?php echo json_encode($pendapatan_harian); ?>;
        const pendapatanChart = new Chart(document.getElementById('pendapatanChart'), {
            type: 'line',
            data: {
                labels: pendapatanData.map(item => new Date(item.tanggal).toLocaleDateString('id-ID')),
                datasets: [{
                    label: 'Pendapatan',
                    data: pendapatanData.map(item => item.pendapatan),
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                ...chartOptions,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
        
        // Status Reservasi Chart
        const statusData = <?php echo json_encode(array_values($reservasi_status)); ?>;
        const statusLabels = <?php echo json_encode(array_keys($reservasi_status)); ?>;
        const statusChart = new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusData,
                    backgroundColor: ['#ffc107', '#28a745', '#dc3545'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: chartOptions
        });
        
        // Metode Pembayaran Chart
        const metodeData = <?php echo json_encode($metode_bayar); ?>;
        const metodeBayarChart = new Chart(document.getElementById('metodeBayarChart'), {
            type: 'pie',
            data: {
                labels: metodeData.map(item => item.metode_bayar),
                datasets: [{
                    data: metodeData.map(item => item.jumlah),
                    backgroundColor: ['#17a2b8', '#667eea', '#764ba2'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: chartOptions
        });
        
        // Tren Reservasi Chart
        const trendData = <?php echo json_encode($reservasi_bulanan); ?>;
        const trendChart = new Chart(document.getElementById('trendChart'), {
            type: 'bar',
            data: {
                labels: trendData.map(item => {
                    const [year, month] = item.bulan.split('-');
                    const date = new Date(year, month - 1);
                    return date.toLocaleDateString('id-ID', { year: 'numeric', month: 'short' });
                }),
                datasets: [{
                    label: 'Jumlah Reservasi',
                    data: trendData.map(item => item.jumlah),
                    backgroundColor: 'rgba(102, 126, 234, 0.8)',
                    borderColor: '#667eea',
                    borderWidth: 1
                }]
            },
            options: {
                ...chartOptions,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
        
        // Resize charts when window resizes
        window.addEventListener('resize', function() {
            [pendapatanChart, statusChart, metodeBayarChart, trendChart].forEach(chart => {
                chart.resize();
            });
        });
    </script>
</body>
</html>