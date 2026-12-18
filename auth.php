<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "auth_session.php";
require_once "koneksi.php";

function auth_response($status, $pesan = "", $tambahan = [])
{
    echo json_encode(array_merge([
        "status" => $status,
        "pesan" => $pesan
    ], $tambahan));
    exit;
}

function auth_user_data()
{
    if (!isset($_SESSION["user"])) {
        return null;
    }

    return [
        "id" => (int) $_SESSION["user"]["id"],
        "nama" => $_SESSION["user"]["nama"],
        "username" => $_SESSION["user"]["username"],
        "role" => $_SESSION["user"]["role"]
    ];
}

if ($_SERVER["REQUEST_METHOD"] === "GET" && ($_GET["action"] ?? "") === "session") {
    auth_response("sukses", "", ["user" => auth_user_data()]);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    auth_response("error", "Metode request tidak diizinkan.");
}

$input = json_decode(file_get_contents("php://input"), true);
$input = is_array($input) ? $input : [];
$action = $input["action"] ?? "";

if ($action === "logout") {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), "", [
            "expires" => time() - 42000,
            "path" => $params["path"],
            "domain" => $params["domain"],
            "secure" => $params["secure"],
            "httponly" => $params["httponly"],
            "samesite" => "Lax"
        ]);
    }
    session_destroy();
    auth_response("sukses", "Berhasil keluar.");
}

if ($action === "register") {
    $nama = trim(is_string($input["nama"] ?? null) ? $input["nama"] : "");
    $username = trim(is_string($input["username"] ?? null) ? $input["username"] : "");
    $password = $input["password"] ?? "";

    if ($nama === "" || strlen($nama) > 100) {
        http_response_code(400);
        auth_response("error", "Nama wajib diisi dan maksimal 100 karakter.");
    }
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
        http_response_code(400);
        auth_response("error", "Username harus 3-30 karakter: huruf, angka, atau garis bawah.");
    }
    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
        http_response_code(400);
        auth_response("error", "Password harus 8-72 karakter.");
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare(
        $koneksi,
        "INSERT INTO users (nama, username, password_hash, role) VALUES (?, ?, ?, 'user')"
    );
    mysqli_stmt_bind_param($stmt, "sss", $nama, $username, $passwordHash);

    try {
        mysqli_stmt_execute($stmt);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            http_response_code(409);
            auth_response("error", "Username sudah digunakan.");
        }
        throw $e;
    }

    $_SESSION["user"] = [
        "id" => mysqli_insert_id($koneksi),
        "nama" => $nama,
        "username" => $username,
        "role" => "user"
    ];
    session_regenerate_id(true);
    auth_response("sukses", "Akun berhasil dibuat.", ["user" => auth_user_data()]);
}

if ($action === "login") {
    $username = trim(is_string($input["username"] ?? null) ? $input["username"] : "");
    $password = $input["password"] ?? "";

    if ($username === "" || !is_string($password)) {
        http_response_code(400);
        auth_response("error", "Username dan password wajib diisi.");
    }

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id, nama, username, password_hash, role FROM users WHERE username = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if (!$user || !password_verify($password, $user["password_hash"])) {
        http_response_code(401);
        auth_response("error", "Username atau password salah.");
    }

    session_regenerate_id(true);
    $_SESSION["user"] = [
        "id" => (int) $user["id"],
        "nama" => $user["nama"],
        "username" => $user["username"],
        "role" => $user["role"]
    ];
    auth_response("sukses", "Berhasil masuk.", ["user" => auth_user_data()]);
}

http_response_code(400);
auth_response("error", "Aksi akun tidak dikenal.");
?>
