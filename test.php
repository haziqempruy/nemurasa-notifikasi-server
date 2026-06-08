<?php
require_once __DIR__ . '/config/credentials.php';
require_once __DIR__ . '/fcm_helper.php';

echo "<h3>Diagnostic Test Backend FCM</h3>";

// 1. Cek Keberadaan File JSON
echo "<b>1. Lokasi file JSON:</b> " . SERVICE_ACCOUNT_PATH . "<br>";
if (file_exists(SERVICE_ACCOUNT_PATH)) {
    echo "<span style='color:green'>[OK] File service-account.json ditemukan.</span><br><br>";
} else {
    echo "<span style='color:red'>[ERROR] File service-account.json TIDAK DITEMUKAN! Pastikan lokasinya ada di dalam folder notifikasi-server (bukan di dalam folder config) dan namanya tidak ada tambahan .txt</span><br><br>";
    exit;
}

// 2. Cek Ekstensi OpenSSL
echo "<b>2. Status OpenSSL:</b><br>";
if (extension_loaded('openssl')) {
    echo "<span style='color:green'>[OK] Ekstensi OpenSSL aktif.</span><br><br>";
} else {
    echo "<span style='color:red'>[ERROR] Ekstensi OpenSSL belum aktif! Kamu harus buka php.ini di XAMPP, hapus tanda titik koma (;) di depan extension=openssl, lalu Restart Apache.</span><br><br>";
    exit;
}

// 3. Cek Ekstensi cURL
echo "<b>3. Status cURL:</b><br>";
if (extension_loaded('curl')) {
    echo "<span style='color:green'>[OK] Ekstensi cURL aktif.</span><br><br>";
} else {
    echo "<span style='color:red'>[ERROR] Ekstensi cURL belum aktif di php.ini!</span><br><br>";
    exit;
}

// 4. Uji Coba Tarik Token dari Google
echo "<b>4. Mencoba ambil Token dari Google API...</b><br>";
$token = getFcmAccessToken();
if ($token) {
    echo "<span style='color:green'>[SUCCESS] Access Token Berhasil Didapatkan! Server PHP kamu sudah sembuh.</span><br>";
    echo "<textarea rows='4' cols='60'>" . $token . "</textarea>";
} else {
    echo "<span style='color:red'>[ERROR] Gagal men-generate token. Ada masalah pada koneksi internet, pemblokiran Firewall/Antivirus, atau isi file service-account.json milikmu tidak valid/salah copy.</span><br>";
}
?>