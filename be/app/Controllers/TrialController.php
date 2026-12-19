<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BaseController;

class TrialController extends BaseController
{
    public function index(array $params = []): void
    {
        Auth::requireAuth();
        $q = $this->getQuery();
        $search = $q['search'] ?? '';
        $page = max(1, (int)($q['page'] ?? 1));
        $perPage = 20;

        $db = $this->db();
        $where = '1=1';
        $bindings = [];
        if ($search) {
            $where .= " AND (t.student_name ILIKE ? OR t.guardian_name ILIKE ?)";
            $bindings = ["%$search%", "%$search%"];
        }

        $countSql = "SELECT COUNT(*) FROM trials t WHERE $where";
        $stmt = $db->prepare($countSql);
        $stmt->execute($bindings);
        $total = (int)$stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT t.* FROM trials t WHERE $where ORDER BY t.trial_date DESC LIMIT $perPage OFFSET $offset";
        $stmt = $db->prepare($sql);
        $stmt->execute($bindings);
        $trials = $stmt->fetchAll();

        $this->json([
            'data' => $trials,
            'meta' => ['total' => $total, 'page' => $page, 'per_page' => $perPage, 'last_page' => ceil($total / $perPage)],
        ]);
    }

    public function store(array $params = []): void
    {
        Auth::requireAuth();
        $body = $this->getBody();

        $db = $this->db();
        $stmt = $db->prepare("INSERT INTO trials (student_name, guardian_name, guardian_email, guardian_phone, brand, school, trial_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, '予約済み') RETURNING id");
        $stmt->execute([
            $body['student_name'] ?? '',
            $body['guardian_name'] ?? '',
            $body['guardian_email'] ?? '',
            $body['guardian_phone'] ?? '',
            $body['brand'] ?? 'J PREP',
            $body['school'] ?? '',
            $body['trial_date'] ?? date('Y-m-d'),
        ]);
        $id = $stmt->fetchColumn();

        $this->json(['id' => $id, 'message' => '体験予約を登録しました'], 201);
    }

    public function update(array $params = []): void
    {
        Auth::requireAuth();
        $id = $params['id'] ?? 0;
        $body = $this->getBody();

        $db = $this->db();
        $stmt = $db->prepare("UPDATE trials SET status=?, updated_at=NOW() WHERE id=?");
        $stmt->execute([$body['status'] ?? '予約済み', $id]);

        $this->json(['message' => '体験予約を更新しました']);
    }

    public function sendLine(array $params = []): void
    {
        Auth::requireAuth();
        $body = $this->getBody();
        $ids = $body['ids'] ?? [];

        // LINE送信処理（デモ）
        $sent = count($ids);
        $this->json(['message' => "{$sent}件にLINEメッセージを送信しました", 'sent' => $sent]);
    }
}