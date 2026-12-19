<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HouseholdController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\TrialController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\ChurnController;
use App\Http\Controllers\KnowledgeSearchController;
use App\Http\Controllers\LineChatController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

// 認証不要のルート
Route::post('/auth/login', [AuthController::class, 'login']);

// 認証必要のルート
Route::middleware(['auth.jwt'])->group(function () {
    // 認証
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);

    // 経営ダッシュボード
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // 世帯
    Route::get('/households', [HouseholdController::class, 'index']);
    Route::post('/households', [HouseholdController::class, 'store']);
    Route::get('/households/{id}', [HouseholdController::class, 'show']);
    Route::put('/households/{id}', [HouseholdController::class, 'update']);
    Route::post('/households/{id}/contacts', [HouseholdController::class, 'addContact']);
    Route::post('/households/{id}/tasks', [HouseholdController::class, 'addTask']);

    // リード管理
    Route::get('/leads', [LeadController::class, 'index']);
    Route::post('/leads', [LeadController::class, 'store']);
    Route::put('/leads/{id}', [LeadController::class, 'update']);
    Route::delete('/leads/{id}', [LeadController::class, 'destroy']);

    // 体験・入塾手続き
    Route::get('/trials', [TrialController::class, 'index']);
    Route::post('/trials', [TrialController::class, 'store']);
    Route::put('/trials/{id}', [TrialController::class, 'update']);
    Route::post('/trials/{id}/follow-up', [TrialController::class, 'updateFollowUp']);

    // 出席管理
    Route::get('/attendance', [AttendanceController::class, 'index']);
    Route::post('/attendance', [AttendanceController::class, 'store']);
    Route::put('/attendance/{id}', [AttendanceController::class, 'update']);

    // 退塾予兆
    Route::get('/churn', [ChurnController::class, 'index']);
    Route::get('/churn/{id}', [ChurnController::class, 'show']);
    Route::post('/churn/bulk-tasks', [ChurnController::class, 'bulkCreateTasks']);
    Route::post('/churn/regenerate', [ChurnController::class, 'regenerate']);

    // ナレッジ検索
    Route::post('/knowledge/search', [KnowledgeSearchController::class, 'search']);
    Route::post('/knowledge/feedback/{id}', [KnowledgeSearchController::class, 'feedback']);
    Route::get('/knowledge/history', [KnowledgeSearchController::class, 'history']);

    // LINEチャット
    Route::get('/line-chat/contacts', [LineChatController::class, 'contacts']);
    Route::get('/line-chat/messages/{lineUserId}', [LineChatController::class, 'messages']);
    Route::post('/line-chat/send', [LineChatController::class, 'send']);
    Route::post('/line-chat/link/{lineUserId}', [LineChatController::class, 'linkHousehold']);
    Route::post('/line-chat/resolve/{lineUserId}', [LineChatController::class, 'resolve']);

    // 設定
    Route::get('/settings/users', [SettingsController::class, 'users']);
    Route::post('/settings/users/invite', [SettingsController::class, 'inviteUser']);
    Route::get('/settings/audit-log', [SettingsController::class, 'auditLog']);
    Route::get('/settings/branches', [SettingsController::class, 'branches']);
});