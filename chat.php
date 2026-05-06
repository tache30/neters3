<?php
require_once __DIR__ . '/config.php';

// chat.php - Backend handler for OpenAI Chat
header('Content-Type: application/json');

$apiKey = OPENAI_API_KEY;
$model = OPENAI_MODEL;

// --- INPUT HANDLING ---
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, true);

if (!isset($input['messages'])) {
    echo json_encode(['error' => 'No messages provided']);
    exit;
}

$messages = $input['messages'];

// Prepend system instruction for "Banking Assistant" persona
$systemMessage = [
    'role' => 'system',
    'content' => 'You are an intelligent banking assistant for "Neters Banking". 
    Your tone is professional, helpful, and concise. 
    You are an expert in finance, budgeting, and investment. 
    If asked about user data, explain that for security reasons you currently do not have access to their real-time transaction history (unless implemented later).'
];

// Add system message at the start
array_unshift($messages, $systemMessage);

// --- OPENAI API REQUEST ---
$url = 'https://api.openai.com/v1/chat/completions';

$data = [
    'model' => $model,
    'messages' => $messages,
    'temperature' => 0.7,
    'max_tokens' => 500
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $apiKey
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

// Execute request
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if (curl_errno($ch)) {
    echo json_encode(['error' => 'Request Error:' . curl_error($ch)]);
} else {
    // Pass through the exact response from OpenAI or handle errors
    if ($httpCode === 200) {
        echo $response;
    } else {
        // Decode to see error details from OpenAI
        $errResponse = json_decode($response, true);
        echo json_encode([
            'error' => 'API Error (' . $httpCode . ')',
            'details' => $errResponse
        ]);
    }
}

curl_close($ch);
?>
