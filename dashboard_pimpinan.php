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
                          <option value="1" <?= $tw_aktif == '1' ? 'selected' : ''; ?>>TW 1</option>
                          <option value="2" <?= $tw_aktif == '2' ? 'selected' : ''; ?>>TW 2</option>
                          <option value="3" <?= $tw_aktif == '3' ? 'selected' : ''; ?>>TW 3</option>
                           <option value="4" <?= $tw_aktif == '4' ? 'selected' : ''; ?>>TW 4</option>
                    </select>
                </div>
            </form>

            <div class="flex space-x-3">
                <button onclick="downloadGrafik()" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-xs font-bold shadow flex items-center gap-2 transition">
                    Unduh Grafik
                </button>
                <button onclick="unduhPDF()" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-xs font-bold shadow flex items-center gap-2 transition">
                    Download PDF
                </button>
            </div>
        </div>
        
        <div id="areaLaporan" class="space-y-6">
            
            <div class="hidden print:block text-center border-b-2 border-gray-300 pb-4 mb-4">
                <h1 class="text-xl font-bold uppercase text-gray-800">Laporan Realisasi Anggaran OPD</h1>
                <p class="text-sm text-gray-600">Pemerintah Kota Singkawang — Tahun <?= htmlspecialchars($tahun_aktif); ?> (<?= htmlspecialchars($tw_aktif); ?>)</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="md:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="bg-white p-6 rounded-xl shadow border-l-4 border-blue-500 flex flex-col justify-center">
                        <span class="text-sm font-semibold text-gray-400 uppercase">Total Pagu OPD</span>
                        <span class="text-2xl font-bold text-blue-800 mt-1"><?= formatRupiah($total_pagu); ?></span>
                    </div>
                    <div class="bg-white p-6 rounded-xl shadow border-l-4 border-green-500 flex flex-col justify-center">
                        <span class="text-sm font-semibold text-gray-400 uppercase">Total Capaian Realisasi OPD</span>
                        <span class="text-2xl font-bold text-green-600 mt-1"><?= formatRupiah($total_realisasi); ?></span>
                    </div>
                    <div class="bg-white p-6 rounded-xl shadow border-l-4 border-yellow-500 flex flex-col justify-center sm:col-span-2">
                        <span class="text-sm font-semibold text-gray-400 uppercase">Sisa Anggaran Belum Terealisasi</span>
                        <span class="text-2xl font-bold text-yellow-600 mt-1"><?= formatRupiah($sisa_anggaran); ?></span>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-xl shadow flex flex-col items-center justify-center">
                    <h3 class="text-sm font-bold text-gray-700 uppercase mb-4 text-center">Persentase Capaian</h3>
                    <div class="w-48 h-48">
                        <canvas id="chartBulatPimpinan"></canvas>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow overflow-hidden">
                <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-bold text-gray-800">Tabel Capaian Realisasi Keuangan per OPD (Data <?= htmlspecialchars($tahun_aktif); ?> - <?= htmlspecialchars($tw_aktif); ?>)</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-blue-50 text-blue-900 uppercase text-xs font-bold tracking-wider border-b border-blue-200">
                                <th class="px-6 py-3">No</th>
                                <th class="px-6 py-3">Nama OPD</th>
                                <th class="px-6 py-3 text-right">Pagu Anggaran</th>
                                <th class="px-6 py-3 text-right">Realisasi Keuangan</th>
                                <th class="px-6 py-3 text-center">Persentase</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 text-sm text-gray-700">
                            <?php if (count($data_opd) > 0): ?>
                                <?php $no = 1; foreach ($data_opd as $row): ?>
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="px-6 py-4 font-medium text-gray-900"><?= $no++; ?></td>
                                        <td class="px-6 py-4 font-semibold text-gray-800"><?= htmlspecialchars($row['nama_opd']); ?></td>
                                        <td class="px-6 py-4 text-right"><?= formatRupiah($row['pagu']); ?></td>
                                        <td class="px-6 py-4 text-right text-green-600 font-medium"><?= formatRupiah($row['realisasi']); ?></td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                                <?= $row['persentase']; ?>%
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-gray-500 font-medium">Belum ada data laporan anggaran untuk Tahun <?= htmlspecialchars($tahun_aktif); ?> <?= htmlspecialchars($tw_aktif); ?>.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
        </div>
    </div>

    <script>
        const ctx = document.getElementById('chartBulatPimpinan').getContext('2d');
        const totalRealisasi = <?= $total_realisasi; ?>;
        const sisaAnggaran = <?= $sisa_anggaran; ?>;

        // JAVASCRIPT FIXED
        const dataChart = (totalRealisasi === 0 && sisaAnggaran === 0) ? : [totalRealisasi, sisaAnggaran];
        const colorChart = (totalRealisasi === 0 && sisaAnggaran === 0) ? ['#E5E7EB', '#E5E7EB'] : ['#10B981', '#F59E0B'];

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

        function downloadGrafik() {
            const imageLink = document.createElement('a');
            imageLink.download = 'Grafik_Tahun_<?= htmlspecialchars($tahun_aktif) ?>.png';
            imageLink.href = myChart.toBase64Image();
            imageLink.click(); 
        }

        function unduhPDF() {
            const element = document.getElementById('areaLaporan');
            const opsi = {
                margin:       0.3,
                filename:     'Laporan_<?= htmlspecialchars($tahun_aktif) ?>_<?= htmlspecialchars($tw_aktif) ?>.pdf',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2 },
                jsPDF:        { unit: 'in', format: 'A4', orientation: 'portrait' }
            };
            html2pdf().set(opsi).from(element).save();
        }
    </script>
</body>
</html>