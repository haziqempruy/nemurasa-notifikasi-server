<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/fcm_helper.php'; // Pastikan file fcm_helper.php milikmu tetap ada

$input = json_decode(file_get_contents("php://input"), true);
$placeName = $input["place_name"] ?? "Tempat Kuliner";
$userName = $input["user_name"] ?? "Seorang Hunter";

$conn = getConnection();
$stmt = $conn->prepare("SELECT fcm_token FROM fcm_tokens");
$stmt->execute();
$result = $stmt->get_result();

$successCount = 0;
while ($row = $result->fetch_assoc()) {
    $fcmToken = $row['fcm_token'];
    // Fungsi ini memanggil fcm_helper.php kamu
    sendFcmNotification($fcmToken, "Ada Ulasan Baru! 🍜", "$userName baru saja memberikan ulasan di $placeName.", [
        "type" => "new_review"
    ]);
    $successCount++;
}

$stmt->close();
$conn->close();

echo json_encode(["success" => true, "message" => "Notifikasi terkirim ke $successCount perangkat."]);
?>