<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "koneksi.php";

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    echo json_encode(["status" => "error", "pesan" => "Metode request tidak diizinkan."]);
    exit;
}

$query = "
    SELECT id_produk AS id, nama_produk AS nama, jenis, roasting,
           asal_daerah AS asal, berat_gram, harga, deskripsi,
           catatan_rasa, gambar, stok
    FROM produk
    ORDER BY id_produk
";
$result = mysqli_query($koneksi, $query);
$produk = [];
while ($row = mysqli_fetch_assoc($result)) {
    $produk[] = $row;
}

echo json_encode(["status" => "sukses", "produk" => $produk]);
?>
