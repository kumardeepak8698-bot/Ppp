<?php
// --- Configuration ---
const BOT_TOKEN     = '8575123965:AAHBN1DrxQEWX_Ss_fuNhsewjszKSqLO6bg';
const ADMIN_CHAT_ID = '7460813355';
const WEBHOOK_URL   = '';
const CHANNEL_IDS   = ['@shinverse6557888'];

function httpCallAdvanced($url, $data = null, $headers = [], $method = "GET", $returnHeaders = false) {
    $ch = curl_init();
    
    // Anti-Akamai: Use HTTP/2 and modern TLS
    curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_2_0);
    curl_setopt($ch, CURLOPT_SSLVERSION, CURL_SSLVERSION_TLSv1_2);
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_ENCODING, "gzip, deflate, br");
    curl_setopt($ch, CURLOPT_MAXREDIRS, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    
    // Anti-bot: Realistic connection behavior
    curl_setopt($ch, CURLOPT_TCP_KEEPALIVE, 1);
    curl_setopt($ch, CURLOPT_TCP_KEEPIDLE, 45);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    if ($method === "POST") {
        curl_setopt($ch, CURLOPT_POST, 1);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        }
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    if ($returnHeaders) {
        curl_setopt($ch, CURLOPT_HEADER, 1);
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);

    curl_close($ch);

    if ($err) {
        error_log("cURL Error: " . $err);
        return ['success' => false, 'error' => $err, 'http_code' => $httpCode, 'body' => ''];
    }

    if ($httpCode == 403) {
        return ['success' => false, 'error' => 'Akamai blocked (403)', 'http_code' => 403, 'body' => $response];
    }

    if ($returnHeaders && $response) {
        $header_size = strlen($response) - strlen(ltrim($response));
        if (preg_match('/\r\n\r\n/', $response, $matches, PREG_OFFSET_CAPTURE)) {
            $header_size = $matches[0][1] + 4;
        }
        $header = substr($response, 0, $header_size);
        $body = substr($response, $header_size);
        return ['success' => true, 'headers' => $header, 'body' => $body, 'http_code' => $httpCode];
    }

    return ['success' => true, 'body' => $response, 'http_code' => $httpCode];
}

function HttpCallnohead($url, $data = null, $headers = [], $method = "GET", $returnHeaders = false) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_ENCODING, "");
    curl_setopt($ch, CURLOPT_MAXREDIRS, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    if ($method === "POST") {
        curl_setopt($ch, CURLOPT_POST, 1);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        }
    } elseif ($method === "GET" && $data) {
        $url .= '?' . $data;
        curl_setopt($ch, CURLOPT_URL, $url);
    }

    $curlHeaders = [];
    foreach ($headers as $header) {
        $curlHeaders[] = $header;
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $curlHeaders);

    if ($returnHeaders) {
        curl_setopt($ch, CURLOPT_HEADER, 1);
    }

    $response = curl_exec($ch);
    $err      = curl_error($ch);

    if ($returnHeaders && !$err) {
        $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $header      = substr($response, 0, $header_size);
        $body        = substr($response, $header_size);
        curl_close($ch);
        return ['headers' => $header, 'body' => $body];
    }

    curl_close($ch);

    if ($err) {
        error_log("cURL Error: " . $err);
        return false;
    }

    return $response;
}

function httpCall($url, $data = null, $headers = [], $method = "GET", $returnHeaders = false, $proxy = false, $ip = null, $auth = null) {
    if (empty($headers)) {
        $ip = long2ip(mt_rand());
        $headers = [
            "X-Forwarded-For: $ip",
            "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/74.0.3729.169 Safari/537.36"
        ];
    }
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => $returnHeaders,
        CURLOPT_ENCODING       => 'gzip',
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 10
    ]);
    if ($proxy) {
        curl_setopt($ch, CURLOPT_HTTPPROXYTUNNEL, true);
        curl_setopt($ch, CURLOPT_PROXY, $ip);
        if ($auth) {
            curl_setopt($ch, CURLOPT_PROXYUSERPWD, $auth);
        }
    }
    if (strtoupper($method) === "POST") {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    } else {
        if ($data) {
            $url .= "?" . http_build_query($data);
            curl_setopt($ch, CURLOPT_URL, $url);
        }
    }
    $output = curl_exec($ch);
    curl_close($ch);
    return $output;
}

// ======================================================================
//  TELEGRAM HELPERS
// ======================================================================

function sendMessage($chat_id, $text, $reply_markup = null, $parse_mode = 'HTML') {
    $url  = 'https://api.telegram.org/bot' . BOT_TOKEN . '/sendMessage';
    $data = [
        'chat_id'    => $chat_id,
        'text'       => $text,
        'parse_mode' => $parse_mode,
    ];
    if ($reply_markup) {
        $data['reply_markup'] = json_encode($reply_markup);
    }
    HttpCallnohead($url, http_build_query($data), [], 'POST');
}

function editMessageText($chat_id, $message_id, $text, $reply_markup = null, $parse_mode = 'HTML') {
    $url  = 'https://api.telegram.org/bot' . BOT_TOKEN . '/editMessageText';
    $data = [
        'chat_id'    => $chat_id,
        'message_id' => $message_id,
        'text'       => $text,
        'parse_mode' => $parse_mode,
    ];
    if ($reply_markup) {
        $data['reply_markup'] = json_encode($reply_markup);
    }
    HttpCallnohead($url, http_build_query($data), [], 'POST');
}

function randIp() { 
    return rand(100,200).".".rand(10,250).".".rand(10,250).".".rand(1,250); 
}

function randName() {
    $names=['Aarav','Vihaan','Reyansh','Ayaan','Arjun','Kabir','Advait','Vivaan','Aadhya','Anaya','Diya','Myra','Kiara','Isha','Meera','Pari','Saanvi','Navya','Riya','Anika'];
    return $names[array_rand($names)].rand(100,999);
}

function randPhone() { 
    return "9".rand(100000000,999999999); 
}

function randGender() { 
    return rand(0,1)?"MALE":"FEMALE"; 
}

function randUserId() { 
    return bin2hex(random_bytes(8)); 
}

function genDeviceId() { 
    return bin2hex(random_bytes(8)); 
}

function getOrCreateUserData($chat_id) {
    $filePath = __DIR__ . "/data/{$chat_id}_shein.json";
    if (file_exists($filePath)) {
        $data = json_decode(file_get_contents($filePath), true);
        if (!is_array($data)) $data = [];
        if (!isset($data['shein_accounts']) || !is_array($data['shein_accounts'])) {
            $data['shein_accounts'] = [];
        }
        if (!isset($data['coupon_count'])) {
            $data['coupon_count'] = 0;
        }
        if (!isset($data['cookie_workflow_active'])) {
            $data['cookie_workflow_active'] = false;
        }
        return $data;
    }
    return [
        'chat_id'        => $chat_id,
        'step'           => 'start',
        'shein_accounts' => [],
        'coupon_count'   => 0,
        'cookie_workflow_active' => false,
        'created_at'     => date('Y-m-d H:i:s'),
    ];
}

function saveUserData($chat_id, array $data) {
    $dir = __DIR__ . "/data";
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $filePath = $dir . "/{$chat_id}_shein.json";
    file_put_contents($filePath, json_encode($data, JSON_PRETTY_PRINT));
}

function saveInstagramData($chat_id, array $data) {
    $dir = __DIR__ . "/data";
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $filePath = $dir . "/{$chat_id}_insta.json";
    file_put_contents($filePath, json_encode($data, JSON_PRETTY_PRINT));
}

function checkChannelMembership($chat_id, $channel_ids) {
    foreach ($channel_ids as $channel_id) {
        $url  = 'https://api.telegram.org/bot' . BOT_TOKEN . '/getChatMember';
        $data = [
            'chat_id' => $channel_id,
            'user_id' => $chat_id,
        ];
        $response = HttpCallnohead($url, http_build_query($data), [], 'POST');
        if ($response === false) {
            return false;
        }
        $decoded = json_decode($response, true);

        if (
            !is_array($decoded) ||
            !isset($decoded['ok']) ||
            !$decoded['ok'] ||
            !isset($decoded['result']['status']) ||
            !in_array($decoded['result']['status'], ['member', 'administrator', 'creator'])
        ) {
            return false;
        }
    }
    return true;
}

function sendSheinAccountMenu($chat_id, &$userData, $prefixText = '') {
    if (empty($userData['shein_accounts']) || !is_array($userData['shein_accounts'])) {
        sendMessage(
            $chat_id,
            $prefixText .
            "â No saved Shein accounts.\n\nClick 'Generate Coupon' to create one automatically."
        );
        $userData['step'] = 'idle';
        saveUserData($chat_id, $userData);
        return;
    }

    $keyboard = ['inline_keyboard' => []];

    foreach ($userData['shein_accounts'] as $mobile => $acc) {
        $label = '+91-' . $mobile;
        if (!empty($acc['instagram']['username'])) {
            $label .= ' (IG: @' . $acc['instagram']['username'] . ')';
        }
        $keyboard['inline_keyboard'][] = [
            ['text' => $label,                 'callback_data' => 'select_shein_' . $mobile],
            ['text' => 'ð',                   'callback_data' => 'delete_shein_' . $mobile],
        ];
    }

    $text = $prefixText . "ð± <b>Select a Shein account:</b>";
    sendMessage($chat_id, $text, $keyboard);

    $userData['step'] = 'select_shein';
    saveUserData($chat_id, $userData);
}

function sendMainMenu($chat_id, &$userData, $prefixText = '') {
    $keyboard = [
        'inline_keyboard' => [
            [
                ['text' => 'ð« Generate Coupon', 'callback_data' => 'generate_coupon'],
                ['text' => 'ð± My Numbers',      'callback_data' => 'my_numbers']
            ],
            [
                ['text' => 'â Cancel', 'callback_data' => 'cancel_workflow']
            ]
        ]
    ];
    sendMessage($chat_id, $prefixText . "Welcome! Use the buttons below:", $keyboard);
    $userData['step'] = 'idle';
    saveUserData($chat_id, $userData);
}

function autoGenerateSheinAccount($chat_id, &$userData) {
    sendMessage($chat_id, "ð Generating new Shein account automatically (no OTP needed)...");

    $clientToken = null;
    for ($i = 0; $i < 5; $i++) {
        $ip = randIp(); $adId = genDeviceId();
        $url = "https://api.sheinindia.in/uaas/jwt/token/client";
        $headers = [
            "Client_type: Android/29", "Accept: application/json", "Client_version: 1.0.8",
            "User-Agent: Android", "X-Tenant-Id: SHEIN", "Ad_id: $adId",
            "X-Tenant: B2C", "Content-Type: application/x-www-form-urlencoded",
            "X-Forwarded-For: $ip"
        ];
        $data = "grantType=client_credentials&clientName=trusted_client&clientSecret=secret";
        $res = HttpCallnohead($url, $data, $headers, "POST");
        $j = json_decode($res, true);
        if (!empty($j['access_token'])) {
            $clientToken = $j['access_token'];
            break;
        }
    }
    if (!$clientToken) {
        sendMessage($chat_id, "â Failed to get client token.");
        return;
    }

    $mobile = null;
    for ($i = 0; $i < 50; $i++) {
        $candidate = randPhone();
        $ip = randIp(); $adId = genDeviceId();
        $url = "https://api.sheinindia.in/uaas/accountCheck?client_type=Android%2F29&client_version=1.0.8";
        $headers = [
            "Authorization: Bearer $clientToken", "Requestid: account_check", "X-Tenant: B2C",
            "Accept: application/json", "User-Agent: Android", "Client_type: Android/29",
            "Client_version: 1.0.8", "X-Tenant-Id: SHEIN", "Ad_id: $adId",
            "Content-Type: application/x-www-form-urlencoded", "X-Forwarded-For: $ip"
        ];
        $data = "mobileNumber=$candidate";
        $res = HttpCallnohead($url, $data, $headers, "POST");
        $j = json_decode($res, true);
        if (isset($j['success']) && $j['success'] === false) {
            $mobile = $candidate;
            break;
        }
    }
    if (!$mobile) {
        sendMessage($chat_id, "â Could not find unregistered number. Try again later.");
        return;
    }

    $name = randName();
    $gender = randGender();
    $userId = randUserId();

    $payload = json_encode([
        "client_type" => "Android/29",
        "client_version" => "1.0.8",
        "gender" => $gender,
        "phone_number" => $mobile,
        "secret_key" => "3LFcKwBTXcsMzO5LaUbNYoyMSpt7M3RP5dW9ifWffzg",
        "user_id" => $userId,
        "user_name" => $name
    ]);
    $ip = randIp(); $adId = genDeviceId();
    $headers = [
        "Accept: application/json", "User-Agent: Android", "Client_type: Android/29",
        "Client_version: 1.0.8", "X-Tenant-Id: SHEIN", "Ad_id: $adId",
        "Content-Type: application/json; charset=UTF-8",
        "X-Forwarded-For: $ip"
    ];
    $res = HttpCallnohead("https://shein-creator-backend-151437891745.asia-south1.run.app/api/v1/auth/generate-token", $payload, $headers, "POST");
    $j = json_decode($res, true);

    if (empty($j['access_token'])) {
        sendMessage($chat_id, "â Failed to generate creator token.");
        return;
    }

    $creatorToken = $j['access_token'];

    if (!isset($userData['shein_accounts'])) $userData['shein_accounts'] = [];
    $userData['shein_accounts'][$mobile] = [
        'mobile_number' => $mobile,
        'creator_token' => $creatorToken,
        'profile_data'  => ['firstName' => $name, 'mobileNumber' => $mobile, 'genderType' => $gender],
        'instagram'     => [],
        'created_at'    => date('Y-m-d H:i:s'),
    ];
    saveUserData($chat_id, $userData);

    sendMessage($chat_id, "â New Shein account generated!\n\nð± Mobile: +91-$mobile\nð¤ Name: $name\nð Ready for Instagram linking");
    sendSheinAccountMenu($chat_id, $userData, "â Account created successfully!\n\n");
}

function validateInstagramCookie($cookieString) {
    $required = ['sessionid', 'csrftoken', 'ds_user_id'];
    $found = [];
    
    $parts = explode(';', $cookieString);
    foreach ($parts as $part) {
        $part = trim($part);
        if (strpos($part, '=') !== false) {
            list($key, $value) = explode('=', $part, 2);
            $key = trim($key);
            if (in_array($key, $required)) {
                $found[$key] = trim($value);
            }
        }
    }
    
    foreach ($required as $req) {
        if (!isset($found[$req]) || empty($found[$req])) {
            return ['valid' => false, 'missing' => $req];
        }
    }
    
    return ['valid' => true, 'cookies' => $found];
}

function getinsta($input, $creatorToken, $adId, $ip, $mode = 'connect') {
    $userpass = 'unknown:unknown';
    $useragent = 'Mozilla/5.0 (Linux; Android 13; SM-S908B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.6099.144 Mobile Safari/537.36';
    $cookieString = $input;

    if (strpos($input, '|') !== false) {
        $parts_all = explode('|', $input);
        $cookieString = trim(array_pop($parts_all));
        if (!empty($parts_all)) {
            $maybe_ua = trim(array_pop($parts_all));
            if (!empty($maybe_ua)) {
                $useragent = $maybe_ua;
            }
        }
        if (!empty($parts_all)) {
            $maybe_up = trim(array_pop($parts_all));
            if (!empty($maybe_up)) {
                $userpass = $maybe_up;
            }
        }
    } else {
        if (stripos($cookieString, 'cookie:') === 0) {
            $cookieString = trim(preg_replace('/^cookie:\s*/i', '', $cookieString));
        }
    }

    $cookieValidation = validateInstagramCookie($cookieString);
    if (!$cookieValidation['valid']) {
        return ['success' => false, 'error' => 'Invalid cookie: missing ' . ($cookieValidation['missing'] ?? 'unknown')];
    }

    $cookieString = trim($cookieString);
    $cookie = preg_replace('/Authorization=[^;]+;?\s*/i', '', $cookieString);
    $cookie .= "; ig_nrcb=1; ps_l=1; ps_n=1";
    $cookie = trim(preg_replace('/\s*;\s*/', '; ', $cookie), '; ');

    $url = "https://www.instagram.com/consent/?flow=ig_biz_login_oauth&params_json=%7B%22client_id%22%3A%22713904474873404%22%2C%22redirect_uri%22%3A%22https%3A%5C%2F%5C%2Fsheinverse.galleri5.com%5C%2Finstagram%22%2C%22response_type%22%3A%22code%22%2C%22state%22%3A%22your_csrf_token%22%2C%22scope%22%3A%22instagram_business_basic%22%2C%22logger_id%22%3A%22732d54ea-9582-49f0-8dfb-48c5015047ea%22%2C%22app_id%22%3A%22713904474873404%22%2C%22platform_app_id%22%3A%22713904474873404%22%7D&source=oauth_permissions_page_www";
    
    $headers = [
        "accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8",
        "accept-encoding: gzip, deflate, br",
        "accept-language: en-US,en;q=0.9",
        "cache-control: max-age=0",
        "cookie: $cookie",
        "dpr: 2.625",
        "priority: u=0, i",
        "sec-ch-prefers-color-scheme: light",
        "sec-ch-ua: \"Chromium\";v=\"120\", \"Not(A:Brand\";v=\"24\", \"Google Chrome\";v=\"120\"",
        "sec-ch-ua-full-version-list: \"Chromium\";v=\"120.0.6099.144\", \"Not(A:Brand\";v=\"24.0.0.0\", \"Google Chrome\";v=\"120.0.6099.144\"",
        "sec-ch-ua-mobile: ?1",
        "sec-ch-ua-model: \"SM-S908B\"",
        "sec-ch-ua-platform: \"Android\"",
        "sec-ch-ua-platform-version: \"13.0.0\"",
        "sec-fetch-dest: document",
        "sec-fetch-mode: navigate",
        "sec-fetch-site: none",
        "sec-fetch-user: ?1",
        "upgrade-insecure-requests: 1",
        "user-agent: $useragent",
        "viewport-width: 412"
    ];

    $response = httpCallAdvanced($url, null, $headers, "GET", true);
    
    if (!$response['success']) {
        return $response;
    }

    $res = $response['body'];

    preg_match('/"actorID"\s*:\s*"(\d+)"/', $res, $m);  $av = $m[1] ?? '';
    preg_match('/"rev"\s*:\s*(\d+)/', $res, $m);        $rev = $m[1] ?? '';
    preg_match('/"haste_session"\s*:\s*"([^"]+)"/', $res, $m); $hs = $m[1] ?? '';
    preg_match('/"hsi"\s*:\s*"([^"]+)"/', $res, $m);    $hsi = $m[1] ?? '';
    preg_match('/"f"\s*:\s*"([^"]+)"/', $res, $m);      $fb_dtsg = $m[1] ?? '';
    preg_match('/jazoest=(\d+)/', $res, $m);            $jazoest = $m[1] ?? '';
    preg_match('/"LSD",\[,\{"token":"([^"]+)"\}/', $res, $m); $lsd = $m[1] ?? '';
    preg_match('/"__spin_r"\s*:\s*(\d+)/', $res, $m);   $spin_r = $m[1] ?? '';
    preg_match('/"__spin_t"\s*:\s*(\d+)/', $res, $m);   $spin_t = $m[1] ?? '';
    preg_match('/"experience_id"\s*:\s*"([^"]+)"/', $res, $m); $experience_id = $m[1] ?? '';

    if (empty($fb_dtsg) || empty($lsd) || empty($experience_id)) {
        return ['success' => false, 'error' => 'Failed to extract tokens (cookie may be expired)'];
    }

    $csrftoken = '';
    $parts = explode(';', $cookie);
    foreach ($parts as $part) {
        if (strpos(trim($part), 'csrftoken=') === 0) {
            $csrftoken = trim(
