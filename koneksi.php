<?php
$host = 'localhost';
$db = 'db_uts';
$user = 'root';
$pass = ''; // Kosongkan jika password root-mu kosong

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Mengatur timezone jika diperlukan
date_default_timezone_set('Asia/Jakarta');
?>