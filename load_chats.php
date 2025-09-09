<?php
require_once 'config.php';

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (isset($_GET["session_id"])) {
    // Load messages for a specific session
    $session_id = $conn->real_escape_string($_GET["session_id"]);
    $query = "SELECT sender, message, created_at FROM chats WHERE session_id = '$session_id' ORDER BY id ASC";
    $result = $conn->query($query);

    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = [
            "sender" => $row["sender"],
            "message" => $row["message"],
            "created_at" => $row["created_at"]
        ];
    }

    // Get the title from sessions table
    $session_query = "SELECT title FROM sessions WHERE session_id = '$session_id' LIMIT 1";
    $session_result = $conn->query($session_query);
    $session_row = $session_result->fetch_assoc();
    $chat_name = $session_row ? $session_row["title"] : "Untitled Chat";

    echo json_encode([
        "chat_name" => $chat_name,
        "messages" => $messages
    ]);
} else {
    // Load all sessions
    $query = "SELECT session_id, title FROM sessions ORDER BY id DESC";
    $result = $conn->query($query);

    $output = "";
    while ($row = $result->fetch_assoc()) {
        $output .= "<div class='chat-item' onclick='loadChat(\"" . $row["session_id"] . "\")'>" 
                 . htmlspecialchars($row["title"]) . "</div>";
    }

    echo $output ?: "No chats yet.";
}

$conn->close();
?> 