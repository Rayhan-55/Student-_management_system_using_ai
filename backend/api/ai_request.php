<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Function to call Python FastAPI
function callPythonAPI($endpoint, $payload) {
    $url = "http://127.0.0.1:8001" . $endpoint;

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_TIMEOUT, 30); // timeout in seconds

    $result = curl_exec($ch);

    if (curl_errno($ch)) {
        error_log("Curl error: " . curl_error($ch));
        return null;
    }

    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {
        error_log("Python API returned status code: " . $http_code);
        return null;
    }

    return json_decode($result, true);
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // JSON request (chatbot, MCQ)
    if (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
        $data = json_decode(file_get_contents('php://input'), true);
        $action = $data['action'] ?? '';

        switch ($action) {
            case 'chatbot':
                $message = $data['message'] ?? '';
                $history = $data['history'] ?? [];

                if (empty($message)) {
                    echo json_encode(['success' => false, 'error' => 'Message is required']);
                    exit();
                }

                // Call Python API
                $payload = [
                    'message' => $message,
                    'history' => $history
                ];
                $response = callPythonAPI('/api/chatbot', $payload);

                if ($response) {
                    echo json_encode([
                        'success' => true,
                        'response' => $response['response'] ?? 'No response from AI',
                        'model' => $response['model'] ?? 'llama-3.1-8b-instant',
                        'provider' => $response['provider'] ?? 'Groq'
                    ]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'AI server error']);
                }
                break;

            case 'generate_mcq':
                $text = $data['text'] ?? '';
                $num_questions = $data['num_questions'] ?? 5;

                if (empty($text)) {
                    echo json_encode(['success' => false, 'error' => 'Text is required']);
                    exit();
                }

                // Call Python API
                $payload = [
                    'text' => $text,
                    'num_questions' => $num_questions
                ];
                $response = callPythonAPI('/api/generate-mcq', $payload);

                if ($response) {
                    echo json_encode([
                        'success' => true,
                        'questions' => $response['questions'] ?? [],
                        'count' => $response['count'] ?? 0,
                        'model' => $response['model'] ?? 'llama-3.1-8b-instant',
                        'provider' => $response['provider'] ?? 'Groq'
                    ]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'AI server error']);
                }
                break;

            default:
                echo json_encode(['success' => false, 'error' => 'Invalid action']);
        }
    }
    // File upload (PDF summarizer)
    else {
        $action = $_POST['action'] ?? '';

        if ($action === 'summarize') {
            if (!isset($_FILES['pdf']) || $_FILES['pdf']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode(['success' => false, 'error' => 'No file uploaded or upload error']);
                exit();
            }

            $file = $_FILES['pdf'];

            // Validate file type
            $allowed_types = ['application/pdf'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mime_type, $allowed_types)) {
                echo json_encode(['success' => false, 'error' => 'Invalid file type. Only PDF allowed.']);
                exit();
            }

            // Save file temporarily
            $upload_dir = dirname(__DIR__, 2) . '/public/uploads/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $filename = 'pdf_' . $user_id . '_' . time() . '.pdf';
            $filepath = $upload_dir . $filename;

            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Call Python API for summarization
                $payload = ['pdf_path' => $filepath];
                $response = callPythonAPI('/api/summarize', $payload);

                // Delete temporary file
                unlink($filepath);

                if ($response) {
                    echo json_encode([
                        'success' => true,
                        'summary' => $response['summary'] ?? 'No summary generated',
                        'pages' => $response['pages'] ?? 0,
                        'model' => $response['model'] ?? 'llama-3.1-8b-instant',
                        'provider' => $response['provider'] ?? 'Groq'
                    ]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'AI server error']);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Failed to save uploaded file']);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
        }
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
}
