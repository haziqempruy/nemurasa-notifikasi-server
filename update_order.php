<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/fcm_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method tidak diizinkan"]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);
$orderId = intval($input["order_id"] ?? 0);
$newStatus = trim($input["status"] ?? "");

$validStatuses = ["pending", "diproses", "dikirim", "selesai"];

if ($orderId <= 0 || !in_array($newStatus, $validStatuses)) {
    http_response_code(400);
    echo json_encode(["error" => "Data input parameter tidak valid"]);
    exit;
}

$conn = getConnection();

// 1. Eksekusi pembaruan data status di tabel orders
$stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
$stmt->bind_param("si", $newStatus, $orderId);
$stmt->execute();
$stmt->close();

// 2. Mengambil informasi detail data pesanan beserta pasangan token FCM miliknya (Modul Hal 20)
$stmt = $conn->prepare("SELECT o.item_name, o.user_id, f.fcm_token 
                        FROM orders o 
                        JOIN fcm_tokens f ON o.user_id = f.user_id 
                        WHERE o.id = ?");
$stmt->bind_param("i", $orderId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

if (!$row) {
    echo json_encode(["success" => true, "message" => "Status diperbarui, namun token perangkat tidak ditemukan"]);
    exit;
}

// 3. Mapping label bahasa Indonesia untuk dikirim ke fungsi pengirim notifikasi
$statusLabel = [
    "pending" => "Menunggu", 
    "diproses" => "Sedang Diproses", 
    "dikirim" => "Dalam Pengiriman", 
    "selesai" => "Selesai"
];

$title = "Update Pesanan: " . $row["item_name"];
$body = "Status pesanan Anda sekarang: " . ($statusLabel[$newStatus] ?? $newStatus);

// Panggil helper untuk meluncurkan push notification ke Google Server
$fcmResult = sendFcmNotification($row["fcm_token"], $title, $body, [
    "order_id" => $orderId,
    "status" => $newStatus
]);

echo json_encode([
    "success" => true,
    "message" => "Status diupdate & notifikasi berhasil dikirim",
    "fcm_result" => $fcmResult
]);