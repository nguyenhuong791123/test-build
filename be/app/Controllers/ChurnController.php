<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BaseController;

class ChurnController extends BaseController
{
    public function index(array $params = []): void
    {
        Auth::requireAuth();
        $q = $this->getQuery();
        $riskLevel = $q['risk_level'] ?? '';
        $page = max(1, (int)($q['page'] ?? 1));
        $perPage = 20;

        $db = $this->db();
        $where = '1=1';
        $bindings = [];
        if ($riskLevel) {
            $where .= " AND h.churn_risk_level = ?";
            $bindings[] = $riskLevel;
        }

        $countSql = "SELECT COUNT(*) FROM households h WHERE $where AND h.churn_risk_score IS NOT NULL";
        $stmt = $db->prepare($countSql);
        $stmt->execute($bindings);
        $total = (int)$stmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT h.id, h.name, h.brand, h.school, h.churn_risk_score, h.churn_risk_level, h.updated_at FROM households h WHERE $where AND h.churn_risk_score IS NOT NULL ORDER BY h.churn_risk_score DESC LIMIT $perPage OFFSET $offset";
        $stmt = $db->prepare($sql);
        $stmt->execute($bindings);
        $households = $stmt->fetchAll();

        // サマリー
        $summaryStmt = $db->query("SELECT churn_risk_level, COUNT(*) as count FROM households WHERE churn_risk_score IS NOT NULL GROUP BY churn_risk_level");
        $summaryRows = $summaryStmt->fetchAll();
        $summary = ['high' => 0, 'medium' => 0, 'low' => 0];
        foreach ($summaryRows as $row) {
            $summary[$row['churn_risk_level']] = (int)$row['count'];
        }

        // NBA提案（デモ用）
        $nba = [
            ['action' => '保護者面談の設定', 'reason' => '欠席が3回以上継続'],
            ['action' => 'LINE個別フォロー送信', 'reason' => '振替未消化が2週間以上'],
            ['action' => '特別キャンペーン案内', 'reason' => '在籍6ヶ月の節目'],
        ];

        $this->json([
            'data' => $households,
            'summary' => $summary,
            'nba' => $nba,
            'meta' => ['total' => $total, 'page' => $page, 'per_page' => $perPage, 'last_page' => ceil($total / $perPage)],
        ]);
    }

    public function bulkTask(array $params = []): void
    {
        Auth::requireAuth();
        $user = Auth::getCurrentUser();
        $body = $this->getBody();
        $householdIds = $body['household_ids'] ?? [];
        $taskTitle = $body['task_title'] ?? '退塾リスク対応';

        $db = $this->db();
        $count = 0;
        foreach ($householdIds as $householdId) {
            $stmt = $db->prepare("INSERT INTO tasks (household_id, title, due_date, priority, assignee_id, status) VALUES (?, ?, ?, 'high', ?, 'pending')");
            $stmt->execute([$householdId, $taskTitle, date('Y-m-d', strtotime('+3 days')), $user['user_id']]);
            $count++;
        }

        $this->json(['message' => "{$count}件のタスクを作成しました"]);
    }

    public function export(array $params = []): void
    {
        Auth::requireAuth();

        $db = $this->db();
        $stmt = $db->prepare("SELECT name, brand, school, churn_risk_score, churn_risk_level FROM households WHERE churn_risk_score IS NOT NULL ORDER BY churn_risk_score DESC");
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $csv = "世帯名,ブランド,校舎,リスクスコア,リスクレベル\n";
        foreach ($rows as $r) {
            $csv .= implode(',', array_map(fn($v) => '"' . str_replace('"', '""', (string)$v) . '"', [
                $r['name'], $r['brand'], $r['school'], $r['churn_risk_score'], $r['churn_risk_level']
            ])) . "\n";
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="churn_risk_' . date('Ymd') . '.csv"');
        echo "\xEF\xBB\xBF" . $csv;
    }
}