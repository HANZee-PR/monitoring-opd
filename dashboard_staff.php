<?php
session_start();
require_once 'config/koneksi.php';

// GATEKEEPER: Cek otentikasi hak akses operator data staff
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Staff Dashboard - Input Realisasi</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <nav class="bg-teal-800 p-4 shadow-md flex justify-between items-center text-white">
        <div>
            <h1 class="text-xl font-bold tracking-wider">PANEL OPERATOR - INPUT DATA</h1>
        </div>
        <div class="flex items-center gap-4">
            <span class="text-sm">👤 Operator: <?php echo htmlspecialchars($_SESSION['nama']); ?></span>
            <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-xs px-3 py-1.5 rounded font-bold transition">Log Out</a>
        </div>
    </nav>
    
    <div class="container mx-auto px-4 py-8">
        <div class="bg-white p-6 rounded-xl shadow-sm max-w-lg mx-auto">
            <h3 class="text-lg font-bold text-gray-700 mb-4">Form Input Realisasi Anggaran OPD</h3>
            <p class="text-xs text-gray-500 mb-4">Pastikan nominal inputan akurat tanpa titik/koma (Contoh: tulis 15000000000 untuk 15 Miliar).</p>
            
            </div>
    </div>
</body>
</html>