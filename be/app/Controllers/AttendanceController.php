<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BaseController;

class AttendanceController extends BaseController
{
    public function index(array $params = []): void
    {
        Auth::requireAuth();
        $q = $this->getQuery();
        $page = max(1, (int)($q['page'] ?? 1));
        $perPage = 20;

        $db = $this->db();
        $countSql = "SELECT COUNT(*) FROM attendances";
        $total = (int)$db->query($countSql)->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $stmt = $db->prepare("SELECT a.*, p.name as student_name FROM attendances a LEFT JOIN people p ON a.student_id = p.id ORDER BY a.lesson_date DESC LIMIT $perPage OFFSET $offset");
        $stmt->execute();
        $records = $stmt->fetchAll();

        // 欠席超過アラート
        $alertStmt = $db->prepare("SELECT p.name, COUNT(*) as absence_count FROM attendances a JOIN people p ON a.student_id = p.id WHERE a.status = '欠席' AND a.lesson_date >= NOW() - INTERVAL '30 days' GROUP BY p.id, p.name HAVING COUNT(*) >= 3 ORDER BY absence_count DESC");
        $alertStmt->execute();
        $alerts = $alertStmt->fetchAll();

        $this->json([
            'data' => $records,
            'alerts' => $alerts,
            'meta' => ['total' => $total, 'page' => $page, 'per_page' => $perPage, 'last_page' => ceil($total / $perPage)],
        ]);
    }

    public function store(array $params = []): void
    {
        Auth::requireAuth();
        $body = $this->getBody();

        $db = $this->db();
        $stmt = $db->prepare("INSERT INTO attendances (student_id, lesson_date, status, notes) VALUES (?, ?, ?, ?) RETURNING id");
        $stmt->execute([$body['student_id'] ?? 0, $body['lesson_date'] ?? date('Y-m-d'), $body['status'] ?? '出席', $body['notes'] ?? '']);
        $id = $stmt->fetchColumn();

        $this->json(['id' => $id, 'message' => '出席記録を登録しました'], 201);
    }

    public function update(array $params = []): void
    {
        Auth::requireAuth();
        $id = $params['id'] ?? 0;
        $body = $this->getBody();

        $db = $this->db();
        $stmt = $db->prepare("UPDATE attendances SET status=?, notes=?, updated_at=NOW() WHERE id=?");
        $stmt->execute([$body['status'] ?? '出席', $body['notes'] ?? '', $id]);

        $this->json(['message' => '出席記録を更新しました']);
    }

    public function sendReminder(array $params = []): void
    {
        Auth::requireAuth();
        $body = $this->getBody();
        $studentNames = $body['students'] ?? [];

        $mailApiUrl = $_ENV['MAIL_API_URL'] ?? 'http://mailapi:8082';
        $mails = [];

        foreach ($studentNames as $student) {
            $mails[] = [
                'from' => 'noreply@jprep.jp',
                'to' => $student['email'] ?? 'guardian@example.com',
                'subject' => '【J PREP】出席リマインドのご連絡',
                'body' => "保護者様\n\n{$student['name']}さんの欠席が続いています。\n振替授業のご予約をお願いします。\n\nJ PREP スタッフ",
                'type' => 'plain',
            ];
        }

        if (!empty($mails)) {
            $ch = curl_init($mailApiUrl . '/send');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode(['mails' => $mails]),
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 5,
            ]);
            $result = curl_exec($ch);
            $error = curl_error($ch);
            curl_close($ch);

            if ($error) {
                $this->json(['message' => 'リマインダー送信中にエラーが発生しました: ' . $error, 'sent' => 0], 500);
                return;
            }
        }

        $this->json(['message' => count($mails) . '件にリマインダーを送信しました', 'sent' => count($mails)]);
    }
}