<?php
// File: config/database.php

// --- Pengaturan Koneksi Database ---
$host   = 'localhost';    // Nama host server database, biasanya 'localhost' untuk XAMPP
$dbname = 'siroki';      // Nama database yang sudah Anda buat di phpMyAdmin
$user   = 'root';         // Username default untuk database di XAMPP
$pass   = '';             // Password default untuk database di XAMPP adalah kosong

// --- Membuat Koneksi menggunakan PDO ---

// DSN (Data Source Name) untuk koneksi ke MySQL
$dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

// Opsi untuk koneksi PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Mengaktifkan mode error exception
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Mengatur mode fetch default menjadi array asosiatif
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Menonaktifkan emulasi prepared statements untuk keamanan
];

try {
    // Membuat objek PDO baru untuk koneksi
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // Jika koneksi gagal, hentikan program dan tampilkan pesan error
    // Pesan ini sebaiknya tidak ditampilkan di lingkungan produksi demi keamanan
    die("Koneksi ke database gagal: " . $e->getMessage());
}

// Jika file ini berhasil di-require, variabel $pdo akan tersedia
// untuk digunakan dalam menjalankan query SQL di file lain.
?>