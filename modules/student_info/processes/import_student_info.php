<?php
require_once __DIR__ . "/../../../core/config.php";
require_once PROJECT_PATH . "/j_conn.php";
require_once PROJECT_PATH . "/auth.php";
include 'populate_filter.php';

// Decode options outside the conditional block
$decodedOptions = json_decode($jsonOptions, true);
    $level = $_SESSION['level'] ?? null;
    $userId = $_SESSION['id'] ?? null;
    
    $filter_academic_year = $_SESSION['filter_academic_year'] ?? '';
    $filter_college       = $_SESSION['filter_college'] ?? '';
    $filter_program       = $_SESSION['filter_program'] ?? '';
    $filter_semester      = $_SESSION['filter_semester'] ?? '';
    $filter_year_level    = $_SESSION['filter_year_level'] ?? '';
    $filter_section       = $_SESSION['filter_section'] ?? '';
    $filter_year_batch    = $_SESSION['filter_year_batch'] ?? '';
    $filter_board_batch   = $_SESSION['filter_board_batch'] ?? '';
    $filter_type          = $_SESSION['filter_type'] ?? '';

try {
if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK && isset($_POST['mode'])) {
    $csvFile = $_FILES['file']['tmp_name'];
    $mode = $_POST['mode']; // "student_info" or "student_section"

    // Start transaction before processing
    if (!isset($con) || !$con) {
        throw new Exception('Database connection not available');
    }
    $con->beginTransaction();

    if (($handle = fopen($csvFile, "r")) !== FALSE) {
        // Read header and map column names to indexes
        $headers = fgetcsv($handle);
        if (!$headers) {
            throw new Exception("CSV file is empty or header row is missing");
        }
        
        // Normalize headers (trim and lowercase for consistent matching)
        $headers = array_map(function($header) {
            return strtolower(trim($header));
        }, $headers);
        
        // Create column index mapping
        $columnMap = array_flip($headers);
        
        // Verify required columns exist
        $requiredColumns = [
            'student_number', 'student_fname', 'student_mname', 'student_lname', 
            'student_suffix', 'student_college', 'student_program', 'student_birthdate',
            'student_sex', 'student_socioeconomic', 'student_living', 
            'student_address_number', 'student_address_street', 'student_address_barangay',
            'student_address_city', 'student_address_province', 'student_address_postal',
            'student_work', 'student_scholarship', 'student_language', 'student_last_school'
        ];
        
        foreach ($requiredColumns as $column) {
            if (!isset($columnMap[$column])) {
                throw new Exception("Required column '$column' not found in CSV header");
            }
        }

        if ($mode === "student_info") {
    /**************************************
     * MODE 1: Insert/Update Student Info
     **************************************/

    // Re-defining the fields list here for clarity and use in the logic
    $update_fields = [
        'student_fname', 'student_mname', 'student_lname', 'student_suffix', 'student_college',
        'student_program', 'student_birthdate', 'student_sex', 'student_socioeconomic',
        'student_living', 'student_address_number', 'student_address_street', 'student_address_barangay',
        'student_address_city', 'student_address_province', 'student_address_postal',
        'student_work', 'student_scholarship', 'student_language', 'student_last_school',
    ];
    // Include is_active in the fields to select from the OLD data for comparison
    $fields_to_select = implode(', ', array_merge(['student_number', 'is_active'], $update_fields));

    // Prepare SQL statement to fetch OLD data for comparison (must be outside the loop)
    // *** MODIFICATION 1: Removed AND is_active = 1 to fetch even inactive records ***
    $get_old_data_stmt = $con->prepare("SELECT {$fields_to_select} FROM student_info WHERE student_number = ?");

    // Audit statement (Assuming $userId is available from session)
    $auditStmt = $con->prepare("INSERT INTO student_add_audit (student_number, added_by, added_at, remarks, location) VALUES (?, ?, NOW(), ?, ?)");

    // *** MODIFICATION 2: Removed AND is_active = 1 to count student regardless of status ***
    $checkStmt = $con->prepare("SELECT COUNT(*) FROM student_info WHERE student_number = :student_number");

    $insertStmt = $con->prepare("
        INSERT INTO student_info (
            student_number, student_fname, student_mname, student_lname, student_suffix, student_college, 
            student_program, student_birthdate, student_sex, student_socioeconomic, 
            student_living, student_address_number, student_address_street, student_address_barangay, student_address_city, 
            student_address_province, student_address_postal, student_work, student_scholarship, student_language, 
            student_last_school, date_created
        ) VALUES (
            :student_number, :student_fname, :student_mname, :student_lname, :student_suffix, :student_college, 
            :student_program, :student_birthdate, :student_sex, :student_socioeconomic, 
            :student_living, :student_address_number, :student_address_street, :student_address_barangay, :student_address_city, 
            :student_address_province, :student_address_postal, :student_work, :student_scholarship, :student_language, 
            :student_last_school, :date_created
        )
    ");

    $updateStmt = $con->prepare("
        UPDATE student_info SET 
            student_fname = :student_fname,
            student_mname = :student_mname,
            student_lname = :student_lname,
            student_suffix = :student_suffix,
            student_college = :student_college,
            student_program = :student_program,
            student_birthdate = :student_birthdate,
            student_sex = :student_sex,
            student_socioeconomic = :student_socioeconomic,
            student_living = :student_living,
            student_address_number = :student_address_number,
            student_address_street = :student_address_street,
            student_address_barangay = :student_address_barangay,
            student_address_city = :student_address_city,
            student_address_province = :student_address_province,
            student_address_postal = :student_address_postal,
            student_work = :student_work,
            student_scholarship = :student_scholarship,
            student_language = :student_language,
            student_last_school = :student_last_school,
            date_created = :date_created,
            is_active = 1
        WHERE student_number = :student_number 
    ");

    // --- Process CSV rows ---
    $inserted = 0;
    $updated = 0;
    $reactivated = 0; // New counter for reactivated records
    $skipped = 0;
    while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
        // Map all values using column mapping
        $collegeValue = strtoupper(trim($row[$columnMap['student_college']]));
        $programValue = strtoupper(trim($row[$columnMap['student_program']]));
        $livingValue = strtoupper(trim($row[$columnMap['student_living']]));
        $languageValue = strtoupper(trim($row[$columnMap['student_language']]));
        $birthdateValue = trim($row[$columnMap['student_birthdate']]);
        $student_number = strtoupper(trim($row[$columnMap['student_number']]));

        // --- Map College ---
        $college_id = 0;
        foreach ($decodedOptions['collegeOptions'] as $collegeOption) {
            if ($collegeOption['name'] == $collegeValue) {
                $college_id = $collegeOption['id'];
                break;
            }
        }
        if ($college_id === 0) {
            throw new Exception("Invalid college name: $collegeValue");
        }

        // Map program ID
        $program_id = 0;
        foreach ($decodedOptions['programOptions'] as $col_id => $programs) {
            foreach ($programs as $program) {
                if ($program['name'] == $programValue) {
                    $program_id = $program['id'];
                    break 2;
                }
            }
        }
        if ($program_id === 0) {
            throw new Exception("Invalid program name: $programValue");
        }

        // Map arrangement/living arrangement ID
        $arrangement_id = 0;
        foreach ($decodedOptions['arrangementOptions'] as $arrangementOption) {
            if ($arrangementOption['name'] == $livingValue) {
                $arrangement_id = $arrangementOption['id'];
                break;
            }
        }
        if ($arrangement_id === 0) {
            // Default to 1 if not found, as per original logic
            $arrangement_id = 1;
        }

        // Map language ID
        $language_id = 0;
        foreach ($decodedOptions['languageOptions'] as $languageOption) {
            if ($languageOption['name'] == $languageValue) {
                $language_id = $languageOption['id'];
                break;
            }
        }
        if ($language_id === 0) {
            // Default to 1 if not found, as per original logic
            $language_id = 1;
        }

        // Format birthdate with validation
        try {
            if (empty($birthdateValue)) {
                throw new Exception("Birthdate is required");
            }
            $birthdate = date("Y-m-d", strtotime($birthdateValue));
            if ($birthdate === false || $birthdate === "1970-01-01") {
                throw new Exception("Invalid birthdate format: $birthdateValue");
            }
        } catch (Exception $e) {
            throw new Exception("Invalid birthdate for student {$student_number}: " . $e->getMessage());
        }

        // --- ENFORCED PERMISSION CHECK (Consolidated) ---
        $userLevel = $_SESSION['level'] ?? null;
        $userProgram = $_SESSION['program'] ?? null;
        $userCollege = $_SESSION['college'] ?? null;
        
        $notAllowed = false;

        // If level 3, only allow rows that map to the user's program
        if ($userLevel == 3 && !empty($userProgram)) {
            if ($program_id != $userProgram) {
                $notAllowed = true;
            }
        }

        // If level 2 or 1 (College/Dean level), only allow rows that map to the user's college
        if (($userLevel == 2 || $userLevel == 1) && !empty($userCollege)) {
            if ($college_id != $userCollege) {
                $notAllowed = true;
            }
        }
        
        // Applying filter-based checks as secondary enforcement (moved from old final enforcement block)
        if ($userLevel == 3 && !empty($filter_program) && $program_id != $filter_program) {
            $notAllowed = true;
        }
        if (($userLevel == 2 || $userLevel == 1) && !empty($filter_college) && $college_id != $filter_college) {
            $notAllowed = true;
        }

        if ($notAllowed) {
            $skipped++;
            continue; // **Single, enforced skip**
        }

        // --- Removed redundant mapping and duplicate permission check blocks ---

        // --- Prepare New Data Parameters (CSV data) ---
        $params = [
            ':student_number'       => $student_number,
            ':student_fname'        => strtoupper(trim($row[$columnMap['student_fname']])),
            ':student_mname'        => strtoupper(trim($row[$columnMap['student_mname']])),
            ':student_lname'        => strtoupper(trim($row[$columnMap['student_lname']])),
            ':student_suffix'       => strtoupper(trim($row[$columnMap['student_suffix']])),
            ':student_college'      => $college_id,
            ':student_program'      => $program_id,
            ':student_birthdate'    => $birthdate,
            ':student_sex'          => strtoupper(trim($row[$columnMap['student_sex']])),
            ':student_socioeconomic'=> strtoupper(trim($row[$columnMap['student_socioeconomic']])),
            ':student_living'       => $arrangement_id,
            ':student_address_number'=> strtoupper(trim($row[$columnMap['student_address_number']])),
            ':student_address_street'=> strtoupper(trim($row[$columnMap['student_address_street']])),
            ':student_address_barangay'=> strtoupper(trim($row[$columnMap['student_address_barangay']])),
            ':student_address_city' => strtoupper(trim($row[$columnMap['student_address_city']])),
            ':student_address_province'=> strtoupper(trim($row[$columnMap['student_address_province']])),
            ':student_address_postal'=> strtoupper(trim($row[$columnMap['student_address_postal']])),
            ':student_work'         => strtoupper(trim($row[$columnMap['student_work']])),
            ':student_scholarship'  => strtoupper(trim($row[$columnMap['student_scholarship']])),
            ':student_language'     => $language_id,
            ':student_last_school'  => strtoupper(trim($row[$columnMap['student_last_school']])),
            ':date_created'         => date('Y-m-d H:i:s')
        ];

        // Check if student exists (regardless of is_active status)
        $checkStmt->execute([':student_number' => $params[':student_number']]);
        $exists = $checkStmt->fetchColumn();

        if ($exists) {
            // --- EXISTING: FETCH OLD DATA & COMPARE FOR AUDIT ---
            $get_old_data_stmt->execute([$student_number]);
            $old_data = $get_old_data_stmt->fetch(PDO::FETCH_ASSOC);

            $changes_log = [];
            $was_inactive = (isset($old_data['is_active']) && $old_data['is_active'] == 0);

            // Compare each field to log changes
            foreach ($update_fields as $field) {
                // New value is from the $params array (removing the colon)
                $new_value = $params[":{$field}"]; 
                // Old value is from the fetched $old_data array
                $old_value = $old_data[$field] ?? ''; 
                
                if ($new_value != $old_value) {
                    // Log the field, old value, and new value
                    $changes_log[] = "{$field}: '{$old_value}' -> '{$new_value}'";
                }
            }
            
            // Log reactivation change if it happened
            if ($was_inactive) {
                $changes_log[] = "is_active: '0' -> '1' (Reactivated)";
            }
            
            // Only update and log if actual changes were found (including is_active change)
            if (!empty($changes_log) || $was_inactive) {
                $updateStmt->execute($params);
                $updated++;
                
                // Track reactivation
                if ($was_inactive) {
                    $reactivated++;
                }

                // Audit Log for UPDATE/REACTIVATION
                $audit_remarks = "CSV Update: " . implode(" | ", $changes_log);
                $auditStmt->execute([$student_number, $userId, $audit_remarks, 'CSV_MASTERLIST']);

            } else {
                // No changes found, but student exists
                $updated++;
            }

        } else {
            // --- NEW STUDENT: INSERT ---
            $insertStmt->execute($params);
            $inserted++;
            
            // Audit Log for INSERT
            $audit_remarks = "CSV Insert: New student record.";
            $auditStmt->execute([$student_number, $userId, $audit_remarks, 'CSV_MASTERLIST']);
        }
    }
    // Updated output message
    echo "Student info imported. Inserted: $inserted; Updated: $updated (Reactivated: $reactivated); Skipped: $skipped;";
} else if ($mode === "student_section") {
    /**************************************
     * MODE 2: Insert into Student Section
     **************************************/
    // Reuse statements from student_info mode for masterlist operations
    $update_fields = [
        'student_fname', 'student_mname', 'student_lname', 'student_suffix', 'student_college',
        'student_program', 'student_birthdate', 'student_sex', 'student_socioeconomic',
        'student_living', 'student_address_number', 'student_address_street', 'student_address_barangay',
        'student_address_city', 'student_address_province', 'student_address_postal',
        'student_work', 'student_scholarship', 'student_language', 'student_last_school',
    ];
    
    $fields_to_select = implode(', ', array_merge(['student_number', 'is_active'], $update_fields));
    
    // Prepare all the needed statements
    $get_old_data_stmt = $con->prepare("SELECT {$fields_to_select} FROM student_info WHERE student_number = ?");
    $checkInfoStmt = $con->prepare("SELECT student_number, is_active FROM student_info WHERE student_number = :student_number");
    
    // Statements for student_info operations
    $insertInfoStmt = $con->prepare("
        INSERT INTO student_info (
            student_number, student_fname, student_mname, student_lname, student_suffix, student_college, 
            student_program, student_birthdate, student_sex, student_socioeconomic, 
            student_living, student_address_number, student_address_street, student_address_barangay, student_address_city, 
            student_address_province, student_address_postal, student_work, student_scholarship, student_language, 
            student_last_school, date_created
        ) VALUES (
            :student_number, :student_fname, :student_mname, :student_lname, :student_suffix, :student_college, 
            :student_program, :student_birthdate, :student_sex, :student_socioeconomic, 
            :student_living, :student_address_number, :student_address_street, :student_address_barangay, :student_address_city, 
            :student_address_province, :student_address_postal, :student_work, :student_scholarship, :student_language, 
            :student_last_school, :date_created
        )
    ");

    $updateInfoStmt = $con->prepare("
        UPDATE student_info SET 
            student_fname = :student_fname,
            student_mname = :student_mname,
            student_lname = :student_lname,
            student_suffix = :student_suffix,
            student_college = :student_college,
            student_program = :student_program,
            student_birthdate = :student_birthdate,
            student_sex = :student_sex,
            student_socioeconomic = :student_socioeconomic,
            student_living = :student_living,
            student_address_number = :student_address_number,
            student_address_street = :student_address_street,
            student_address_barangay = :student_address_barangay,
            student_address_city = :student_address_city,
            student_address_province = :student_address_province,
            student_address_postal = :student_address_postal,
            student_work = :student_work,
            student_scholarship = :student_scholarship,
            student_language = :student_language,
            student_last_school = :student_last_school,
            date_created = :date_created,
            is_active = 1
        WHERE student_number = :student_number 
    ");
            
    if ($_SESSION['filter_type'] == 'section') {
        $checkSectionStmt = $con->prepare("
            SELECT is_active 
            FROM student_section 
            WHERE student_number = :student_number
            AND section = :section
            AND program_id = :program_id
            AND year_level = :year_level
            AND semester = :semester
            AND academic_year = :academic_year
        ");

        $updateSectionStmt = $con->prepare("
            UPDATE student_section set is_active = 1
            WHERE student_number = :student_number AND is_active = 0 AND semester = :semester AND year_level = :year_level
            AND academic_year = :academic_year AND program_id = :program_id AND section = :section LIMIT 1
            ");

        $insertSectionStmt = $con->prepare("
            INSERT INTO student_section (
                student_number, section, program_id, year_level, semester, academic_year
            ) VALUES (
                :student_number, :section, :program_id, :year_level, :semester, :academic_year
            )
        ");

        // counters
        $inserted_info = 0;
        $updated_info = 0;
        $reactivated_info = 0;
        $inserted_section = 0;
        $updated_section = 0;
        $skipped = 0;

        // prepare audit statement for masterlist operations
        $auditMasterStmt = $con->prepare("INSERT INTO student_add_audit (student_number, added_by, added_at, remarks, location) VALUES (?, ?, NOW(), ?, ?)");

        // user context for permission checks
        $userLevel = $_SESSION['level'] ?? null;
        $userProgram = $_SESSION['program'] ?? null;
        $userCollege = $_SESSION['college'] ?? null;

        while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
            // Map all values using column mapping
            $collegeValue = strtoupper(trim($row[$columnMap['student_college']]));
            $programValue = strtoupper(trim($row[$columnMap['student_program']]));
            $livingValue = strtoupper(trim($row[$columnMap['student_living']]));
            $languageValue = strtoupper(trim($row[$columnMap['student_language']]));
            $birthdateValue = trim($row[$columnMap['student_birthdate']]);
            $studentNumber = strtoupper(trim($row[$columnMap['student_number']]));

            // --- Map College ---
            $college_id = 0;
            foreach ($decodedOptions['collegeOptions'] as $collegeOption) {
                if ($collegeOption['name'] == $collegeValue) {
                    $college_id = $collegeOption['id'];
                    break;
                }
            }
            if ($college_id === 0) {
                throw new Exception("Invalid college name: $collegeValue for student $studentNumber");
            }

            // Map program ID
            $program_id = 0;
            foreach ($decodedOptions['programOptions'] as $col_id => $programs) {
                foreach ($programs as $program) {
                    if ($program['name'] == $programValue) {
                        $program_id = $program['id'];
                        break 2;
                    }
                }
            }
            if ($program_id === 0) {
                throw new Exception("Invalid program name: $programValue for student $studentNumber");
            }

            // Map arrangement/living arrangement ID
            $arrangement_id = 0;
            foreach ($decodedOptions['arrangementOptions'] as $arrangementOption) {
                if ($arrangementOption['name'] == $livingValue) {
                    $arrangement_id = $arrangementOption['id'];
                    break;
                }
            }
            if ($arrangement_id === 0) {
                // Default to 1 if not found, as per original logic
                $arrangement_id = 1;
            }

            // Map language ID
            $language_id = 0;
            foreach ($decodedOptions['languageOptions'] as $languageOption) {
                if ($languageOption['name'] == $languageValue) {
                    $language_id = $languageOption['id'];
                    break;
                }
            }
            if ($language_id === 0) {
                // Default to 1 if not found, as per original logic
                $language_id = 1;
            }

            // Format birthdate with validation
            try {
                if (empty($birthdateValue)) {
                    throw new Exception("Birthdate is required");
                }
                $birthdate = date("Y-m-d", strtotime($birthdateValue));
                if ($birthdate === false || $birthdate === "1970-01-01") {
                    throw new Exception("Invalid birthdate format: $birthdateValue");
                }
            } catch (Exception $e) {
                throw new Exception("Invalid birthdate for student $studentNumber: " . $e->getMessage());
            }

            // Permission checks
            if ($userLevel === 3 && !empty($userProgram)) {
                if ($program_id == 0 || $program_id != $userProgram) {
                    $skipped++;
                    continue;
                }
            }
            if (($userLevel === 2 || $userLevel === 1) && !empty($userCollege)) {
                if ($college_id == 0 || $college_id != $userCollege) {
                    $skipped++;
                    continue;
                }
            }

            // Prepare student info parameters
            $params = [
                ':student_number'       => $studentNumber,
                ':student_fname'        => strtoupper(trim($row[$columnMap['student_fname']])),
                ':student_mname'        => strtoupper(trim($row[$columnMap['student_mname']])),
                ':student_lname'        => strtoupper(trim($row[$columnMap['student_lname']])),
                ':student_suffix'       => strtoupper(trim($row[$columnMap['student_suffix']])),
                ':student_college'      => $college_id,
                ':student_program'      => $program_id,
                ':student_birthdate'    => $birthdate,
                ':student_sex'          => strtoupper(trim($row[$columnMap['student_sex']])),
                ':student_socioeconomic'=> strtoupper(trim($row[$columnMap['student_socioeconomic']])),
                ':student_living'       => $arrangement_id,
                ':student_address_number'=> strtoupper(trim($row[$columnMap['student_address_number']])),
                ':student_address_street'=> strtoupper(trim($row[$columnMap['student_address_street']])),
                ':student_address_barangay'=> strtoupper(trim($row[$columnMap['student_address_barangay']])),
                ':student_address_city' => strtoupper(trim($row[$columnMap['student_address_city']])),
                ':student_address_province'=> strtoupper(trim($row[$columnMap['student_address_province']])),
                ':student_address_postal'=> strtoupper(trim($row[$columnMap['student_address_postal']])),
                ':student_work'         => strtoupper(trim($row[$columnMap['student_work']])),
                ':student_scholarship'  => strtoupper(trim($row[$columnMap['student_scholarship']])),
                ':student_language'     => $language_id,
                ':student_last_school'  => strtoupper(trim($row[$columnMap['student_last_school']])),
                ':date_created'         => date('Y-m-d H:i:s')
            ];

            // Masterlist check — only by student_number
            $checkInfoStmt->execute([':student_number' => $studentNumber]);
            $studentInfo = $checkInfoStmt->fetch(PDO::FETCH_ASSOC);

            if ($studentInfo) {
                // update if differences or if inactive
                $get_old_data_stmt->execute([$studentNumber]);
                $old_data = $get_old_data_stmt->fetch(PDO::FETCH_ASSOC);
                $was_inactive = (isset($old_data['is_active']) && $old_data['is_active'] == 0);

                $changes_log = [];
                foreach ($update_fields as $field) {
                    $new_value = $params[":{$field}"];
                    $old_value = $old_data[$field] ?? '';
                    if ($new_value != $old_value) {
                        $changes_log[] = "{$field}: '{$old_value}' -> '{$new_value}'";
                    }
                }
                if ($was_inactive) {
                    $changes_log[] = "is_active: '0' -> '1' (Reactivated)";
                }

                if (!empty($changes_log) || $was_inactive) {
                    $updateInfoStmt->execute($params);
                    $updated_info++;
                    if ($was_inactive) $reactivated_info++;
                    $auditMasterStmt->execute([$studentNumber, $userId, "CSV Update in Section Import: " . implode(" | ", $changes_log), 'CSV_MASTERLIST']);
                }
            } else {
                // insert into masterlist
                $insertInfoStmt->execute($params);
                $inserted_info++;
                $auditMasterStmt->execute([$studentNumber, $userId, 'CSV Insert in Section Import: New student record.', 'CSV_MASTERLIST']);
            }

            // Now proceed with section assignment
            // Ensure the student belongs to the target program before assigning to the section
            // This is a check against the *filter*, which is separate from the user's scope check above.
            if (!empty($filter_program) && isset($program_id) && $program_id != $filter_program) {
                // Student not in the section's program — skip section assignment for this row
                $skipped++;
                continue;
            }

            $checkSectionStmt->execute([
                ':student_number' => $studentNumber,
                ':section'        => $filter_section,
                ':year_level'     => $filter_year_level,
                ':program_id'     => $filter_program,
                ':semester'       => $filter_semester,
                ':academic_year'  => $filter_academic_year
            ]);

            $existsInSection = $checkSectionStmt->fetchColumn();
            if ($existsInSection === false) {
                // no row -> insert
                $insertSectionStmt->execute([
                    ':student_number' => $studentNumber,
                    ':section'        => $filter_section,
                    ':year_level'     => $filter_year_level,
                    ':program_id'     => $filter_program,
                    ':semester'       => $filter_semester,
                    ':academic_year'  => $filter_academic_year
                ]);
                $inserted_section++;
                $auditMasterStmt->execute([$studentNumber, $userId, "$filter_academic_year - $filter_semester Semester - Year $filter_year_level", 'SECTION_IMPORT']);
            } elseif ($existsInSection == 0) {
                // row exists but inactive -> reactivate
                $updateSectionStmt->execute([
                    ':student_number' => $studentNumber,
                    ':section'        => $filter_section,
                    ':year_level'     => $filter_year_level,
                    ':program_id'     => $filter_program,
                    ':semester'       => $filter_semester,
                    ':academic_year'  => $filter_academic_year
                ]);
                $updated_section++;
                $auditMasterStmt->execute([$studentNumber, $userId, "$filter_academic_year - $filter_semester Semester - Year $filter_year_level (Reactivated)", 'SECTION_IMPORT']);
            } else {
                // already active - nothing to do
            }
        }

        echo "Import complete. Masterlist: {$inserted_info} inserted, {$updated_info} updated (Reactivated: {$reactivated_info}). Sections: {$inserted_section} inserted, {$updated_section} updated. Skipped: {$skipped}";
    } else if ($_SESSION['filter_type'] == 'batch') {
        $checkBatchStmt = $con->prepare("
            SELECT is_active 
            FROM board_batch 
            WHERE student_number = :student_number
            AND program_id = :program_id
            AND year = :year
            AND batch_number = :batch_number
        ");

        $students = [];

        $updateBatchStmt = $con->prepare("
            UPDATE board_batch set is_active = 1 WHERE student_number = :student_number AND is_active = 0
            AND year = :year AND program_id = :program_id AND batch_number = :batch_number LIMIT 1
        ");

        $insertBatchStmt = $con->prepare("
            INSERT INTO board_batch (
                student_number, year, program_id, batch_number
            ) VALUES (
                :student_number, :year, :program_id, :batch_number
            )
        ");

        // counters for batch-mode
        $inserted_info_batch = 0;
        $updated_info_batch = 0;
        $reactivated_info_batch = 0;
        $inserted_batch = 0;
        $updated_batch = 0;
        $skipped_batch = 0;

        // prepare audit statement for masterlist operations (batch)
        $auditMasterStmt = $con->prepare("INSERT INTO student_add_audit (student_number, added_by, added_at, remarks, location) VALUES (?, ?, NOW(), ?, ?)");

        while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
            // Map all values using column mapping
            $collegeValue = strtoupper(trim($row[$columnMap['student_college']]));
            $programValue = strtoupper(trim($row[$columnMap['student_program']]));
            $birthdateValue = trim($row[$columnMap['student_birthdate']]);
            $studentNumber = strtoupper(trim($row[$columnMap['student_number']]));

            // --- Map College ---
            $college_id = 0;
            foreach ($decodedOptions['collegeOptions'] as $collegeOption) {
                if ($collegeOption['name'] == $collegeValue) {
                    $college_id = $collegeOption['id'];
                    break;
                }
            }
            if ($college_id === 0) {
                throw new Exception("Invalid college name: $collegeValue for student $studentNumber");
            }

            // Map program ID
            $program_id = 0;
            foreach ($decodedOptions['programOptions'] as $col_id => $programs) {
                foreach ($programs as $program) {
                    if ($program['name'] == $programValue) {
                        $program_id = $program['id'];
                        break 2;
                    }
                }
            }
            if ($program_id === 0) {
                throw new Exception("Invalid program name: $programValue for student $studentNumber");
            }

            // Format birthdate with validation
            try {
                if (empty($birthdateValue)) {
                    throw new Exception("Birthdate is required");
                }
                $birthdate = date("Y-m-d", strtotime($birthdateValue));
                if ($birthdate === false || $birthdate === "1970-01-01") {
                    throw new Exception("Invalid birthdate format: $birthdateValue");
                }
            } catch (Exception $e) {
                throw new Exception("Invalid birthdate for student $studentNumber: " . $e->getMessage());
            }

            // Permission checks
            $userLevel = $_SESSION['level'] ?? null;
            $userProgram = $_SESSION['program'] ?? null;
            $userCollege = $_SESSION['college'] ?? null;
            if ($userLevel === 3 && !empty($userProgram)) {
                if ($program_id == 0 || $program_id != $userProgram) {
                    $skipped_batch++;
                    continue;
                }
            }
            if (($userLevel === 2 || $userLevel === 1) && !empty($userCollege)) {
                if ($college_id == 0 || $college_id != $userCollege) {
                    $skipped_batch++;
                    continue;
                }
            }

            // prepare masterlist params
            $params = [
                ':student_number'       => $studentNumber,
                ':student_fname'        => strtoupper(trim($row[$columnMap['student_fname']])),
                ':student_mname'        => strtoupper(trim($row[$columnMap['student_mname']])),
                ':student_lname'        => strtoupper(trim($row[$columnMap['student_lname']])),
                ':student_suffix'       => strtoupper(trim($row[$columnMap['student_suffix']])),
                ':student_college'      => $college_id,
                ':student_program'      => $program_id,
                ':student_birthdate'    => $birthdate,
                ':student_sex'          => strtoupper(trim($row[$columnMap['student_sex']])),
                ':student_socioeconomic'=> strtoupper(trim($row[$columnMap['student_socioeconomic']])),
                ':student_living'       => 1,  // Default for batch mode
                ':student_address_number'=> strtoupper(trim($row[$columnMap['student_address_number']])),
                ':student_address_street'=> strtoupper(trim($row[$columnMap['student_address_street']])),
                ':student_address_barangay'=> strtoupper(trim($row[$columnMap['student_address_barangay']])),
                ':student_address_city' => strtoupper(trim($row[$columnMap['student_address_city']])),
                ':student_address_province'=> strtoupper(trim($row[$columnMap['student_address_province']])),
                ':student_address_postal'=> strtoupper(trim($row[$columnMap['student_address_postal']])),
                ':student_work'         => strtoupper(trim($row[$columnMap['student_work']])),
                ':student_scholarship'  => strtoupper(trim($row[$columnMap['student_scholarship']])),
                ':student_language'     => 1,  // Default for batch mode
                ':student_last_school'  => strtoupper(trim($row[$columnMap['student_last_school']])),
                ':date_created'         => date('Y-m-d H:i:s')
            ];

            // Masterlist check by student_number
            $checkInfoStmt->execute([':student_number' => $studentNumber]);
            $studentInfo = $checkInfoStmt->fetch(PDO::FETCH_ASSOC);
            if ($studentInfo) {
                $get_old_data_stmt->execute([$studentNumber]);
                $old_data = $get_old_data_stmt->fetch(PDO::FETCH_ASSOC);
                $was_inactive = (isset($old_data['is_active']) && $old_data['is_active'] == 0);
                $changes_log = [];
                foreach ($update_fields as $field) {
                    $new_value = $params[":{$field}"];
                    $old_value = $old_data[$field] ?? '';
                    if ($new_value != $old_value) {
                        $changes_log[] = "{$field}: '{$old_value}' -> '{$new_value}'";
                    }
                }
                if ($was_inactive) $changes_log[] = "is_active: '0' -> '1' (Reactivated)";
                if (!empty($changes_log) || $was_inactive) {
                    $updateInfoStmt->execute($params);
                    $updated_info_batch++;
                    if ($was_inactive) $reactivated_info_batch++;
                    $auditMasterStmt->execute([$studentNumber, $userId, "CSV Update in Batch Import: " . implode(" | ", $changes_log), 'CSV_MASTERLIST']);
                }
            } else {
                $insertInfoStmt->execute($params);
                $inserted_info_batch++;
                $auditMasterStmt->execute([$studentNumber, $userId, 'CSV Insert in Batch Import: New student record.', 'CSV_MASTERLIST']);
            }

            // collect and then process batch row
            $students[] = $studentNumber;

            // Ensure the student belongs to the target program before assigning to the batch
            if (!empty($filter_program) && isset($program_id) && $program_id != $filter_program) {
                // Student not in the batch's program — skip batch assignment for this row
                $skipped_batch++;
                continue;
            }

            // check existing batch assignment
            $checkBatchStmt->execute([
                ':student_number' => $studentNumber,
                ':year'           => $filter_year_batch,
                ':program_id'     => $filter_program,
                ':batch_number'   => $filter_board_batch
            ]);
            $existsInBatch = $checkBatchStmt->fetchColumn();
            if ($existsInBatch === false) {
                $insertBatchStmt->execute([
                    ':student_number' => $studentNumber,
                    ':year'           => $filter_year_batch,
                    ':program_id'     => $filter_program,
                    ':batch_number'   => $filter_board_batch
                ]);
                $inserted_batch++;
                $auditMasterStmt->execute([$studentNumber, $userId, "$filter_year_batch - $filter_board_batch", 'BATCH_IMPORT']);
            } elseif ($existsInBatch == 0) {
                $updateBatchStmt->execute([
                    ':student_number' => $studentNumber,
                    ':year'           => $filter_year_batch,
                    ':program_id'     => $filter_program,
                    ':batch_number'   => $filter_board_batch
                ]);
                $updated_batch++;
                $auditMasterStmt->execute([$studentNumber, $userId, "$filter_year_batch - $filter_board_batch (Reactivated)", 'BATCH_IMPORT']);
            }
        }

        echo "Import complete. Masterlist: {$inserted_info_batch} inserted, {$updated_info_batch} updated (Reactivated: {$reactivated_info_batch}). Batches: {$inserted_batch} inserted, {$updated_batch} updated. Skipped: {$skipped_batch}";
}



        fclose($handle);

        } else {
            throw new Exception("Unable to open uploaded CSV file.");
        }
    } else {
        throw new Exception("Missing file upload or mode parameter.");
    }
}

        // If we made it here, commit the transaction
        $con->commit();
    } catch (PDOException $e) {
        // Handle database-specific errors
        if (isset($con) && $con && $con->inTransaction()) {
            $con->rollBack();
        }
        error_log("Database error during CSV import: " . $e->getMessage() . "\nTrace: " . $e->getTraceAsString());
        // *** TEMPORARY CHANGE FOR DEBUGGING ***
        echo "Database Error: " . $e->getMessage();
        // *** END TEMPORARY CHANGE ***
    } catch (Exception $e) {
        // Handle general errors
        if (isset($con) && $con && $con->inTransaction()) {
            $con->rollBack();
        }
        error_log("General error during CSV import: " . $e->getMessage() . "\nTrace: " . $e->getTraceAsString());
        echo "Error: " . $e->getMessage();
    }
    
    // Close the file handle if it's open
    if (isset($handle) && is_resource($handle)) {
        fclose($handle);
    }
?>