<?php
/**
 * send_otp.php - Send OTP endpoint (returns JSON)
 */
session_start();
require_once 'setup.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';

if (empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'Phone number is required.']);
    exit;
}

// Normalize phone number (digits only)
$cleanPhone = preg_replace('/[^0-9]/', '', $phone);

// Default to India country code (91) if it looks like a standard 10-digit Indian number
if (strlen($cleanPhone) === 10) {
    $cleanPhone = '91' . $cleanPhone;
}

// Store phone in session for verification stage
$_SESSION['otp_phone'] = $cleanPhone;

// Determine active provider based on setup configuration
$provider = defined('SMS_PROVIDER') ? SMS_PROVIDER : 'demo';

// Fallback logic: if a provider is configured but missing credentials, fall back to demo
if ($provider === 'msg91' && (empty(MSG91_AUTHKEY) || empty(MSG91_TEMPLATE_ID))) {
    $provider = 'demo';
} elseif ($provider === 'twilio' && (empty(TWILIO_SID) || empty(TWILIO_AUTH_TOKEN) || empty(TWILIO_FROM_NUMBER))) {
    $provider = 'demo';
} elseif ($provider === 'fast2sms' && empty(FAST2SMS_API_KEY)) {
    $provider = 'demo';
}

// Fetch tunnel/website link dynamically
$tunnelUrl = '';
if (file_exists('tunnel_url.txt')) {
    $tunnelUrl = trim(file_get_contents('tunnel_url.txt'));
}
if (empty($tunnelUrl)) {
    $tunnelUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'];
}

if ($provider === 'msg91') {
    // Live mode: call MSG91 OTP API
    $url = 'https://control.msg91.com/api/v5/otp';
    $payload = [
        'template_id' => MSG91_TEMPLATE_ID,
        'mobile'       => $cleanPhone,
        'otp_length'  => 4
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'authkey: ' . MSG91_AUTHKEY,
        'Content-Type: application/json'
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        echo json_encode([
            'success' => false,
            'message' => 'Network/Connection error when contacting MSG91 gateway: ' . $curlError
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
        echo json_encode([
            'success' => true,
            'mode'    => 'live',
            'message' => 'OTP sent successfully to your phone.'
        ]);
    } else {
        $msg = isset($resData['message']) ? $resData['message'] : 'Failed to send OTP via MSG91 gateway.';
        echo json_encode([
            'success' => false,
            'message' => 'MSG91 Gateway Error: ' . $msg . ' (HTTP ' . $httpCode . ')'
        ]);
    }

} elseif ($provider === 'twilio') {
    // Generate a random 4-digit code and store in session for verify stage
    $otp = String(rand(1000, 9999));
    $_SESSION['demo_otp'] = $otp; // using the same session variable to simplify verification

    // Normalize phone number to E.164 (ensure + prefix)
    $twilioPhone = $cleanPhone;
    if (substr($twilioPhone, 0, 1) !== '+') {
        $twilioPhone = '+' . $twilioPhone;
    }

    $url = "https://api.twilio.com/2010-04-01/Accounts/" . TWILIO_SID . "/Messages.json";
    $payload = [
        'To' => $twilioPhone,
        'From' => TWILIO_FROM_NUMBER,
        'Body' => "Your AntiGravity Taxi OTP is {$otp}. Visit website: {$tunnelUrl}"
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_USERPWD, TWILIO_SID . ":" . TWILIO_AUTH_TOKEN);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($payload));
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        echo json_encode([
            'success' => false,
            'message' => 'Network/Connection error when contacting Twilio: ' . $curlError
        ]);
        exit;
    }

    $resData = json_decode($response, true);
    if ($httpCode >= 200 && $httpCode < 300 && !isset($resData['error_code'])) {
        echo json_encode([
            'success' => true,
            'mode'    => 'live',
            'message' => 'OTP sent successfully to your phone via Twilio.'
        ]);
    } else {
        $msg = isset($resData['message']) ? $resData['message'] : 'Failed to send OTP via Twilio.';
        echo json_encode([
            'success' => false,
            'message' => 'Twilio Gateway Error: ' . $msg . ' (HTTP ' . $httpCode . ')'
        ]);
    }

} elseif ($provider === 'fast2sms') {
    // Generate a random 4-digit code and store in session for verify stage
    $otp = String(rand(1000, 9999));
    $_SESSION['demo_otp'] = $otp;

    $message = "Your AntiGravity Taxi OTP is {$otp}. Visit website: {$tunnelUrl}";
    
    // Fast2SMS Quick SMS API expects numbers to be comma separated if multiple, and message to be sent
    $fields = array(
        "route" => "q",
        "message" => $message,
        "flash" => 0,
        "numbers" => $cleanPhone
    );

    $url = "https://www.fast2sms.com/dev/bulkV2";

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "authorization: " . FAST2SMS_API_KEY
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        echo json_encode([
            'success' => false,
            'message' => 'Network/Connection error when contacting Fast2SMS: ' . $curlError
        ]);
        exit;
    }

    $resData = json_decode($response, true);
    
    // Fast2SMS returns success: true on success response (return = true)
    $isSuccess = (isset($resData['return']) && $resData['return'] == true);

    if ($isSuccess) {
        echo json_encode([
            'success' => true,
            'mode'    => 'live',
            'message' => 'OTP sent successfully to your phone via Fast2SMS.'
        ]);
    } else {
        $msg = isset($resData['message'][0]) ? $resData['message'][0] : (isset($resData['message']) ? $resData['message'] : 'Failed to send SMS.');
        echo json_encode([
            'success' => false,
            'message' => 'Fast2SMS Gateway Error: ' . $msg . ' (HTTP ' . $httpCode . ')'
        ]);
    }

} elseif ($provider === 'firebase') {
    echo json_encode([
        'success' => true,
        'mode'    => 'firebase',
        'message' => 'Firebase Auth is active. OTP will be sent client-side.'
    ]);
} else {
    // Demo/Fallback mode
    $demoOtp = String(rand(1000, 9999));
    $_SESSION['demo_otp'] = $demoOtp;

    echo json_encode([
        'success' => true,
        'mode'    => 'demo',
        'otp'     => $demoOtp,
        'message' => 'Demo verification code generated.'
    ]);
}

/**
 * Helper function to ensure compatibility
 */
function String($val) {
    return (string)$val;
}
?>
