<?php
/**
 * verify_otp.php - Verify OTP endpoint (returns JSON)
 */
session_start();
require_once 'setup.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$otp = isset($_POST['otp']) ? trim($_POST['otp']) : '';
$phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';

if (empty($otp)) {
    echo json_encode(['success' => false, 'message' => 'OTP is required.']);
    exit;
}

// Normalize phone number (digits only)
$cleanPhone = preg_replace('/[^0-9]/', '', $phone);
if (strlen($cleanPhone) === 10) {
    $cleanPhone = '91' . $cleanPhone;
}

// Fallback to session phone if phone was not posted
if (empty($cleanPhone) && isset($_SESSION['otp_phone'])) {
    $cleanPhone = $_SESSION['otp_phone'];
}

// Determine active provider based on setup configuration
$provider = defined('SMS_PROVIDER') ? SMS_PROVIDER : 'demo';

// Fallback logic check
if ($provider === 'msg91' && (empty(MSG91_AUTHKEY) || empty(MSG91_TEMPLATE_ID))) {
    $provider = 'demo';
} elseif ($provider === 'twilio' && (empty(TWILIO_SID) || empty(TWILIO_AUTH_TOKEN) || empty(TWILIO_FROM_NUMBER))) {
    $provider = 'demo';
} elseif ($provider === 'fast2sms' && empty(FAST2SMS_API_KEY)) {
    $provider = 'demo';
}

if ($provider === 'firebase') {
    $idToken = isset($_POST['firebase_token']) ? trim($_POST['firebase_token']) : '';
    if (empty($idToken)) {
        echo json_encode(['success' => false, 'message' => 'Firebase ID Token is required.']);
        exit;
    }
    
    $verifiedToken = verifyFirebaseToken($idToken, FIREBASE_PROJECT_ID);
    if (!$verifiedToken) {
        echo json_encode(['success' => false, 'message' => 'Invalid or expired Firebase verification session.']);
        exit;
    }
    
    $tokenPhone = isset($verifiedToken['phone_number']) ? $verifiedToken['phone_number'] : '';
    if (empty($tokenPhone)) {
        echo json_encode(['success' => false, 'message' => 'Firebase token does not contain a verified phone number.']);
        exit;
    }
    
    $cleanTokenPhone = preg_replace('/[^0-9]/', '', $tokenPhone);
    
    // Compare token phone with requested booking phone (checking for suffix/mismatch format)
    $matches = ($cleanTokenPhone === $cleanPhone);
    if (!$matches) {
        if (strlen($cleanPhone) == 10 && substr($cleanTokenPhone, -10) === $cleanPhone) {
            $matches = true;
        } elseif (strlen($cleanTokenPhone) == 12 && substr($cleanTokenPhone, -10) === substr($cleanPhone, -10)) {
            $matches = true;
        }
    }
    
    if ($matches) {
        $_SESSION['otp_verified'] = true;
        $_SESSION['otp_verified_phone'] = $cleanPhone;
        echo json_encode([
            'success' => true,
            'message' => 'Firebase OTP verified successfully.'
        ]);
        exit;
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Verified phone number (' . $tokenPhone . ') does not match entered phone (' . $phone . ').'
        ]);
        exit;
    }
} elseif ($provider === 'msg91') {
    // Live mode: call MSG91 OTP Verify API
    $url = 'https://control.msg91.com/api/v5/otp/verify?otp=' . urlencode($otp) . '&mobile=' . urlencode($cleanPhone);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'authkey: ' . MSG91_AUTHKEY
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        echo json_encode([
            'success' => false,
            'message' => 'Network/Connection error when verifying OTP: ' . $curlError
        ]);
        exit;
    }

    $resData = json_decode($response, true);
    $isSuccess = false;
    if (isset($resData['type']) && $resData['type'] === 'success') {
        $isSuccess = true;
    } elseif (isset($resData['success']) && $resData['success'] == true) {
        $isSuccess = true;
    }

    if ($isSuccess) {
        $_SESSION['otp_verified'] = true;
        $_SESSION['otp_verified_phone'] = $cleanPhone;
        echo json_encode([
            'success' => true,
            'message' => 'OTP verified successfully.'
        ]);
    } else {
        $msg = isset($resData['message']) ? $resData['message'] : 'Invalid OTP. Please check and try again.';
        echo json_encode([
            'success' => false,
            'message' => $msg
        ]);
    }
} else {
    // Twilio, Fast2SMS, or Demo: verify against the generated session OTP
    $sessionOtp = isset($_SESSION['demo_otp']) ? $_SESSION['demo_otp'] : '';
    
    if (!empty($sessionOtp) && $otp === $sessionOtp) {
        $_SESSION['otp_verified'] = true;
        $_SESSION['otp_verified_phone'] = $cleanPhone;
        
        $modeMsg = ($provider === 'demo') ? ' (Demo Mode)' : '';
        echo json_encode([
            'success' => true,
            'message' => 'OTP verified successfully' . $modeMsg . '.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid verification code. Please check and try again.'
        ]);
    }
}

/**
 * Helper function to verify Firebase ID Token using Google's public certificates.
 * 
 * @param string $idToken The RS256 JWT Firebase ID Token.
 * @param string $projectId The Firebase Project ID.
 * @return array|bool Returns payload array on success, false on failure.
 */
function verifyFirebaseToken($idToken, $projectId) {
    $parts = explode('.', $idToken);
    if (count($parts) !== 3) {
        return false;
    }
    
    list($headerB64, $payloadB64, $signatureB64) = $parts;
    
    $base64urlDecode = function($data) {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $padlen = 4 - $remainder;
            $data .= str_repeat('=', $padlen);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    };
    
    $headerJson = $base64urlDecode($headerB64);
    $payloadJson = $base64urlDecode($payloadB64);
    
    $header = json_decode($headerJson, true);
    $payload = json_decode($payloadJson, true);
    
    if (!$header || !$payload) {
        return false;
    }
    
    if (($header['alg'] ?? '') !== 'RS256') {
        return false;
    }
    
    $currentTime = time();
    if (($payload['exp'] ?? 0) < $currentTime) {
        return false;
    }
    if (($payload['iat'] ?? 0) > ($currentTime + 300)) {
        return false;
    }
    if (($payload['aud'] ?? '') !== $projectId) {
        return false;
    }
    if (($payload['iss'] ?? '') !== "https://securetoken.google.com/" . $projectId) {
        return false;
    }
    if (empty($payload['sub'])) {
        return false;
    }
    
    $kid = $header['kid'] ?? null;
    if (!$kid) {
        return false;
    }
    
    // Caching Google certificates to avoid rate limits and minimize verification latency.
    $cacheFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'firebase_google_certs.json';
    $certsJson = '';
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < 3600)) {
        $certsJson = file_get_contents($cacheFile);
    }
    
    if (empty($certsJson)) {
        $certsJson = @file_get_contents("https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com");
        if ($certsJson) {
            @file_put_contents($cacheFile, $certsJson);
        }
    }
    
    $certs = json_decode($certsJson, true);
    if (!$certs || !isset($certs[$kid])) {
        return false;
    }
    
    $publicKeyPem = $certs[$kid];
    
    $dataToVerify = $headerB64 . '.' . $payloadB64;
    $signature = $base64urlDecode($signatureB64);
    
    $result = openssl_verify($dataToVerify, $signature, $publicKeyPem, OPENSSL_ALGO_SHA256);
    
    if ($result === 1) {
        return [
            'uid' => $payload['sub'],
            'phone_number' => $payload['phone_number'] ?? null,
            'email' => $payload['email'] ?? null
        ];
    }
    
    return false;
}
?>
