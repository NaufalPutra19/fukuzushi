<?php
session_start();
require_once 'configkoneksi.php';

// Cek login
if(!isset($_SESSION['kasir_id'])) {
    header("Location: login.php");
    exit;
}

// Ambil statistik dashboard
try {
    // Total reservasi hari ini
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM reservasi WHERE DATE(tanggal) = CURDATE()");
    $stmt->execute();
    $reservasi_hari_ini = $stmt->fetch()['total'];
    
    // Total reservasi menunggu konfirmasi
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM reservasi WHERE status = 'Menunggu'");
    $stmt->execute();
    $reservasi_menunggu = $stmt->fetch()['total'];
    
    // Total pembayaran hari ini
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_bayar), 0) as total FROM pembayaran WHERE DATE(tanggal) = CURDATE()");
    $stmt->execute();
    $pendapatan_hari_ini = $stmt->fetch()['total'];
    
    // Total menu
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM menu");
    $stmt->execute();
    $total_menu = $stmt->fetch()['total'];
    
} catch(PDOException $e) {
    $reservasi_hari_ini = 0;
    $reservasi_menunggu = 0;
    $pendapatan_hari_ini = 0;
    $total_menu = 0;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Fukuzushi Restaurant</title>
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 10px 30px rgba(31, 38, 135, 0.37);
            border: 1px solid rgba(255, 255, 255, 0.18);
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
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
        
        .stat-primary { color: #667eea; }
        .stat-success { color: #28a745; }
        .stat-warning { color: #ffc107; }
        .stat-info { color: #17a2b8; }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .action-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 10px 30px rgba(31, 38, 135, 0.37);
            border: 1px solid rgba(255, 255, 255, 0.18);
            transition: all 0.3s ease;
            text-decoration: none;
            color: #333;
        }
        
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(31, 38, 135, 0.5);
            text-decoration: none;
            color: #667eea;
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
            
            .stats-grid {
                grid-template-columns: 1fr;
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
            <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="reservasi.php"><i class="fas fa-calendar-alt"></i> Kelola Reservasi</a></li>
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
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </h1>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon stat-primary">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-number stat-primary"><?php echo $reservasi_hari_ini; ?></div>
                <div class="stat-label">Reservasi Hari Ini</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon stat-warning">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-number stat-warning"><?php echo $reservasi_menunggu; ?></div>
                <div class="stat-label">Menunggu Konfirmasi</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon stat-success">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stat-number stat-success"><?php echo format_rupiah($pendapatan_hari_ini); ?></div>
                <div class="stat-label">Pendapatan Hari Ini</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon stat-info">
                    <i class="fas fa-utensils"></i>
                </div>
                <div class="stat-number stat-info"><?php echo $total_menu; ?></div>
                <div class="stat-label">Total Menu</div>
            </div>
        </div>
        
        <!-- Welcome Message -->
        <div class="card">
            <h2 style="margin-bottom: 1rem; color: #333;">
                <i class="fas fa-hand-wave"></i> Selamat Datang, <?php echo htmlspecialchars($_SESSION['kasir_nama']); ?>!
            </h2>
            <p style="color: #666; margin-bottom: 1.5rem;">
                Hari ini adalah <?php echo format_tanggal(date('Y-m-d')); ?>. 
                Berikut adalah ringkasan aktivitas restoran hari ini.
            </p>
            
            <?php if($reservasi_menunggu > 0): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> 
                    Ada <?php echo $reservasi_menunggu; ?> reservasi yang menunggu konfirmasi. 
                    <a href="reservasi.php" style="color: #856404; text-decoration: underline;">Lihat sekarang</a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="reservasi.php" class="action-card">
                <div class="stat-icon stat-primary">
                    <i class="fas fa-calendar-plus"></i>
                </div>
                <h4>Kelola Reservasi</h4>
                <p>Konfirmasi dan kelola reservasi pelanggan</p>
            </a>
            
            <a href="menu.php" class="action-card">
                <div class="stat-icon stat-success">
                    <i class="fas fa-plus-circle"></i>
                </div>
                <h4>Tambah Menu</h4>
                <p>Tambah atau edit menu restoran</p>
            </a>
            
            <a href="pembayaran.php" class="action-card">
                <div class="stat-icon stat-info">
                    <i class="fas fa-cash-register"></i>
                </div>
                <h4>Proses Pembayaran</h4>
                <p>Catat pembayaran pelanggan</p>
            </a>
            
            <a href="laporan.php" class="action-card">
                <div class="stat-icon stat-warning">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h4>Lihat Laporan</h4>
                <p>Analisis penjualan dan reservasi</p>
            </a>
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
        
        // Auto refresh stats every 30 seconds
        setInterval(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>