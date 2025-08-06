<?php
session_start();
require_once 'configkoneksi.php';
require_once 'functions.php';

// Redirect if already logged in
if (isset($_SESSION['kasir_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_kasir = clean_input($_POST['nama_kasir']);
    $username = clean_input($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($nama_kasir) || empty($username) || empty($password)) {
        $error = "Semua field harus diisi!";
    } else {
        try {
            // Check if username already exists
            $stmt = $pdo->prepare("SELECT * FROM kasir WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->rowCount() > 0) {
                $error = "Username sudah terdaftar!";
            } else {
                // Insert new kasir into database
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO kasir (nama_kasir, username, password) VALUES (?, ?, ?)");
                $stmt->execute([$nama_kasir, $username, $hashed_password]);
                $success = "Registrasi berhasil! Silakan login.";
            }
        } catch (PDOException $e) {
            $error = "Terjadi kesalahan sistem. Silakan coba lagi.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Kasir - Fukuzushi Restaurant</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
    body {
        background: linear-gradient(135deg, #6a11cb, #2575fc); /* Background gradient */
        font-family: Arial, sans-serif; /* Font style */
    }

    .register-container {
        width: 400px; /* Set the width of the container */
        margin: 50px auto; /* Center the container */
        background-color: white; /* Background color for the form */
        padding: 20px; /* Padding inside the form */
        border-radius: 10px; /* Rounded corners */
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); /* Shadow effect */
    }

    h2 {
        text-align: center; /* Center header text */
        color: #333; /* Header text color */
    }

    .alert {
        padding: 10px; /* Padding for alerts */
        margin-bottom: 15px; /* Space below alerts */
        border-radius: 5px; /* Rounded corners for alerts */
    }

    .alert-danger {
        background-color: #f8d7da; /* Light red background for error */
        color: #721c24; /* Dark red text for error */
    }

    .alert-success {
        background-color: #d4edda; /* Light green background for success */
        color: #155724; /* Dark green text for success */
    }

    .input-group {
        margin-bottom: 15px; /* Space below input groups */
    }

    input[type="text"], input[type="password"] {
        width: 100%; /* Full width */
        padding: 10px; /* Padding for inputs */
        border: 1px solid #ced4da; /* Border color */
        border-radius: 5px; /* Rounded corners */
        box-sizing: border-box; /* Include padding in width */
    }

    input[type="text"]:focus, input[type="password"]:focus {
        border-color: #007bff; /* Border color on focus */
        outline: none; /* Remove outline */
    }

    .btn {
        width: 100%; /* Full button width */
        padding: 10px; /* Padding for button */
        background-color: #007bff; /* Button background color */
        color: white; /* Button text color */
        border: none; /* Remove border */
        border-radius: 5px; /* Rounded corners */
        cursor: pointer; /* Pointer cursor on hover */
    }

    .btn:hover {
        background-color: #0056b3; /* Darker blue on hover */
    }

    small {
        display: block; /* Display as a block */
        text-align: center; /* Center the text */
        margin-top: 15px; /* Margin on top */
    }

    </style>

</head>
<body>
    <div class="register-container">
        <h2>Registrasi Kasir</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?php echo $error; ?>
            </div>
        <?php elseif ($success): ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="input-group">
                <input type="text" name="nama_kasir" placeholder="Nama Staff" required>
            </div>
            <div class="input-group">
                <input type="text" name="username" placeholder="Username" required>
            </div>
            <div class="input-group">
                <input type="password" name="password" placeholder="Password" required>
            </div>
            <button type="submit" class="btn btn-primary">Daftar</button>
        </form>
        
        <div>
            <small>Sudah punya akun? <a href="login.php">Login di sini</a></small>
        </div>
    </div>
</body>
</html>
