<?php
require_once '../../backend/includes/auth.php';
requireRole('student');
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Chatbot Tutor - AI LMS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-container">
            <div class="logo">🎓 AI LMS</div>
            <ul class="nav-links">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="chatbot.php">AI Tutor</a></li>
                <li><a href="pdf_summarizer.php">PDF Summarizer</a></li>
                <li><a href="mcq_generator.php">MCQ Generator</a></li>
                <li><a href="../../backend/api/logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <h1 class="card-header">🤖 AI Chatbot Tutor</h1>
            <p class="card-subtitle">Ask me anything about your studies! Powered by Llama 3.1</p>

            <div class="chat-container">
                <div class="chat-messages" id="chatMessages">
                    <div class="chat-message ai">
                        <strong>AI Tutor:</strong><br>
                        Hello! 👋 I'm your AI learning assistant. I'm here to help you with:
                        <ul style="margin-top: 0.5rem; margin-left: 1.5rem;">
                            <li>Answering academic questions</li>
                            <li>Explaining complex topics</li>
                            <li>Study tips and strategies</li>
                            <li>Homework help</li>
                        </ul>
                        How can I help you today?
                    </div>
                </div>

                <div class="chat-input-container">
                    <input 
                        type="text" 
                        class="chat-input" 
                        id="messageInput" 
                        placeholder="Type your question here..."
                        autocomplete="off"
                    >
                    <button class="btn btn-primary" id="sendBtn">Send</button>
                </div>
            </div>

            <div id="loadingIndicator" style="display: none; text-align: center; margin-top: 1rem;">
                <div class="spinner"></div>
                <p>AI is thinking...</p>
            </div>
        </div>

        <!-- Quick Questions -->
        <div class="card">
            <h3 class="card-header">💡 Quick Start Questions</h3>
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <button class="btn btn-secondary btn-sm quick-question">Explain photosynthesis</button>
                <button class="btn btn-secondary btn-sm quick-question">What is calculus?</button>
                <button class="btn btn-secondary btn-sm quick-question">How to write an essay?</button>
                <button class="btn btn-secondary btn-sm quick-question">Study tips for exams</button>
            </div>
        </div>
    </div>

    <script>
        const chatMessages = document.getElementById('chatMessages');
        const messageInput = document.getElementById('messageInput');
        const sendBtn = document.getElementById('sendBtn');
        const loadingIndicator = document.getElementById('loadingIndicator');
        
        let conversationHistory = [];

        // Send message
        async function sendMessage() {
            const message = messageInput.value.trim();
            if (!message) return;

            // Add user message to chat
            addMessage(message, 'user');
            messageInput.value = '';

            // Show loading
            loadingIndicator.style.display = 'block';
            sendBtn.disabled = true;

            try {
                // Call AI server via PHP backend
                const response = await fetch('../../backend/api/ai_request.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'chatbot',
                        message: message,
                        history: conversationHistory
                    })
                });

                const data = await response.json();

                if (data.success) {
                    addMessage(data.response, 'ai');
                    
                    // Update history
                    conversationHistory.push({role: 'user', content: message});
                    conversationHistory.push({role: 'assistant', content: data.response});
                    
                    // Keep only last 10 messages
                    if (conversationHistory.length > 10) {
                        conversationHistory = conversationHistory.slice(-10);
                    }
                } else {
                    addMessage('Sorry, I encountered an error. Please try again.', 'ai');
                }
            } catch (error) {
                console.error('Error:', error);
                addMessage('Sorry, I could not connect to the AI server. Please make sure the Python server is running.', 'ai');
            }

            loadingIndicator.style.display = 'none';
            sendBtn.disabled = false;
        }

        function addMessage(text, sender) {
            const messageDiv = document.createElement('div');
            messageDiv.className = `chat-message ${sender}`;
            
            if (sender === 'ai') {
                messageDiv.innerHTML = `<strong>AI Tutor:</strong><br>${text.replace(/\n/g, '<br>')}`;
            } else {
                messageDiv.innerHTML = `<strong>You:</strong><br>${text}`;
            }
            
            chatMessages.appendChild(messageDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // Event listeners
        sendBtn.addEventListener('click', sendMessage);
        messageInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') sendMessage();
        });

        // Quick questions
        document.querySelectorAll('.quick-question').forEach(btn => {
            btn.addEventListener('click', () => {
                messageInput.value = btn.textContent;
                sendMessage();
            });
        });
    </script>
</body>
</html>
