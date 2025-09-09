<?php
header("Content-Type: application/json");
require_once 'config.php';

// Replace with your actual API keys
$gemini_api_key = $GEMINI_API_KEY; // Google Gemini API Key
$news_api_key = $NEWS_API_KEY; // NewsAPI Key

// Get user input
$data = json_decode(file_get_contents("php://input"), true);
$user_input = $data["message"];

// Define URLs for APIs
$gemini_url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=$gemini_api_key";

// Initialize response
$response_text = "";

// Check if user is asking about blockchain, crypto, cyber forensics, or IT topics
$it_related_keywords = ['crypto', 'blockchain', 'cyber forensics', 'IT', 'technology', 'hacking', 'security', 'cybersecurity'];

$is_it_related = false;
foreach ($it_related_keywords as $keyword) {
    if (strpos(strtolower($user_input), $keyword) !== false) {
        $is_it_related = true;
        break;
    }
}

if ($is_it_related) {
    // NewsAPI: Get news related to blockchain, crypto, cyber forensics, or IT topics
    $news_url = "https://newsapi.org/v2/everything?q=" . urlencode($user_input) . "&apiKey=$news_api_key";

    // Send GET request to the NewsAPI endpoint
    $news_response = file_get_contents($news_url);
    $news_data = json_decode($news_response, true);

    // Process and display the news results
    if (isset($news_data['articles'])) {
        $news_articles = $news_data['articles'];
        $response_text .= "Here are the latest news articles related to $user_input:\n";
        foreach ($news_articles as $article) {
            $response_text .= "- " . $article['title'] . "\n" . $article['url'] . "\n\n";
        }
    } else {
        $response_text .= "Sorry, I couldn't fetch the news about $user_input at the moment.\n";
    }
} else {
    // Google Gemini API: Generate a response for general user input
    $gemini_post_data = json_encode([
        "contents" => [
            [
                "parts" => [
                    ["text" => $user_input]
                ]
            ]
        ]
    ]);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $gemini_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $gemini_post_data);

    $gemini_response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $gemini_decoded_response = json_decode($gemini_response, true);

    if ($http_code === 200 && isset($gemini_decoded_response["candidates"])) {
        $gemini_reply = $gemini_decoded_response["candidates"][0]["content"]["parts"][0]["text"] ?? "No response from Gemini API.";
        $response_text = $gemini_reply;
    } else {
        $response_text = "Sorry, I couldn't fetch information from Gemini API.";
    }
}

// Send back the response
echo json_encode(["reply" => $response_text]);
?>
 