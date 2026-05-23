<?php
session_start();
// Proteksi halaman
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pimpinan') {
    header("Location: login.php");
    exit();
}

// Panggil file koneksi database
require_once 'config/koneksi.php';

// Fungsi pengaman formatRupiah
if (!function_exists('formatRupiah')) {
    function formatRupiah($angka) {
        return "Rp " . number_format((float)$angka, 0, ',', '.');
    }
}

// ==========================================
// LOGIKA FILTER TAHUN OTOMATIS YANG BENAR
// ==========================================
// 1. Ambil daftar Tahun yang tersedia di database buat Dropdown
$list_tahun = $pdo->query("SELECT DISTINCT tahun FROM laporan_realisasi WHERE tahun IS NOT NULL ORDER BY tahun DESC")->fetchAll(PDO::FETCH_COLUMN);

// 2. Tentukan Tahun & TW aktif
// FIX: Tambahkan index pada $list_tahun agar tidak terjadi "Array to string conversion"
$tahun_aktif = $_GET['tahun'] ?? (!empty($list_tahun) ? $list_tahun : date('Y'));

// FIX: Sesuaikan dengan isi database yang hanya memakai angka (1, 2, 3, 4)
$tw_aktif = $_GET['triwulan'] ?? '1';

// 3. Ambil data HANYA untuk tahun dan triwulan yang dipilih
// 3. Ambil data HANYA untuk tahun dan triwulan yang dipilih, TAPI kecualikan baris 'JUMLAH'
$sql_tabel = "SELECT * FROM laporan_realisasi WHERE tahun = :tahun AND triwulan = :tw AND nama_opd != 'JUMLAH' ORDER BY persentase DESC";
$stmt_tabel = $pdo->prepare($sql_tabel);
$stmt_tabel->execute(['tahun' => $tahun_aktif, 'tw' => $tw_aktif]);
$data_opd = $stmt_tabel->fetchAll();

// 4. Ambil TOTAL langsung dari baris 'JUMLAH' di database tanpa perlu dihitung (SUM) lagi
$sql_total = "SELECT pagu as total_pagu, realisasi as total_realisasi FROM laporan_realisasi WHERE tahun = :tahun AND triwulan = :tw AND nama_opd = 'JUMLAH'";
$stmt_total = $pdo->prepare($sql_total);
$stmt_total->execute(['tahun' => $tahun_aktif, 'tw' => $tw_aktif]);
$total = $stmt_total->fetch();

$total_pagu = $total['total_pagu'] ?? 0;
$total_realisasi = $total['total_realisasi'] ?? 0;
$sisa_anggaran = $total_pagu - $total_realisasi;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Pimpinan - E-Monitoring</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-gray-100 font-sans min-h-screen">

    <nav class="bg-blue-800 text-white shadow-md px-6 py-4 flex justify-between items-center no-print">
        <div>
            <h1 class="text-xl font-bold uppercase tracking-wider">Dashboard Pimpinan</h1>
            <p class="text-xs text-blue-200">Selamat Datang, <?= htmlspecialchars($_SESSION['nama'] ?? 'Pimpinan'); ?></p>
        </div>
        <div class="flex items-center space-x-4">
            <a href="realisasi.php" class="bg-blue-600 hover:bg-blue-700 border border-blue-500 px-4 py-2 rounded text-sm font-bold shadow transition">Laporan Realisasi</a>
            <a href="rekapitulasi.php" class="bg-blue-600 hover:bg-blue-700 border border-blue-500 px-4 py-2 rounded text-sm font-bold shadow transition">Rekapitulasi Data</a>
            <a href="capaian.php" class="bg-blue-600 hover:bg-blue-700 border border-blue-500 px-4 py-2 rounded text-sm font-bold shadow transition">Persentase Capaian</a>
            <a href="dashboard_pimpinan.php" class="bg-blue-600 hover:bg-blue-700 border border-blue-500 px-4 py-2 rounded text-sm font-bold shadow transition">Dashboard</a>
            <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-4 py-2 rounded text-sm font-semibold transition">Keluar</a>
        </div>
    </nav>
    
    <div class="container mx-auto p-6 space-y-6">
        
        <div class="flex flex-wrap items-center justify-between gap-4 no-print bg-white p-4 rounded-xl shadow-sm border-l-4 border-indigo-500">
            
            <form method="GET" action="" class="flex items-center space-x-3">
                <div class="flex items-center space-x-2">
                    <span class="text-sm font-bold text-gray-700">Tampilkan Data: </span>
                </div>
                <div>
                    <select name="tahun" onchange="this.form.submit()" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 px-3 py-1.5 font-bold cursor-pointer">
                        <?php foreach ($list_tahun as $th): ?>
                            <option value="<?= $th; ?>" <?= $th == $tahun_aktif ? 'selected' : ''; ?>>Tahun <?= $th; ?></option>
                        <?php endforeach; ?>
                        <?php if(empty($list_tahun)): ?> <option><?= date('Y'); ?></option> <?php endif; ?>
                    </select>
                </div>
                <div>
                    <select name="triwulan" onchange="this.form.submit()" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 px-3 py-1.5 font-bold cursor-pointer">
                        <option value="TW 1" <?= $tw_aktif == 'TW 1' ? 'selected' : ''; ?>>TW 1</option>
                        <option value="TW 2" <?= $tw_aktif == 'TW 2' ? 'selected' : ''; ?>>TW 2</option>
                        <option value="TW 3" <?= $tw_aktif == 'TW 3' ? 'selected' : ''; ?>>TW 3</option>
                        <option value="TW 4" <?= $tw_aktif == 'TW 4' ? 'selected' : ''; ?>>TW 4</option>
                    </select>
                </div>
            </form>
    
    <div class="container mx-auto px-4 py-8">
        <div class="bg-white p-6 rounded-xl shadow-sm max-w-lg mx-auto">
                <h3 class="text-sm font-bold text-gray-700 uppercase mb-4 text-center">Persentase Capaian Realisasi OPD</h3>
                <div class="w-48 h-48">
                    <canvas id="chartBulatPimpinan"></canvas>

                    </tbody>
    </div>

     <script>
        const ctx = document.getElementById('chartBulatPimpinan').getContext('2d');
        
        const totalRealisasi = <?= $total_realisasi; ?>;
        const sisaAnggaran = <?= $sisa_anggaran; ?>;

        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Sudah Terealisasi', 'Sisa Anggaran'],
                datasets: [{
                    data: [totalRealisasi, sisaAnggaran],
                    backgroundColor: ['#10B981', '#F59E0B'],
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            font: { size: 11 }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>