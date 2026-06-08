<?php
require_once __DIR__ . '/config/credentials.php';

// Fungsi helper untuk enkripsi ke format Base64 URL (Standar JWT Google)
function base64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/**
 * Mengambil OAuth2 Access Token dari Google menggunakan Service Account
 */
function getFcmAccessToken() {
    if (!file_exists(SERVICE_ACCOUNT_PATH)) {
        return null;
    }

    $serviceAccount = json_decode(file_get_contents(SERVICE_ACCOUNT_PATH), true);

    $now = time();
    $header = base64url_encode(json_encode(["alg" => "RS256", "typ" => "JWT"]));
    $claim = base64url_encode(json_encode([
        "iss" => $serviceAccount["client_email"],
        "scope" => "https://www.googleapis.com/auth/firebase.messaging",
        "aud" => "https://oauth2.googleapis.com/token",
        "iat" => $now,
        "exp" => $now + 3600
    ]));

    $signature = "";
    openssl_sign("$header.$claim", $signature, openssl_pkey_get_private($serviceAccount["private_key"]), "SHA256");
    $jwt = "$header.$claim." . base64url_encode($signature);

    $ch = curl_init("https://oauth2.googleapis.com/token");
    
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/x-www-form-urlencoded"
        ],
        CURLOPT_POSTFIELDS => http_build_query([
            "grant_type" => "urn:ietf:params:oauth:grant-type:jwt-bearer",
            "assertion" => $jwt
        ]),
        CURLOPT_SSL_VERIFYPEER => false 
    ]);

    $response = curl_exec($ch);
    $result = json_decode($response, true);
    curl_close($ch);

    if (!isset($result["access_token"])) {
        echo "<br><b>[DEBUG GOOGLE ERROR]:</b> " . $response . "<br>";
    }

    return $result["access_token"] ?? null;
}

/**
 * Mengirimkan notifikasi push ke satu FCM token
 */
function sendFcmNotification($fcmToken, $title, $body, $data = []) {
    $accessToken = getFcmAccessToken();
    if (!$accessToken) {
        return ["error" => "Gagal mendapatkan access token backend"];
    }

    $projectId = FIREBASE_PROJECT_ID;
    $url = "https://fcm.googleapis.com/v1/projects/$projectId/messages:send";

    $payload = [
        "message" => [
            "token" => $fcmToken,
            "notification" => [
                "title" => $title,
                "body" => $body
            ],
            // REVISI: Menambahkan prioritas tinggi dan click_action agar notifikasi lebih stabil di Android
            "android" => [
                "priority" => "high",
                "notification" => [
                    "channel_id" => "high_importance_channel",
                    "default_sound" => true,
                    "click_action" => "FLUTTER_NOTIFICATION_CLICK"
                ]
            ],
            "data" => array_map("strval", $data)
        ]
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer " . $accessToken,
            "Content-Type: application/json"
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false
    ]);

    $response = json_decode(curl_exec($ch), true);
    curl_close($ch);
    
    return $response;
}
?>