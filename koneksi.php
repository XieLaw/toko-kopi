<?php
$host     = "localhost";
$username = "root";
$password = ""; // Laragon & XAMPP default-nya kosong
$database = "db_toko_kopi";

$productionConfig = __DIR__ . "/koneksi.production.php";
if (is_file($productionConfig)) {
    require $productionConfig;
}

$koneksi = mysqli_connect($host, $username, $password, $database);

if (mysqli_connect_errno()) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "pesan"  => "Koneksi database gagal: " . mysqli_connect_error()
    ]);
    exit;
}

mysqli_set_charset($koneksi, "utf8mb4");
?>