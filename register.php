<?php
/**
 * Jazz Music Authentication System
 * Handles user registration and login
 */

include 'connect.php';
session_start();

// Detect if this is an AJAX request
function is_ajax_request() {
    return (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') ||
           (isset($_SERVER['HTTP_ACCEPT']) && 
            strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);
}

// Helper function to send JSON response
function send_json_response($success, $message, $redirect = 'home.php') {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'redirect' => $redirect
    ]);
    exit;
}

// Check if database connection is valid
if (!isset($conn) || $conn->connect_error) {
    if (is_ajax_request()) {
        send_json_response(false, 'Database connection failed');
    } else {
        die('Database connection failed: ' . $conn->connect_error);
    }
}

// Determine the action (sign-up or sign-in)
$action = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check for sign-up indicators
    if (isset($_POST['fName']) || isset($_POST['lName'])) {
        $action = 'signup';
    }
    // Check for sign-in indicators
    elseif (isset($_POST['email']) && isset($_POST['password']) && !isset($_POST['fName'])) {
        $action = 'signin';
    }
}

// ============================================================================
// SIGN UP HANDLER
// ============================================================================
if ($action === 'signup') {
    $first_name = trim($_POST['fName'] ?? '');
    $last_name = trim($_POST['lName'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate input
    if (!$first_name || !$last_name || !$email || !$password) {
        if (is_ajax_request()) {
            send_json_response(false, 'All fields are required');
        } else {
            die('All fields are required');
        }
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        if (is_ajax_request()) {
            send_json_response(false, 'Invalid email format');
        } else {
            die('Invalid email format');
        }
    }

    // Validate password strength (minimum 6 characters)
    if (strlen($password) < 6) {
        if (is_ajax_request()) {
            send_json_response(false, 'Password must be at least 6 characters');
        } else {
            die('Password must be at least 6 characters');
        }
    }

    // Check if email already exists
    $check_stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
    if (!$check_stmt) {
        if (is_ajax_request()) {
            send_json_response(false, 'Database error: ' . $conn->error);
        } else {
            die('Database error: ' . $conn->error);
        }
    }

    $check_stmt->bind_param('s', $email);
    if (!$check_stmt->execute()) {
        $check_stmt->close();
        if (is_ajax_request()) {
            send_json_response(false, 'Database error: ' . $conn->error);
        } else {
            die('Database error: ' . $conn->error);
        }
    }

    $check_stmt->store_result();
    if ($check_stmt->num_rows > 0) {
        $check_stmt->close();
        if (is_ajax_request()) {
            send_json_response(false, 'Email is already registered. Please sign in or use a different email.');
        } else {
            die('Email is already registered');
        }
    }
    $check_stmt->close();

    // Hash password and insert new user
    $password_hash = password_hash($password, PASSWORD_BCRYPT);

    $insert_stmt = $conn->prepare(
        'INSERT INTO users (first_name, last_name, email, password_hash) VALUES (?, ?, ?, ?)'
    );
    if (!$insert_stmt) {
        if (is_ajax_request()) {
            send_json_response(false, 'Database error: ' . $conn->error);
        } else {
            die('Database error: ' . $conn->error);
        }
    }

    $insert_stmt->bind_param('ssss', $first_name, $last_name, $email, $password_hash);
    if (!$insert_stmt->execute()) {
        $insert_stmt->close();
        if (is_ajax_request()) {
            send_json_response(false, 'Failed to create account: ' . $conn->error);
        } else {
            die('Failed to create account: ' . $conn->error);
        }
    }

    $insert_stmt->close();

    // Set session and redirect
    $_SESSION['user_id'] = $conn->insert_id;
    $_SESSION['email'] = $email;
    $_SESSION['first_name'] = $first_name;
    $_SESSION['last_name'] = $last_name;

    if (is_ajax_request()) {
        send_json_response(true, 'Account created successfully!', 'home.php');
    } else {
        header('Location: home.php');
        exit;
    }
}

// ============================================================================
// SIGN IN HANDLER
// ============================================================================
if ($action === 'signin') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate input
    if (!$email || !$password) {
        if (is_ajax_request()) {
            send_json_response(false, 'Email and password are required');
        } else {
            die('Email and password are required');
        }
    }

    // Fetch user from database
    $stmt = $conn->prepare('SELECT id, first_name, last_name, email, password_hash FROM users WHERE email = ? AND is_active = TRUE');
    if (!$stmt) {
        if (is_ajax_request()) {
            send_json_response(false, 'Database error: ' . $conn->error);
        } else {
            die('Database error: ' . $conn->error);
        }
    }

    $stmt->bind_param('s', $email);
    if (!$stmt->execute()) {
        $stmt->close();
        if (is_ajax_request()) {
            send_json_response(false, 'Database error: ' . $conn->error);
        } else {
            die('Database error: ' . $conn->error);
        }
    }

    $stmt->store_result();
    
    // User not found
    if ($stmt->num_rows === 0) {
        $stmt->close();
        if (is_ajax_request()) {
            send_json_response(false, 'Incorrect email or password');
        } else {
            die('Incorrect email or password');
        }
    }

    // Fetch user data
    $stmt->bind_result($user_id, $first_name, $last_name, $db_email, $password_hash);
    $stmt->fetch();
    $stmt->close();

    // Verify password
    if (!password_verify($password, $password_hash)) {
        if (is_ajax_request()) {
            send_json_response(false, 'Incorrect email or password');
        } else {
            die('Incorrect email or password');
        }
    }

    // Check for admin credentials
    if ($email === 'draculayuzuke33@gmail.com' && $password === 'lklklk@1') {
        // Set admin session variables
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $user_id;
        $_SESSION['admin_email'] = $db_email;
        
        if (is_ajax_request()) {
            send_json_response(true, 'Admin login successful!', 'admin/index.php');
        } else {
            header('Location: admin/index.php');
            exit;
        }
    }

    // Password is correct - set session
    $_SESSION['user_id'] = $user_id;
    $_SESSION['email'] = $db_email;
    $_SESSION['first_name'] = $first_name;
    $_SESSION['last_name'] = $last_name;

    if (is_ajax_request()) {
        send_json_response(true, 'Signed in successfully!', 'home.php');
    } else {
        header('Location: home.php');
        exit;
    }
}

// If we reach here, invalid request
if (is_ajax_request()) {
    send_json_response(false, 'Invalid request');
} else {
    header('Location: index.php');
    exit;
}
?>
