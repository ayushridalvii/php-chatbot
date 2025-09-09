<?php
require_once 'config.php';
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get JSON data
$data = json_decode(file_get_contents("php://input"), true);
$sender = $data['sender'] ?? '';
$message = $data['message'] ?? '';
$bot_reply = $data['bot_reply'] ?? '';
$session_id = $data['session_id'] ?? '';

if (empty($session_id) && $sender === 'You') {
    // Create new session
    $session_id = uniqid('chat_', true);
    $chat_title = substr($message, 0, 30);
    $stmt = $conn->prepare("INSERT INTO sessions (session_id, title) VALUES (?, ?)");
    $stmt->bind_param("ss", $session_id, $chat_title);
    $stmt->execute();
    $stmt->close();
} else {
    // Fetch title from existing session
    $title_result = $conn->query("SELECT title FROM sessions WHERE session_id = '$session_id' LIMIT 1");
    $title_row = $title_result->fetch_assoc();
    $chat_title = $title_row ? $title_row['title'] : 'Untitled Chat';
}

// Save user's message
$stmt = $conn->prepare("INSERT INTO chats (session_id, title, sender, message) VALUES (?, ?, 'user', ?)");
$stmt->bind_param("sss", $session_id, $chat_title, $message);
$stmt->execute();
$stmt->close();

// Save bot's reply (if exists)
if (!empty($bot_reply)) {
    $stmt = $conn->prepare("INSERT INTO chats (session_id, title, sender, message) VALUES (?, ?, 'bot', ?)");
    $stmt->bind_param("sss", $session_id, $chat_title, $bot_reply);
    $stmt->execute();
    $stmt->close();
}

echo json_encode(["session_id" => $session_id]);

$conn->close();
?>
