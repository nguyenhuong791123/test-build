<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BaseController;

class HouseholdController extends BaseController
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
            $where .= " AND (h.name ILIKE ? OR p.name ILIKE ? OR p.phone ILIKE ?)";
            $bindings = ["%$search%", "%$search%", "%$search%"];
        }

        $countSql = "SELECT COUNT(DISTINCT h.id) FROM households h LEFT JOIN household_members hm ON h.id = hm.household_id LEFT JOIN people p ON hm.person_id = p.id WHERE $where";
        $stmt = $db->prepare($countSql);
        $stmt->execute($bindings);
        $total = (int)$stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT h.id, h.name, h.brand, h.school, h.churn_risk_score, h.churn_risk_level,
                       COUNT(DISTINCT hm.id) as member_count, h.created_at
                FROM households h
                LEFT JOIN household_members hm ON h.id = hm.household_id
                LEFT JOIN people p ON hm.person_id = p.id
                WHERE $where
                GROUP BY h.id ORDER BY h.created_at DESC LIMIT $perPage OFFSET $offset";

        $stmt = $db->prepare($sql);
        $stmt->execute($bindings);
        $households = $stmt->fetchAll();

        $this->json([
            'data' => $households,
            'meta' => ['total' => $total, 'page' => $page, 'per_page' => $perPage, 'last_page' => ceil($total / $perPage)],
        ]);
    }

    public function store(array $params = []): void
    {
        Auth::requireAuth();
        $body = $this->getBody();

        $db = $this->db();
        $stmt = $db->prepare("INSERT INTO households (name, brand, school, notes) VALUES (?, ?, ?, ?) RETURNING id");
        $stmt->execute([$body['name'] ?? '新規世帯', $body['brand'] ?? 'J PREP', $body['school'] ?? '', $body['notes'] ?? '']);
        $id = $stmt->fetchColumn();

        $this->json(['id' => $id, 'message' => '世帯を作成しました'], 201);
    }

    public function show(array $params = []): void
    {
        Auth::requireAuth();
        $id = $params['id'] ?? 0;

        $db = $this->db();
        $stmt = $db->prepare("SELECT * FROM households WHERE id = ?");
        $stmt->execute([$id]);
        $household = $stmt->fetch();

        if (!$household) {
            $this->json(['error' => '世帯が見つかりません'], 404);
            return;
        }

        // メンバー取得
        $stmt = $db->prepare("SELECT p.*, hm.relationship FROM people p JOIN household_members hm ON p.id = hm.person_id WHERE hm.household_id = ?");
        $stmt->execute([$id]);
        $members = $stmt->fetchAll();

        // SHAPデータ（デモ用）
        $shap = [
            ['feature' => '欠席回数', 'value' => 0.42],
            ['feature' => '振替未消化', 'value' => 0.28],
            ['feature' => '面談未実施日数', 'value' => 0.18],
            ['feature' => '支払遅延回数', 'value' => 0.08],
            ['feature' => '在籍月数', 'value' => -0.12],
        ];

        $this->json([
            'household' => $household,
            'members' => $members,
            'shap' => $shap,
        ]);
    }

    public function update(array $params = []): void
    {
        Auth::requireAuth();
        $id = $params['id'] ?? 0;
        $body = $this->getBody();

        $db = $this->db();
        $stmt = $db->prepare("UPDATE households SET name=?, brand=?, school=?, notes=?, updated_at=NOW() WHERE id=?");
        $stmt->execute([$body['name'] ?? '', $body['brand'] ?? '', $body['school'] ?? '', $body['notes'] ?? '', $id]);

        $this->json(['message' => '世帯情報を更新しました']);
    }

    public function timeline(array $params = []): void
    {
        Auth::requireAuth();
        $id = $params['id'] ?? 0;

        $db = $this->db();
        $stmt = $db->prepare("SELECT cl.*, u.name as staff_name FROM contact_logs cl LEFT JOIN users u ON cl.user_id = u.id WHERE cl.household_id = ? ORDER BY cl.contacted_at DESC LIMIT 50");
        $stmt->execute([$id]);
        $logs = $stmt->fetchAll();

        $this->json(['data' => $logs]);
    }

    public function addContact(array $params = []): void
    {
        Auth::requireAuth();
        $user = Auth::getCurrentUser();
        $id = $params['id'] ?? 0;
        $body = $this->getBody();

        $db = $this->db();
        $stmt = $db->prepare("INSERT INTO contact_logs (household_id, user_id, channel, content, contacted_at) VALUES (?, ?, ?, ?, NOW()) RETURNING id");
        $stmt->execute([$id, $user['user_id'], $body['channel'] ?? '電話', $body['content'] ?? '']);
        $logId = $stmt->fetchColumn();

        $this->json(['id' => $logId, 'message' => '対応履歴を追加しました'], 201);
    }

    public function tasks(array $params = []): void
    {
        Auth::requireAuth();
        $id = $params['id'] ?? 0;

        $db = $this->db();
        $stmt = $db->prepare("SELECT t.*, u.name as assignee_name FROM tasks t LEFT JOIN users u ON t.assignee_id = u.id WHERE t.household_id = ? ORDER BY t.due_date ASC");
        $stmt->execute([$id]);
        $tasks = $stmt->fetchAll();

        $this->json(['data' => $tasks]);
    }

    public function addTask(array $params = []): void
    {
        Auth::requireAuth();
        $user = Auth::getCurrentUser();
        $id = $params['id'] ?? 0;
        $body = $this->getBody();

        $db = $this->db();
        $stmt = $db->prepare("INSERT INTO tasks (household_id, title, due_date, priority, assignee_id, status) VALUES (?, ?, ?, ?, ?, 'pending') RETURNING id");
        $stmt->execute([$id, $body['title'] ?? '新規タスク', $body['due_date'] ?? date('Y-m-d', strtotime('+3 days')), $body['priority'] ?? 'medium', $user['user_id']]);
        $taskId = $stmt->fetchColumn();

        $this->json(['id' => $taskId, 'message' => 'タスクを追加しました'], 201);
    }
}