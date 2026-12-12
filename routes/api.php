<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\AITutorController;
use App\Http\Controllers\Api\V1\PastPaperController;
use App\Http\Controllers\Api\V1\SubjectController;
use App\Http\Controllers\Api\V1\MasteryController;
use App\Http\Controllers\Api\V1\ExamSessionController;
use App\Http\Controllers\Api\V1\RevisionPlanController;
use App\Http\Controllers\Api\V1\AnalyticsController;

/*
|--------------------------------------------------------------------------
| EduSmart AI — API Routes (v1)
|--------------------------------------------------------------------------
|
| All routes are prefixed with /api/v1 (configured in bootstrap/app.php).
| Authentication via Laravel Sanctum bearer tokens.
|
*/

// ── Public routes (no auth required) ──────────────────────────────────────────
Route::prefix('v1')->group(function () {

    // Health check
    Route::get('/health', fn () => response()->json([
        'status'  => 'ok',
        'service' => 'EduSmart AI API',
        'version' => '1.0.0',
    ]));

    // Auth
    Route::prefix('auth')->group(function () {
        Route::post('/register',       [AuthController::class, 'register']);
        Route::post('/login',          [AuthController::class, 'login']);
        Route::post('/forgot-password',[AuthController::class, 'forgotPassword']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);
        Route::post('/verify-email',   [AuthController::class, 'verifyEmail']);
        Route::get('/verify-email/{id}/{hash}', [AuthController::class, 'verifyEmail'])->name('verification.verify');
        Route::post('/resend-verification', [AuthController::class, 'resendVerification']);
    });

    // Public content (subjects, available exam types)
    Route::get('/subjects',      [SubjectController::class, 'publicIndex']);
    Route::get('/exam-systems',  fn () => response()->json([
        'data' => [
            ['id' => 'gce_ol',       'name' => 'GCE Ordinary Level',   'system' => 'Anglophone', 'lang' => 'en'],
            ['id' => 'gce_al',       'name' => 'GCE Advanced Level',   'system' => 'Anglophone', 'lang' => 'en'],
            ['id' => 'bepc',         'name' => 'BEPC',                 'system' => 'Francophone', 'lang' => 'fr'],
            ['id' => 'probatoire',   'name' => 'Probatoire',           'system' => 'Francophone', 'lang' => 'fr'],
            ['id' => 'baccalaureat', 'name' => 'Baccalauréat',         'system' => 'Francophone', 'lang' => 'fr'],
        ]
    ]));
});

// ── Authenticated routes ───────────────────────────────────────────────────────
Route::prefix('v1')->middleware(['auth:sanctum'])->group(function () {

    // Auth management
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Current user
    Route::get('/user',    [UserController::class, 'show']);
    Route::put('/user',    [UserController::class, 'update']);
    Route::delete('/user', [UserController::class, 'destroy']);

    // ── Student routes ─────────────────────────────────────────────────────────
    Route::middleware(['role:student'])->group(function () {

        // AI Tutor (rate-limited per user)
        Route::prefix('ai')->group(function () {
            Route::post('/chat',           [AITutorController::class, 'chat'])
                ->middleware('throttle:ai-tutor');
            Route::get('/conversations',   [AITutorController::class, 'conversations']);
            Route::get('/conversations/{id}', [AITutorController::class, 'conversation']);
            Route::delete('/conversations/{id}', [AITutorController::class, 'deleteConversation']);
        });

        // Past papers
        Route::get('/past-papers',       [PastPaperController::class, 'index']);
        Route::get('/past-papers/{id}',  [PastPaperController::class, 'show']);
        Route::get('/past-papers/{id}/download', [PastPaperController::class, 'download']);

        // Subjects
        Route::get('/subjects',          [SubjectController::class, 'index']);
        Route::get('/subjects/{id}',     [SubjectController::class, 'show']);

        // Phase 05: Knowledge Mastery Map
        Route::get('/mastery',                [MasteryController::class, 'index']);
        Route::get('/mastery/weak-topics',    [MasteryController::class, 'weakTopics']);
        Route::post('/mastery/{topicId}',     [MasteryController::class, 'updateTopic']);

        // Phase 05: Exam Simulator Sessions
        Route::get('/exams/history',          [ExamSessionController::class, 'history']);
        Route::post('/exams/submit',          [ExamSessionController::class, 'submit']);

        // Phase 05: Revision Planner
        Route::get('/revision-plan',              [RevisionPlanController::class, 'index']);
        Route::post('/revision-plan',             [RevisionPlanController::class, 'store']);
        Route::patch('/revision-plan/{id}/toggle',[RevisionPlanController::class, 'toggle']);
        Route::delete('/revision-plan/{id}',      [RevisionPlanController::class, 'destroy']);

        // Phase 05: Student Dashboard & Analytics
        Route::get('/analytics/dashboard',    [AnalyticsController::class, 'studentDashboard']);
    });

    // ── Academic Admin routes ──────────────────────────────────────────────────
    Route::middleware(['role:academic_admin'])->prefix('academic')->group(function () {

        // Past papers management
        Route::get('/past-papers',         [PastPaperController::class, 'adminIndex']);
        Route::post('/past-papers',        [PastPaperController::class, 'store']);
        Route::put('/past-papers/{id}',    [PastPaperController::class, 'update']);
        Route::delete('/past-papers/{id}', [PastPaperController::class, 'destroy']);
        Route::patch('/past-papers/{id}/publish', [PastPaperController::class, 'togglePublish']);

        // Subjects & curriculum
        Route::get('/subjects',    [SubjectController::class, 'adminIndex']);
        Route::post('/subjects',   [SubjectController::class, 'store']);
        Route::put('/subjects/{id}', [SubjectController::class, 'update']);
    });

    // ── Super Admin routes ─────────────────────────────────────────────────────
    Route::middleware(['role:super_admin'])->prefix('admin')->group(function () {

        // User management
        Route::get('/users',              [UserController::class, 'adminIndex']);
        Route::get('/users/{id}',         [UserController::class, 'adminShow']);
        Route::patch('/users/{id}/suspend', [UserController::class, 'suspend']);
        Route::patch('/users/{id}/activate', [UserController::class, 'activate']);
        Route::delete('/users/{id}',      [UserController::class, 'adminDestroy']);

        // Admin account management
        Route::get('/admins',             [UserController::class, 'listAdmins']);
        Route::post('/admins',            [UserController::class, 'createAdmin']);
        Route::delete('/admins/{id}',     [UserController::class, 'revokeAdmin']);

        // Platform stats
        Route::get('/stats',  [AnalyticsController::class, 'adminStats']);

        // AI usage monitoring
        Route::get('/ai/usage', [AITutorController::class, 'adminUsage']);
    });
});
