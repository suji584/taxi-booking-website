 <?php
/**
 * book.php - Booking Handler (Light Theme)
 */
session_start();
require_once 'setup.php';

function is_valid_level(string $val, array $allowed): bool {
    return in_array($val, $allowed, true);
}

$status = 'error';
$message = '';
$bookingDetails = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name   = isset($_POST['name'])  ? trim(htmlspecialchars($_POST['name'], ENT_QUOTES, 'UTF-8'))  : '';
    $phone  = isset($_POST['phone']) ? trim(htmlspecialchars($_POST['phone'], ENT_QUOTES, 'UTF-8')) : '';
    $pickup = isset($_POST['pickup'])? trim(htmlspecialchars($_POST['pickup'], ENT_QUOTES, 'UTF-8')): '';
    $drop   = isset($_POST['drop'])  ? trim(htmlspecialchars($_POST['drop'], ENT_QUOTES, 'UTF-8'))  : '';
    $level  = isset($_POST['anti_grav_level']) ? trim($_POST['anti_grav_level']) : '';

    $validLevels = ['Low', 'Medium', 'High'];

    if (empty($name) || empty($phone) || empty($pickup) || empty($drop) || !is_valid_level($level, $validLevels)) {
        $message = "Missing or invalid fields. Please go back and fill all required information correctly.";
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = :phone");
            $stmt->execute(['phone' => $phone]);
            $existingUser = $stmt->fetch();

            if ($existingUser) {
                $userId = $existingUser['id'];
                $upd = $pdo->prepare("UPDATE users SET name = :name WHERE id = :id");
                $upd->execute(['name' => $name, 'id' => $userId]);
            } else {
                $ins = $pdo->prepare("INSERT INTO users (name, phone) VALUES (:name, :phone)");
                $ins->execute(['name' => $name, 'phone' => $phone]);
                $userId = $pdo->lastInsertId();
            }

            $book = $pdo->prepare("
                INSERT INTO bookings (user_id, pickup_location, drop_location, anti_grav_level, status)
                VALUES (:uid, :pickup, :drop, :level, 'Pending')
            ");
            $book->execute([
                'uid'    => $userId,
                'pickup' => $pickup,
                'drop'   => $drop,
                'level'  => $level
            ]);
            $bookingId = $pdo->lastInsertId();

            $pdo->commit();

            $status = 'success';
            $message = "Booking Completed";
            $_SESSION['user_name'] = $name;
            $_SESSION['user_phone'] = $phone;
            
            $bookingDetails = [
                'id'     => $bookingId,
                'name'   => $name,
                'phone'  => $phone,
                'pickup' => $pickup,
                'drop'   => $drop,
                'level'  => $level,
                'status' => 'Pending'
            ];

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $message = "System error: " . $e->getMessage();
        }
    }

} else {
    header("Location: index.php");
    exit;
}

$etaMin = rand(2, 8);
$refCode = 'AGT-' . str_pad($bookingDetails['id'] ?? 0, 5, '0', STR_PAD_LEFT);
$levelColors = ['Low' => '#0ea5e9', 'Medium' => '#eab308', 'High' => '#8b5cf6'];
$levelColor = $levelColors[$bookingDetails['level'] ?? 'Low'] ?? '#0ea5e9';

// ─── WhatsApp Admin Notification (Automatic via CallMeBot) ───────────────────
$waUrl = '';
$waSent = false;
if ($status === 'success' && $bookingDetails) {
    $waText = "*New Taxi Booking Alert*" . "\n"
        . "Ref: " . $refCode . "\n"
        . "Name: " . $bookingDetails['name'] . "\n"
        . "Phone: " . $bookingDetails['phone'] . "\n"
        . "Pickup: " . $bookingDetails['pickup'] . "\n"
        . "Drop: " . $bookingDetails['drop'] . "\n"
        . "G-Level: " . $bookingDetails['level'] . "\n"
        . "ETA: " . $etaMin . " mins" . "\n"
        . "Status: Pending";

    // Try automatic send via CallMeBot API
    if (defined('CALLMEBOT_API_KEY') && CALLMEBOT_API_KEY !== '') {
        $apiUrl = 'https://api.callmebot.com/whatsapp.php?phone=+' . ADMIN_WHATSAPP_NUMBER
            . '&text=' . urlencode($waText)
            . '&apikey=' . CALLMEBOT_API_KEY;

        // Use cURL to send the request
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode == 200) {
            $waSent = true;
        }
    }

    // Fallback manual button URL
    $waUrl = 'https://api.whatsapp.com/send?phone=' . ADMIN_WHATSAPP_NUMBER . '&text=' . rawurlencode($waText);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking <?php echo $status === 'success' ? 'Request' : 'Failed'; ?> | AntiGravity Taxi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-primary: #ffffff;
            --bg-secondary: #f8f9fb;
            --bg-input: #f1f3f7;
            --border-subtle: #e2e5eb;
            --accent: #1a1a2e;
            --emerald: #10b981;
            --rose: #f43f5e;
            --violet: #8b5cf6;
            --text-primary: #0f172a;
            --text-secondary: #475569;
            --text-muted: #94a3b8;
            --radius-md: 12px;
            --radius-xl: 24px;
        }

        * { margin:0; padding:0; box-sizing:border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-secondary);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        h1,h2,h3,h4,h5 { font-family: 'Space Grotesk', sans-serif; font-weight: 700; }

        .confirmation-wrapper {
            max-width: 500px;
            width: 100%;
            animation: slideUp 0.5s ease;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .ticket {
            background: var(--bg-primary);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-xl);
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0,0,0,0.06);
        }

        .ticket-top-bar {
            height: 4px;
            background: linear-gradient(90deg, var(--accent), #0ea5e9, var(--violet), var(--accent));
        }

        .ticket-header {
            padding: 28px 28px 20px;
            text-align: center;
            border-bottom: 1px dashed var(--border-subtle);
            position: relative;
        }

        .cutout-left, .cutout-right {
            position: absolute;
            bottom: -13px;
            width: 26px; height: 26px;
            background: var(--bg-secondary);
            border-radius: 50%;
        }
        .cutout-left  { left: -13px; }
        .cutout-right { right: -13px; }

        .status-icon {
            width: 54px; height: 54px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            margin: 0 auto 14px;
        }

        .status-icon.success {
            background: rgba(16,185,129,0.1);
            color: var(--emerald);
            border: 2px solid rgba(16,185,129,0.25);
        }

        .status-icon.error {
            background: rgba(244,63,94,0.1);
            color: var(--rose);
            border: 2px solid rgba(244,63,94,0.25);
        }

        .ticket-body { padding: 24px 28px; }

        .route-display {
            background: var(--bg-input);
            border-radius: var(--radius-md);
            padding: 18px;
            margin-bottom: 18px;
        }

        .rd-label {
            font-size: 0.68rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
        }

        .rd-value { font-weight: 700; font-size: 0.95rem; }

        .route-divider {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 10px 0;
            color: var(--text-muted);
        }

        .route-divider .line { flex: 1; height: 1px; background: var(--border-subtle); }

        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 11px 0;
            border-bottom: 1px solid var(--bg-input);
        }
        .detail-row:last-child { border-bottom: none; }

        .detail-label {
            font-size: 0.76rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        .detail-value {
            font-weight: 600;
            font-size: 0.9rem;
            text-align: right;
            max-width: 60%;
        }

        .level-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 0.78rem;
        }

        .ticket-footer {
            padding: 18px 28px 28px;
            text-align: center;
        }

        .btn-back-home {
            background: var(--accent);
            color: #fff;
            font-weight: 700;
            padding: 13px 32px;
            border-radius: var(--radius-md);
            border: none;
            font-size: 0.9rem;
            cursor: pointer;
            transition: 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-back-home:hover { background: #2d2d5e; transform: translateY(-2px); box-shadow: 0 6px 20px rgba(26,26,46,0.2); color: #fff; }

        .btn-ghost {
            background: transparent;
            color: var(--text-secondary);
            border: 1px solid var(--border-subtle);
            font-weight: 600;
            padding: 13px 32px;
            border-radius: var(--radius-md);
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.3s ease;
        }
        .btn-ghost:hover { background: var(--bg-input); color: var(--text-primary); }

        .btn-whatsapp {
            background: linear-gradient(135deg, #25d366, #128c7e);
            color: #fff;
            font-weight: 700;
            padding: 13px 28px;
            border-radius: var(--radius-md);
            border: none;
            font-size: 0.9rem;
            cursor: pointer;
            transition: 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 18px rgba(37,211,102,0.35);
            position: relative;
            overflow: hidden;
        }
        .btn-whatsapp::before {
            content: '';
            position: absolute;
            top: 50%; left: 50%;
            width: 0; height: 0;
            background: rgba(255,255,255,0.18);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: width 0.5s ease, height 0.5s ease;
        }
        .btn-whatsapp:hover::before { width: 300px; height: 300px; }
        .btn-whatsapp:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 28px rgba(37,211,102,0.5);
            color: #fff;
        }
        .wa-ping {
            width: 10px; height: 10px;
            background: #fff;
            border-radius: 50%;
            display: inline-block;
            animation: waPing 1.2s ease-in-out infinite;
        }
        @keyframes waPing {
            0%,100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(1.5); }
        }
        .wa-sent-banner {
            background: rgba(37,211,102,0.08);
            border: 1px solid rgba(37,211,102,0.25);
            border-radius: var(--radius-md);
            padding: 10px 16px;
            font-size: 0.82rem;
            color: #128c7e;
            display: none;
            align-items: center;
            gap: 8px;
            margin-top: 12px;
            font-weight: 600;
        }

        @media (max-width: 576px) {
            .ticket-body, .ticket-header, .ticket-footer { padding-left: 18px; padding-right: 18px; }
        }
    </style>
</head>
<body>

<div class="confirmation-wrapper">
    <div class="ticket">
        <div class="ticket-top-bar"></div>

        <div class="ticket-header">
            <div class="cutout-left"></div>
            <div class="cutout-right"></div>

            <?php if ($status === 'success' && $bookingDetails): ?>
                <div class="status-icon success"><i class="bi bi-check-lg"></i></div>
                <h3 class="mb-1">Booking Completed</h3>
                <p class="text-secondary small mb-0"><?php echo htmlspecialchars($message); ?></p>
            <?php else: ?>
                <div class="status-icon error"><i class="bi bi-x-lg"></i></div>
                <h3 class="mb-1" style="color:var(--rose);">Booking Failed</h3>
                <p class="text-secondary small mb-0"><?php echo htmlspecialchars($message); ?></p>
            <?php endif; ?>
        </div>

        <?php if ($status === 'success' && $bookingDetails): ?>
        <div class="ticket-body">
            <div class="route-display">
                <div>
                    <div class="rd-label"><i class="bi bi-circle-fill text-primary me-1" style="font-size:0.35rem;vertical-align:middle;"></i> Pickup</div>
                    <div class="rd-value"><?php echo htmlspecialchars($bookingDetails['pickup']); ?></div>
                </div>
                <div class="route-divider">
                    <div class="line"></div>
                    <i class="bi bi-arrow-down"></i>
                    <div class="line"></div>
                </div>
                <div>
                    <div class="rd-label"><i class="bi bi-geo-alt-fill text-success me-1" style="font-size:0.55rem;vertical-align:middle;"></i> Drop-off</div>
                    <div class="rd-value"><?php echo htmlspecialchars($bookingDetails['drop']); ?></div>
                </div>
            </div>

            <div class="detail-row">
                <span class="detail-label">Booking Ref</span>
                <span class="detail-value" style="color:var(--violet); font-family:'Space Grotesk',sans-serif;"><?php echo $refCode; ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Passenger</span>
                <span class="detail-value"><?php echo htmlspecialchars($bookingDetails['name']); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Contact</span>
                <span class="detail-value"><?php echo htmlspecialchars($bookingDetails['phone']); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">G-Level</span>
                <span class="detail-value">
                    <span class="level-badge" style="background: <?php echo $levelColor; ?>15; color: <?php echo $levelColor; ?>; border: 1px solid <?php echo $levelColor; ?>30;">
                        <?php echo htmlspecialchars($bookingDetails['level']); ?>
                    </span>
                </span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Est. Arrival</span>
                <span class="detail-value" style="color:var(--emerald);"><?php echo $etaMin; ?> minutes</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Status</span>
                <span class="detail-value">
                    <span class="level-badge" style="background:rgba(16,185,129,0.08);color:var(--emerald);border:1px solid rgba(16,185,129,0.2);">
                        <i class="bi bi-clock"></i> <?php echo htmlspecialchars($bookingDetails['status']); ?>
                    </span>
                </span>
            </div>
        </div>

        <div class="ticket-footer">
            <?php if ($status === 'success'): ?>
            <?php if ($waSent): ?>
            <!-- Auto-sent success banner -->
            <div style="background: rgba(37,211,102,0.08); border: 1px solid rgba(37,211,102,0.25); border-radius: var(--radius-md); padding: 14px 18px; margin-bottom: 16px; display: flex; align-items: center; gap: 10px;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="#25d366">
                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                </svg>
                <div>
                    <div style="font-weight: 700; color: #128c7e; font-size: 0.88rem;">WhatsApp Notification Sent!</div>
                    <div style="font-size: 0.78rem; color: #475569;">Admin-க்கு booking details auto-ஆ WhatsApp-ல் அனுப்பப்பட்டது.</div>
                </div>
            </div>
            <?php elseif ($waUrl): ?>
            <!-- Manual WhatsApp Notify Button (fallback if CallMeBot not configured) -->
            <a
                id="waBtn"
                href="<?php echo htmlspecialchars($waUrl); ?>"
                target="_blank"
                rel="noopener"
                class="btn-whatsapp w-100 mb-3"
                onclick="markWaSent()"
            >
                <svg width="22" height="22" viewBox="0 0 24 24" fill="white">
                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                </svg>
                <span class="wa-ping"></span>
                <span>Notify Driver via WhatsApp</span>
            </a>
            <div class="wa-sent-banner" id="waSentBanner">
                WhatsApp opened! Send the message to notify the driver.
            </div>
            <?php endif; ?>
            <?php endif; ?>
            <a href="index.php" class="btn-back-home">
                <i class="bi bi-plus-lg"></i> Book Another Ride
            </a>
        </div>

        <?php else: ?>
        <div class="ticket-body text-center py-4">
            <a href="index.php" class="btn-ghost">
                <i class="bi bi-arrow-left"></i> Go Back & Try Again
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>



</body>
</html>
