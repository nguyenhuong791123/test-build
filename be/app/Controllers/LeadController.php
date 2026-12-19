<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BaseController;

class LeadController extends BaseController
{
    public function index(array $params = []): void
    {
        Auth::requireAuth();
        $q = $this->getQuery();

        $db = $this->db();
        $stmt = $db->prepare("SELECT l.*, u.name as assignee_name FROM leads l LEFT JOIN users u ON l.assignee_id = u.id ORDER BY l.created_at DESC");
        $stmt->execute();
        $leads = $stmt->fetchAll();

        // ステージ別にグループ化
        $stages = ['新規', '接触済み', '体験予約', '体験済み', '入塾検討', '成約', '失注'];
        $kanban = [];
        foreach ($stages as $stage) {
            $kanban[$stage] = array_filter($leads, fn($l) => $l['stage'] === $stage);
            $kanban[$stage] = array_values($kanban[$stage]);
        }

        $this->json(['kanban' => $kanban, 'stages' => $stages, 'total' => count($leads)]);
    }

    public function store(array $params = []): void
    {
        Auth::requireAuth();
        $body = $this->getBody();

        $db = $this->db();
        $stmt = $db->prepare("INSERT INTO leads (name, email, phone, source, brand, school, stage, notes) VALUES (?, ?, ?, ?, ?, ?, '新規', ?) RETURNING id");
        $stmt->execute([
            $body['name'] ?? '',
            $body['email'] ?? '',
            $body['phone'] ?? '',
            $body['source'] ?? 'Web',
            $body['brand'] ?? 'J PREP',
            $body['school'] ?? '',
            $body['notes'] ?? '',
        ]);
        $id = $stmt->fetchColumn();

        $this->json(['id' => $id, 'message' => 'リードを登録しました'], 201);
    }

    public function update(array $params = []): void
    {
        Auth::requireAuth();
        $id = $params['id'] ?? 0;
        $body = $this->getBody();

        $db = $this->db();
        $stmt = $db->prepare("UPDATE leads SET name=?, email=?, phone=?, source=?, brand=?, school=?, notes=?, updated_at=NOW() WHERE id=?");
        $stmt->execute([$body['name'] ?? '', $body['email'] ?? '', $body['phone'] ?? '', $body['source'] ?? '', $body['brand'] ?? '', $body['school'] ?? '', $body['notes'] ?? '', $id]);

        $this->json(['message' => 'リードを更新しました']);
    }

    public function updateStage(array $params = []): void
    {
        Auth::requireAuth();
        $id = $params['id'] ?? 0;
        $body = $this->getBody();

        $db = $this->db();
        $stmt = $db->prepare("UPDATE leads SET stage=?, updated_at=NOW() WHERE id=?");
        $stmt->execute([$body['stage'] ?? '新規', $id]);

        $this->json(['message' => 'ステージを更新しました']);
    }

    public function export(array $params = []): void
    {
        Auth::requireAuth();

        $db = $this->db();
        $stmt = $db->prepare("SELECT name, email, phone, source, brand, school, stage, created_at FROM leads ORDER BY created_at DESC");
        $stmt->execute();
        $leads = $stmt->fetchAll();

        $csv = "氏名,メール,電話番号,流入元,ブランド,校舎,ステージ,登録日\n";
        foreach ($leads as $l) {
            $csv .= implode(',', array_map(fn($v) => '"' . str_replace('"', '""', $v) . '"', [
                $l['name'], $l['email'], $l['phone'], $l['source'], $l['brand'], $l['school'], $l['stage'], $l['created_at']
            ])) . "\n";
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="leads_' . date('Ymd') . '.csv"');
        echo "\xEF\xBB\xBF" . $csv;
    }
}