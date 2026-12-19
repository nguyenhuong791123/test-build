<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BaseController;

class SettingsController extends BaseController
{
    public function users(array $params = []): void
    {
        Auth::requireAuth();

        $db = $this->db();
        $stmt = $db->prepare("SELECT id, name, email, role, is_active, created_at FROM users ORDER BY created_at DESC");
        $stmt->execute();
        $users = $stmt->fetchAll();

        $this->json(['data' => $users]);
    }

    public function invite(array $params = []): void
    {
        Auth::requireAuth();
        $body = $this->getBody();
        $email = $body['email'] ?? '';
        $role = $body['role'] ?? 'staff';
        $name = $body['name'] ?? '';

        if (empty($email)) {
            $this->json(['error' => 'メールアドレスを入力してください'], 400);
            return;
        }

        $db = $this->db();

        // 既存チェック
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $this->json(['error' => 'このメールアドレスは既に登録されています'], 409);
            return;
        }

        // 仮パスワード
        $tempPassword = 'TempPass' . rand(1000, 9999) . '!';
        $hash = password_hash($tempPassword, PASSWORD_BCRYPT);

        $stmt = $db->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?) RETURNING id");
        $stmt->execute([$name, $email, $hash, $role]);
        $userId = $stmt->fetchColumn();

        // メール送信
        $mailApiUrl = $_ENV['MAIL_API_URL'] ?? 'http://mailapi:8082';
        $mailBody = "J PREP CRM × AI Platform へようこそ！\n\nアカウントが作成されました。\n\nメール: {$email}\n仮パスワード: {$tempPassword}\n\nログインURL: http://localhost:3000/login\n\n初回ログイン後にパスワードを変更してください。";

        $ch = curl_init($mailApiUrl . '/send');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode(['mails' => [['from' => 'noreply@jprep.jp', 'to' => $email, 'subject' => '【J PREP CRM】アカウント招待', 'body' => $mailBody, 'type' => 'plain']]]),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
        ]);
        $result = curl_exec($ch);
        $curlError = curl_error($ch);
        curl_close($ch);

        $message = "ユーザーを招待しました";
        if ($curlError) {
            $message .= "（メール送信エラー: {$curlError}）";
        }

        $this->json(['id' => $userId, 'message' => $message], 201);
    }

    public function auditLogs(array $params = []): void
    {
        Auth::requireAuth();
        $q = $this->getQuery();
        $page = max(1, (int)($q['page'] ?? 1));
        $perPage = 20;

        $db = $this->db();
        $total = (int)$db->query("SELECT COUNT(*) FROM audit_logs")->fetchColumn();
        $offset = ($page - 1) * $perPage;

        $stmt = $db->prepare("SELECT al.*, u.name as user_name FROM audit_logs al LEFT JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC LIMIT $perPage OFFSET $offset");
        $stmt->execute();
        $logs = $stmt->fetchAll();

        $this->json([
            'data' => $logs,
            'meta' => ['total' => $total, 'page' => $page, 'per_page' => $perPage, 'last_page' => ceil($total / $perPage)],
        ]);
    }

    public function exportAuditLogs(array $params = []): void
    {
        Auth::requireAuth();

        $db = $this->db();
        $stmt = $db->prepare("SELECT al.created_at, u.name as user_name, al.action, al.target, al.detail FROM audit_logs al LEFT JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC");
        $stmt->execute();
        $logs = $stmt->fetchAll();

        $csv = "日時,ユーザー,アクション,対象,詳細\n";
        foreach ($logs as $l) {
            $csv .= implode(',', array_map(fn($v) => '"' . str_replace('"', '""', (string)$v) . '"', [
                $l['created_at'], $l['user_name'], $l['action'], $l['target'], $l['detail']
            ])) . "\n";
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="audit_logs_' . date('Ymd') . '.csv"');
        echo "\xEF\xBB\xBF" . $csv;
    }
}