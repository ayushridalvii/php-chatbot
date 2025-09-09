<?php
require_once 'config.php';

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Chatbot</title>
    <style>
        :root {
            --bg-light: #f9f9f9;
            --bg-dark: #1e1e1e;
            --primary-light: #a0d8ef;
            --primary-dark: #89c2d9;
            --accent-light: #ffb6b9;
            --accent-dark: #ff999c;
            --text-light: #222;
            --text-dark: #f0f0f0;
        }

        body {
            font-family: 'Arial', sans-serif;
            margin: 0; padding: 0;
            background-color: var(--bg-light);
            color: var(--text-light);
            transition: background 0.3s, color 0.3s;
        }

        body.dark-mode {
            background-color: var(--bg-dark);
            color: var(--text-dark);
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 20px;
            background: var(--primary-light);
            color: #333;
            transition: background 0.3s;
        }

        body.dark-mode .top-bar {
            background: var(--primary-dark);
            color: #fff;
        }

        .top-bar .options button, .dark-toggle {
            background: var(--accent-light);
            border: none;
            padding: 8px 12px;
            margin-right: 8px;
            border-radius: 20px;
            cursor: pointer;
            transition: background 0.3s;
        }

        body.dark-mode .top-bar .options button, body.dark-mode .dark-toggle {
            background: var(--accent-dark);
            color: #fff;
        }

        .chat-container {
            display: flex;
            height: calc(100vh - 60px);
        }

        .sidebar {
            width: 250px;
            background: rgba(160, 216, 239, 0.2);
            padding: 15px;
            overflow-y: auto;
            transition: background 0.3s;
        }

        body.dark-mode .sidebar {
            background: rgba(137, 194, 217, 0.2);
        }

        .chat-item {
            cursor: pointer;
            padding: 8px 12px;
            margin-bottom: 8px;
            border-radius: 8px;
            background: rgba(255, 182, 185, 0.3);
            transition: all 0.2s;
        }

        .chat-item:hover {
            background: rgba(255, 182, 185, 0.5);
        }

        .chatbox {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 20px;
            background: var(--bg-light);
            transition: background 0.3s;
        }

        body.dark-mode .chatbox {
            background: var(--bg-dark);
        }

        .messages {
            flex: 1;
            overflow-y: auto;
            padding-right: 10px;
            margin-bottom: 20px;
        }

        .messages p {
            margin: 6px 0;
            padding: 10px;
            border-radius: 12px;
            max-width: 80%;
        }

        .messages p strong {
            display: block;
            margin-bottom: 4px;
        }

        .messages p:nth-child(odd) {
            background: rgba(255, 182, 185, 0.4);
        }

        .messages p:nth-child(even) {
            background: rgba(160, 216, 239, 0.4);
            align-self: flex-end;
        }

        input[type="text"] {
            width: calc(100% - 110px);
            padding: 12px;
            border-radius: 20px;
            border: 1px solid #ccc;
        }

        button.send-btn {
            padding: 12px 16px;
            border: none;
            background: var(--accent-light);
            border-radius: 20px;
            margin-left: 10px;
            cursor: pointer;
        }

        body.dark-mode button.send-btn {
            background: var(--accent-dark);
            color: #fff;
        }

        .input-area {
            display: flex;
            align-items: center;
        }

        .dark-toggle {
            cursor: pointer;
        }

    </style>
</head>
<body>
    <div class="top-bar">
        <div class="options">
            <button onclick="loadPrevChats()">Previous Chats</button>
            <button onclick="newChat()">New Chat</button>
        </div>
        <div class="dark-toggle" onclick="toggleDarkMode()">🌓 Toggle Mode</div>
    </div>

    <div class="chat-container">
        <div class="sidebar">
            <h3>Previous Chats</h3>
            <div id="chat-history">Loading...</div>
        </div>
        <div class="chatbox">
            <div class="messages" id="chatbox"></div>
            <div class="input-area">
                <input type="text" id="userInput" placeholder="Type a message..." onkeypress="handleKeyPress(event)">
                <button class="send-btn" onclick="sendMessage()">Send</button>
            </div>
        </div>
    </div>

    <script>
        let sessionId = null;

        function sendMessage() {
            const userInput = document.getElementById("userInput").value.trim();
            if (userInput === "") return;

            addMessage("You", userInput);

            fetch("chatbot.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ message: userInput })
            })
            .then(response => response.json())
            .then(data => {
                const botReply = data.reply || "No response from AI.";
                addMessage("Bot", botReply);

                fetch("save_chat.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                        sender: "You",
                        message: userInput,
                        bot_reply: botReply,
                        session_id: sessionId
                    })
                })
                .then(response => response.json())
                .then(saveData => {
                    if (saveData.session_id) {
                        sessionId = saveData.session_id;
                        loadPrevChats();
                    }
                });

                document.getElementById("userInput").value = "";
            })
            .catch(error => console.error("Error:", error));
        }

        function addMessage(sender, message) {
            const chatbox = document.getElementById("chatbox");
            chatbox.innerHTML += `<p><strong>${sender}:</strong> ${message}</p>`;
            chatbox.scrollTop = chatbox.scrollHeight;
        }

        function handleKeyPress(event) {
            if (event.key === "Enter") {
                sendMessage();
            }
        }

        function loadPrevChats() {
            fetch("load_chats.php")
                .then(response => response.text())
                .then(data => {
                    document.getElementById("chat-history").innerHTML = data;
                });
        }

        function newChat() {
            sessionId = null;
            document.getElementById("chatbox").innerHTML = "";
        }

        function loadChat(session_id) {
            fetch("load_chats.php?session_id=" + session_id)
                .then(response => response.json())
                .then(data => {
                    let messagesHtml = `<h3>${data.chat_name}</h3>`;
                    data.messages.forEach(msg => {
                        messagesHtml += `<p><strong>${msg.sender}:</strong> ${msg.message}</p>`;
                    });
                    document.getElementById("chatbox").innerHTML = messagesHtml;
                })
                .catch(error => console.error("Error loading chat:", error));
        }

        function toggleDarkMode() {
            document.body.classList.toggle('dark-mode');
        }

        window.onload = loadPrevChats;
    </script>
</body>
</html>
