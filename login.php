<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Sistem Monitoring Realisasi OPD - Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Mengatur background gambar dengan efek gelap transparan (overlay) */
        body {
            background-image: linear-gradient(rgba(17, 24, 39, 0.75), rgba(17, 24, 39, 0.75)), url('Kota Ikon.png');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
        }
    </style>
</head>
<body class="flex flex-col items-center justify-center h-screen px-4">

    <div class="text-center mb-6 flex flex-col items-center animate-fade-in">
        <img src="logo.png" alt="Logo Pemkot Singkawang" class="w-85 h-auto mb-auto drop-shadow-[0_5px_15px_rgba(0,0,0,0.5)]">

        </h1>
    </div>

    <div class="bg-white p-8 rounded-2xl shadow-2xl w-full max-w-md border border-gray-100">
        
        <div class="text-center mb-6">
            <h2 class="text-3xl font-extrabold text-blue-700 uppercase tracking-wide">Website Monitoring</h2>
            <p class="text-xs text-gray-500 mt-1 font-medium tracking-wide">Rekap Pagu & Realisasi Setiap OPD</p>
        </div>
        
        <form action="login_proses.php" method="POST" class="space-y-5">
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">Username </label>
                <input type="text" name="username" required placeholder="Masukkan username..."
                       class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-600 focus:border-transparent outline-none transition text-gray-800 bg-gray-50">
            </div>
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">Kata Sandi</label>
                <input type="password" name="password" required placeholder="Masukkan kata sandi..."
                       class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-600 focus:border-transparent outline-none transition text-gray-800 bg-gray-50">
            </div>
            <button type="submit" name="submit_login" 
                    class="w-full bg-blue-700 hover:bg-blue-800 text-white font-bold py-3 px-4 rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 mt-2">
                Masuk ke Dashboard
            </button>
        </form>
        
    </div>

</body>
</html>