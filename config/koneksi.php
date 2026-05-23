<?php
$host   = "localhost";
$dbname = "db_monitoring_opd";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    
    // Set proteksi error handling tingkat tinggi
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    
} catch (PDOException $e) {
    die("Eror Asli MySQL: " . $e->getMessage());
}

// Global Helper untuk Format Keuangan Indonesia
function formatRupiah($angka) {
    return "Rp " . number_format($angka, 2, ',', '.');
}
?>