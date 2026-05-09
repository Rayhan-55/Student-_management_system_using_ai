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
    <title>MCQ Generator - AI LMS</title>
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
            <h1 class="card-header">❓ AI MCQ Generator</h1>
            <p class="card-subtitle">Generate practice questions from any text using AI</p>

            <form id="mcqForm">
                <div class="form-group">
                    <label class="form-label">Enter Text or Paste Study Material</label>
                    <textarea id="inputText" class="form-control" rows="8" required placeholder="Paste your study material here..."></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Number of Questions</label>
                    <select id="numQuestions" class="form-control">
                        <option value="3">3 Questions</option>
                        <option value="5" selected>5 Questions</option>
                        <option value="10">10 Questions</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary" id="generateBtn">
                    Generate MCQs
                </button>
            </form>

            <div id="loadingIndicator" style="display: none; text-align: center; margin-top: 2rem;">
                <div class="spinner"></div>
                <p>AI is generating questions... Please wait.</p>
            </div>

            <div id="mcqResults" style="display: none; margin-top: 2rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 class="card-header" style="margin: 0;">📝 Generated Questions</h3>
                    <button class="btn btn-success btn-sm" id="checkAnswersBtn">Check Answers</button>
                </div>
                <div id="questionsContainer"></div>
                <div id="scoreDisplay" style="display: none; margin-top: 1.5rem; padding: 1.5rem; background: var(--light); border-radius: 8px; text-align: center;">
                    <h2 id="scoreText"></h2>
                </div>
            </div>
        </div>
    </div>

    <script>
        const mcqForm = document.getElementById('mcqForm');
        const inputText = document.getElementById('inputText');
        const numQuestions = document.getElementById('numQuestions');
        const loadingIndicator = document.getElementById('loadingIndicator');
        const mcqResults = document.getElementById('mcqResults');
        const questionsContainer = document.getElementById('questionsContainer');
        const checkAnswersBtn = document.getElementById('checkAnswersBtn');
        const scoreDisplay = document.getElementById('scoreDisplay');
        const scoreText = document.getElementById('scoreText');
        const generateBtn = document.getElementById('generateBtn');

        let generatedQuestions = [];
        let userAnswers = {};

        mcqForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const text = inputText.value.trim();
            if (!text) {
                alert('Please enter some text');
                return;
            }

            loadingIndicator.style.display = 'block';
            mcqResults.style.display = 'none';
            scoreDisplay.style.display = 'none';
            generateBtn.disabled = true;

            try {
                const response = await fetch('../../backend/api/ai_request.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'generate_mcq',
                        text: text,
                        num_questions: parseInt(numQuestions.value)
                    })
                });

                const data = await response.json();

                if (data.success && data.questions.length > 0) {
                    generatedQuestions = data.questions;
                    displayQuestions(data.questions);
                    mcqResults.style.display = 'block';
                } else {
                    alert('Failed to generate questions. Please try with different text.');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Failed to connect to AI server. Please ensure the Python server is running.');
            }

            loadingIndicator.style.display = 'none';
            generateBtn.disabled = false;
        });

        function displayQuestions(questions) {
            questionsContainer.innerHTML = '';
            userAnswers = {};

            questions.forEach((q, index) => {
                const questionDiv = document.createElement('div');
                questionDiv.className = 'card';
                questionDiv.style.marginBottom = '1.5rem';

                let optionsHTML = '';
                q.options.forEach((opt) => {
                    const optionLetter = opt.charAt(0);
                    optionsHTML += `
                        <div style="margin-bottom: 0.5rem;">
                            <label style="cursor: pointer; display: block; padding: 0.75rem; background: var(--light); border-radius: 8px; transition: background 0.3s;">
                                <input type="radio" name="question_${index}" value="${optionLetter}" style="margin-right: 0.5rem;">
                                ${opt}
                            </label>
                        </div>
                    `;
                });

                questionDiv.innerHTML = `
                    <h4 style="margin-bottom: 1rem;">Question ${index + 1}: ${q.question}</h4>
                    ${optionsHTML}
                    <div class="explanation" style="display: none; margin-top: 1rem; padding: 1rem; background: #e0f2fe; border-left: 4px solid #0284c7; border-radius: 4px;">
                        <strong>Correct Answer: ${q.correct_answer}</strong><br>
                        <em>${q.explanation}</em>
                    </div>
                `;

                questionsContainer.appendChild(questionDiv);

                // Add event listeners for radio buttons
                questionDiv.querySelectorAll('input[type="radio"]').forEach(radio => {
                    radio.addEventListener('change', () => {
                        userAnswers[index] = radio.value;
                    });
                });
            });
        }

        checkAnswersBtn.addEventListener('click', () => {
            let correct = 0;
            const total = generatedQuestions.length;

            generatedQuestions.forEach((q, index) => {
                const userAnswer = userAnswers[index];
                const correctAnswer = q.correct_answer.charAt(0);
                
                if (userAnswer === correctAnswer) {
                    correct++;
                }

                // Show explanation
                const explanationDiv = questionsContainer.children[index].querySelector('.explanation');
                explanationDiv.style.display = 'block';

                // Highlight selected answer
                const radios = questionsContainer.children[index].querySelectorAll('input[type="radio"]');
                radios.forEach(radio => {
                    const label = radio.parentElement;
                    if (radio.value === correctAnswer) {
                        label.style.background = '#d1fae5';
                        label.style.borderLeft = '4px solid #10b981';
                    } else if (radio.value === userAnswer && userAnswer !== correctAnswer) {
                        label.style.background = '#fee2e2';
                        label.style.borderLeft = '4px solid #ef4444';
                    }
                    radio.disabled = true;
                });
            });

            const percentage = Math.round((correct / total) * 100);
            scoreText.innerHTML = `
                You scored <strong style="font-size: 2rem; color: var(--primary);">${correct}/${total}</strong><br>
                (${percentage}%)
            `;
            scoreDisplay.style.display = 'block';
            checkAnswersBtn.disabled = true;
        });
    </script>
</body>
</html>
