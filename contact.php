<?php
// Database connection for contact form
$host = 'localhost';
$dbname = 'admin_db';
$username = 'root';
$password = '';

header('Content-Type: application/json');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'errors' => ['Database connection failed']]);
    exit;
}

// Validate and sanitize inputs
$errors = [];
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

// Validation
if (empty($name)) {
    $errors['name'] = 'Name is required';
}

if (empty($email)) {
    $errors['email'] = 'Email is required';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Invalid email format';
}

if (empty($message)) {
    $errors['message'] = 'Message is required';
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

// Get IP address and user agent
$ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

try {
    // Insert message into database
    $stmt = $pdo->prepare("INSERT INTO messages (name, email, subject, message, ip_address, user_agent, status) 
                           VALUES (?, ?, ?, ?, ?, ?, 'unread')");
    $stmt->execute([$name, $email, $subject, $message, $ip_address, $user_agent]);
    
    // Log the activity (optional - if you want to track form submissions)
    if (isset($_SESSION['admin_id'])) {
        $logStmt = $pdo->prepare("INSERT INTO activity_logs (admin_id, action, ip_address, user_agent) 
                                  VALUES (?, ?, ?, ?)");
        $logStmt->execute([$_SESSION['admin_id'], 'Contact form submitted', $ip_address, $user_agent]);
    }
    
    echo json_encode(['success' => true, 'message' => 'Message sent successfully']);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'errors' => ['Database error: ' . $e->getMessage()]]);
}
?>