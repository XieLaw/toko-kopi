<?php
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Jalankan file ini hanya melalui PHP CLI.\n");
}

require_once "koneksi.php";

$username = "admin";
$check = mysqli_prepare($koneksi, "SELECT id FROM users WHERE username = ? LIMIT 1");
mysqli_stmt_bind_param($check, "s", $username);
mysqli_stmt_execute($check);
mysqli_stmt_store_result($check);

if (mysqli_stmt_num_rows($check) > 0) {
    exit("Akun admin sudah ada. Tidak ada perubahan.\n");
}

$password = bin2hex(random_bytes(16));
$nama = "Administrator";
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$insert = mysqli_prepare(
    $koneksi,
    "INSERT INTO users (nama, username, password_hash, role) VALUES (?, ?, ?, 'admin')"
);
mysqli_stmt_bind_param($insert, "sss", $nama, $username, $passwordHash);
mysqli_stmt_execute($insert);

echo "Akun admin berhasil dibuat.\n";
echo "Username: " . $username . "\n";
echo "Password: " . $password . "\n";
echo "Simpan password ini dengan aman; password tidak ditampilkan ulang.\n";
?>
