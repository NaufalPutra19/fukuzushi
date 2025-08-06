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

// Proses tambah/edit menu
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_menu'])) {
    $nama_menu = clean_input($_POST['nama_menu']);
    $harga = (float)$_POST['harga'];
    $kategori = clean_input($_POST['kategori']);
    $deskripsi = clean_input($_POST['deskripsi']);
    $id_menu = isset($_POST['id_menu']) ? (int)$_POST['id_menu'] : 0;
    
    // Validasi
    if(empty($nama_menu) || $harga <= 0 || empty($kategori)) {
        $error = "Nama menu, harga, dan kategori harus diisi dengan benar!";
    } else {
        try {
            if($id_menu > 0) {
                // Update menu
                $stmt = $pdo->prepare("UPDATE menu SET nama_menu = ?, harga = ?, kategori = ?, deskripsi = ? WHERE id_menu = ?");
                $stmt->execute([$nama_menu, $harga, $kategori, $deskripsi, $id_menu]);
                $success = "Menu berhasil diupdate!";
            } else {
                // Insert menu baru
                $stmt = $pdo->prepare("INSERT INTO menu (nama_menu, harga, kategori, deskripsi) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nama_menu, $harga, $kategori, $deskripsi]);
                $success = "Menu berhasil ditambahkan!";
            }
        } catch(PDOException $e) {
            $error = "Gagal menyimpan menu: " . $e->getMessage();
        }
    }
}

// Proses hapus menu
if(isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM menu WHERE id_menu = ?");
        $stmt->execute([(int)$_GET['delete']]);
        $success = "Menu berhasil dihapus!";
    } catch(PDOException $e) {
        $error = "Gagal menghapus menu: " . $e->getMessage();
    }
}

// Ambil data menu untuk edit
$edit_menu = null;
if(isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM menu WHERE id_menu = ?");
        $stmt->execute([(int)$_GET['edit']]);
        $edit_menu = $stmt->fetch();
    } catch(PDOException $e) {
        $error = "Menu tidak ditemukan.";
    }
}

// Ambil semua menu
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
    <title>Kelola Menu - Fukuzushi Restaurant</title>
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
        
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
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
        
        .form-row {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .form-row .form-group {
            flex: 1;
            margin-bottom: 0;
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
            
            .menu-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                flex-direction: column;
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
            <li><a href="menu.php" class="active"><i class="fas fa-utensils"></i> Kelola Menu</a></li>
            <li><a href="pembayaran.php"><i class="fas fa-credit-card"></i> Pembayaran</a></li>
            <li><a href="laporan.php"><i class="fas fa-chart-bar"></i> Laporan</a></li>
            <li><a href="index.php"><i class="fas fa-home"></i> Lihat Website</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <h1 style="margin-bottom: 2rem; color: #333;">
            <i class="fas fa-utensils"></i> Kelola Menu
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
        
        <!-- Form Tambah/Edit Menu -->
        <div class="card">
            <h3 style="margin-bottom: 1.5rem; color: #333;">
                <i class="fas fa-plus-circle"></i> <?php echo $edit_menu ? 'Edit Menu' : 'Tambah Menu Baru'; ?>
            </h3>
            
            <form method="POST">
                <?php if($edit_menu): ?>
                    <input type="hidden" name="id_menu" value="<?php echo $edit_menu['id_menu']; ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="nama_menu">
                            <i class="fas fa-hamburger"></i> Nama Menu *
                        </label>
                        <input type="text" class="form-control" id="nama_menu" name="nama_menu" 
                               value="<?php echo $edit_menu ? htmlspecialchars($edit_menu['nama_menu']) : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="harga">
                            <i class="fas fa-money-bill-wave"></i> Harga *
                        </label>
                        <input type="number" class="form-control" id="harga" name="harga" min="0" step="1000"
                               value="<?php echo $edit_menu ? $edit_menu['harga'] : ''; ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="kategori">
                        <i class="fas fa-tags"></i> Kategori *
                    </label>
                    <select class="form-control" id="kategori" name="kategori" required>
                        <option value="">Pilih Kategori</option>
                        <option value="Sushi" <?php echo ($edit_menu && $edit_menu['kategori'] == 'Sushi') ? 'selected' : ''; ?>>Sushi</option>
                        <option value="Sashimi" <?php echo ($edit_menu && $edit_menu['kategori'] == 'Sashimi') ? 'selected' : ''; ?>>Sashimi</option>
                        <option value="Tempura" <?php echo ($edit_menu && $edit_menu['kategori'] == 'Tempura') ? 'selected' : ''; ?>>Tempura</option>
                        <option value="Ramen" <?php echo ($edit_menu && $edit_menu['kategori'] == 'Ramen') ? 'selected' : ''; ?>>Ramen</option>
                        <option value="Donburi" <?php echo ($edit_menu && $edit_menu['kategori'] == 'Donburi') ? 'selected' : ''; ?>>Donburi</option>
                        <option value="Yakitori" <?php echo ($edit_menu && $edit_menu['kategori'] == 'Yakitori') ? 'selected' : ''; ?>>Yakitori</option>
                        <option value="Dessert" <?php echo ($edit_menu && $edit_menu['kategori'] == 'Dessert') ? 'selected' : ''; ?>>Dessert</option>
                        <option value="Minuman" <?php echo ($edit_menu && $edit_menu['kategori'] == 'Minuman') ? 'selected' : ''; ?>>Minuman</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="deskripsi">
                        <i class="fas fa-align-left"></i> Deskripsi
                    </label>
                    <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3" 
                              placeholder="Deskripsi singkat menu..."><?php echo $edit_menu ? htmlspecialchars($edit_menu['deskripsi']) : ''; ?></textarea>
                </div>
                
                <div style="text-align: right;">
                    <?php if($edit_menu): ?>
                        <a href="menu.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Batal
                        </a>
                    <?php endif; ?>
                    <button type="submit" name="save_menu" class="btn btn-primary">
                        <i class="fas fa-save"></i> <?php echo $edit_menu ? 'Update Menu' : 'Tambah Menu'; ?>
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Daftar Menu -->
        <div class="card">
            <h3 style="margin-bottom: 1.5rem; color: #333;">
                <i class="fas fa-list"></i> Daftar Menu (<?php echo count($menus); ?> item)
            </h3>
            
            <?php if(!empty($menu_by_category)): ?>
                <?php foreach($menu_by_category as $kategori => $items): ?>
                    <h4 style="color: #667eea; margin: 2rem 0 1rem 0; border-bottom: 2px solid #667eea; padding-bottom: 0.5rem;">
                        <i class="fas fa-tag"></i> <?php echo htmlspecialchars($kategori); ?> (<?php echo count($items); ?> item)
                    </h4>
                    
                    <div class="menu-grid">
                        <?php foreach($items as $menu): ?>
                            <div class="menu-card">
                                <div class="menu-card-body">
                                    <h5><?php echo htmlspecialchars($menu['nama_menu']); ?></h5>
                                    <div class="price"><?php echo format_rupiah($menu['harga']); ?></div>
                                    <p class="description">
                                        <?php echo htmlspecialchars($menu['deskripsi'] ?: 'Tidak ada deskripsi'); ?>
                                    </p>
                                    
                                    <div style="display: flex; gap: 0.5rem; justify-content: center;">
                                        <a href="menu.php?edit=<?php echo $menu['id_menu']; ?>" class="btn btn-warning" style="flex: 1;">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <button onclick="deleteMenu(<?php echo $menu['id_menu']; ?>, '<?php echo htmlspecialchars($menu['nama_menu']); ?>')" 
                                                class="btn btn-danger" style="flex: 1;">
                                            <i class="fas fa-trash"></i> Hapus
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> Belum ada menu yang ditambahkan. Silakan tambah menu baru.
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
        
        function deleteMenu(id, nama) {
            if (confirm(`Apakah Anda yakin ingin menghapus menu "${nama}"?\n\nTindakan ini tidak dapat dibatalkan.`)) {
                window.location.href = `menu.php?delete=${id}`;
            }
        }
        
        // Format input harga
        document.getElementById('harga').addEventListener('input', function() {
            let value = this.value.replace(/[^0-9]/g, '');
            this.value = value;
        });
        
        // Tambah kategori custom
        document.getElementById('kategori').addEventListener('change', function() {
            if (this.value === 'custom') {
                const customKategori = prompt('Masukkan nama kategori baru:');
                if (customKategori && customKategori.trim()) {
                    const option = document.createElement('option');
                    option.value = customKategori.trim();
                    option.text = customKategori.trim();
                    option.selected = true;
                    this.appendChild(option);
                } else {
                    this.value = '';
                }
            }
        });
        
        // Auto-save draft (localStorage)
        const formElements = ['nama_menu', 'harga', 'kategori', 'deskripsi'];
        
        // Load draft
        if (!<?php echo $edit_menu ? 'true' : 'false'; ?>) {
            formElements.forEach(field => {
                const savedValue = localStorage.getItem(`menu_draft_${field}`);
                if (savedValue) {
                    const element = document.getElementById(field);
                    if (element) element.value = savedValue;
                }
            });
        }
        
        // Save draft
        formElements.forEach(field => {
            const element = document.getElementById(field);
            if (element) {
                element.addEventListener('input', function() {
                    if (!<?php echo $edit_menu ? 'true' : 'false'; ?>) {
                        localStorage.setItem(`menu_draft_${field}`, this.value);
                    }
                });
            }
        });
        
        // Clear draft on successful submit
        document.querySelector('form').addEventListener('submit', function() {
            if (!<?php echo $edit_menu ? 'true' : 'false'; ?>) {
                formElements.forEach(field => {
                    localStorage.removeItem(`menu_draft_${field}`);
                });
            }
        });
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl+S to save form
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                document.querySelector('form').submit();
            }
            
            // Ctrl+N to focus on nama menu field
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                document.getElementById('nama_menu').focus();
            }
        });
        
        // Show keyboard shortcuts hint
        console.log('Keyboard shortcuts:');
        console.log('Ctrl+S: Save form');
        console.log('Ctrl+N: Focus on nama menu field');
    </script>
</body>
</html>