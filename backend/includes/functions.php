<?php
require_once __DIR__ . '/../config/database.php';

// Make API call to Python AI server
function callAIServer($endpoint, $data) {
    $url = AI_SERVER_URL . $endpoint;
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 120); // 2 minutes timeout for AI responses
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        return json_decode($response, true);
    }
    
    return null;
}

// Log AI usage
function logAIUsage($user_id, $feature, $request_data, $response_data, $tokens = 0) {
    $db = getDBConnection();
    
    $stmt = $db->prepare("INSERT INTO ai_logs (user_id, ai_feature, request_data, response_data, tokens_used) VALUES (?, ?, ?, ?, ?)");
    $request_json = json_encode($request_data);
    $response_json = json_encode($response_data);
    
    $stmt->bind_param("isssi", $user_id, $feature, $request_json, $response_json, $tokens);
    $stmt->execute();
}

// Chatbot API call
function chatWithAI($user_id, $message, $conversation_history = []) {
    $data = [
        'message' => $message,
        'history' => $conversation_history
    ];
    
    $response = callAIServer('/api/chatbot', $data);
    
    if ($response) {
        logAIUsage($user_id, 'chatbot', $data, $response);
    }
    
    return $response;
}

// PDF Summarizer API call
function summarizePDF($user_id, $pdf_path) {
    $data = [
        'pdf_path' => $pdf_path
    ];
    
    $response = callAIServer('/api/summarize', $data);
    
    if ($response) {
        logAIUsage($user_id, 'pdf_summarizer', $data, $response);
    }
    
    return $response;
}

// MCQ Generator API call
function generateMCQ($user_id, $text, $num_questions = 5) {
    $data = [
        'text' => $text,
        'num_questions' => $num_questions
    ];
    
    $response = callAIServer('/api/generate-mcq', $data);
    
    if ($response) {
        logAIUsage($user_id, 'mcq_generator', $data, $response);
    }
    
    return $response;
}

// Get user courses
function getUserCourses($user_id, $role) {
    $db = getDBConnection();
    
    if ($role === 'student') {
        $stmt = $db->prepare("
            SELECT c.*, u.full_name as teacher_name, p.completion_percentage 
            FROM courses c 
            JOIN users u ON c.teacher_id = u.id 
            LEFT JOIN progress p ON c.id = p.course_id AND p.user_id = ?
            WHERE c.status = 'active'
            ORDER BY c.created_at DESC
        ");
        $stmt->bind_param("i", $user_id);
    } else {
        $stmt = $db->prepare("
            SELECT c.*, u.full_name as teacher_name 
            FROM courses c 
            JOIN users u ON c.teacher_id = u.id 
            WHERE c.teacher_id = ? 
            ORDER BY c.created_at DESC
        ");
        $stmt->bind_param("i", $user_id);
    }
    
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get course materials
function getCourseMaterials($course_id) {
    $db = getDBConnection();
    
    $stmt = $db->prepare("
        SELECT m.*, u.full_name as uploaded_by_name 
        FROM materials m 
        JOIN users u ON m.uploaded_by = u.id 
        WHERE m.course_id = ? 
        ORDER BY m.uploaded_at DESC
    ");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Sanitize input
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Format date
function formatDate($date) {
    return date('M d, Y', strtotime($date));
}
?>
