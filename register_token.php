<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config/db.php';

$input = json_decode(file_get_contents("php://input"), true);
$userId = $input['user_id'] ?? 'guest';
$fcmToken = $input['fcm_token'] ?? '';

if (empty($fcmToken)) {
    echo json_encode(["success" => false, "message" => "Token kosong"]);
    exit;
}

$conn = getConnection();

// Cek apakah token sudah ada agar tidak duplikat
$checkStmt = $conn->prepare("SELECT id FROM fcm_tokens WHERE fcm_token = ?");
$checkStmt->bind_param("s", $fcmToken);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows == 0) {
    $insertStmt = $conn->prepare("INSERT INTO fcm_tokens (user_id, fcm_token) VALUES (?, ?)");
    $insertStmt->bind_param("ss", $userId, $fcmToken);
    $insertStmt->execute();
    $insertStmt->close();
}

$checkStmt->close();
$conn->close();

echo json_encode(["success" => true, "message" => "Token berhasil diregister!"]);
?>