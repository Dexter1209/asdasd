<?php
session_start();
include 'j_conn.php';
$userId = $_SESSION['id'] ?? '';    
// --- Audit: record generation of regression report similar to descriptive statistics ---
$remarks = "Logout attempt";;

$auditStmt = $con->prepare("INSERT INTO user_auth_audit (action_by, action_at, remarks, location) VALUES (?, NOW(), ?, ?)");
$auditStmt->execute([$userId, $remarks, 'LOGOUT']);
session_unset();
session_destroy();

// Include config.php
require_once __DIR__ . "/config.php";

// Clear cache
header('Clear-Site-Data: "cache", "cookies", "storage", "executionContexts"');

// Check if this is an AJAX request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Logged out successfully']);

    exit();
}

// Redirect to login page for regular requests
header("Location: " . $protocol . "://" . $host . "/bridge/login");
exit();
