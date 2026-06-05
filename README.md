# 🎓 AI LMS — Artificial Intelligence Learning Management System 

A full-featured Learning Management System with AI capabilities, built with PHP, MySQL, and Python (FastAPI).

---

## 📁 Project Structure

```
ai-lms/
├── ai-server/              # Python FastAPI AI backend
│   └── main.py             # AI endpoints (chatbot, MCQ, summarizer)
│
├── backend/                # PHP backend logic
│   ├── api/
│   │   ├── ai_request.php  # Handles AI API requests
│   │   └── logout.php      # Logout handler
│   ├── config/
│   │   └── database.php    # DB connection + AI server config
│   └── includes/
│       ├── auth.php        # Login, register, session management
│       └── functions.php   # Reusable helper functions
│
├── database/
│   └── schema.sql          # Full MySQL database schema
│
├── public/                 # Frontend (web root)
│   ├── index.php           # Home/landing page
│   ├── login.php           # Login page
│   ├── register.php        # Registration page
│   ├── assets/
│   │   ├── css/style.css   # Global styles
│   │   └── js/main.js      # Global scripts
│   ├── admin/
│   │   ├── dashboard.php   # Admin dashboard
│   │   └── manage_users.php
│   ├── teacher/
│   │   ├── dashboard.php   # Teacher dashboard (marks management)
│   │   └── generate_pdf.php # PDF report generator
│   ├── student/
│   │   ├── dashboard.php   # Student dashboard
│   │   ├── chatbot.php     # AI Chatbot
│   │   ├── mcq_generator.php  # AI MCQ Generator
│   │   └── pdf_summarizer.php # AI PDF Summarizer
│   └── uploads/            # User uploaded files
│
└── README.md               # This file
```

---

## ⚙️ Requirements

| Tool | Version |
|------|---------|
| XAMPP / WAMP | Latest |
| PHP | 7.4+ |
| MySQL | 5.7+ |
| Python | 3.8+ |
| pip packages | fastapi, uvicorn |

---

## 🚀 Installation & Setup

### Step 1 — Clone / Copy Project

Place the `ai-lms` folder inside your XAMPP `htdocs` directory:

```
C:\xampp\htdocs\ai-lms\
```

### Step 2 — Database Setup

1. Start **Apache** and **MySQL** from XAMPP Control Panel
2. Open **phpMyAdmin**: `http://localhost/phpmyadmin`
3. Click **Import** → Select `database/schema.sql` → Click **Go**

This will create the `ai_lms` database with all tables and default users.

### Step 3 — Configure Database (if needed)

Edit `backend/config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');        // Change if your MySQL has a password
define('DB_NAME', 'ai_lms');
define('AI_SERVER_URL', 'http://localhost:8000');
```

### Step 4 — Start Python AI Server

```bash
cd ai-lms/ai-server
pip install fastapi uvicorn
python main.py
```

The AI server runs at: `http://localhost:8000`

### Step 5 — Open the App

```
http://localhost/ai-lms/public/
```

---

## 👤 Default Login Accounts

| Role    | Username  | Password   |
|---------|-----------|------------|
| Admin   | admin     | admin123   |
| Teacher | teacher1  | teacher123 |
| Student | student1  | student123 |

> ⚠️ Change these passwords after first login in production.

---

## 🗄️ Database Tables

| Table | Description |
|-------|-------------|
| `users` | All users (admin, teacher, student) |
| `courses` | Courses created by teachers |
| `materials` | Study materials uploaded per course |
| `student_marks` | Student marks managed by teachers |
| `progress` | Student course progress tracking |
| `study_planner` | Student task/study planner |
| `quizzes` | AI-generated quizzes per course |
| `ai_logs` | Logs of all AI feature usage |

---

## ✨ Features

### 🔐 Authentication
- Secure login & registration with password hashing (`password_hash`)
- Role-based access: Admin / Teacher / Student
- Session management with auto-redirect

### 👨‍🏫 Teacher Panel
- Add student marks (Name, Subject, Mark, Total, Date, Remarks)
- Auto grade calculation (A+, A, B, C, D, F)
- Filter marks by student name or subject
- Delete any entry
- **Download PDF Report** — printable marks report with summary stats

### 👨‍🎓 Student Panel
- View enrolled courses and progress
- AI Chatbot for study help
- AI MCQ Generator from study text
- AI PDF Summarizer for uploaded materials

### 🤖 AI Features (requires Python server)
- **Chatbot** — Conversational study assistant
- **MCQ Generator** — Auto-generates multiple choice questions
- **PDF Summarizer** — Summarizes uploaded PDF documents

### 🛡️ Admin Panel
- Manage all users (activate/deactivate)
- View system-wide dashboard

---

## 🧩 API Endpoints (Python AI Server)

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/chatbot` | AI chat response |
| POST | `/api/summarize` | PDF text summarization |
| POST | `/api/generate-mcq` | MCQ question generation |

---

## 🔒 Security Notes

- All user inputs are sanitized with `htmlspecialchars` and `strip_tags`
- Passwords stored using PHP `password_hash()` (bcrypt)
- SQL queries use **prepared statements** (no raw queries)
- Role-based access enforced on every protected page

---

## 📄 PDF Report

Teachers can generate a PDF report from the dashboard:
- Go to **Teacher Dashboard**
- Add student marks
- Click **"📄 Download PDF Report"**
- Use browser **Print → Save as PDF**

---

## 🛠️ Troubleshooting

| Problem | Solution |
|---------|----------|
| Database connection error | Check `database.php` credentials, ensure MySQL is running |
| AI features not working | Make sure Python server is running on port 8000 |
| Login not working | Ensure `schema.sql` was imported correctly |
| Blank page | Enable PHP error display or check Apache error logs |

---

## 📝 License

This project is for educational purposes.

---

> Built with ❤️ using PHP, MySQL, Python FastAPI
#
