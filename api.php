<?php
// Set headers for JSON response and CORS (Cross-Origin Resource Sharing)
header('Content-Type: application/json');
// Allows the HTML file (running locally) to talk to the PHP server
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// Define the data storage file path
$data_file = 'data.json';

/**
 * Reads all user data from the JSON file.
 * Creates the file with an empty object if it doesn't exist.
 * @return array The decoded data array.
 */
function read_data() {
    global $data_file;
    if (!file_exists($data_file)) {
        // Create the file with an empty JSON object if it doesn't exist
        file_put_contents($data_file, '{}');
    }
    
    // Read the file content and decode the JSON
    $json = file_get_contents($data_file);
    $data = json_decode($json, true);
    
    // If decoding fails, return an empty array
    return is_array($data) ? $data : [];
}

/**
 * Writes the given data array back to the JSON file.
 * @param array $data The data array to encode and save.
 * @return bool True on success, false on failure.
 */
function write_data($data) {
    global $data_file;
    // Encode the data to a nicely formatted JSON string
    $json = json_encode($data, JSON_PRETTY_PRINT);
    
    // Attempt to write the JSON string to the file
    // Check for success or return false (e.g., due to permissions)
    return file_put_contents($data_file, $json) !== false;
}

// Check for the required 'action' query parameter
$action = isset($_GET['action']) ? $_GET['action'] : '';
$user_id = isset($_GET['userId']) ? $_GET['userId'] : '';

if (empty($action)) {
    echo json_encode(['success' => false, 'message' => 'Missing action parameter.']);
    exit;
}

// Handle GET request to load data
if ($action === 'load' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    if (empty($user_id)) {
        echo json_encode(['success' => false, 'message' => 'User ID is required for loading.']);
        exit;
    }
    
    $all_data = read_data();
    $user_data = isset($all_data[$user_id]) ? $all_data[$user_id] : null;
    
    // Return the data or null if not found
    echo json_encode(['success' => true, 'data' => $user_data]);
    exit;
}

// Handle POST request to save data
if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read the JSON data sent in the request body
    $json_data = file_get_contents('php://input');
    $form_data = json_decode($json_data, true);
    
    if (empty($form_data) || !isset($form_data['userId'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid data format or missing user ID in payload.']);
        exit;
    }
    
    $user_id_from_form = $form_data['userId'];
    
    // Ensure the ID from the query matches the ID in the form data payload
    if ($user_id !== $user_id_from_form) {
         echo json_encode(['success' => false, 'message' => 'User ID mismatch between query and payload.']);
        exit;
    }
    
    $all_data = read_data();
    
    // Store or overwrite the new data under the user's ID
    $all_data[$user_id] = $form_data;
    
    if (write_data($all_data)) {
        echo json_encode(['success' => true, 'message' => 'Registration saved successfully.']);
    } else {
        // This usually means a file permission issue
        echo json_encode(['success' => false, 'message' => 'Failed to save data. Check file permissions for data.json.']);
    }
    exit;
}

// Fallback for unrecognized actions
echo json_encode(['success' => false, 'message' => 'Action or method not supported.']);
?>