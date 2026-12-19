<?php

namespace App\Core;

class Router
{
    private array $routes = [];

    public function __construct()
    {
        $this->registerRoutes();
    }

    private function registerRoutes(): void
    {
        // 認証
        $this->addRoute('POST', '/api/auth/login', [\App\Controllers\AuthController::class, 'login']);
        $this->addRoute('POST', '/api/auth/logout', [\App\Controllers\AuthController::class, 'logout']);
        $this->addRoute('GET', '/api/auth/me', [\App\Controllers\AuthController::class, 'me']);

        // ダッシュボード
        $this->addRoute('GET', '/api/dashboard', [\App\Controllers\DashboardController::class, 'index']);
        $this->addRoute('GET', '/api/dashboard/export', [\App\Controllers\DashboardController::class, 'export']);

        // 世帯
        $this->addRoute('GET', '/api/households', [\App\Controllers\HouseholdController::class, 'index']);
        $this->addRoute('POST', '/api/households', [\App\Controllers\HouseholdController::class, 'store']);
        $this->addRoute('GET', '/api/households/{id}', [\App\Controllers\HouseholdController::class, 'show']);
        $this->addRoute('PUT', '/api/households/{id}', [\App\Controllers\HouseholdController::class, 'update']);
        $this->addRoute('GET', '/api/households/{id}/timeline', [\App\Controllers\HouseholdController::class, 'timeline']);
        $this->addRoute('POST', '/api/households/{id}/contacts', [\App\Controllers\HouseholdController::class, 'addContact']);
        $this->addRoute('GET', '/api/households/{id}/tasks', [\App\Controllers\HouseholdController::class, 'tasks']);
        $this->addRoute('POST', '/api/households/{id}/tasks', [\App\Controllers\HouseholdController::class, 'addTask']);

        // リード
        $this->addRoute('GET', '/api/leads', [\App\Controllers\LeadController::class, 'index']);
        $this->addRoute('POST', '/api/leads', [\App\Controllers\LeadController::class, 'store']);
        $this->addRoute('PUT', '/api/leads/{id}', [\App\Controllers\LeadController::class, 'update']);
        $this->addRoute('PATCH', '/api/leads/{id}/stage', [\App\Controllers\LeadController::class, 'updateStage']);
        $this->addRoute('GET', '/api/leads/export', [\App\Controllers\LeadController::class, 'export']);

        // 体験・入塾
        $this->addRoute('GET', '/api/trials', [\App\Controllers\TrialController::class, 'index']);
        $this->addRoute('POST', '/api/trials', [\App\Controllers\TrialController::class, 'store']);
        $this->addRoute('PUT', '/api/trials/{id}', [\App\Controllers\TrialController::class, 'update']);
        $this->addRoute('POST', '/api/trials/send-line', [\App\Controllers\TrialController::class, 'sendLine']);

        // 出席
        $this->addRoute('GET', '/api/attendance', [\App\Controllers\AttendanceController::class, 'index']);
        $this->addRoute('POST', '/api/attendance', [\App\Controllers\AttendanceController::class, 'store']);
        $this->addRoute('PUT', '/api/attendance/{id}', [\App\Controllers\AttendanceController::class, 'update']);
        $this->addRoute('POST', '/api/attendance/send-reminder', [\App\Controllers\AttendanceController::class, 'sendReminder']);

        // 退塾予兆
        $this->addRoute('GET', '/api/churn', [\App\Controllers\ChurnController::class, 'index']);
        $this->addRoute('POST', '/api/churn/bulk-task', [\App\Controllers\ChurnController::class, 'bulkTask']);
        $this->addRoute('GET', '/api/churn/export', [\App\Controllers\ChurnController::class, 'export']);

        // RAGナレッジ
        $this->addRoute('POST', '/api/knowledge/search', [\App\Controllers\KnowledgeController::class, 'search']);
        $this->addRoute('GET', '/api/knowledge/history', [\App\Controllers\KnowledgeController::class, 'history']);
        $this->addRoute('POST', '/api/knowledge/feedback', [\App\Controllers\KnowledgeController::class, 'feedback']);

        // LINEチャット
        $this->addRoute('GET', '/api/line-contacts', [\App\Controllers\LineChatController::class, 'contacts']);
        $this->addRoute('GET', '/api/line-contacts/{id}/messages', [\App\Controllers\LineChatController::class, 'messages']);
        $this->addRoute('POST', '/api/line-contacts/{id}/send', [\App\Controllers\LineChatController::class, 'send']);
        $this->addRoute('POST', '/api/line-contacts/{id}/link-household', [\App\Controllers\LineChatController::class, 'linkHousehold']);
        $this->addRoute('PATCH', '/api/line-contacts/{id}/resolve', [\App\Controllers\LineChatController::class, 'resolve']);

        // 設定
        $this->addRoute('GET', '/api/settings/users', [\App\Controllers\SettingsController::class, 'users']);
        $this->addRoute('POST', '/api/settings/users/invite', [\App\Controllers\SettingsController::class, 'invite']);
        $this->addRoute('GET', '/api/settings/audit-logs', [\App\Controllers\SettingsController::class, 'auditLogs']);
        $this->addRoute('GET', '/api/settings/audit-logs/export', [\App\Controllers\SettingsController::class, 'exportAuditLogs']);
    }

    private function addRoute(string $method, string $path, array $handler): void
    {
        $this->routes[] = compact('method', 'path', 'handler');
    }

    public function dispatch(string $uri, string $method): void
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;

            $pattern = preg_replace('/\{[^}]+\}/', '([^/]+)', $route['path']);
            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches);

                // パスパラメータ名を抽出
                preg_match_all('/\{([^}]+)\}/', $route['path'], $paramNames);
                $params = array_combine($paramNames[1] ?? [], $matches);

                [$class, $methodName] = $route['handler'];
                $controller = new $class();
                $controller->$methodName($params);
                return;
            }
        }

        http_response_code(404);
        echo json_encode(['error' => 'エンドポイントが見つかりません']);
    }
}