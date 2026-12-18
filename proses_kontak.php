<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "koneksi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["status" => "error", "pesan" => "Metode request tidak diizinkan."]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);

$nama  = trim($input["nama"] ?? "");
$pesan = trim($input["pesan"] ?? "");

if (empty($nama) || empty($pesan)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "pesan" => "Nama dan pesan wajib diisi!"]);
    exit;
}

$nama_safe  = htmlspecialchars($nama, ENT_QUOTES, 'UTF-8');
$pesan_safe = htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8');

$stmt = mysqli_prepare($koneksi, "INSERT INTO pesan_kontak (nama_pengirim, isi_pesan) VALUES (?, ?)");
mysqli_stmt_bind_param($stmt, "ss", $nama_safe, $pesan_safe);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(["status" => "sukses", "pesan" => "Pesan berhasil terkirim ke database!"]);
} else {
    http_response_code(500);
    echo json_encode(["status" => "error", "pesan" => "Gagal mengirim pesan."]);
}
?>