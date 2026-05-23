<?php
session_start();
// Proteksi halaman: Pastikan hanya pimpinan yang bisa masuk
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pimpinan') {
    header("Location: login.php");
    exit();
}

// Panggil file koneksi database
require_once 'config/koneksi.php';

// 1. Ambil semua data untuk ditampilkan di Tabel
$sql_tabel = "SELECT * FROM laporan_realisasi ORDER BY persentase DESC";
$stmt_tabel = $pdo->query($sql_tabel);
$data_opd = $stmt_tabel->fetchAll();
$list_tahun = $pdo->query("SELECT DISTINCT tahun FROM laporan_realisasi WHERE tahun IS NOT NULL ORDER BY tahun DESC")->fetchAll(PDO::FETCH_COLUMN);

// 2. Tentukan Tahun & TW aktif (Kalau pimpinan milih dropdown, pakai itu. Kalau baru buka web, pakai tahun terbaru dari database)
// FIX: SUDAH DITAMBAHKAN DISINI BIAR TIDAK ERROR ARRAY TO STRING
$tahun_aktif = isset($_GET['tahun']) ? $_GET['tahun'] : (!empty($list_tahun) ? $list_tahun : date('Y'));
$tw_aktif = isset($_GET['triwulan']) ? $_GET['triwulan'] : 'TW 1';

$total_pagu = $total['total_pagu'] ?? 0;
$total_realisasi = $total['total_realisasi'] ?? 0;
$sisa_anggaran = $total_pagu - $total_realisasi;$sql_total = "SELECT SUM(pagu) as total_pagu, SUM(realisasi) as total_realisasi FROM laporan_realisasi WHERE tahun = :tahun AND triwulan = :tw";
$stmt_total = $pdo->prepare($sql_total);
$stmt_total->execute(['tahun' => $tahun_aktif, 'tw' => $tw_aktif]);
$total = $stmt_total->fetch();

$total_pagu = $total['total_pagu'] ?? 0;
$total_realisasi = $total['total_realisasi'] ?? 0;
$sisa_anggaran = $total_pagu - $total_realisasi;
// 2. Hitung TOTAL PAGU dan TOTAL REALISASI se-Kota untuk Grafik Bulat
$sql_total = "SELECT SUM(pagu) as total_pagu, SUM(realisasi) as total_realisasi FROM laporan_realisasi";
$stmt_total = $pdo->query($sql_total);
$total = $stmt_total->fetch();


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

    <nav class="bg-white-800 p-4 shadow-md flex justify-between items-center text-white">

                <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-blue-50 text-blue-900 uppercase text-xs font-bold tracking-wider border-b border-blue-200">
                            <th class="px-6 py-3">No</th>
                            <th class="px-6 py-3">Nama OPD</th>
                            <th class="px-6 py-3 text-right">Realisasi Keuangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-sm text-gray-700">
                        <?php if (count($data_opd) > 0): ?>
                            <?php $no = 1; foreach ($data_opd as $row): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 font-medium text-gray-900"><?= $no++; ?></td>
                                    <td class="px-6 py-4 font-semibold text-gray-800"><?= htmlspecialchars($row['nama_opd']); ?></td>
                                    <td class="px-6 py-4 text-right text-green-600 font-medium"><?= formatRupiah($row['realisasi']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="px-6 py-4 text-center text-gray-500">Belum ada data laporan anggaran.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            </div>
    </div>
</body>
</html>