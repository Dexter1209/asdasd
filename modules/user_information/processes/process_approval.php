<?php
session_start();
require_once __DIR__ . "/../../../core/config.php";
require_once PROJECT_PATH . "/j_conn.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../../../core/phpmailer/src/Exception.php';
require '../../../core/phpmailer/src/PHPMailer.php';
require '../../../core/phpmailer/src/SMTP.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = $_POST['user_id'] ?? '';
    $actionBy = $_SESSION['id'] ?? '';

    if (!$userId || !$action) {
        echo json_encode(["success" => false, "message" => "Invalid request", "id" => $userId, "action" => $action]);
        exit;
    }

    try {
        // Fetch user info
        $stmt = $con->prepare("SELECT user_username, user_email, user_firstname, user_lastname FROM user_account WHERE user_id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $username = $user['user_username'] ?? '';

        if (!$user) {
            echo json_encode(["success" => false, "message" => "User not found"]);
            exit;
        }

        $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->Host       = 'x13.x10hosting.com'; // Use the direct server name
                $mail->SMTPAuth   = true;
                $mail->Username   = 'noreply@bridge.x10.network';
                $mail->Password   = 'mcuBRIDGE_1904';
                $mail->Port       = 587;
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

                // SSL Options to bypass certificate mismatch
                $mail->SMTPOptions = [
                    'ssl' => [
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                        'allow_self_signed' => true
                    ]
                ];

                $mail->setFrom('noreply@bridge.x10.network', 'MCU Bridge');
                $mail->addAddress($email);
        $mail->isHTML(true);

        if ($action === 'accept') {
            // Approve account
            $sql = "UPDATE user_account 
                    SET is_active = 1, account_status = 'approved'
                    WHERE user_id = ?";
            $stmt = $con->prepare($sql);
            $stmt->execute([$userId]);

            // --- Audit: record generation of regression report similar to descriptive statistics ---
            $remarks = "Approve user signup";;

            $auditStmt = $con->prepare("INSERT INTO user_manage_audit (user_username, action_by, action_at, remarks, location) VALUES (?, ?, NOW(), ?, ?)");
            $auditStmt->execute([$username, $actionBy, $remarks, 'USER LIST']);

            // Send approval email
            $mail->Subject = "Signup Approved";
            $mail->Body = "Hi {$user['user_firstname']},<br><br>Your signup request has been approved! You can now log in to your account.<br><br>Thank you.";
            $mail->send();

            echo json_encode(["success" => true, "message" => "User approved."]);

        } elseif ($action === 'reject') {
            // Reject account → update status
            $sql = "UPDATE user_account 
                    SET account_status = 'rejected'
                    WHERE user_id = ?";
            $stmt = $con->prepare($sql);
            $stmt->execute([$userId]);

            // --- Audit: record generation of regression report similar to descriptive statistics ---
            $remarks = "Reject user signup";;

            $auditStmt = $con->prepare("INSERT INTO user_manage_audit (user_username, action_by, action_at, remarks, location) VALUES (?, ?, NOW(), ?, ?)");
            $auditStmt->execute([$username, $actionBy, $remarks, 'USER LIST']);

            // Send rejection email
            $mail->Subject = "Signup Rejected";
            $mail->Body = "Hi {$user['user_firstname']},<br><br>Unfortunately, your signup request was rejected by the administrator.<br><br>
                            Please contact support if you believe this was a mistake.";
            $mail->send();

            // Delete user after sending email
            $stmt = $con->prepare("DELETE FROM user_account WHERE user_id = ?");
            $stmt->execute([$userId]);

            echo json_encode(["success" => true, "message" => "User rejected."]);

        } else {
            echo json_encode(["success" => false, "message" => "Unknown action"]);
        }

    } catch (Exception $e) {
        echo json_encode(["success" => false, "message" => "Error: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Invalid request method"]);
}
