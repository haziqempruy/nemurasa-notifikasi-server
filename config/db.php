<?php
function getConnection() {
    $host = "localhost";
    $user = "root";
    $pass = "";
    $db   = "db_notifikasi"; 

    $conn = new mysqli($host, $user, $pass, $db);
    if ($conn->connect_error) {
        die("Koneksi gagal: " . $conn->connect_error);
    }
    return $conn;
}
?>