<?php
require_once __DIR__ . "/../../../core/config.php";
require_once PROJECT_PATH . "/j_conn.php";
require_once PROJECT_PATH . "/auth.php";
require_once __DIR__ . "/functions.php";
require_once PROJECT_PATH . "/functions.php";

// Set up filter variables from POST data
$college            = $_POST['college'] ?? '';
$program            = $_POST['program'] ?? '';
$filter_year_start  = $_POST['yearBatchStart'] ?? '';
$filter_year_end    = $_POST['yearBatchEnd'] ?? '';
$filter_board_batch = $_POST['boardBatch'] ?? '';
$metric1            = $_POST['field1'] ?? '';
$metric2            = $_POST['field2'] ?? '';
$sub_metric_1             = $_POST['subMetricSelect1'] ?? '';
$sub_metric_2             = $_POST['subMetricSelect2'] ?? '';

// Store filter values in session
$_SESSION['filter_college'] = $college;
$_SESSION['filter_program'] = $program;
$_SESSION['filter_year_start'] = $filter_year_start;
$_SESSION['filter_year_end'] = $filter_year_end;
$_SESSION['filter_board_batch'] = $filter_board_batch;

// Retrieve students for the selected range
$students = getBatchRange($con, $college, $program, $filter_year_start, $filter_year_end, $filter_board_batch);

// If nothing returned
if (empty($students)) {
    echo json_encode([
        'success' => false,
        'error' => 'Insufficient data to compute Chi Square.']);
    exit;
}

// Extract arrays for later use
// $studentNumbersAcad is fine as it just needs unique student numbers
$studentNumbersAcad = array_values(array_unique(array_column($students, 'student_number'))); 
// $studentNumbers is fine as it just needs all batch_id values
$studentNumbers = array_values(array_unique(array_column($students, 'batch_id')));

// Map student_number → batch_id(s) (UPDATED)
$studentMap = [];
$studentYearMap = []; // for grouping later

foreach ($students as $st) {
    $studentNumber = $st['student_number'];
    $batchId = $st['batch_id'];

    // 1. Update $studentMap to handle multiple batch IDs per student number
    if (!isset($studentMap[$studentNumber])) {
        // Initialize the student number's value as an array
        $studentMap[$studentNumber] = [];
    }
    // Add the current batch ID to the array for this student number
    // Use an array check to prevent duplicates if $students array already contains duplicates
    if (!in_array($batchId, $studentMap[$studentNumber])) {
        $studentMap[$studentNumber][] = $batchId;
    }
    
    // 2. $studentYearMap remains the same (Batch ID is the unique key)
    // Map batch_id → year. Since batch_id is generally unique, this map is safe.
    $studentYearMap[$batchId] = $st['year']; // from getBatchRange SELECT
}

$context = "";

switch ($metric1) {
    case 'gender':
        $dataset1 = getBatchGender($con, $studentNumbers, $studentNumbersAcad, $studentMap);
        $context .= "1st Category is composed of Students' Gender";
    break;

    case 'socioeconomicStatus':
        $statusStmt = $con->query('SELECT status, minimum, maximum FROM socioeconomic_status');
        $incomeBrackets = $statusStmt->fetchAll(PDO::FETCH_ASSOC);
        $statusByBatch = getBatchSocioeconomicStatus($con, $studentNumbers, $studentNumbersAcad, $studentMap);

        $dataset1 = [];
        foreach ($statusByBatch as $pesoValue) {
            $matched = "UNCLASSIFIED"; // default if no bracket matches
            foreach ($incomeBrackets as $bracket) {
                
                $minimum = $bracket['minimum'];
                $maximum = $bracket['maximum'];
                
                // 1. Check if pesoValue meets the MINIMUM requirement:
                //    - If minimum is NULL (e.g., 'Poor'), the check is always TRUE.
                //    - Otherwise, check if pesoValue is greater than or equal to the minimum.
                $min_check = is_null($minimum) || $pesoValue >= $minimum;

                // 2. Check if pesoValue meets the MAXIMUM requirement:
                //    - If maximum is NULL (e.g., 'Rich'), the check is always TRUE.
                //    - Otherwise, check if pesoValue is less than or equal to the maximum.
                $max_check = is_null($maximum) || $pesoValue <= $maximum;

                // 3. If both checks pass, we found the right bracket.
                if ($min_check && $max_check) {
                    $matched = $bracket['status'];
                    break; // stop once we found the right bracket
                }
            }
            $dataset1[] = $matched;
        }

        $context .= "1st Category is composed of Students' Socioeconomic Status";
    break;
    
    case 'livingArrangement':
        $statusStmt = $con->query('SELECT arrangement_id, arrangement_name FROM living_arrangement');
        $arrangementBrackets = $statusStmt->fetchAll(PDO::FETCH_ASSOC);
        $statusByBatch = getBatchArrangement($con, $studentNumbers, $studentNumbersAcad, $studentMap);

        $dataset1 = [];
        foreach ($statusByBatch as $id) {
            $matched = "UNCLASSIFIED"; // default if no bracket matches
            foreach ($arrangementBrackets as $arrangement) {
                if ($id == $arrangement['arrangement_id']) {
                    $matched = $arrangement['arrangement_name'];
                    break; // stop once we found the right bracket
                }
            }
            $dataset1[] = $matched;
        }

        $context .= "1st Category is composed of Students' Living Arrangement";
    break;

    case 'workStatus':
        $dataset1 = getBatchWork($con, $studentNumbers, $studentNumbersAcad, $studentMap);
        $context .= "1st Category is composed of Students' Work Status";
    break;
    
    case 'scholarship':
        $dataset1 = getBatchScholarship($con, $studentNumbers, $studentNumbersAcad, $studentMap);
        $context .= "1st Category is composed of Students' Scholarship Status";
    break;
    
    case 'language':
        $languageStmt = $con->query('SELECT language_id, language_name FROM language_spoken');
        $languageBrackets = $languageStmt->fetchAll(PDO::FETCH_ASSOC);
        $languageByBatch = getBatchLanguage($con, $studentNumbers, $studentNumbersAcad, $studentMap);

        $dataset1 = [];
        foreach ($languageByBatch as $id) {
            $matched = "UNCLASSIFIED"; // default if no bracket matches
            foreach ($languageBrackets as $language) {
                if ($id == $language['language_id']) {
                    $matched = $language['language_name'];
                    break; // stop once we found the right bracket
                }
            }
            $dataset1[] = $matched;
        }

        $context .= "1st Category is composed of Students' Language Spoken at Home";
    break;

    case 'lastSchool':
        $dataset1 = getBatchSchool($con, $studentNumbers, $studentNumbersAcad, $studentMap);
        $context .= "1st Category is composed of Students' Last School Attended";
    break;
    
    case 'BoardGrades':
        $gradeBrackets = ["<50%", "50%-70%", "70%-80%", "80%-90%", ">90%"];
        $scoresByBatch = getBatchBoardGrades($con, $studentNumbers, $studentNumbersAcad, $studentMap, $sub_metric_1);
        
        $gradeBracketsByStudent = [];
        // Loop through each grade and apply the categorization function
        foreach ($scoresByBatch as $grade) {
            // Call the new function to get the bracket for the current grade
            $bracket = getGradeBracket($grade);
            
            // Store the result
            $gradeBracketsByStudent[] = $bracket;
        }

        $dataset1 = array_values($gradeBracketsByStudent);
        $context .= "1st Data Set is composed of Student's Grades in a Board Subject";
    break;
    
    case 'PerformanceRating':
        $scoresByBatch = getBatchRating($con, $studentNumbers, $studentNumbersAcad, $studentMap, $sub_metric_1);
        
        $gradeBracketsByStudent = [];
        // Loop through each grade and apply the categorization function
        foreach ($scoresByBatch as $grade) {
            // Call the new function to get the bracket for the current grade
            $bracket = getGradeBracket($grade);
            
            // Store the result
            $gradeBracketsByStudent[] = $bracket;
        }

        $dataset1 = array_values($gradeBracketsByStudent);
        $context .= "1st Data Set is composed of Student's Performance Rating";
    break;
    
    case 'SimExam':
        $scoresByBatch = getBatchSimulation($con, $studentNumbers, $studentNumbersAcad, $studentMap, $sub_metric_1);
        
        $gradeBracketsByStudent = [];
        // Loop through each grade and apply the categorization function
        foreach ($scoresByBatch as $grade) {
            // Call the new function to get the bracket for the current grade
            $bracket = getGradeBracket($grade);
            
            // Store the result
            $gradeBracketsByStudent[] = $bracket;
        }

        $dataset1 = array_values($gradeBracketsByStudent);
        $context .= "1st Data Set is composed of Student's Scores in Percentage in a Simulation Exam";
    break;
    
    case 'Attendance':
        $scoresByBatch = getBatchAttendance($con, $studentNumbers, $studentNumbersAcad, $studentMap);
        
        $gradeBracketsByStudent = [];
        // Loop through each grade and apply the categorization function
        foreach ($scoresByBatch as $grade) {
            // Call the new function to get the bracket for the current grade
            $bracket = getGradeBracket($grade);
            
            // Store the result
            $gradeBracketsByStudent[] = $bracket;
        }

        $dataset1 = array_values($gradeBracketsByStudent);
        $context .= "1st Data Set is composed of Student's Review Classes Attendance in Percentage";
    break;
        
    case 'ReviewCenter':
        $dataset1 = getBatchCenter($con, $studentNumbers, $studentNumbersAcad, $studentMap);
        $context .= "1st Data Set is composed of Student's Attended Review Center";
    break;
        
    case 'MockScores':
        $scoresByBatch = getBatchMockScores($con, $studentNumbers, $studentNumbersAcad, $studentMap, $sub_metric_1);
        
        $gradeBracketsByStudent = [];
        // Loop through each grade and apply the categorization function
        foreach ($scoresByBatch as $grade) {
            // Call the new function to get the bracket for the current grade
            $bracket = getGradeBracket($grade);
            
            // Store the result
            $gradeBracketsByStudent[] = $bracket;
        }

        $dataset1 = array_values($gradeBracketsByStudent);
        $context .= "1st Data Set is composed of Student's Scores in Percentage in a Mock Board Exam's Subject";
    break;
    
    case 'LicensureResult':
        $dataset1 = getBatchResult($con, $studentNumbers, $studentNumbersAcad, $studentMap);
        $context .= "1st Data Set is composed of Student's Licensure Exam Results";
    break;
}

switch ($metric2) {
    case 'gender':
        $dataset2 = getBatchGender($con, $studentNumbers, $studentNumbersAcad, $studentMap);
        $context .= " and the 2nd Category is composed of Students' Gender";
    break;

    case 'socioeconomicStatus':
        $statusStmt = $con->query('SELECT status, minimum, maximum FROM socioeconomic_status');
        $incomeBrackets = $statusStmt->fetchAll(PDO::FETCH_ASSOC);
        $statusByBatch = array_values(getBatchSocioeconomicStatus($con, $studentNumbers, $studentNumbersAcad, $studentMap));

        $dataset2 = [];
        foreach ($statusByBatch as $pesoValue) {
            $matched = "UNCLASSIFIED"; // default if no bracket matches
            foreach ($incomeBrackets as $bracket) {
                
                $minimum = $bracket['minimum'];
                $maximum = $bracket['maximum'];
                
                // 1. Check if pesoValue meets the MINIMUM requirement:
                //    - If minimum is NULL (e.g., 'Poor'), the check is always TRUE.
                //    - Otherwise, check if pesoValue is greater than or equal to the minimum.
                $min_check = is_null($minimum) || $pesoValue >= $minimum;

                // 2. Check if pesoValue meets the MAXIMUM requirement:
                //    - If maximum is NULL (e.g., 'Rich'), the check is always TRUE.
                //    - Otherwise, check if pesoValue is less than or equal to the maximum.
                $max_check = is_null($maximum) || $pesoValue <= $maximum;

                // 3. If both checks pass, we found the right bracket.
                if ($min_check && $max_check) {
                    $matched = $bracket['status'];
                    break; // stop once we found the right bracket
                }
            }
            $dataset2[] = $matched;
        }

        $context .= "1st Category is composed of Students' Socioeconomic Status";
    break;
    
    case 'livingArrangement':
        $statusStmt = $con->query('SELECT arrangement_id, arrangement_name FROM living_arrangement');
        $arrangementBrackets = $statusStmt->fetchAll(PDO::FETCH_ASSOC);
        $statusByBatch = getBatchArrangement($con, $studentNumbers, $studentNumbersAcad, $studentMap);

        $dataset2 = [];
        foreach ($statusByBatch as $id) {
            $matched = "UNCLASSIFIED"; // default if no bracket matches
            foreach ($arrangementBrackets as $arrangement) {
                if ($id == $arrangement['arrangement_id']) {
                    $matched = $arrangement['arrangement_name'];
                    break; // stop once we found the right bracket
                }
            }
            $dataset2[] = $matched;
        }

        $context .= "and the 2nd Category is composed of Students' Living Arrangement";
    break;
    
    case 'workStatus':
        $dataset2 = getBatchWork($con, $studentNumbers, $studentNumbersAcad, $studentMap);
        $context .= " and the 2nd Category is composed of Students' Work Status";
    break;
    
    case 'scholarship':
        $dataset2 = getBatchScholarship($con, $studentNumbers, $studentNumbersAcad, $studentMap);
        $context .= " and the 2nd Category is composed of Students' Scholarship Status";
    break;
    
    case 'language':
        $languageStmt = $con->query('SELECT language_id, language_name FROM language_spoken');
        $languageBrackets = $languageStmt->fetchAll(PDO::FETCH_ASSOC);
        $languageByBatch = getBatchLanguage($con, $studentNumbers, $studentNumbersAcad, $studentMap);

        $dataset2 = [];
        foreach ($languageByBatch as $id) {
            $matched = "UNCLASSIFIED"; // default if no bracket matches
            foreach ($languageBrackets as $language) {
                if ($id == $language['language_id']) {
                    $matched = $language['language_name'];
                    break; // stop once we found the right bracket
                }
            }
            $dataset2[] = $matched;
        }

        $context .= " and the 2nd Category is composed of Students' Language Spoken at Home";
    break;

    case 'lastSchool':
        $dataset2 = getBatchSchool($con, $studentNumbers, $studentNumbersAcad, $studentMap);
        $context .= " and the 2nd Category is composed of Students' Last School Attended";
    break;
    
    case 'BoardGrades':
        $scoresByBatch = getBatchBoardGrades($con, $studentNumbers, $studentNumbersAcad, $studentMap, $sub_metric_2);
        
        $gradeBracketsByStudent = [];
        // Loop through each grade and apply the categorization function
        foreach ($scoresByBatch as $grade) {
            // Call the new function to get the bracket for the current grade
            $bracket = getGradeBracket($grade);
            
            // Store the result
            $gradeBracketsByStudent[] = $bracket;
        }

        $dataset2 = array_values($gradeBracketsByStudent);
        $context .= " and the 2nd Data Set is composed of Student's Grades in a Board Subject";
    break;
    
    case 'PerformanceRating':
        $scoresByBatch = getBatchRating($con, $studentNumbers, $studentNumbersAcad, $studentMap, $sub_metric_2);
        
        $gradeBracketsByStudent = [];
        // Loop through each grade and apply the categorization function
        foreach ($scoresByBatch as $grade) {
            // Call the new function to get the bracket for the current grade
            $bracket = getGradeBracket($grade);
            
            // Store the result
            $gradeBracketsByStudent[] = $bracket;
        }

        $dataset2 = array_values($gradeBracketsByStudent);
        $context .= " and the 2nd Data Set is composed of Student's Performance Rating";
    break;
    
    case 'SimExam':
        $scoresByBatch = getBatchSimulation($con, $studentNumbers, $studentNumbersAcad, $studentMap, $sub_metric_2);
        
        $gradeBracketsByStudent = [];
        // Loop through each grade and apply the categorization function
        foreach ($scoresByBatch as $grade) {
            // Call the new function to get the bracket for the current grade
            $bracket = getGradeBracket($grade);
            
            // Store the result
            $gradeBracketsByStudent[] = $bracket;
        }

        $dataset2 = array_values($gradeBracketsByStudent);
        $context .= " and the 2nd Data Set is composed of Student's Scores in Percentage in a Simulation Exam";
    break;
    
    case 'Attendance':
        $scoresByBatch = getBatchAttendance($con, $studentNumbers, $studentNumbersAcad, $studentMap);
        
        $gradeBracketsByStudent = [];
        // Loop through each grade and apply the categorization function
        foreach ($scoresByBatch as $grade) {
            // Call the new function to get the bracket for the current grade
            $bracket = getGradeBracket($grade);
            
            // Store the result
            $gradeBracketsByStudent[] = $bracket;
        }

        $dataset2 = array_values($gradeBracketsByStudent);
        $context .= " and the 2nd Data Set is composed of Student's Review Classes Attendance in Percentage";
    break;
        
    case 'ReviewCenter':
        $dataset2 = getBatchCenter($con, $studentNumbers, $studentNumbersAcad, $studentMap);
        $context .= "1st Data Set is composed of Student's Attended Review Center";
    break;
        
    case 'MockScores':
        $scoresByBatch = getBatchMockScores($con, $studentNumbers, $studentNumbersAcad, $studentMap, $sub_metric_2);
        
        $gradeBracketsByStudent = [];
        // Loop through each grade and apply the categorization function
        foreach ($scoresByBatch as $grade) {
            // Call the new function to get the bracket for the current grade
            $bracket = getGradeBracket($grade);
            
            // Store the result
            $gradeBracketsByStudent[] = $bracket;
        }

        $dataset2 = array_values($gradeBracketsByStudent);
        $context .= " and the 2nd Data Set is composed of Student's Scores in Percentage in a Mock Board Exam's Subject";
    break;
    
    case 'LicensureResult':
        $dataset2 = getBatchResult($con, $studentNumbers, $studentNumbersAcad, $studentMap);
        $context .= "1st Data Set is composed of Student's Licensure Exam Results";
    break;
}

        $tool = "Chi-Square Test of Independence";
        $result = chiSquareTOI(array_values($dataset1), array_values($dataset2));

        if ($result['success'] == false) {
            echo json_encode([
                'success' => $result['success'] ?? true,
                'error' => $result['error'] ?? '',
            ], JSON_NUMERIC_CHECK);
            return;
        }

$rowKeys = array_keys($result['rowTotals']);
    $colKeys = array_keys($result['colTotals']);
    $data_series = [];

    // --- Define Ordinal Orders ---
    // 1. Grade Order (Ordinal - Low to High)
    $gradeOrder = [
        "INVALID_GRADE",
        "<75%",
        "75%-80%",
        "80%-85%",
        "85%-90%",
        "90%-95%",
        ">95%",
    ];
    
    // 2. Socioeconomic Status Order (Ordinal - Assuming DB is ordered by minimum ASC)
    $statusStmt = $con->query('SELECT status FROM socioeconomic_status ORDER BY minimum DESC');
    $socioeconomicOrder = array_column($statusStmt->fetchAll(PDO::FETCH_ASSOC), 'status');
    // Prepend 'UNCLASSIFIED' as the lowest or default status
    array_unshift($socioeconomicOrder, "UNCLASSIFIED"); 


    // --- FUNCTION TO APPLY SORTING ---
    function applyOrdinalSort(array $currentKeys, array $desiredOrder) {
        $orderedKeys = [];
        $isOrdinalMetric = false;
        
        foreach ($desiredOrder as $key) {
            if (in_array($key, $currentKeys)) {
                $orderedKeys[] = $key;
                $isOrdinalMetric = true;
            }
        }
        return $isOrdinalMetric ? $orderedKeys : $currentKeys;
    }
    // --- END FUNCTION ---
    
    
    // --- START: APPLY SORTING LOGIC FOR ROWS ($rowKeys / Variable 1) ---
    // Check if Variable 1 is a Grade or Socioeconomic Status
    if (in_array($metric1, ['BoardGrades', 'PerformanceRating', 'SimExam', 'Attendance', 'MockScores'])) {
        $rowKeys = applyOrdinalSort($rowKeys, $gradeOrder);
    } elseif ($metric1 == 'socioeconomicStatus') {
        $rowKeys = applyOrdinalSort($rowKeys, $socioeconomicOrder);
    }
    // --- END: APPLY SORTING LOGIC FOR ROWS ---


    // --- START: APPLY SORTING LOGIC FOR COLUMNS ($colKeys / Variable 2) ---
    // Check if Variable 2 is a Grade or Socioeconomic Status
    if (in_array($metric2, ['BoardGrades', 'PerformanceRating', 'SimExam', 'Attendance', 'MockScores'])) {
        $colKeys = applyOrdinalSort($colKeys, $gradeOrder);
    } elseif ($metric2 == 'socioeconomicStatus') {
        $colKeys = applyOrdinalSort($colKeys, $socioeconomicOrder);
    }
    // --- END: APPLY SORTING LOGIC FOR COLUMNS ---


    // Build data series using the new, ordered $colKeys and $rowKeys
    foreach ($colKeys as $colKey) {
        $series = [
            'name' => $colKey, // e.g., '90%-95%'
            'dataPoints' => []
        ];
        
        foreach ($rowKeys as $rowKey) {
            $observedCount = $result['observed'][$rowKey][$colKey] ?? 0;
            $series['dataPoints'][] = [
                'label' => $rowKey, 
                'y' => $observedCount
            ];
        }
        $data_series[] = $series;
    }

    $chart_data_toi = [
        'type' => 'TOI',
        'x_categories' => $rowKeys, // Now correctly ordered for the X-axis
        'data_series' => $data_series,
        'chi2' => $result['chi2'],
        'df' => $result['df'],
        'significance' => $result['significance'],
        // Add variable names here if available
        'x_label' => 'Variable 1 Category', 
        'y_label' => 'Variable 2 Counts'
    ];


    $htmlDisplay = "<h3>Chi-Square Results</h3>";
    $htmlDisplay .= "<table class='report-table'>";

    // Header row: Iterates using the sorted $colKeys
    $htmlDisplay .= "<tr><th>Results</th>";
    foreach ($colKeys as $colKey) { // Use sorted $colKeys
        $htmlDisplay .= "<th>$colKey</th>";
    }
    $htmlDisplay .= "<th>Row Totals</th></tr>";

    // Rows: Iterates using the sorted $rowKeys
    foreach ($rowKeys as $rowKey) { // Use sorted $rowKeys
        $cols = $result['observed'][$rowKey] ?? []; 
        
        $htmlDisplay .= "<tr><td><b>$rowKey</b></td>";
        foreach ($colKeys as $colKey) { // Use sorted $colKeys for cells
            $obs = $cols[$colKey] ?? 0;
            $exp = $result['expected'][$rowKey][$colKey] ?? 0; // Use $rowKey and $colKey for expected
            $cellChi2 = ($exp > 0) ? pow($obs - $exp, 2) / $exp : 0;

            $htmlDisplay .= "<td>
                    $obs<br>
                    (" . number_format($exp, 2) . ")<br>
                    [" . number_format($cellChi2, 2) . "]
                </td>";
        }
        $htmlDisplay .= "<td><b>{$result['rowTotals'][$rowKey]}</b></td></tr>";
    }

    // Column totals: Iterates using the sorted $colKeys
    $htmlDisplay .= "<tr><td><b>Column Totals</b></td>";
    foreach ($colKeys as $colKey) { // Use sorted $colKeys
        $val = $result['colTotals'][$colKey] ?? 0;
        $htmlDisplay .= "<td><b>$val</b></td>";
    }
    $htmlDisplay .= "<td><b>{$result['n']} (Grand Total)</b></td></tr>";

    $htmlDisplay .= "</table>";

                // Summary metrics
                $htmlDisplay .= "<br><table class='report-table'>";
                $htmlDisplay .= "<tr><th>Metric</th><th>Value</th></tr>";
                $htmlDisplay .= "<tr><td>Total Chi-Square</td><td>" . number_format($result['chi2'], 3) . "</td></tr>";
                $htmlDisplay .= "<tr><td>Degrees of Freedom</td><td>{$result['df']}</td></tr>";
                $htmlDisplay .= "<tr><td>Critical Value</td><td>{$result['crit_value']}</td></tr>";
                $htmlDisplay .= "<tr><td>Sample Size (N)</td><td>{$result['n']}</td></tr>";
                $htmlDisplay .= "<tr><td>Significance</td></td><td>{$result['significance']}</td></tr>";
                $htmlDisplay .= "</table>";

    // --- Audit: record generation of regression report similar to descriptive statistics ---
    $userId = $_SESSION['id'] ?? '';
    if ($filter_year_start == $filter_year_end) {
        $batch_for_audit = "BATCH " . $filter_year_start;
    } else {
        $batch_for_audit = "BATCHES " . $filter_year_start . "–" . $filter_year_end;
    }

    $date_created = date('Y-m-d H:i:s');

    // Prefer human-friendly texts sent from client; fall back to raw field identifiers
    $metric_text1 = $_POST['field1Text'] ?? '';
    $metric_text2 = $_POST['field2Text'] ?? '';
    $sub1 = $_POST['subMetricSelect1Text'] ?? '';
    $sub2 = $_POST['subMetricSelect2Text'] ?? '';

    if (empty($metric_text1)) {
        $metric_text1 = $metric1;
    }
    if (empty($metric_text2)) {
        $metric_text2 = $metric2;
    }

    // Append sub-metric text when available
    if ($sub1 != 'null' && $sub1 !== '') {
        $metric_text1 .= " (" . $sub1 . ")";
    }
    if ($sub2 != 'null' && $sub2 !== '') {
        $metric_text2 .= " (" . $sub2 . ")";
    }

    $remarks = "Var1: " . $metric_text1 . " | Var2: " . $metric_text2;

    $auditStmt = $con->prepare("INSERT INTO user_generate_report_audit (batch, generated_by, generated_at, remarks, treatment) VALUES (?, ?, ?, ?, ?)");
    $auditStmt->execute([$batch_for_audit, $userId, $date_created, $remarks, 'CHI-SQUARE TEST OF INDEPENDENCE']);

    echo json_encode([
        'success' => $result['success'] ?? true,
        'error' => $result['error'] ?? '',
        'htmlDisplay' => $htmlDisplay,
        'consolidatedData' => $chart_data_toi,
        "dataset1" => $dataset1,
        "student grade" => $scoresByBatch,
        "dataset2" => $dataset2,
        "status" => $statusByBatch,
        'students' => $students,
        'generatedAt' => $date_created,
    ], JSON_NUMERIC_CHECK);

?>