<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "auth_session.php";

if (($_SESSION["user"]["role"] ?? "") !== "admin") {
    http_response_code(403);
    echo json_encode(["status" => "error", "pesan" => "Akses khusus admin."]);
    exit;
}

require_once "koneksi.php";
$query = "
    SELECT p.id_pesanan AS id, p.nama_penerima, p.alamat, p.no_whatsapp,
           p.metode_pembayaran, p.total_harga, p.tanggal_pesan AS created_at,
           p.status_pesanan,
           COALESCE(
               GROUP_CONCAT(CONCAT(pr.nama_produk, ' x', d.jumlah) ORDER BY d.id_detail SEPARATOR ', '),
               'Belum ada rincian'
           ) AS rincian_item
    FROM pesanan p
    LEFT JOIN detail_pesanan d ON d.id_pesanan = p.id_pesanan
    LEFT JOIN produk pr ON pr.id_produk = d.id_produk
    GROUP BY p.id_pesanan
    ORDER BY p.tanggal_pesan DESC
";
$result = mysqli_query($koneksi, $query);
$pesanan = [];
while ($row = mysqli_fetch_assoc($result)) {
    $pesanan[] = $row;
}

echo json_encode(["status" => "sukses", "pesanan" => $pesanan]);
?>
