<?php
// functions.php
// NOTE: This file assumes the MySQLi connection object $conn is available globally 
// from '../db_connect.php' when sections.php includes this file.

// ======================================================================
// DATA RETRIEVAL FUNCTIONS
// ======================================================================

/**
 * Fetches all sections joined with their program details using MySQLi.
 */
function get_sections($conn) {
    // Default sorting and filtering parameters
    $status_filter = $_GET['status'] ?? 'Active'; 
    $sort_by = $_GET['sort'] ?? 'year_level';
    $order = strtoupper($_GET['order'] ?? 'ASC');
    $search_query = isset($_GET['search']) ? "%" . $_GET['search'] . "%" : "";
    
    // Validate sort columns and order
    $allowed_sorts = ['section_code', 'program_name', 'year_level', 'section_name', 'status'];
    if (!in_array($sort_by, $allowed_sorts)) {
        $sort_by = 'year_level';
    }
    $order = ($order === 'DESC') ? 'DESC' : 'ASC';

    $sql = "SELECT s.*, p.program_name FROM section s 
            JOIN program p ON s.program_id = p.program_id
            WHERE s.status = ?";
    
    $types = 's'; 
    $params = [$status_filter];

    // Add search condition
    if (!empty($search_query)) {
        $sql .= " AND (s.section_code LIKE ? OR p.program_name LIKE ?)";
        $types .= 'ss'; 
        $params[] = $search_query;
        $params[] = $search_query;
    }

    $sql .= " ORDER BY $sort_by $order";

    try {
        $stmt = $conn->prepare($sql);
        if ($stmt && count($params) > 0) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $data;
    } catch (Exception $e) {
        error_log("Error fetching sections: " . $e->getMessage());
        return [];
    }
}

/**
 * Fetches a single section by ID (for prefilling Edit Modal).
 */
function get_section_by_id($conn, $section_id) {
    $sql = "SELECT * FROM section WHERE section_id = ?";
    try {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $section_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();
        return $data;
    } catch (Exception $e) {
        error_log("Error fetching section by ID: " . $e->getMessage());
        return false;
    }
}

/**
 * Fetches all active programs for dropdown lists using MySQLi.
 */
function get_programs($conn) {
    $sql = "SELECT program_id, program_name, program_code FROM program WHERE archived = 'Active' ORDER BY program_name";
    try {
        $result = $conn->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        error_log("Error fetching programs: " . $e->getMessage());
        return [];
    }
}

// ======================================================================
// HELPER FUNCTIONS (CODE GENERATION)
// ======================================================================

/**
 * Fetches data for a single program code using MySQLi.
 */
function get_program_code($conn, $program_id) {
    $sql = "SELECT program_code FROM program WHERE program_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $program_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $program = $result->fetch_assoc();
    $stmt->close();
    return $program['program_code'] ?? false;
}

/**
 * Generates the unique section code (e.g., BSIS4A).
 */
function generate_section_code($conn, $program_id, $year_level, $section_name) {
    $program_code = get_program_code($conn, $program_id);
    if (!$program_code) return false;
    return strtoupper($program_code . $year_level . $section_name);
}

/**
 * Finds the next available section name (A, B, C, etc.).
 * Returns the starting letter.
 */
function get_next_section_name($conn, $program_id, $year_level) {
    $sql = "SELECT section_name FROM section 
            WHERE program_id = ? AND year_level = ? 
            ORDER BY section_name DESC 
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $program_id, $year_level);
    $stmt->execute();
    $result = $stmt->get_result();
    $last_section = $result->fetch_assoc();
    $stmt->close();

    if ($last_section) {
        $last_letter = strtoupper($last_section['section_name']);
        
        // Calculate the next letter
        $next_letter = ++$last_letter;
        
        // Simple check to prevent errors after 'Z'
        if (strlen($next_letter) > 1 && $next_letter[0] != 'A') {
             return false; 
        }
        return $next_letter;
    } else {
        // Start with 'A'
        return 'A';
    }
}

// ======================================================================
// CRUD ACTION FUNCTIONS
// ======================================================================

/**
 * Inserts a section into the database using MySQLi. 
 * $manual_section_name is used for batch/edit. If null, it auto-generates.
 */
function insert_section($conn, $program_id, $year_level, $manual_section_name = null) {
    
    // 1. Determine the section name: auto-generated or manual.
    if (empty($manual_section_name)) {
        // Auto-generate for the single 'Add Section' form
        $section_name = get_next_section_name($conn, $program_id, $year_level);
        if (!$section_name) {
             return ['success' => false, 'message' => 'Cannot create section: Next section name exceeds limit (A-Z).'];
        }
    } else {
        // Use the manually provided name (for batch creation logic or edit)
        $section_name = strtoupper($manual_section_name);
    }

    $section_code = generate_section_code($conn, $program_id, $year_level, $section_name);
    if (!$section_code) return ['success' => false, 'message' => 'Program not found or Invalid data.'];
    
    // 2. Perform the database insert
    $sql = "INSERT INTO section (program_id, section_code, year_level, section_name) VALUES (?, ?, ?, ?)";
    
    try {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('isss', $program_id, $section_code, $year_level, $section_name);
        $stmt->execute();
        $stmt->close();
        return ['success' => true, 'message' => "Section **{$section_code}** created successfully."];
    } catch (Exception $e) {
        if ($conn->errno === 1062) {
            return ['success' => false, 'message' => "Section code **{$section_code}** already exists."];
        }
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

/**
 * --- MODIFIED FUNCTION: Handles batch creation of multiple sequential sections. ---
 */
function batch_create_sections($conn, $program_id, $year_level, $num_sections_to_add) {
    if ($num_sections_to_add < 1 || $num_sections_to_add > 26) {
        return ['success' => false, 'message' => 'Invalid number of sections specified.'];
    }

    $success_count = 0;
    $error_messages = [];

    // Get the *next* starting letter (e.g., if 'B' exists, this returns 'C')
    $current_letter = get_next_section_name($conn, $program_id, $year_level);
    
    if (!$current_letter) {
        return ['success' => false, 'message' => 'Starting section name exceeds limit (A-Z).'];
    }

    for ($i = 0; $i < $num_sections_to_add; $i++) {
        
        // Try to insert the current letter
        $result = insert_section($conn, $program_id, $year_level, $current_letter);
        
        if ($result['success']) {
            $success_count++;
        } else {
            // Collect error messages
            $error_messages[] = $result['message'];
        }
        
        // Increment the letter for the next iteration (A -> B, B -> C)
        $current_letter++;
    }

    if ($success_count > 0) {
        $message = "Successfully created **{$success_count}** sequential sections.";
        if (!empty($error_messages)) {
             $message .= " Some sections failed due to conflicts: " . implode('; ', array_unique($error_messages));
        }
        return ['success' => true, 'message' => $message];
    } else {
        return ['success' => false, 'message' => "No sections were created. Errors: " . implode('; ', array_unique($error_messages))];
    }
}


/**
 * Updates an existing section.
 */
function update_section($conn, $section_id, $program_id, $year_level, $section_name) {
    
    $section_name = strtoupper($section_name);
    $section_code = generate_section_code($conn, $program_id, $year_level, $section_name);
    
    if (!$section_code) return ['success' => false, 'message' => 'Program not found or Invalid data for update.'];

    $sql = "UPDATE section SET program_id = ?, section_code = ?, year_level = ?, section_name = ? WHERE section_id = ?";
    
    try {
        $stmt = $conn->prepare($sql);
        // Types: i (program_id), s (section_code), s (year_level), s (section_name), i (section_id)
        $stmt->bind_param('isssi', $program_id, $section_code, $year_level, $section_name, $section_id);
        $stmt->execute();
        $stmt->close();
        
        if ($conn->affected_rows > 0) {
            return ['success' => true, 'message' => "Section **{$section_code}** updated successfully."];
        } else {
             return ['success' => false, 'message' => 'Section data was not changed or section ID not found.'];
        }
    } catch (Exception $e) {
        if ($conn->errno === 1062) {
            return ['success' => false, 'message' => "Section code **{$section_code}** already exists for another section."];
        }
        return ['success' => false, 'message' => 'Database error during update: ' . $e->getMessage()];
    }
}


/**
 * Updates a section's status to 'Inactive'. (Archive function)
 */
function archive_section($conn, $section_id) {
    // 1. Get the section code before archiving for the message
    $stmt = $conn->prepare("SELECT section_code FROM section WHERE section_id = ?");
    $stmt->bind_param('i', $section_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $section = $result->fetch_assoc();
    $code = $section['section_code'] ?? 'Unknown';
    $stmt->close();

    // 2. Update status
    $sql = "UPDATE section SET status = 'Inactive' WHERE section_id = ?";
    try {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $section_id);
        $stmt->execute();
        $stmt->close();
        return ['success' => true, 'message' => "Section **{$code}** has been set to Inactive."];
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error archiving section: ' . $e->getMessage()];
    }
}


// ======================================================================
// POST REQUEST HANDLER
// ======================================================================

// ======================================================================
// POST REQUEST HANDLER (Includes Connection Sanity Check)
// ======================================================================

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    
    // CRITICAL: Bring the database connection object into scope
    global $conn; 
    
    // === NEW SANITY CHECK ===
    // If the $conn object is NULL (meaning db_connect.php failed or didn't execute),
    // we stop execution and redirect with a clear error.
    if (!$conn) {
         $error_message = 'Fatal error: The database connection object ($conn) is NULL. Check `db_connect.php` file path and contents.';
         error_log($error_message);
         // Redirect immediately with an error message
         header("Location: sections.php?status_msg=error&message=" . urlencode($error_message));
         exit();
    }
    
    // Optional: Check if the established connection has an error
    if ($conn->connect_error) {
        $error_message = 'Database Connection Error: ' . htmlspecialchars($conn->connect_error);
        error_log($error_message);
        header("Location: sections.php?status_msg=error&message=" . urlencode($error_message));
        exit();
    }
    // === END OF NEW SANITY CHECK ===


    $action = $_POST['action'];
    $result = ['success' => false, 'message' => 'Unknown action.'];

    try {
        if ($action == 'add_section') {
            $program_id = $_POST['program_id'] ?? null;
            $year_level = $_POST['year_level'] ?? null;
            $result = insert_section($conn, $program_id, $year_level); 
            
        } elseif ($action == 'batch_add_section') {
            $program_id = $_POST['batch_program_id'] ?? null;
            $year_level = $_POST['batch_year_level'] ?? null;
            $num_sections = $_POST['num_sections'] ?? 0;
            $result = batch_create_sections($conn, $program_id, $year_level, (int)$num_sections);

        } elseif ($action == 'archive') {
            $section_id = $_POST['section_id'] ?? null;
            $result = archive_section($conn, $section_id);

        } elseif ($action == 'edit_section') {
            $section_id = $_POST['section_id'] ?? null;
            $program_id = $_POST['program_id'] ?? null;
            $year_level = $_POST['year_level'] ?? null;
            $section_name = $_POST['section_name'] ?? null;
            $result = update_section($conn, $section_id, $program_id, $year_level, $section_name);
        }
    } catch (Exception $e) {
         $result = ['success' => false, 'message' => 'An unexpected error occurred during processing.'];
    }

    // Redirect with status message
    $status_param = $result['success'] ? 'success' : 'error';
    header("Location: sections.php?status_msg=$status_param&message=" . urlencode($result['message']));
    exit();
}
?>
