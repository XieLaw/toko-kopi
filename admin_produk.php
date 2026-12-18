<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "auth_session.php";

if (($_SESSION["user"]["role"] ?? "") !== "admin") {
    http_response_code(403);
    echo json_encode(["status" => "error", "pesan" => "Akses khusus admin."]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["status" => "error", "pesan" => "Metode request tidak diizinkan."]);
    exit;
}

require_once "koneksi.php";
$input = json_decode(file_get_contents("php://input"), true);
$input = is_array($input) ? $input : [];
$idProduk = filter_var($input["id_produk"] ?? null, FILTER_VALIDATE_INT);
$stok = filter_var($input["stok"] ?? null, FILTER_VALIDATE_INT, [
    "options" => ["min_range" => 0, "max_range" => 1000000]
]);

if ($idProduk === false || $idProduk < 1 || $stok === false) {
    http_response_code(400);
    echo json_encode(["status" => "error", "pesan" => "ID produk atau jumlah stok tidak valid."]);
    exit;
}

$stmt = mysqli_prepare($koneksi, "SELECT id_produk FROM produk WHERE id_produk = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $idProduk);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);

if (mysqli_stmt_num_rows($stmt) === 0) {
    http_response_code(404);
    echo json_encode(["status" => "error", "pesan" => "Produk tidak ditemukan."]);
    exit;
}

$update = mysqli_prepare($koneksi, "UPDATE produk SET stok = ? WHERE id_produk = ?");
mysqli_stmt_bind_param($update, "ii", $stok, $idProduk);
mysqli_stmt_execute($update);

echo json_encode(["status" => "sukses", "pesan" => "Stok berhasil diperbarui."]);
?>
