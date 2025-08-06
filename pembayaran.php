<?php
session_start();
require_once 'configkoneksi.php';

// Cek login
if(!isset($_SESSION['kasir_id'])) {
    header("Location: login.php");
    exit;
}

$success = '';
$error = '';

// Proses pembayaran
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['proses_bayar'])) {
    $id_reservasi = (int)$_POST['id_reservasi'];
    $total_bayar = (float)$_POST['total_bayar'];
    $metode_bayar = clean_input($_POST['metode_bayar']);
    $tanggal = date('Y-m-d');
    
    // Validasi
    if($id_reservasi <= 0 || $total_bayar <= 0 || empty($metode_bayar)) {
        $error = "Semua field harus diisi dengan benar!";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Cek apakah reservasi sudah dibayar
            $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pembayaran WHERE id_reservasi = ?");
            $stmt->execute([$id_reservasi]);
            $sudah_bayar = $stmt->fetch()['total'];
            
            if($sudah_bayar > 0) {
                $error = "Reservasi ini sudah dibayar!";
                $pdo->rollBack();
            } else {
                // Insert pembayaran
                $stmt = $pdo->prepare("INSERT INTO pembayaran (id_reservasi, tanggal, total_bayar, metode_bayar) VALUES (?, ?, ?, ?)");
                $stmt->execute([$id_reservasi, $tanggal, $total_bayar, $metode_bayar]);
                
                $pdo->commit();
                $success = "Pembayaran berhasil diproses!";
            }
        } catch(PDOException $e) {
            $pdo->rollBack();
            $error = "Gagal memproses pembayaran: " . $e->getMessage();
        }
    }
}

// Ambil reservasi yang sudah diterima tapi belum dibayar
try {
    $stmt = $pdo->prepare("
        SELECT r.*, p.nama_pembeli, p.no_hp, p.email,
               (CASE 
                   WHEN DAYNAME(r.tanggal) IN ('Saturday', 'Sunday') OR 
                        r.tanggal IN (SELECT tanggal FROM hari_libur WHERE tanggal = r.tanggal)
                   THEN 249000 
                   ELSE 199000 
               END) as harga_paket,
               (CASE 
                   WHEN DAYNAME(r.tanggal) IN ('Saturday', 'Sunday') OR 
                        r.tanggal IN (SELECT tanggal FROM hari_libur WHERE tanggal = r.tanggal)
                   THEN 'Weekend' 
                   ELSE 'Weekday' 
               END) as jenis_paket
        FROM reservasi r 
        JOIN pembeli p ON r.id_pembeli = p.id_pembeli 
        LEFT JOIN pembayaran pay ON r.id_reservasi = pay.id_reservasi
        WHERE r.status = 'Diterima' AND pay.id_pembayaran IS NULL
        ORDER BY r.tanggal ASC, r.jam ASC
    ");
    $stmt->execute();
    $reservasi_belum_bayar = $stmt->fetchAll();
} catch(PDOException $e) {
    $reservasi_belum_bayar = [];
}

// Ambil riwayat pembayaran hari ini
try {
    $stmt = $pdo->prepare("
        SELECT pay.*, r.tanggal as tgl_reservasi, r.jam, r.jumlah_orang, 
               p.nama_pembeli, p.no_hp
        FROM pembayaran pay
        JOIN reservasi r ON pay.id_reservasi = r.id_reservasi
        JOIN pembeli p ON r.id_pembeli = p.id_pembeli
        WHERE DATE(pay.tanggal) = CURDATE()
        ORDER BY pay.id_pembayaran DESC
    ");
    $stmt->execute();
    $pembayaran_hari_ini = $stmt->fetchAll();
} catch(PDOException $e) {
    $pembayaran_hari_ini = [];
}

// Hitung total pendapatan hari ini
$total_pendapatan = 0;
foreach($pembayaran_hari_ini as $bayar) {
    $total_pendapatan += $bayar['total_bayar'];
}

// Ambil data untuk reservasi tertentu jika ada parameter
$selected_reservasi = null;
if(isset($_GET['reservasi']) && is_numeric($_GET['reservasi'])) {
    $id_reservasi = (int)$_GET['reservasi'];
    foreach($reservasi_belum_bayar as $res) {
        if($res['id_reservasi'] == $id_reservasi) {
            $selected_reservasi = $res;
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - Fukuzushi Restaurant</title>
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
        
        .payment-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        
        .reservation-item {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            background: #f8f9fa;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .reservation-item:hover {
            background: #e9ecef;
            transform: translateY(-2px);
        }
        
        .reservation-item.selected {
            background: linear-gradient(45deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            border-color: #667eea;
        }
        
        .package-info {
            background: linear-gradient(45deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            border-radius: 8px;
            padding: 1rem;
            margin: 1rem 0;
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
        
        .payment-summary {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(31, 38, 135, 0.37);
            text-align: center;
        }
        
        .payment-summary h3 {
            color: #28a745;
            font-size: 2rem;
            margin-bottom: 0.5rem;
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
            
            .payment-grid {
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
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="reservasi.php"><i class="fas fa-calendar-alt"></i> Kelola Reservasi</a></li>
            <li><a href="menu.php"><i class="fas fa-utensils"></i> Kelola Menu</a></li>
            <li><a href="pembayaran.php" class="active"><i class="fas fa-credit-card"></i> Pembayaran</a></li>
            <li><a href="laporan.php"><i class="fas fa-chart-bar"></i> Laporan</a></li>
            <li><a href="index.php"><i class="fas fa-home"></i> Lihat Website</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <h1 style="margin-bottom: 2rem; color: #333;">
            <i class="fas fa-credit-card"></i> Pembayaran
        </h1>
        
        <!-- Pendapatan Hari Ini -->
        <div class="payment-summary">
            <h3><?php echo format_rupiah($total_pendapatan); ?></h3>
            <p style="color: #666; margin: 0;">Pendapatan Hari Ini (<?php echo count($pembayaran_hari_ini); ?> transaksi)</p>
        </div>
        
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
        
        <div class="payment-grid">
            <!-- Form Pembayaran -->
            <div class="card">
                <h3 style="margin-bottom: 1.5rem; color: #333;">
                    <i class="fas fa-cash-register"></i> Proses Pembayaran
                </h3>
                
                <?php if(!empty($reservasi_belum_bayar)): ?>
                    <form method="POST" id="paymentForm">
                        <div class="form-group">
                            <label>
                                <i class="fas fa-clipboard-list"></i> Pilih Reservasi *
                            </label>
                            <div style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; border-radius: 8px; padding: 0.5rem;">
                                <?php foreach($reservasi_belum_bayar as $reservasi): ?>
                                    <div class="reservation-item <?php echo ($selected_reservasi && $selected_reservasi['id_reservasi'] == $reservasi['id_reservasi']) ? 'selected' : ''; ?>" 
                                         onclick="selectReservation(<?php echo $reservasi['id_reservasi']; ?>, <?php echo $reservasi['harga_paket']; ?>, '<?php echo $reservasi['jenis_paket']; ?>')">
                                        <div style="display: flex; justify-content: space-between; align-items: center;">
                                            <div>
                                                <strong><?php echo htmlspecialchars($reservasi['nama_pembeli']); ?></strong><br>
                                                <small>
                                                    <i class="fas fa-calendar"></i> <?php echo format_tanggal($reservasi['tanggal']); ?> 
                                                    <i class="fas fa-clock"></i> <?php echo date('H:i', strtotime($reservasi['jam'])); ?>
                                                    <i class="fas fa-users"></i> <?php echo $reservasi['jumlah_orang']; ?> orang
                                                </small>
                                            </div>
                                            <div style="text-align: right;">
                                                <div style="font-weight: bold; color: #667eea;">
                                                    <?php echo format_rupiah($reservasi['harga_paket'] * $reservasi['jumlah_orang']); ?>
                                                </div>
                                                <small><?php echo $reservasi['jenis_paket']; ?></small>
                                            </div>
                                        </div>
                                        <input type="radio" name="id_reservasi" value="<?php echo $reservasi['id_reservasi']; ?>" 
                                               style="display: none;" <?php echo ($selected_reservasi && $selected_reservasi['id_reservasi'] == $reservasi['id_reservasi']) ? 'checked' : ''; ?>>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="package-info" id="packageInfo" style="display: <?php echo $selected_reservasi ? 'block' : 'none'; ?>;">
                            <h4 style="margin-bottom: 1rem; color: #667eea;">Detail Paket</h4>
                            <div id="packageDetails">
                                <?php if($selected_reservasi): ?>
                                    <p><strong>Paket:</strong> <?php echo $selected_reservasi['jenis_paket']; ?></p>
                                    <p><strong>Harga per orang:</strong> <?php echo format_rupiah($selected_reservasi['harga_paket']); ?></p>
                                    <p><strong>Jumlah orang:</strong> <?php echo $selected_reservasi['jumlah_orang']; ?> orang</p>
                                    <p><strong>Total:</strong> <span style="color: #28a745; font-weight: bold;"><?php echo format_rupiah($selected_reservasi['harga_paket'] * $selected_reservasi['jumlah_orang']); ?></span></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="total_bayar">
                                <i class="fas fa-money-bill-wave"></i> Total Bayar *
                            </label>
                            <input type="number" class="form-control" id="total_bayar" name="total_bayar" 
                                   value="<?php echo $selected_reservasi ? ($selected_reservasi['harga_paket'] * $selected_reservasi['jumlah_orang']) : ''; ?>" 
                                   readonly required>
                        </div>
                        
                        <div class="form-group">
                            <label for="metode_bayar">
                                <i class="fas fa-payment"></i> Metode Pembayaran *
                            </label>
                            <select class="form-control" id="metode_bayar" name="metode_bayar" required>
                                <option value="">Pilih Metode Pembayaran</option>
                                <option value="Tunai">💵 Tunai</option>
                                <option value="Transfer">🏦 Transfer Bank</option>
                                <option value="E-Wallet">📱 E-Wallet (GoPay, OVO, DANA)</option>
                            </select>
                        </div>
                        
                        <button type="submit" name="proses_bayar" class="btn btn-success" style="width: 100%;" disabled id="submitBtn">
                            <i class="fas fa-cash-register"></i> Proses Pembayaran
                        </button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Tidak ada reservasi yang menunggu pembayaran.
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Riwayat Pembayaran Hari Ini -->
            <div class="card">
                <h3 style="margin-bottom: 1.5rem; color: #333;">
                    <i class="fas fa-history"></i> Riwayat Pembayaran Hari Ini
                </h3>
                
                <?php if(!empty($pembayaran_hari_ini)): ?>
                    <div style="max-height: 500px; overflow-y: auto;">
                        <?php foreach($pembayaran_hari_ini as $bayar): ?>
                            <div style="border: 1px solid #ddd; border-radius: 8px; padding: 1rem; margin-bottom: 1rem; background: #f8f9fa;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                    <strong><?php echo htmlspecialchars($bayar['nama_pembeli']); ?></strong>
                                    <span style="font-weight: bold; color: #28a745;">
                                        <?php echo format_rupiah($bayar['total_bayar']); ?>
                                    </span>
                                </div>
                                <small style="color: #666;">
                                    <i class="fas fa-calendar"></i> <?php echo format_tanggal($bayar['tgl_reservasi']); ?> 
                                    <i class="fas fa-clock"></i> <?php echo date('H:i', strtotime($bayar['jam'])); ?>
                                    <i class="fas fa-users"></i> <?php echo $bayar['jumlah_orang']; ?> orang<br>
                                    <i class="fas fa-payment"></i> <?php echo $bayar['metode_bayar']; ?>
                                    <i class="fas fa-phone"></i> <?php echo htmlspecialchars($bayar['no_hp']); ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Belum ada pembayaran hari ini.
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
        
        function selectReservation(id, hargaPerOrang, jenispaket) {
            // Remove previous selection
            document.querySelectorAll('.reservation-item').forEach(item => {
                item.classList.remove('selected');
            });
            
            // Add selection to current item
            event.currentTarget.classList.add('selected');
            
            // Check radio button
            const radio = event.currentTarget.querySelector('input[type="radio"]');
            radio.checked = true;
            
            // Get jumlah orang from the item
            const jumlahOrangText = event.currentTarget.querySelector('small').textContent;
            const jumlahOrang = parseInt(jumlahOrangText.match(/(\d+) orang/)[1]);
            const totalBayar = hargaPerOrang * jumlahOrang;
            
            // Update form fields
            document.getElementById('total_bayar').value = totalBayar;
            
            // Show package info
            const packageInfo = document.getElementById('packageInfo');
            const packageDetails = document.getElementById('packageDetails');
            
            packageDetails.innerHTML = `
                <p><strong>Paket:</strong> ${jenispaket}</p>
                <p><strong>Harga per orang:</strong> ${formatRupiah(hargaPerOrang)}</p>
                <p><strong>Jumlah orang:</strong> ${jumlahOrang} orang</p>
                <p><strong>Total:</strong> <span style="color: #28a745; font-weight: bold;">${formatRupiah(totalBayar)}</span></p>
            `;
            
            packageInfo.style.display = 'block';
            
            // Enable submit button
            updateSubmitButton();
        }
        
        function formatRupiah(angka) {
            return 'Rp ' + angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        }
        
        function updateSubmitButton() {
            const idReservasi = document.querySelector('input[name="id_reservasi"]:checked');
            const metodeBayar = document.getElementById('metode_bayar').value;
            const submitBtn = document.getElementById('submitBtn');
            
            if (idReservasi && metodeBayar) {
                submitBtn.disabled = false;
            } else {
                submitBtn.disabled = true;
            }
        }
        
        // Update submit button when metode bayar changes
        document.getElementById('metode_bayar').addEventListener('change', updateSubmitButton);
        
        // Confirm before submit
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            const totalBayar = document.getElementById('total_bayar').value;
            const metodeBayar = document.getElementById('metode_bayar').value;
            
            if (!confirm(`Konfirmasi pembayaran sebesar ${formatRupiah(totalBayar)} dengan metode ${metodeBayar}?`)) {
                e.preventDefault();
            }
        });
        
        // Auto refresh every 30 seconds
        setInterval(function() {
            // Only refresh if no form is being filled
            if (!document.querySelector('input[name="id_reservasi"]:checked') && 
                !document.getElementById('metode_bayar').value) {
                location.reload();
            }
        }, 30000);
        
        // Initialize submit button state
        document.addEventListener('DOMContentLoaded', function() {
            updateSubmitButton();
        });
        
        // Print receipt function
        function printReceipt(data) {
            const printWindow = window.open('', '', 'width=300,height=400');
            printWindow.document.write(`
                <html>
                <head>
                    <title>Receipt - Fukuzushi</title>
                    <style>
                        body { font-family: monospace; font-size: 12px; margin: 10px; }
                        .center { text-align: center; }
                        .line { border-bottom: 1px dashed #000; margin: 5px 0; }
                        .bold { font-weight: bold; }
                    </style>
                </head>
                <body>
                    <div class="center bold">FUKUZUSHI RESTAURANT</div>
                    <div class="center">All You Can Eat</div>
                    <div class="center">Jl. Sushi Raya No. 123</div>
                    <div class="center">(021) 1234-5678</div>
                    <div class="line"></div>
                    <div>Tanggal: ${new Date().toLocaleDateString('id-ID')}</div>
                    <div>Waktu: ${new Date().toLocaleTimeString('id-ID')}</div>
                    <div>Kasir: ${data.kasir || '<?php echo $_SESSION['kasir_nama']; ?>'}</div>
                    <div class="line"></div>
                    <div class="bold">DETAIL RESERVASI</div>
                    <div>ID: ${data.id || '-'}</div>
                    <div>Nama: ${data.nama || '-'}</div>
                    <div>Tanggal: ${data.tanggal || '-'}</div>
                    <div>Jam: ${data.jam || '-'}</div>
                    <div>Jumlah: ${data.jumlah || '-'} orang</div>
                    <div class="line"></div>
                    <div class="bold">PEMBAYARAN</div>
                    <div>Total: ${data.total || '-'}</div>
                    <div>Metode: ${data.metode || '-'}</div>
                    <div class="line"></div>
                    <div class="center">TERIMA KASIH</div>
                    <div class="center">Selamat Menikmati!</div>
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.print();
        }
    </script>
</body>
</html>