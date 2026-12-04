# AI Career — Personal Career Growth & Digital Portfolio Platform

A full-stack university capstone platform built with **React + Vite + TypeScript + Tailwind CSS** and **PHP 8.3 + Laravel 12 + Sanctum + Eloquent ORM + MySQL 8.0**.

---

## Key Features

- **Authentication & Role Isolation:** Student registration, login, admin login, password reset, Laravel Sanctum token expiration, and rate limiting.
- **Student Data Privacy & Security:** Strict ownership policies (`OwnedResourcePolicy`, `ChatConversationPolicy`), IDOR protection, server-inspected file MIME validation, and private file downloads.
- **AI Career Memory (Draft → Confirm Workflow):** Extracts skills, projects, and certificates from student narratives into **Pending Drafts** first; promotes to **Official Confirmed Career Memory** and **Career Timeline** only after student confirmation.
- **AI Career Advisor Chat:** Persistent ChatGPT-style multi-turn conversations stored in MySQL (`chat_conversations`, `chat_messages`), grounded in the student's confirmed Career Memory, skills, projects, certificates, and recent conversation history.
- **Skill Assessments & Career Fit:** Server-scored skill quizzes, automated `student_skills` updates, career match percentages, and skill gap analysis.
- **Learning Roadmaps & CV/Portfolio:** Personalized step-by-step roadmaps with progress tracking, versioned CV snapshots, and shareable public digital portfolios.
- **Jobs & Admin Console:** Skill-matched job/internship listings, application tracking, and admin management (platform stats, job CRUD, student account activation/deactivation).

---

## Tech Stack

- **Frontend:** React 18, Vite 6, TypeScript, Tailwind CSS, Lucide React, Recharts
- **Backend:** PHP 8.3+, Laravel 12, Laravel Sanctum, Eloquent ORM
- **Database:** MySQL 8.0+ (48+ domain tables)
- **CI & Testing:** PHPUnit (`php artisan test`), TypeScript + Vite (`npm run build`), GitHub Actions (`.github/workflows/ci.yml`)

---

## Project Structure

```text
ai-career/
├── backend/                  # Laravel 12 REST API & MySQL migrations/models
├── frontend/                 # React + Vite + TypeScript SPA
├── docs/README.md            # Schema, ER diagram, and API reference
├── DEPLOYMENT_GUIDE.md       # Ubuntu/Nginx/PHP-FPM/MySQL/SSL production guide
├── BACKUP_AND_RECOVERY.md    # Daily MySQL & private storage backup policy
├── PRODUCTION_READINESS_REPORT.md
└── PRODUCTION_CHECKLIST.md
```

---

## Local Setup

### 1. Backend (Laravel + MySQL)
```bash
cd backend
cp .env.example .env
composer install
php artisan key:generate
# Set DB_* and AI_API_KEY in .env, then:
php artisan migrate --seed
php artisan test
php artisan serve
```

### 2. Frontend (React + Vite)
```bash
cd frontend
cp .env.example .env
npm install
npm run dev
```

---

## Team Collaboration (Fork & Pull Request Workflow)

1. Each team member **forks** the main repository to their own GitHub account.
2. Clone your fork and configure your Git author identity:
   ```bash
   git clone https://github.com/<your-username>/ai-career.git
   git config user.name "Your Name"
   git config user.email "your-github-email@example.com"
   ```
3. Create a feature branch, commit your changes, push to your fork, and open a **Pull Request** into `main`.
