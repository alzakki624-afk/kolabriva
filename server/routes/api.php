<?php

use App\Http\Controllers\Api\AIController;
use App\Http\Controllers\Api\TaskPlanController;
use App\Http\Controllers\Api\ProjectWorkflowController;
use App\Http\Controllers\Api\PublicPortfolioController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\BlockController;
use App\Http\Controllers\Api\ProjectDecisionController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\MatchingController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PeopleController;
use App\Http\Controllers\Api\PortfolioController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProfileAvatarController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\WorkspaceController;
use App\Http\Middleware\EnsureTenantContext;
use App\Http\Controllers\Api\AppearanceController;
use Illuminate\Http\Request;
use App\Http\Controllers\ReadinessController;
use Illuminate\Support\Facades\Route;

Route::pattern('publicId', '[0-9a-fA-F]{8}(?:-[0-9a-fA-F]{4}){3}-[0-9a-fA-F]{12}');
Route::pattern('applicationId', '[0-9a-fA-F]{8}(?:-[0-9a-fA-F]{4}){3}-[0-9a-fA-F]{12}');
foreach (['userId', 'connectionId', 'taskId', 'id'] as $parameter) {
    Route::pattern($parameter, '[0-9]{1,18}');
}
Route::get('/ready', ReadinessController::class);

Route::middleware(['auth:sanctum', 'verified', 'throttle:api', EnsureTenantContext::class])->group(function () {
    Route::get('/dashboard', DashboardController::class);
    Route::get('/user', function (Request $request) {
        $user = $request->user()->load('profile');
        $profile = $user->profile;
        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar_url' => $profile?->avatar_url,
            'faculty' => $profile?->faculty,
            'study_program' => $profile?->study_program,
            'semester' => $profile?->semester,
            'bio' => $profile?->bio,
            'skills' => $profile?->skills ?? [],
            'interests' => $profile?->interests ?? [],
            'visibility' => $profile?->visibility ?? 'tenant',
            'availability' => $profile?->availability ?? [],
            'can_moderate' => $user->canModerate(),
            'can_administer' => $user->canAdminister(),
        ]);
    });
    Route::get('/preferences', [AppearanceController::class, 'show']);
    Route::put('/preferences', [AppearanceController::class, 'update']);
    Route::patch('/profile', [ProfileController::class, 'update']);
    Route::delete('/profile/avatar', [ProfileAvatarController::class, 'destroy'])->middleware('throttle:avatar-write');

    Route::middleware('campus.module:explore')->group(function () {
        Route::get('/projects', [ProjectController::class, 'index']);
        Route::post('/projects/{publicId}/apply', [ProjectController::class, 'apply'])->middleware('throttle:project-write');
    });

    Route::middleware('campus.module:projects')->group(function () {
        Route::post('/projects', [ProjectController::class, 'store'])->middleware('throttle:project-write');
        Route::post('/project-drafts', [ProjectWorkflowController::class, 'draft'])->middleware('throttle:project-write');
        Route::patch('/projects/{publicId}/draft', [ProjectWorkflowController::class, 'draft'])->middleware('throttle:project-write');
        Route::post('/projects/{publicId}/publish', [ProjectWorkflowController::class, 'publish'])->middleware('throttle:project-write');
        Route::post('/projects/{publicId}/stage', [ProjectWorkflowController::class, 'transition'])->middleware('throttle:project-write');
        Route::get('/projects/mine', [ProjectController::class, 'myProjects']);
        Route::post('/projects/{publicId}/invite', [ProjectController::class, 'inviteMember'])->middleware('throttle:project-write');
        Route::post('/projects/{publicId}/accept-invitation', [ProjectController::class, 'acceptInvitation'])->middleware('throttle:project-write');
        Route::post('/projects/{publicId}/complete', [ProjectController::class, 'complete'])->middleware('throttle:project-write');
        Route::post('/applications/{applicationId}/accept', [ProjectController::class, 'acceptApplication'])->middleware('throttle:project-write');
        Route::post('/applications/{applicationId}/decline', [ProjectDecisionController::class, 'declineApplication'])->middleware('throttle:project-write');
        Route::post('/projects/{publicId}/decline-invitation', [ProjectDecisionController::class, 'declineInvitation'])->middleware('throttle:project-write');
        Route::post('/projects/{publicId}/tasks', [WorkspaceController::class, 'createTask'])->middleware('throttle:project-write');
        Route::post('/projects/{publicId}/task-plan/apply', [TaskPlanController::class, 'apply'])->middleware('throttle:project-write')->middleware('campus.module:ai');
        Route::patch('/tasks/{taskId}', [WorkspaceController::class, 'updateTask'])->middleware('throttle:project-write');
        Route::post('/projects/{publicId}/comments', [WorkspaceController::class, 'comment'])->middleware('throttle:project-write');
    });

    Route::middleware('campus.module:explore,projects')->group(function () {
        Route::get('/projects/{publicId}', [ProjectController::class, 'show']);
    });

    Route::middleware('campus.module:people')->group(function () {
        Route::get('/people', [PeopleController::class, 'index']);
        Route::get('/people/{userId}', [PeopleController::class, 'show']);
        Route::post('/people/{userId}/connect', [PeopleController::class, 'connect'])->middleware('throttle:project-write');
        Route::post('/connections/{connectionId}/accept', [PeopleController::class, 'accept'])->middleware('throttle:project-write');
        Route::get('/connections', [PeopleController::class, 'connections']);
        Route::delete('/connections/{connectionId}', [PeopleController::class, 'disconnect'])->middleware('throttle:project-write');
    });

    Route::get('/blocks', [BlockController::class, 'index']);
    Route::post('/people/{userId}/block', [BlockController::class, 'store'])->middleware('throttle:project-write');
    Route::delete('/people/{userId}/block', [BlockController::class, 'destroy'])->middleware('throttle:project-write');
    Route::get('/reports', [ReportController::class, 'index']);
    Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:report');
    Route::get('/moderation/reports', [ReportController::class, 'queue']);
    Route::patch('/moderation/reports/{publicId}', [ReportController::class, 'review'])->middleware('throttle:project-write');

    Route::middleware('campus.module:portfolio')->group(function () {
        Route::get('/portfolio', [PortfolioController::class, 'index']);
        Route::post('/portfolio', [PortfolioController::class, 'store']);
        Route::patch('/portfolio/{publicId}', [PortfolioController::class, 'visibility']);
    });

    Route::middleware('campus.module:notifications')->group(function () {
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::patch('/notifications/{id}/read', [NotificationController::class, 'markRead']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    });

    Route::middleware('campus.module:ai')->group(function () {
        Route::get('/ai/conversations', [AIController::class, 'index']);
        Route::delete('/ai/conversations/{publicId}', [AIController::class, 'destroy'])->middleware('throttle:project-write');
    });
});
Route::post('/profile/avatar', [ProfileAvatarController::class, 'store'])->middleware(['auth:sanctum', 'verified', 'throttle:avatar-write']);
Route::post('/ai/chat', [AIController::class, 'chat'])->middleware(['auth:sanctum', 'verified', 'throttle:api', 'throttle:ai'])->middleware('campus.module:ai');
Route::post('/projects/{publicId}/task-plan', [TaskPlanController::class, 'generate'])
    ->middleware(['auth:sanctum', 'verified', 'throttle:api', 'throttle:ai', 'throttle:task-plan'])->middleware('campus.module:projects')->middleware('campus.module:ai');
Route::get('/projects/{publicId}/candidates', [MatchingController::class, 'projectCandidates'])
    ->middleware(['auth:sanctum', 'verified', 'throttle:api'])->middleware('campus.module:projects');
Route::post('/public/portfolio/{publicId}', PublicPortfolioController::class)
    ->withoutMiddleware(\Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class)
    ->middleware('throttle:30,1');

require __DIR__.'/site-console.php';
