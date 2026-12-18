<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "auth_session.php";
require_once "koneksi.php";

if (($_SESSION["user"]["role"] ?? "") !== "user") {
    http_response_code(401);
    echo json_encode(["status" => "error", "pesan" => "Masuk sebagai pengguna untuk membuat pesanan."]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["status" => "error", "pesan" => "Metode request tidak diizinkan."]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);
$input = is_array($input) ? $input : [];
$nama = trim(is_string($input["nama"] ?? null) ? $input["nama"] : "");
$alamat = trim(is_string($input["alamat"] ?? null) ? $input["alamat"] : "");
$whatsapp = trim(is_string($input["whatsapp"] ?? null) ? $input["whatsapp"] : "");
$metode = $input["metode"] ?? "";
$keranjangInput = $input["keranjang"] ?? null;
$metodeDiizinkan = ["Transfer Bank", "QRIS", "COD"];

if ($nama === "" || $alamat === "" || $whatsapp === "" ||
    !is_string($metode) || !in_array($metode, $metodeDiizinkan, true) ||
    !is_array($keranjangInput) || count($keranjangInput) === 0 || count($keranjangInput) > 20) {
    http_response_code(400);
    echo json_encode(["status" => "error", "pesan" => "Data penerima, metode pembayaran, dan keranjang wajib diisi dengan benar."]);
    exit;
}

$keranjang = [];
foreach ($keranjangInput as $item) {
    if (!is_array($item)) {
        http_response_code(400);
        echo json_encode(["status" => "error", "pesan" => "Data item keranjang tidak valid."]);
        exit;
    }

    $idProduk = filter_var($item["id"] ?? null, FILTER_VALIDATE_INT);
    $jumlah = filter_var($item["jumlah"] ?? null, FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 1, "max_range" => 1000000]
    ]);
    if ($idProduk === false || $idProduk < 1 || $jumlah === false) {
        http_response_code(400);
        echo json_encode(["status" => "error", "pesan" => "Produk atau jumlah dalam keranjang tidak valid."]);
        exit;
    }
    $keranjang[$idProduk] = ($keranjang[$idProduk] ?? 0) + $jumlah;
}

class PesananTidakValidException extends Exception
{
}

mysqli_begin_transaction($koneksi);

try {
    $produkDipesan = [];
    $totalHarga = 0;
    $stmtProduk = mysqli_prepare(
        $koneksi,
        "SELECT id_produk, nama_produk, harga, stok FROM produk WHERE id_produk = ? FOR UPDATE"
    );

    foreach ($keranjang as $idProduk => $jumlah) {
        mysqli_stmt_bind_param($stmtProduk, "i", $idProduk);
        mysqli_stmt_execute($stmtProduk);
        $resultProduk = mysqli_stmt_get_result($stmtProduk);
        $produk = mysqli_fetch_assoc($resultProduk);
        mysqli_free_result($resultProduk);

        if (!$produk) {
            throw new PesananTidakValidException("Produk tidak ditemukan.");
        }
        if ((int) $produk["stok"] < $jumlah) {
            throw new PesananTidakValidException(
                "Stok " . $produk["nama_produk"] . " tidak mencukupi. Sisa stok: " . (int) $produk["stok"] . "."
            );
        }

        $produk["jumlah"] = $jumlah;
        $produk["subtotal"] = (int) $produk["harga"] * $jumlah;
        $produkDipesan[] = $produk;
        $totalHarga += $produk["subtotal"];
    }

    $idUser = (int) $_SESSION["user"]["id"];
    $stmtPesanan = mysqli_prepare(
        $koneksi,
        "INSERT INTO pesanan (id_user, nama_penerima, alamat, no_whatsapp, metode_pembayaran, total_harga, status_pesanan) VALUES (?, ?, ?, ?, ?, ?, 'Menunggu Konfirmasi')"
    );
    mysqli_stmt_bind_param($stmtPesanan, "issssi", $idUser, $nama, $alamat, $whatsapp, $metode, $totalHarga);
    mysqli_stmt_execute($stmtPesanan);
    $idPesanan = mysqli_insert_id($koneksi);

    $stmtDetail = mysqli_prepare(
        $koneksi,
        "INSERT INTO detail_pesanan (id_pesanan, id_produk, jumlah, subtotal) VALUES (?, ?, ?, ?)"
    );
    $stmtKurangiStok = mysqli_prepare(
        $koneksi,
        "UPDATE produk SET stok = stok - ? WHERE id_produk = ? AND stok >= ?"
    );

    foreach ($produkDipesan as $produk) {
        $idProduk = (int) $produk["id_produk"];
        $jumlah = (int) $produk["jumlah"];
        $subtotal = (int) $produk["subtotal"];
        mysqli_stmt_bind_param($stmtDetail, "iiii", $idPesanan, $idProduk, $jumlah, $subtotal);
        mysqli_stmt_execute($stmtDetail);

        mysqli_stmt_bind_param($stmtKurangiStok, "iii", $jumlah, $idProduk, $jumlah);
        mysqli_stmt_execute($stmtKurangiStok);
        if (mysqli_stmt_affected_rows($stmtKurangiStok) !== 1) {
            throw new PesananTidakValidException("Stok berubah. Muat ulang keranjang lalu coba lagi.");
        }
    }

    mysqli_commit($koneksi);
    echo json_encode([
        "status" => "sukses",
        "id_pesanan" => $idPesanan,
        "total_harga" => $totalHarga,
        "pesan" => "Pesanan berhasil disimpan."
    ]);
} catch (PesananTidakValidException $e) {
    mysqli_rollback($koneksi);
    http_response_code(409);
    echo json_encode(["status" => "error", "pesan" => $e->getMessage()]);
} catch (Exception $e) {
    mysqli_rollback($koneksi);
    error_log("Gagal menyimpan pesanan: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["status" => "error", "pesan" => "Gagal menyimpan pesanan. Silakan coba lagi."]);
}
?>
