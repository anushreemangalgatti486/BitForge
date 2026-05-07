<?php
/**
 * AI Chatbot API Endpoint
 * Integrates with Google Gemini API for intelligent cyber safety assistance
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get request data
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['message']) || empty(trim($input['message']))) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Message is required']);
    exit();
}

$userMessage = trim($input['message']);
$conversationHistory = $input['history'] ?? [];
$systemPrompt = $input['systemPrompt'] ?? 'You are a helpful cyber safety assistant.';

// Load environment variables
require_once __DIR__ . '/../bootstrap.php';

// Google Gemini API Configuration
$apiKey = getenv('GEMINI_API_KEY') ?: 'AIzaSyAtU5ua1YIp_I_RRPtnznJOADZXtMYMNE8';
$model = getenv('GEMINI_MODEL') ?: 'gemini-pro';
$maxTokens = (int)(getenv('CHATBOT_MAX_TOKENS') ?: 500);
$temperature = (float)(getenv('CHATBOT_TEMPERATURE') ?: 0.7);

$apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

try {
    // Build conversation context
    $contents = [];
    
    // Add system prompt as first user message with context
    $contents[] = [
        'role' => 'user',
        'parts' => [['text' => $systemPrompt]]
    ];
    $contents[] = [
        'role' => 'model',
        'parts' => [['text' => 'Understood. I will act as a cyber safety assistant for StaySafe Hub and help users with security questions, scam detection, and online safety advice.']]
    ];
    
    // Add conversation history (last 5 exchanges to keep context manageable)
    $recentHistory = array_slice($conversationHistory, -10);
    foreach ($recentHistory as $msg) {
        $role = $msg['role'] === 'user' ? 'user' : 'model';
        $contents[] = [
            'role' => $role,
            'parts' => [['text' => $msg['content']]]
        ];
    }
    
    // Add current user message
    $contents[] = [
        'role' => 'user',
        'parts' => [['text' => $userMessage]]
    ];
    
    // Prepare request payload
    $payload = [
        'contents' => $contents,
        'generationConfig' => [
            'temperature' => $temperature,
            'topK' => 40,
            'topP' => 0.95,
            'maxOutputTokens' => $maxTokens,
        ],
        'safetySettings' => [
            [
                'category' => 'HARM_CATEGORY_HARASSMENT',
                'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
            ],
            [
                'category' => 'HARM_CATEGORY_HATE_SPEECH',
                'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
            ],
            [
                'category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT',
                'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
            ],
            [
                'category' => 'HARM_CATEGORY_DANGEROUS_CONTENT',
                'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
            ]
        ]
    ];
    
    // Make API request to Google Gemini
    $ch = curl_init($apiUrl . '?key=' . $apiKey);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        throw new Exception('API request failed: ' . $curlError);
    }
    
    if ($httpCode !== 200) {
        throw new Exception('API returned error code: ' . $httpCode);
    }
    
    $responseData = json_decode($response, true);
    
    if (!isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
        throw new Exception('Invalid API response format');
    }
    
    $aiResponse = $responseData['candidates'][0]['content']['parts'][0]['text'];
    
    // Return successful response
    echo json_encode([
        'success' => true,
        'response' => $aiResponse,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    // Log error (in production, use proper logging)
    error_log('Chatbot API Error: ' . $e->getMessage());
    
    // Return fallback response
    $fallbackResponse = getFallbackResponse($userMessage);
    
    echo json_encode([
        'success' => true,
        'response' => $fallbackResponse,
        'fallback' => true,
        'error' => $e->getMessage()
    ]);
}

/**
 * Fallback response when AI API is unavailable
 */
function getFallbackResponse($message) {
    $lowerMessage = strtolower($message);
    
    if (strpos($lowerMessage, 'otp') !== false || strpos($lowerMessage, 'password') !== false) {
        return "🔐 Never share your OTP or password with anyone. Legitimate companies will never ask for this information via phone, email, or text message. If someone asks for your OTP, it's likely a scam!";
    }
    
    if (strpos($lowerMessage, 'link') !== false || strpos($lowerMessage, 'url') !== false) {
        return "🔗 Be cautious with links! Always verify the sender before clicking. Hover over links to see the actual URL. If it looks suspicious or unfamiliar, don't click it. When in doubt, visit the website directly by typing the URL yourself.";
    }
    
    if (strpos($lowerMessage, 'scam') !== false || strpos($lowerMessage, 'fraud') !== false) {
        return "🚨 If you suspect a scam:\n1. Don't respond or click any links\n2. Use our Scam Detector tool to analyze the message\n3. Report it using our Report feature\n4. Block the sender\n5. Warn others who might be targeted";
    }
    
    if (strpos($lowerMessage, 'phishing') !== false) {
        return "🎣 Phishing is when scammers pretend to be legitimate organizations to steal your information. Red flags include:\n• Urgent language\n• Requests for personal info\n• Suspicious links\n• Poor grammar\n• Unexpected messages\n\nAlways verify the sender's identity!";
    }
    
    if (strpos($lowerMessage, 'bank') !== false || strpos($lowerMessage, 'account') !== false) {
        return "🏦 Banks will NEVER:\n• Ask for your full password or PIN\n• Request OTPs via call/SMS\n• Ask you to transfer money to 'safe accounts'\n• Send links asking you to verify account details\n\nIf you receive such requests, contact your bank directly using official channels.";
    }
    
    if (strpos($lowerMessage, 'scammed') !== false || strpos($lowerMessage, 'victim') !== false) {
        return "🆘 If you've been scammed:\n1. Don't panic - act quickly\n2. Contact your bank immediately if money was involved\n3. Change all passwords\n4. Report to local authorities\n5. Use our Recovery Guide for detailed steps\n6. Report the scam to help others\n\nTime is critical - act now!";
    }
    
    if (strpos($lowerMessage, 'help') !== false || strpos($lowerMessage, 'what can') !== false) {
        return "👋 I'm your cyber safety assistant! I can help with:\n\n• Identifying scams and phishing\n• OTP and password safety\n• Suspicious links and emails\n• What to do if you've been scammed\n• General online safety tips\n\nAsk me anything about staying safe online!";
    }
    
    return "💡 Thanks for your question! I'm here to help with cyber safety. You can:\n\n• Ask me about specific scams or threats\n• Use our Scam Detector to analyze suspicious messages\n• Check the Learning section for detailed articles\n• Report scams to protect the community\n\nWhat would you like to know?";
}
