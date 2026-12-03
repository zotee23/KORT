<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$serverName = "DESKTOP-TRDJPBB\\SQLEXPRESS";
$connectionOptions = array(
    "Database" => "DLSU",
    "ReturnDatesAsStrings" => true
);

$conn = sqlsrv_connect($serverName, $connectionOptions);

if ($conn === false) {
    die(print_r(sqlsrv_errors(), true));
}

function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

function require_manager() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
        header("Location: index.php");
        exit();
    }
}

function generate_receipt($prefix = "KRT") {
    return $prefix . "-" . date("Ymd") . "-" . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 5));
}
?>