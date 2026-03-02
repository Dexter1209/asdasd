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
    
    // Access control - only deans (1), assistants (2), and program heads (3) can access academic profile
    $userLevel = $_SESSION['level'] ?? null;
    if (!in_array($userLevel, [1, 2, 3])) {
        echo "Error: Access denied. Only deans, assistants, and program heads can modify academic profile data.";
        exit;
    }

    switch ($metric) {
    case 'BoardSubjects': 
        $program_id = trim($_POST['program_id']);
        $subject_id = trim($_POST['subject_id']);
        $subject_name = strtoupper(trim($_POST['subject_name']));
        $is_hidden = ($_POST['is_hidden'] ?? '0') === '1' ? 0 : 1; // 0 = hidden, 1 = visible
        $date_created = date('Y-m-d H:i:s');

        // Prepare and execute the SQL statement
        $insertStmt = $con->prepare("
            INSERT INTO board_subjects (
                program_id, subject_name, is_active, date_created
            ) VALUES (
                :program_id, :subject_name, :is_active, :date_created
            )
        ");

        $updateStmt = $con->prepare("
            UPDATE board_subjects SET
                program_id = :program_id,
                subject_name = :subject_name,
                is_active = :is_active,
                date_created = :date_created
            WHERE subject_id = :subject_id
        ");

        $params = [
            ':program_id' => $program_id,
            ':subject_id' => $subject_id,
            ':subject_name' => $subject_name,
            ':is_active' => $is_hidden,
            ':date_created' => $date_created
        ];

        // Check if this is an "Add" operation or an update operation
        if ($subject_id === "AddBoardSubject") {
            // This is a new board subject - always INSERT
            if ($insertStmt->execute([':program_id' => $params[':program_id'], ':subject_name' => $params[':subject_name'], ':is_active' => $params[':is_active'], ':date_created' => $params[':date_created']])) {
                $new_id = $con->lastInsertId();
                
                // Get program name for audit log
                $getProgramName = $con->prepare("SELECT name FROM programs WHERE program_id = :program_id");
                $getProgramName->execute([':program_id' => $program_id]);
                $programName = $getProgramName->fetchColumn();
                
                // Add audit log for new board subject
                $field_for_audit = "BOARD SUBJECT";
                $remarks_updated_fields = "Added new board subject: {Name: " . $subject_name . ", Program: " . $programName . ", Status: " . ($is_hidden ? "Active" : "Hidden") . "}";
                $auditStmt = $con->prepare("INSERT INTO user_additional_entry_audit (field, updated_by, updated_at, remarks, location) VALUES (?, ?, NOW(), ?, ?)");
                $auditStmt->execute([$field_for_audit, $userId, $remarks_updated_fields, 'ADDITIONAL ENTRY - ACADEMIC PROFILE']);
                
                echo "Adding new board subject was successful!";
            } else {
                echo "Error adding new board subject.";
            }
        } else {
            // This is an existing board subject - check if it exists and UPDATE
            $checkStmt = $con->prepare("SELECT COUNT(*) FROM board_subjects WHERE subject_id = :subject_id");
            $checkStmt->execute([':subject_id' => $subject_id]);
            $exists = $checkStmt->fetchColumn();

            if ($exists) {
                // Get old data before update
                $getOldData = $con->prepare("
                    SELECT bs.subject_name, bs.program_id, bs.is_active, p.name as program_name 
                    FROM board_subjects bs
                    JOIN programs p ON bs.program_id = p.program_id 
                    WHERE bs.subject_id = :subject_id
                ");
                $getOldData->execute([':subject_id' => $subject_id]);
                $oldData = $getOldData->fetch(PDO::FETCH_ASSOC);

                // Get new program name if program changed
                $getNewProgramName = $con->prepare("SELECT name FROM programs WHERE program_id = :program_id");
                $getNewProgramName->execute([':program_id' => $program_id]);
                $newProgramName = $getNewProgramName->fetchColumn();

                if ($updateStmt->execute($params)) {
                    // Add audit log for board subject update
                    $field_for_audit = "BOARD SUBJECT";
                    $remarks_updated_fields = "Updated board subject: {";
                    $remarks_updated_fields .= "Name: " . ($oldData['subject_name'] !== $subject_name ? $oldData['subject_name'] . " -> " . $subject_name : $subject_name) . ", ";
                    $remarks_updated_fields .= "Program: " . ($oldData['program_id'] !== $program_id ? $oldData['program_name'] . " -> " . $newProgramName : $newProgramName) . ", ";
                    $remarks_updated_fields .= "Status: " . ($oldData['is_active'] != $is_hidden ? ($oldData['is_active'] ? "Active -> Hidden" : "Hidden -> Active") : ($is_hidden ? "Active" : "Hidden")) . "}";
                    
                    $auditStmt = $con->prepare("INSERT INTO user_additional_entry_audit (field, updated_by, updated_at, remarks, location) VALUES (?, ?, NOW(), ?, ?)");
                    $auditStmt->execute([$field_for_audit, $userId, $remarks_updated_fields, 'ADDITIONAL ENTRY - ACADEMIC PROFILE']);
                    
                    echo "Updating the board subject was successful!";
                } else {
                    echo "Error updating the board subject.";
                }
            } else {
                echo "Error: Board subject with ID " . $subject_id . " not found or is inactive.";
            }
        }
    break;
    // Additional Entry: GENERAL SUBJECTS (insert/update)
    // Accepts: program_id, general_subject_id (existing or "AddSubject"), general_subject_name
    // Behavior: If id exists and active -> update; else -> insert
    case 'GeneralSubjects': 
        $program_id = trim($_POST['program_id']);
        $general_subject_id = trim($_POST['general_subject_id']);
        $general_subject_name = strtoupper(trim($_POST['general_subject_name']));
        $is_hidden = ($_POST['is_hidden'] ?? '0') === '1' ? 0 : 1; // 0 = hidden, 1 = visible
        $date_created = date('Y-m-d H:i:s');

        $insertStmt = $con->prepare("
            INSERT INTO general_subjects (
                program_id, general_subject_name, is_active, date_created
            ) VALUES (
                :program_id, :general_subject_name, :is_active, :date_created
            )
        ");

        $updateStmt = $con->prepare("
            UPDATE general_subjects SET
                program_id = :program_id,
                general_subject_name = :general_subject_name,
                is_active = :is_active,
                date_created = :date_created
            WHERE general_subject_id = :general_subject_id
        ");

        $params = [
            ':program_id' => $program_id,
            ':general_subject_id' => $general_subject_id,
            ':general_subject_name' => $general_subject_name,
            ':is_active' => $is_hidden,
            ':date_created' => $date_created
        ];

        // Check if this is an "Add" operation or an update operation
        if ($general_subject_id === "AddSubject") {
            // This is a new general subject - always INSERT
            if ($insertStmt->execute([':program_id' => $params[':program_id'], ':general_subject_name' => $params[':general_subject_name'], ':is_active' => $params[':is_active'], ':date_created' => $params[':date_created']])) {
                $new_id = $con->lastInsertId();
                
                // Get program name for audit log
                $getProgramName = $con->prepare("SELECT name FROM programs WHERE program_id = :program_id");
                $getProgramName->execute([':program_id' => $program_id]);
                $programName = $getProgramName->fetchColumn();
                
                // Add audit log for new general subject
                $field_for_audit = "GENERAL SUBJECT";
                $remarks_updated_fields = "Added new general subject: {Name: " . $general_subject_name . ", Program: " . $programName . ", Status: " . ($is_hidden ? "Active" : "Hidden") . "}";
                $auditStmt = $con->prepare("INSERT INTO user_additional_entry_audit (field, updated_by, updated_at, remarks, location) VALUES (?, ?, NOW(), ?, ?)");
                $auditStmt->execute([$field_for_audit, $userId, $remarks_updated_fields, 'ADDITIONAL ENTRY - ACADEMIC PROFILE']);
                
                echo "Adding new general subject was successful!";
            } else {
                echo "Error adding new general subject.";
            }
        } else {
            // This is an existing general subject - check if it exists and UPDATE
            $checkStmt = $con->prepare("SELECT COUNT(*) FROM general_subjects WHERE general_subject_id = :general_subject_id");
            $checkStmt->execute([':general_subject_id' => $general_subject_id]);
            $exists = $checkStmt->fetchColumn();

            if ($exists) {
                // Get old data before update
                $getOldData = $con->prepare("
                    SELECT gs.general_subject_name, gs.program_id, gs.is_active, p.name as program_name 
                    FROM general_subjects gs
                    JOIN programs p ON gs.program_id = p.program_id 
                    WHERE gs.general_subject_id = :general_subject_id
                ");
                $getOldData->execute([':general_subject_id' => $general_subject_id]);
                $oldData = $getOldData->fetch(PDO::FETCH_ASSOC);

                // Get new program name if program changed
                $getNewProgramName = $con->prepare("SELECT name FROM programs WHERE program_id = :program_id");
                $getNewProgramName->execute([':program_id' => $program_id]);
                $newProgramName = $getNewProgramName->fetchColumn();

                if ($updateStmt->execute($params)) {
                    // Add audit log for general subject update
                    $field_for_audit = "GENERAL SUBJECT";
                    $remarks_updated_fields = "Updated general subject: {";
                    $remarks_updated_fields .= "Name: " . ($oldData['general_subject_name'] !== $general_subject_name ? $oldData['general_subject_name'] . " -> " . $general_subject_name : $general_subject_name) . ", ";
                    $remarks_updated_fields .= "Program: " . ($oldData['program_id'] !== $program_id ? $oldData['program_name'] . " -> " . $newProgramName : $newProgramName) . ", ";
                    $remarks_updated_fields .= "Status: " . ($oldData['is_active'] != $is_hidden ? ($oldData['is_active'] ? "Active -> Hidden" : "Hidden -> Active") : ($is_hidden ? "Active" : "Hidden")) . "}";
                    
                    $auditStmt = $con->prepare("INSERT INTO user_additional_entry_audit (field, updated_by, updated_at, remarks, location) VALUES (?, ?, NOW(), ?, ?)");
                    $auditStmt->execute([$field_for_audit, $userId, $remarks_updated_fields, 'ADDITIONAL ENTRY - ACADEMIC PROFILE']);
                    
                    echo "Updating the general subject was successful!";
                } else {
                    echo "Error updating the general subject.";
                }
            } else {
                echo "Error: General subject with ID " . $general_subject_id . " not found or is inactive.";
            }
        }
    break;

    // Additional Entry: TYPE OF RATING (insert/update)
    // Accepts: program_id, category_id (existing or "AddRating"), category_name
    // Behavior: If id exists and active -> update; else -> insert
    case 'TypeOfRating': 
        $program_id = trim($_POST['program_id']);
        $category_id = trim($_POST['category_id']);
        $category_name = strtoupper(trim($_POST['category_name']));
        $is_hidden = ($_POST['is_hidden'] ?? '0') === '1' ? 0 : 1; // 0 = hidden, 1 = visible
        $date_created = date('Y-m-d H:i:s');

        $insertStmt = $con->prepare("
            INSERT INTO rating_category (
                program_id, category_name, is_active, date_created
            ) VALUES (
                :program_id, :category_name, :is_active, :date_created
            )
        ");

        $updateStmt = $con->prepare("
            UPDATE rating_category SET
                program_id = :program_id,
                category_name = :category_name,
                is_active = :is_active,
                date_created = :date_created
            WHERE category_id = :category_id
        ");

        $params = [
            ':program_id' => $program_id,
            ':category_id' => $category_id,
            ':category_name' => $category_name,
            ':is_active' => $is_hidden,
            ':date_created' => $date_created
        ];

        // Check if this is an "Add" operation or an update operation
        if ($category_id === "AddRating") {
            // This is a new rating category - always INSERT
            if ($insertStmt->execute([':program_id' => $params[':program_id'], ':category_name' => $params[':category_name'], ':is_active' => $params[':is_active'], ':date_created' => $params[':date_created']])) {
                 $new_id = $con->lastInsertId();
                
                 // Get program name for audit log
                 $getProgramName = $con->prepare("SELECT name FROM programs WHERE program_id = :program_id");
                 $getProgramName->execute([':program_id' => $program_id]);
                 $programName = $getProgramName->fetchColumn();
                
                 // Add audit log for new rating category
                 $field_for_audit = "RATING CATEGORY";
                 $remarks_updated_fields = "Added new rating category: {Name: " . $category_name . ", Program: " . $programName . ", Status: " . ($is_hidden ? "Active" : "Hidden") . "}";
                 $auditStmt = $con->prepare("INSERT INTO user_additional_entry_audit (field, updated_by, updated_at, remarks, location) VALUES (?, ?, NOW(), ?, ?)");
                 $auditStmt->execute([$field_for_audit, $userId, $remarks_updated_fields, 'ADDITIONAL ENTRY - ACADEMIC PROFILE']);
                
                 echo "Adding new rating category was successful!";
            } else {
                echo "Error adding new rating category.";
            }
        } else {
            // This is an existing rating category - check if it exists and UPDATE
            $checkStmt = $con->prepare("SELECT COUNT(*) FROM rating_category WHERE category_id = :category_id");
            $checkStmt->execute([':category_id' => $category_id]);
            $exists = $checkStmt->fetchColumn();

            if ($exists) {
                    // Get old data before update
                    $getOldData = $con->prepare("
                        SELECT rc.category_name, rc.program_id, rc.is_active, p.name as program_name 
                        FROM rating_category rc
                        JOIN programs p ON rc.program_id = p.program_id 
                        WHERE rc.category_id = :category_id
                    ");
                    $getOldData->execute([':category_id' => $category_id]);
                    $oldData = $getOldData->fetch(PDO::FETCH_ASSOC);

                    // Get new program name if program changed
                    $getNewProgramName = $con->prepare("SELECT name FROM programs WHERE program_id = :program_id");
                    $getNewProgramName->execute([':program_id' => $program_id]);
                    $newProgramName = $getNewProgramName->fetchColumn();

                    if ($updateStmt->execute($params)) {
                        // Add audit log for rating category update
                        $field_for_audit = "RATING CATEGORY";
                        $remarks_updated_fields = "Updated rating category: {";
                        $remarks_updated_fields .= "Name: " . ($oldData['category_name'] !== $category_name ? $oldData['category_name'] . " -> " . $category_name : $category_name) . ", ";
                        $remarks_updated_fields .= "Program: " . ($oldData['program_id'] !== $program_id ? $oldData['program_name'] . " -> " . $newProgramName : $newProgramName) . ", ";
                        $remarks_updated_fields .= "Status: " . ($oldData['is_active'] != $is_hidden ? ($oldData['is_active'] ? "Active -> Hidden" : "Hidden -> Active") : ($is_hidden ? "Active" : "Hidden")) . "}";
                    
                        $auditStmt = $con->prepare("INSERT INTO user_additional_entry_audit (field, updated_by, updated_at, remarks, location) VALUES (?, ?, NOW(), ?, ?)");
                        $auditStmt->execute([$field_for_audit, $userId, $remarks_updated_fields, 'ADDITIONAL ENTRY - ACADEMIC PROFILE']);
                    
                        echo "Updating the rating category was successful!";
                    } else {
                        echo "Error updating the rating category.";
                    }
                } else {
                    echo "Error: Rating category with ID " . $category_id . " not found or is inactive.";
                }
        }
    break;

    case 'TypeOfSimulation': // case for Type of Simulation (same logic with board subjects)
        $program_id = trim($_POST['program_id']);
        $simulation_id = trim($_POST['subject_id']); // Using subject_id field for simulation_id
        $simulation_name = strtoupper(trim($_POST['subject_name'])); // Using subject_name field for simulation_name
        $is_hidden = ($_POST['is_hidden'] ?? '0') === '1' ? 0 : 1; // 0 = hidden, 1 = visible
        $date_created = date('Y-m-d H:i:s');

        // Prepare and execute the SQL statement
        $insertStmt = $con->prepare("
            INSERT INTO simulation_exams (
                program_id, simulation_name, is_active, date_created
            ) VALUES (
                :program_id, :simulation_name, :is_active, :date_created
            )
        ");

        $updateStmt = $con->prepare("
            UPDATE simulation_exams SET
                program_id = :program_id,
                simulation_name = :simulation_name,
                is_active = :is_active,
                date_created = :date_created
            WHERE simulation_id = :simulation_id
        ");

        $params = [
            ':program_id' => $program_id,
            ':simulation_id' => $simulation_id,
            ':simulation_name' => $simulation_name,
            ':is_active' => $is_hidden,
            ':date_created' => $date_created
        ];

        // Check if this is an "Add" operation or an update operation
        if ($simulation_id === "AddSimulation") {
            // This is a new simulation exam - always INSERT
            if ($insertStmt->execute([':program_id' => $params[':program_id'], ':simulation_name' => $params[':simulation_name'], ':is_active' => $params[':is_active'], ':date_created' => $params[':date_created']])) {
                 $new_id = $con->lastInsertId();
                
                 // Get program name for audit log
                 $getProgramName = $con->prepare("SELECT name FROM programs WHERE program_id = :program_id");
                 $getProgramName->execute([':program_id' => $program_id]);
                 $programName = $getProgramName->fetchColumn();
                
                 // Add audit log for new simulation exam
                 $field_for_audit = "SIMULATION EXAM";
                 $remarks_updated_fields = "Added new simulation exam: {Name: " . $simulation_name . ", Program: " . $programName . ", Status: " . ($is_hidden ? "Active" : "Hidden") . "}";
                 $auditStmt = $con->prepare("INSERT INTO user_additional_entry_audit (field, updated_by, updated_at, remarks, location) VALUES (?, ?, NOW(), ?, ?)");
                 $auditStmt->execute([$field_for_audit, $userId, $remarks_updated_fields, 'ADDITIONAL ENTRY - ACADEMIC PROFILE']);
                
                 echo "Adding new simulation exam was successful!";
            } else {
                echo "Error adding new simulation exam.";
            }
        } else {
            // This is an existing simulation exam - check if it exists and UPDATE
            $checkStmt = $con->prepare("SELECT COUNT(*) FROM simulation_exams WHERE simulation_id = :simulation_id");
            $checkStmt->execute([':simulation_id' => $simulation_id]);
            $exists = $checkStmt->fetchColumn();

            if ($exists) {
                    // Get old data before update
                    $getOldData = $con->prepare("
                        SELECT se.simulation_name, se.program_id, se.is_active, p.name as program_name 
                        FROM simulation_exams se
                        JOIN programs p ON se.program_id = p.program_id 
                        WHERE se.simulation_id = :simulation_id
                    ");
                    $getOldData->execute([':simulation_id' => $simulation_id]);
                    $oldData = $getOldData->fetch(PDO::FETCH_ASSOC);

                    // Get new program name if program changed
                    $getNewProgramName = $con->prepare("SELECT name FROM programs WHERE program_id = :program_id");
                    $getNewProgramName->execute([':program_id' => $program_id]);
                    $newProgramName = $getNewProgramName->fetchColumn();

                    if ($updateStmt->execute($params)) {
                        // Add audit log for simulation exam update
                        $field_for_audit = "SIMULATION EXAM";
                        $remarks_updated_fields = "Updated simulation exam: {";
                        $remarks_updated_fields .= "Name: " . ($oldData['simulation_name'] !== $simulation_name ? $oldData['simulation_name'] . " -> " . $simulation_name : $simulation_name) . ", ";
                        $remarks_updated_fields .= "Program: " . ($oldData['program_id'] !== $program_id ? $oldData['program_name'] . " -> " . $newProgramName : $newProgramName) . ", ";
                        $remarks_updated_fields .= "Status: " . ($oldData['is_active'] != $is_hidden ? ($oldData['is_active'] ? "Active -> Hidden" : "Hidden -> Active") : ($is_hidden ? "Active" : "Hidden")) . "}";
                    
                        $auditStmt = $con->prepare("INSERT INTO user_additional_entry_audit (field, updated_by, updated_at, remarks, location) VALUES (?, ?, NOW(), ?, ?)");
                        $auditStmt->execute([$field_for_audit, $userId, $remarks_updated_fields, 'ADDITIONAL ENTRY - ACADEMIC PROFILE']);
                    
                        echo "Updating the simulation exam was successful!";
                    } else {
                        echo "Error updating the simulation exam.";
                    }
                } else {
                    echo "Error: Simulation exam with ID " . $simulation_id . " not found or is inactive.";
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