<?php
/**
 * admin/includes/auth.php - Session guard and role checks
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to login if admin is not authenticated
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

/**
 * Enforce role-based access control.
 * 
 * @param array|string $allowedRoles String or array of allowed roles
 */
function require_role($allowedRoles) {
    if (!isset($_SESSION['admin_role'])) {
        header("Location: login.php");
        exit;
    }
    
    $allowed = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    if (!in_array($_SESSION['admin_role'], $allowed, true)) {
        // Forbidden or show error
        die("<div style='font-family:sans-serif;padding:40px;text-align:center;color:#ef4444;'>
            <h2>⚠️ Access Denied</h2>
            <p>You do not have permission to view this resource.</p>
            <p><a href='dashboard.php'>Back to Dashboard</a></p>
        </div>");
    }
}

/**
 * Log administrative activity.
 * 
 * @param string $action
 * @param string|null $details
 */
function log_admin_action($action, $details = null) {
    global $pdo;
    if (!$pdo) {
        return; // Safe check
    }
    try {
        $stmt = $pdo->prepare("INSERT INTO `admin_activity_logs` (admin_id, action, details) VALUES (:admin_id, :action, :details)");
        $stmt->execute([
            'admin_id' => $_SESSION['admin_id'],
            'action' => $action,
            'details' => $details
        ]);
    } catch (PDOException $e) {
        // Silent fail for logs to avoid breaking UI operations
    }
}
