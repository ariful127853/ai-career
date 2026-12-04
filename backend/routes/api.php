<?php

use App\Http\Controllers\API\AdminController;
use App\Http\Controllers\API\AssessmentController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\CareerAnalysisController;
use App\Http\Controllers\API\CareerMemoryController;
use App\Http\Controllers\API\ChatController;
use App\Http\Controllers\API\CvPortfolioController;
use App\Http\Controllers\API\DashboardController;
use App\Http\Controllers\API\EvidenceFileController;
use App\Http\Controllers\API\JobOpportunityController;
use App\Http\Controllers\API\PortfolioAssetController;
use App\Http\Controllers\API\ProfileController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Production-safe Health Check (verifies app + DB connectivity without leaking secrets)
Route::get('/health', function () {
    try {
        DB::connection()->getPdo();

        return response()->json([
            'status' => 'ok',
            'service' => 'AI Career API',
            'database' => 'connected',
        ]);
    } catch (\Throwable) {
        return response()->json([
            'status' => 'degraded',
            'service' => 'AI Career API',
            'database' => 'unavailable',
        ], 503);
    }
});

// Public Authentication & Public Portfolio Routes (Rate-limited)
Route::middleware('throttle:15,1')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/admin/login', [AuthController::class, 'adminLogin']);
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);
});

Route::middleware('throttle:60,1')->get('/portfolios/public/{slug}', [CvPortfolioController::class, 'publicPortfolio']);

// Protected Student & Admin Routes (Laravel Sanctum + Rate Limiting)
Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Student Profile, Education, Experience, Languages
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::post('/profile/education', [ProfileController::class, 'storeEducation']);
    Route::delete('/profile/education/{id}', [ProfileController::class, 'destroyEducation']);
    Route::post('/profile/experiences', [ProfileController::class, 'storeExperience']);
    Route::delete('/profile/experiences/{id}', [ProfileController::class, 'destroyExperience']);
    Route::post('/profile/languages', [ProfileController::class, 'storeLanguage']);
    Route::delete('/profile/languages/{id}', [ProfileController::class, 'destroyLanguage']);

    // AI Career Memory (Draft Extraction -> Student Confirmation)
    Route::get('/career-memories', [CareerMemoryController::class, 'index']);
    Route::middleware('throttle:20,1')->post('/career-memories/extract', [CareerMemoryController::class, 'extract']);
    Route::post('/career-memories/{careerMemory}/confirm', [CareerMemoryController::class, 'confirm']);
    Route::delete('/career-memories/{careerMemory}', [CareerMemoryController::class, 'destroy']);

    // AI Career Chatbot (Persistent MySQL Conversations)
    Route::get('/conversations', [ChatController::class, 'index']);
    Route::post('/conversations', [ChatController::class, 'store']);
    Route::get('/conversations/{conversation}', [ChatController::class, 'show']);
    Route::delete('/conversations/{conversation}', [ChatController::class, 'destroy']);
    Route::get('/conversations/{conversation}/messages', [ChatController::class, 'messages']);
    Route::middleware('throttle:30,1')->post('/conversations/{conversation}/messages', [ChatController::class, 'sendMessage']);

    Route::get('/chat/conversations', [ChatController::class, 'index']);
    Route::post('/chat/conversations', [ChatController::class, 'store']);
    Route::get('/chat/conversations/{conversation}', [ChatController::class, 'show']);
    Route::delete('/chat/conversations/{conversation}', [ChatController::class, 'destroy']);
    Route::get('/chat/conversations/{conversation}/messages', [ChatController::class, 'messages']);
    Route::middleware('throttle:30,1')->post('/chat/conversations/{conversation}/messages', [ChatController::class, 'sendMessage']);

    // Skill Assessments
    Route::get('/assessments', [AssessmentController::class, 'index']);
    Route::get('/assessments/{assessment}', [AssessmentController::class, 'show']);
    Route::post('/assessments/{assessment}/submit', [AssessmentController::class, 'submit']);

    // Career Recommendations, Skill Gaps, Roadmaps, Courses
    Route::get('/careers/recommendations', [CareerAnalysisController::class, 'recommendations']);
    Route::post('/careers/analyze', [CareerAnalysisController::class, 'analyze']);
    Route::get('/roadmaps', [CareerAnalysisController::class, 'roadmaps']);
    Route::post('/roadmaps/generate', [CareerAnalysisController::class, 'generateRoadmap']);
    Route::patch('/roadmap-steps/{step}', [CareerAnalysisController::class, 'updateStepStatus']);
    Route::post('/courses/enroll', [CareerAnalysisController::class, 'enrollCourse']);

    // Portfolio Assets (Projects, Certificates, Achievements)
    Route::get('/projects', [PortfolioAssetController::class, 'projects']);
    Route::post('/projects', [PortfolioAssetController::class, 'storeProject']);
    Route::delete('/projects/{project}', [PortfolioAssetController::class, 'destroyProject']);
    Route::get('/certificates', [PortfolioAssetController::class, 'certificates']);
    Route::post('/certificates', [PortfolioAssetController::class, 'storeCertificate']);
    Route::delete('/certificates/{certificate}', [PortfolioAssetController::class, 'destroyCertificate']);
    Route::get('/achievements', [PortfolioAssetController::class, 'achievements']);
    Route::post('/achievements', [PortfolioAssetController::class, 'storeAchievement']);

    // CV Builder & Digital Portfolio
    Route::get('/cvs', [CvPortfolioController::class, 'cvIndex']);
    Route::post('/cvs', [CvPortfolioController::class, 'storeCv']);
    Route::post('/cvs/{cvProfile}/versions', [CvPortfolioController::class, 'generateCvVersion']);
    Route::get('/portfolio', [CvPortfolioController::class, 'myPortfolio']);
    Route::put('/portfolio', [CvPortfolioController::class, 'updatePortfolio']);

    // Jobs, Internships, Applications
    Route::get('/opportunities', [JobOpportunityController::class, 'index']);
    Route::post('/opportunities/apply', [JobOpportunityController::class, 'apply']);
    Route::patch('/applications/{application}', [JobOpportunityController::class, 'updateApplicationStatus']);

    // Private Evidence File Storage
    Route::get('/evidence-files', [EvidenceFileController::class, 'index']);
    Route::middleware('throttle:20,1')->post('/evidence-files', [EvidenceFileController::class, 'store']);
    Route::get('/evidence-files/{evidenceFile}/download', [EvidenceFileController::class, 'download']);
    Route::delete('/evidence-files/{evidenceFile}', [EvidenceFileController::class, 'destroy']);

    // Admin Routes
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/overview', [AdminController::class, 'overview']);
        Route::patch('/users/{user}/toggle-status', [AdminController::class, 'toggleUserStatus']);
        Route::post('/careers', [AdminController::class, 'storeCareer']);
        Route::post('/jobs', [AdminController::class, 'storeJob']);
        Route::patch('/jobs/{job}', [AdminController::class, 'updateJob']);
        Route::delete('/jobs/{job}', [AdminController::class, 'destroyJob']);
    });
});
