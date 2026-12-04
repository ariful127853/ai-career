# AI Career Platform — Production Readiness Audit Report

**Audit Date:** 2026-12-03  
**Scope:** Full-stack inspection of `ai-career/frontend` (React + Vite + TypeScript) and `ai-career/backend` (Laravel 12 + Sanctum + Eloquent + MySQL 8.0)  
**Status:** Phase 1 Audit Only — No code modified.

---

## 1. Current Architecture Summary

- **Frontend (`ai-career/frontend`):** React 18, Vite 6, TypeScript, Tailwind CSS, Lucide React, Recharts. Uses a single-page tab layout (`src/App.tsx`) and a fetch wrapper (`src/lib/api.ts`) storing a Sanctum Bearer token in `localStorage`.
- **Backend (`ai-career/backend`):** PHP 8.3, Laravel 12, Laravel Sanctum 4 (Bearer tokens), 12 API controllers (`app/Http/Controllers/API/`), 6 FormRequest classes, 2 API Resource classes, `OwnedResourcePolicy`, `EnsureUserRole` middleware, `AiCareerService`, and `CareerAnalysisService`.
- **Database (`ai-career/backend/database/migrations`):** 10 ordered migration files defining 48 domain tables + Laravel auth/session/token tables in MySQL 8.0 (`ai_career_db`).
- **Tests (`ai-career/backend/tests`):** 1 unit test + 3 feature tests (4 passing, 14 assertions).

---

## 2. What Already Works

- Student registration, login, admin login, and token-based `auth:sanctum` authentication.
- `OwnedResourcePolicy` protecting `Project`, `Certificate`, `CareerMemory`, `Roadmap`, `CvProfile`, `Portfolio`, `ChatConversation`, and `EvidenceFile`.
- `EnsureUserRole` middleware protecting `/api/admin/*` routes.
- Draft-first AI Career Memory extraction (`MemoryExtraction` -> `CareerMemory[status=draft]` -> `confirmMemory()` -> `CareerTimeline` + `StudentSkill`).
- Skill assessments with server-side scoring (`QuestionOption.is_correct` is `$hidden`).
- Career recommendations, skill gap analysis, learning roadmaps, CV snapshots, and job/internship matching.
- Private `local` disk storage for `EvidenceFile` downloads gated by `Gate::authorize('view', $evidenceFile)`.

---

## 3. Critical Issues (Must Fix Before Production)

| # | Area | Finding | Affected Files |
|---|---|---|---|
| C1 | **IDOR Vulnerability** | `evidence_file_id` is validated only with `exists:evidence_files,id`, without checking `user_id = Auth::id()`. Student A can attach Student B's private file ID to a chat message, project, or certificate. | `ChatController.php`, `StoreProjectRequest.php`, `StoreCertificateRequest.php` |
| C2 | **No API / Login Rate Limiting** | `/auth/login`, `/auth/admin/login`, `/auth/register`, AI extraction, and chat endpoints have no `throttle` middleware, exposing the app to brute-force attacks and AI cost/quota abuse. | `routes/api.php` |
| C3 | **Hardcoded Demo Credentials in Public UI** | `AuthPage.tsx` pre-fills `student@aicareer.edu` / `Student@12345` and `admin@aicareer.edu` / `Admin@12345` and displays them in a public box. | `frontend/src/pages/AuthPage.tsx` |
| C4 | **AI Silent Demo Fallback in Production** | `AiCareerService` defaults `AI_DEMO_MODE` to `true` and silently falls back to `[Demo Mode]` responses on live AI errors, which would return fake AI output to real users if an upstream API key fails. | `app/Services/AiCareerService.php`, `config/services.php` |
| C5 | **Missing `.gitignore` Files** | Neither `backend/` nor `frontend/` has a `.gitignore` verified for production repo safety (`.env`, `vendor/`, `node_modules/`, `mysql/` could be accidentally committed). | `ai-career/.gitignore`, `backend/.gitignore`, `frontend/.gitignore` |

---

## 4. High-Priority Issues

| # | Area | Finding | Affected Files |
|---|---|---|---|
| H1 | **Token Expiration & Active Check** | `config/sanctum.php` sets `'expiration' => null` (tokens live forever). `AuthController::adminLogin()` does not check `$user->is_active`. No password reset endpoints exist. | `config/sanctum.php`, `AuthController.php`, `routes/api.php` |
| H2 | **File Upload MIME & Error Handling** | `UploadEvidenceRequest` stores client-supplied `getClientMimeType()` instead of server-inspected `$file->getMimeType()`. `EvidenceFileController::download()` throws a 500 if a file is missing on disk. | `UploadEvidenceRequest.php`, `EvidenceFileController.php` |
| H3 | **Hardcoded Localhost CORS & Config** | `config/cors.php` hardcodes `'http://127.0.0.1:5173'` instead of reading a comma-separated `CORS_ALLOWED_ORIGINS` env var. `.env.example` defaults to `APP_ENV=local`, `APP_DEBUG=true`. | `config/cors.php`, `backend/.env.example` |
| H4 | **Frontend 401 & Error Handling** | `apiRequest()` in `src/lib/api.ts` does not handle `401 Unauthorized` (expired token) or Laravel `422` field validation errors. Several pages (`CareerMemoryPage`, `ChatAdvisorPage`, `ProfilePage`, `PortfolioAndCvPage`, `JobsAndAdminPage`) do not catch/display API errors in UI. | `frontend/src/lib/api.ts`, `frontend/src/App.tsx`, `frontend/src/pages/*.tsx` |
| H5 | **Security Headers & API Error Consistency** | No security headers middleware (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`). Exceptions on `/api/*` may return non-uniform payloads if not forced to JSON. | `bootstrap/app.php` |

---

## 5. Medium / Low Priority Issues

| # | Priority | Area | Finding |
|---|---|---|---|
| M1 | Medium | **Missing Pagination** | `AdminController::overview()` loads all students (`->get()`), and `JobOpportunityController::index()` / `CareerMemoryController::index()` return unpaginated collections. |
| M2 | Medium | **Database Indexes & Soft Deletes** | Add composite indexes on `career_memories(user_id, memory_type, status)`, `job_applications(user_id, created_at)`, and `notifications(user_id, created_at)` for production query speed. |
| M3 | Medium | **Automated Test Coverage** | Missing tests for 401 unauthorized access, login/API rate limiting, `evidence_file_id` IDOR, oversized/invalid file uploads, unauthorized file download, assessment scoring, roadmap updates, and AI context isolation. |
| M4 | Low | **Frontend Bundle Size & Mobile Nav** | Vite build outputs a 589 kB JS chunk (Recharts + Lucide); sidebar navigation in `App.tsx` is fixed `w-64` and needs a responsive mobile drawer/menu. |

---

## 6. Files Requiring Modification (Planned for Phases 2–10)

- **Backend Config & Bootstrap:** `backend/.env.example`, `backend/bootstrap/app.php`, `backend/config/cors.php`, `backend/config/sanctum.php`, `backend/config/services.php`, `backend/routes/api.php`
- **Backend Controllers & Requests:** `AuthController.php`, `ChatController.php`, `EvidenceFileController.php`, `AdminController.php`, `CareerMemoryController.php`, `JobOpportunityController.php`, `StoreProjectRequest.php`, `StoreCertificateRequest.php`, `UploadEvidenceRequest.php`
- **Backend Services & Middleware:** `AiCareerService.php`, new `SecurityHeadersMiddleware.php`
- **Backend Migrations & Tests:** New additive index migration in `database/migrations/`, expanded `tests/Feature/AiCareerPlatformTest.php`
- **Frontend:** `frontend/src/lib/api.ts`, `frontend/src/App.tsx`, `frontend/src/pages/AuthPage.tsx`, `frontend/src/pages/CareerMemoryPage.tsx`, `frontend/src/pages/ChatAdvisorPage.tsx`, `frontend/src/pages/ProfilePage.tsx`, `frontend/src/pages/PortfolioAndCvPage.tsx`, `frontend/src/pages/JobsAndAdminPage.tsx`
- **Repo & Docs:** `.gitignore`, `DEPLOYMENT_GUIDE.md`, `PRODUCTION_CHECKLIST.md`

---

## 7. Deployment Requirements

1. **Server:** Linux VPS (Ubuntu 24.04) or PaaS with PHP 8.3+, Composer, MySQL 8.0+, Node.js 20+, Nginx + PHP-FPM, Supervisor (optional for queues), and Certbot (HTTPS/SSL).
2. **Environment:** `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://api.yourdomain.com`, `FRONTEND_URL=https://yourdomain.com`, `CORS_ALLOWED_ORIGINS=https://yourdomain.com`, `AI_DEMO_MODE=false`, real `AI_API_KEY`, and `VITE_API_URL=https://api.yourdomain.com/api`.
3. **Database:** Fresh MySQL 8 database migrated via `php artisan migrate --force` and initial admin account provisioned safely via environment/CLI command (not hardcoded demo passwords).
