# AI Career — Personal Career Growth & Digital Portfolio Platform

**Stack:** React.js + Vite + TypeScript + Tailwind CSS + Lucide React + Recharts | PHP 8.3+ + Laravel 12 + Sanctum + Eloquent ORM | MySQL 8+

---

## 1. Architecture Overview

- **Frontend (`frontend/`):** React 18 SPA built with Vite + TypeScript. Communicates with the Laravel API via `VITE_API_URL` (`src/lib/api.ts`) using Sanctum Bearer tokens, automatic `401` session expiration handling, and mobile-responsive navigation (`src/App.tsx`).
- **Backend (`backend/`):** Laravel 12 REST API with `SecurityHeadersMiddleware`, rate-limited auth/AI/upload routes (`routes/api.php`), `OwnedResourcePolicy` for strict student data isolation, `AiCareerService` (draft-first extraction & isolated advisor context), and `CareerAnalysisService`.
- **Database (`backend/database/migrations/`):** 13 ordered MySQL migrations (48 domain tables + Sanctum/session/cache tables + composite production indexes).

---

## 2. Security & Authentication

- **Sanctum Bearer Tokens:** Configurable token expiration via `SANCTUM_EXPIRATION` (default `1440` minutes = 24 hours).
- **Role Separation:** `EnsureUserRole` middleware (`role:admin`) protects all `/api/admin/*` endpoints. `adminLogin` verifies both `role === 'admin'` and `is_active === true`.
- **IDOR Prevention:** `OwnedResourcePolicy` + scoped `Rule::exists('evidence_files', 'id')->where('user_id', ...)` prevent cross-student access to files, projects, certificates, chat conversations, roadmaps, and memories.
- **Password Reset:** `POST /api/auth/forgot-password` and `POST /api/auth/reset-password` using hashed tokens in `password_reset_tokens` with 60-minute expiry.
- **Rate Limiting:** `throttle:15,1` on auth/password reset, `throttle:20,1` on AI extraction & file uploads, `throttle:30,1` on AI chat, `throttle:120,1` on authenticated API routes.
- **File Security:** `UploadEvidenceRequest` enforces `pdf,png,jpg,jpeg,webp,txt` with server-inspected MIME types (`$file->getMimeType()`), UUID filenames, private `local` disk storage, and authorized streaming downloads.
- **Security Headers & CORS:** `SecurityHeadersMiddleware` sets `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, and `Strict-Transport-Security` (HTTPS/production). `config/cors.php` uses `CORS_ALLOWED_ORIGINS` (no wildcard `*`).

---

## 3. Database Schema & Migrations

13 ordered MySQL migrations in `backend/database/migrations/`:
- `000001`–`000010`: 48 domain tables (`users`, `admins`, `student_profiles`, `education`, `experiences`, `languages`, `skill_categories`, `skills`, `student_skills`, `skill_assessments`, `assessment_questions`, `question_options`, `assessment_results`, `careers`, `career_skills`, `career_recommendations`, `skill_gaps`, `roadmaps`, `roadmap_steps`, `courses`, `student_courses`, `evidence_files`, `memory_extractions`, `career_memories`, `memory_confirmations`, `career_timeline`, `chat_conversations`, `chat_messages`, `chat_attachments`, `projects`, `project_technologies`, `certificates`, `achievements`, `research_activities`, `cv_profiles`, `cv_versions`, `portfolios`, `portfolio_sections`, `jobs`, `job_skills`, `job_matches`, `internships`, `job_applications`, `interview_records`, `notifications`, `project_teams`, `team_members`, `team_invitations`).
- `000011_add_production_indexes.php`: Composite indexes on `career_memories(user_id, memory_type, status)`, `job_applications(user_id, created_at)`, and `notifications(user_id, created_at)`.
- `000012_create_cache_tables.php`: Creates the `cache` and `cache_locks` tables for database-backed caching and cache locking.
- `000013_extend_chat_tables_for_context.php`: Adds conversation summaries and associates chat messages with users, including a foreign key and a composite index.
---

## 4. Environment, Deployment, Backup & Testing

- **Production Deployment:** See [DEPLOYMENT_GUIDE.md](../DEPLOYMENT_GUIDE.md)
- **Backup & Recovery:** See [BACKUP_AND_RECOVERY.md](../BACKUP_AND_RECOVERY.md)
- **Production Audit & Checklist:** See [PRODUCTION_READINESS_REPORT.md](../PRODUCTION_READINESS_REPORT.md) and [PRODUCTION_CHECKLIST.md](../PRODUCTION_CHECKLIST.md)
- **Health Check:** `GET /api/health` verifies application availability and MySQL database connectivity.
- **Automated Tests:** Run `php artisan test` in `backend/` and `npm run build` in `frontend/`.
- **Development Seeding (Local/Testing Only):** `php artisan migrate --seed` creates local test accounts (`student@aicareer.edu`, `admin@aicareer.edu`) for development only — never run `DatabaseSeeder` with test credentials in production.
