<?php
require_once __DIR__ . "/../../../core/config.php";
require_once PROJECT_PATH . "/j_conn.php";
require_once PROJECT_PATH . "/auth.php";

try {
    // Check if form is submitted
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Ensure session is started
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
    $metric = $_POST['metric'] ?? '';
    $userId = $_SESSION['id'] ?? null;
    
    // Access control - only deans (1), assistants (2), and program heads (3) can access program metrics
    $userLevel = $_SESSION['level'] ?? null;
    if (!in_array($userLevel, [1, 2, 3])) {
        echo "Error: Access denied. Only deans, assistants, and program heads can modify program metrics data.";
        exit;
    }

    switch ($metric) {
    case 'MockSubjects': // case for Mock Subjects (same logic with board subjects)
        $program_id = trim($_POST['program_id']);
        $mock_subject_id = trim($_POST['subject_id']); // Using subject_id field for mock_subject_id
        $mock_subject_name = strtoupper(trim($_POST['subject_name'])); // Using subject_name field for mock_subject_name
        $is_hidden = ($_POST['is_hidden'] ?? '0') === '1' ? 0 : 1; // 0 = hidden, 1 = visible
        $date_created = date('Y-m-d H:i:s');

        // Prepare and execute the SQL statement
        $insertStmt = $con->prepare("
            INSERT INTO mock_subjects (
                program_id, mock_subject_name, is_active, date_created
            ) VALUES (
                :program_id, :mock_subject_name, :is_active, :date_created
            )
        ");

        $updateStmt = $con->prepare("
            UPDATE mock_subjects SET
                program_id = :program_id,
                mock_subject_name = :mock_subject_name,
                is_active = :is_active,
                date_created = :date_created
            WHERE mock_subject_id = :mock_subject_id
        ");

        $params = [
            ':program_id' => $program_id,
            ':mock_subject_id' => $mock_subject_id,
            ':mock_subject_name' => $mock_subject_name,
            ':is_active' => $is_hidden,
            ':date_created' => $date_created
        ];

        // Check if this is an "Add" operation or an update operation
        if ($mock_subject_id === "AddMockSubject") {
            // This is a new mock subject - always INSERT
            if ($insertStmt->execute([':program_id' => $params[':program_id'], ':mock_subject_name' => $params[':mock_subject_name'], ':is_active' => $params[':is_active'], ':date_created' => $params[':date_created']])) {
                $new_id = $con->lastInsertId();
                
                // Get program name for audit log
                $getProgramName = $con->prepare("SELECT name FROM programs WHERE program_id = :program_id");
                $getProgramName->execute([':program_id' => $program_id]);
                $programName = $getProgramName->fetchColumn();
                
                // Add audit log for new mock subject
                $field_for_audit = "MOCK SUBJECT";
                $remarks_updated_fields = "Added new mock subject: {Name: " . $mock_subject_name . ", Program: " . $programName . ", Status: " . ($is_hidden ? "Active" : "Hidden") . "}";
                $auditStmt = $con->prepare("INSERT INTO user_additional_entry_audit (field, updated_by, updated_at, remarks, location) VALUES (?, ?, NOW(), ?, ?)");
                $auditStmt->execute([$field_for_audit, $userId, $remarks_updated_fields, 'ADDITIONAL ENTRY - PROGRAM METRICS']);
                
                echo "Adding new mock subject was successful!";
            } else {
                echo "Error adding new mock subject.";
            }
        } else {
            // This is an existing mock subject - check if it exists and UPDATE
            $checkStmt = $con->prepare("SELECT COUNT(*) FROM mock_subjects WHERE mock_subject_id = :mock_subject_id");
            $checkStmt->execute([':mock_subject_id' => $mock_subject_id]);
            $exists = $checkStmt->fetchColumn();

            if ($exists) {
                // Get old data before update
                $getOldData = $con->prepare("
                    SELECT ms.mock_subject_name, ms.program_id, ms.is_active, p.name as program_name 
                    FROM mock_subjects ms
                    JOIN programs p ON ms.program_id = p.program_id 
                    WHERE ms.mock_subject_id = :mock_subject_id
                ");
                $getOldData->execute([':mock_subject_id' => $mock_subject_id]);
                $oldData = $getOldData->fetch(PDO::FETCH_ASSOC);

                // Get new program name if program changed
                $getNewProgramName = $con->prepare("SELECT name FROM programs WHERE program_id = :program_id");
                $getNewProgramName->execute([':program_id' => $program_id]);
                $newProgramName = $getNewProgramName->fetchColumn();

                if ($updateStmt->execute($params)) {
                    // Add audit log for mock subject update
                    $field_for_audit = "MOCK SUBJECT";
                    $remarks_updated_fields = "Updated mock subject: {ID: " . $mock_subject_id . ", ";
                    $remarks_updated_fields .= "Name: " . ($oldData['mock_subject_name'] !== $mock_subject_name ? $oldData['mock_subject_name'] . " -> " . $mock_subject_name : $mock_subject_name) . ", ";
                    $remarks_updated_fields .= "Program: " . ($oldData['program_id'] !== $program_id ? $oldData['program_name'] . " -> " . $newProgramName : $newProgramName) . ", ";
                    $remarks_updated_fields .= "Status: " . ($oldData['is_active'] != $is_hidden ? ($oldData['is_active'] ? "Active -> Hidden" : "Hidden -> Active") : ($is_hidden ? "Active" : "Hidden")) . "}";
                    
                    $auditStmt = $con->prepare("INSERT INTO user_additional_entry_audit (field, updated_by, updated_at, remarks, location) VALUES (?, ?, NOW(), ?, ?)");
                    $auditStmt->execute([$field_for_audit, $userId, $remarks_updated_fields, 'ADDITIONAL ENTRY - PROGRAM METRICS']);
                    
                    echo "Updating the mock subject was successful!";
                } else {
                    echo "Error updating the mock subject.";
                }
            } else {
                echo "Error: Mock subject with ID " . $mock_subject_id . " not found or is inactive.";
            }
        }
    break;

    
    default:
        echo "Invalid form submission.";
        break;
}       
}
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}

// Close connection
$con = null;
?>