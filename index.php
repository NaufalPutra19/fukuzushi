<?php
session_start();
require_once 'configkoneksi.php';

// Ambil menu untuk ditampilkan
try {
    $stmt = $pdo->prepare("SELECT * FROM menu ORDER BY kategori, nama_menu");
    $stmt->execute();
    $menus = $stmt->fetchAll();
} catch(PDOException $e) {
    $menus = [];
}

// Group menu berdasarkan kategori
$menu_by_category = [];
foreach($menus as $menu) {
    $menu_by_category[$menu['kategori']][] = $menu;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fukuzushi - All You Can Eat Restaurant</title>
    <link rel="stylesheet" href="assets/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <div class="logo">
                <i class="fas fa-utensils"></i> Fukuzushi
            </div>
            <nav>
                <ul class="nav-menu">
                    <li><a href="#home" class="active">Home</a></li>
                    <li><a href="#menu">Menu</a></li>
                    <li><a href="#reservasi">Reservasi</a></li>
                    <li><a href="#contact">Kontak</a></li>
                    <?php if(isset($_SESSION['kasir_id'])): ?>
                        <li><a href="dashboard.php">Dashboard</a></li>
                        <li><a href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li><a href="login.php">Login Kasir</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Hero Section -->
    <section id="home" class="container">
        <div class="hero">
            <h1><i class="fas fa-star"></i> Fukuzushi Restaurant</h1>
            <p>Nikmati pengalaman All You Can Eat terbaik dengan cita rasa autentik Jepang</p>
            <a href="#reservasi" class="btn btn-primary">
                <i class="fas fa-calendar-plus"></i> Reservasi Sekarang
            </a>
        </div>
    </section>

    <!-- Menu Section -->
    <section id="menu" class="container">
        <div class="card">
            <h2 style="text-align: center; margin-bottom: 2rem; color: #333;">
                <i class="fas fa-utensils"></i> Menu Kami
            </h2>
            
            <?php if(!empty($menu_by_category)): ?>
                <?php foreach($menu_by_category as $kategori => $items): ?>
                    <h3 style="color: #667eea; margin: 2rem 0 1rem 0; border-bottom: 2px solid #667eea; padding-bottom: 0.5rem;">
                        <i class="fas fa-tags"></i> <?php echo htmlspecialchars($kategori); ?>
                    </h3>
                    <div class="row">
                        <?php foreach($items as $menu): ?>
                            <div class="col-md-4">
                                <div class="menu-card">
                                    <div class="menu-card-body">
                                        <h5><?php echo htmlspecialchars($menu['nama_menu']); ?></h5>
                                        <div class="price"><?php echo format_rupiah($menu['harga']); ?></div>
                                        <p class="description">
                                            <?php echo htmlspecialchars($menu['deskripsi'] ?? 'Delicious menu item'); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> Menu sedang dipersiapkan. Silakan hubungi kami untuk informasi lebih lanjut.
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Reservasi Section -->
    <section id="reservasi" class="container">
        <div class="card">
            <h2 style="text-align: center; margin-bottom: 2rem; color: #333;">
                <i class="fas fa-calendar-check"></i> Reservasi Meja
            </h2>
            
            <?php if(isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Reservasi berhasil dibuat! Kami akan menghubungi Anda segera.
                </div>
            <?php endif; ?>
            
            <?php if(isset($_GET['error'])): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($_GET['error']); ?>
                </div>
            <?php endif; ?>

            <form action="reservasi.php" method="POST" id="reservasiForm">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="nama_pembeli">
                                <i class="fas fa-user"></i> Nama Lengkap *
                            </label>
                            <input type="text" class="form-control" id="nama_pembeli" name="nama_pembeli" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="no_hp">
                                <i class="fas fa-phone"></i> Nomor HP *
                            </label>
                            <input type="tel" class="form-control" id="no_hp" name="no_hp" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i> Email *
                    </label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="tanggal">
                                <i class="fas fa-calendar"></i> Tanggal Reservasi *
                            </label>
                            <input type="date" class="form-control" id="tanggal" name="tanggal" 
                                   min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="jam">
                                <i class="fas fa-clock"></i> Jam *
                            </label>
                            <select class="form-control" id="jam" name="jam" required>
                                <option value="">Pilih Jam</option>
                                <option value="11:00:00">11:00 WIB</option>
                                <option value="12:00:00">12:00 WIB</option>
                                <option value="13:00:00">13:00 WIB</option>
                                <option value="14:00:00">14:00 WIB</option>
                                <option value="15:00:00">15:00 WIB</option>
                                <option value="16:00:00">16:00 WIB</option>
                                <option value="17:00:00">17:00 WIB</option>
                                <option value="18:00:00">18:00 WIB</option>
                                <option value="19:00:00">19:00 WIB</option>
                                <option value="20:00:00">20:00 WIB</option>
                                <option value="21:00:00">21:00 WIB</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="jumlah_orang">
                        <i class="fas fa-users"></i> Jumlah Orang *
                    </label>
                    <select class="form-control" id="jumlah_orang" name="jumlah_orang" required>
                        <option value="">Pilih Jumlah Orang</option>
                        <?php for($i = 1; $i <= 20; $i++): ?>
                            <option value="<?php echo $i; ?>"><?php echo $i; ?> Orang</option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-calendar-plus"></i> Buat Reservasi
                </button>
            </form>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="container">
        <div class="card">
            <h2 style="text-align: center; margin-bottom: 2rem; color: #333;">
                <i class="fas fa-map-marker-alt"></i> Kontak & Lokasi
            </h2>
            
            <div class="row">
                <div class="col-md-6">
                    <h4><i class="fas fa-info-circle"></i> Informasi Kontak</h4>
                    <p><i class="fas fa-map-marker-alt"></i> Jl. Sushi Raya No. 123, Jakarta Selatan</p>
                    <p><i class="fas fa-phone"></i> (021) 1234-5678</p>
                    <p><i class="fas fa-envelope"></i> info@fukuzushi.com</p>
                    
                    <h4 style="margin-top: 2rem;"><i class="fas fa-clock"></i> Jam Operasional</h4>
                    <p>Senin - Jumat: 11:00 - 22:00 WIB</p>
                    <p>Sabtu - Minggu: 10:00 - 23:00 WIB</p>
                </div>
                <div class="col-md-6">
                    <h4><i class="fas fa-dollar-sign"></i> Harga All You Can Eat</h4>
                    <div class="menu-card">
                        <div class="menu-card-body">
                            <h5>Paket Weekday</h5>
                            <div class="price">Rp 199.000</div>
                            <p class="description">Senin - Jumat (11:00 - 17:00)</p>
                        </div>
                    </div>
                    <div class="menu-card">
                        <div class="menu-card-body">
                            <h5>Paket Weekend</h5>
                            <div class="price">Rp 249.000</div>
                            <p class="description">Sabtu - Minggu & Hari Libur</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2025 Fukuzushi Restaurant. All rights reserved. | Designed with <i class="fas fa-heart" style="color: red;"></i></p>
    </footer>

    <script>
        // Smooth scrolling untuk navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Update active navigation
        window.addEventListener('scroll', function() {
            let current = '';
            const sections = document.querySelectorAll('section');
            
            sections.forEach(section => {
                const sectionTop = section.offsetTop - 100;
                if (scrollY >= sectionTop) {
                    current = section.getAttribute('id');
                }
            });

            document.querySelectorAll('.nav-menu a').forEach(link => {
                link.classList.remove('active');
                if (link.getAttribute('href') === '#' + current) {
                    link.classList.add('active');
                }
            });
        });

        // Form validation
        document.getElementById('reservasiForm').addEventListener('submit', function(e) {
            const tanggal = document.getElementById('tanggal').value;
            const jam = document.getElementById('jam').value;
            const today = new Date().toISOString().split('T')[0];
            
            if (tanggal < today) {
                e.preventDefault();
                alert('Tanggal reservasi tidak boleh kurang dari hari ini!');
                return;
            }
            
            if (tanggal === today) {
                const currentHour = new Date().getHours();
                const selectedHour = parseInt(jam.split(':')[0]);
                
                if (selectedHour <= currentHour) {
                    e.preventDefault();
                    alert('Untuk reservasi hari ini, pilih jam yang lebih dari jam saat ini!');
                    return;
                }
            }
        });

        // Set minimum date to today
        document.getElementById('tanggal').min = new Date().toISOString().split('T')[0];
    </script>
</body>
</html>