<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BaseController;

class LineChatController extends BaseController
{
    public function contacts(array $params = []): void
    {
        Auth::requireAuth();
        $q = $this->getQuery();
        $status = $q['status'] ?? '';

        $db = $this->db();
        $where = '1=1';
        $bindings = [];
        if ($status) {
            $where .= " AND lc.status = ?";
            $bindings[] = $status;
        }

        $stmt = $db->prepare("SELECT lc.*, h.name as household_name FROM line_contacts lc LEFT JOIN households h ON lc.household_id = h.id WHERE $where ORDER BY lc.last_message_at DESC");
        $stmt->execute($bindings);
        $contacts = $stmt->fetchAll();

        $this->json(['data' => $contacts]);
    }

    public function messages(array $params = []): void
    {
        Auth::requireAuth();
        $id = $params['id'] ?? 0;

        $db = $this->db();
        $stmt = $db->prepare("SELECT * FROM line_messages WHERE contact_id = ? ORDER BY sent_at ASC LIMIT 100");
        $stmt->execute([$id]);
        $messages = $stmt->fetchAll();

        // テンプレート
        $templates = [
            ['id' => 1, 'name' => '体験フォロー（Day2）', 'body' => '先日は体験授業にお越しいただきありがとうございました。ご不明な点はございませんか？'],
            ['id' => 2, 'name' => '欠席リマインド', 'body' => 'いつもお世話になっております。振替授業のご予約はお済みですか？'],
            ['id' => 3, 'name' => '入塾手続きのご案内', 'body' => '入塾をご検討いただきありがとうございます。入塾手続きについてご案内させていただきます。'],
        ];

        $this->json(['data' => $messages, 'templates' => $templates]);
    }

    public function send(array $params = []): void
    {
        Auth::requireAuth();
        $user = Auth::getCurrentUser();
        $id = $params['id'] ?? 0;
        $body = $this->getBody();

        $db = $this->db();
        $stmt = $db->prepare("INSERT INTO line_messages (contact_id, direction, body, sent_by, sent_at) VALUES (?, 'outbound', ?, ?, NOW()) RETURNING id");
        $stmt->execute([$id, $body['message'] ?? '', $user['user_id']]);
        $msgId = $stmt->fetchColumn();

        // last_message_at更新
        $db->prepare("UPDATE line_contacts SET last_message_at=NOW(), last_message=? WHERE id=?")->execute([$body['message'] ?? '', $id]);

        $this->json(['id' => $msgId, 'message' => 'メッセージを送信しました']);
    }

    public function linkHousehold(array $params = []): void
    {
        Auth::requireAuth();
        $id = $params['id'] ?? 0;
        $body = $this->getBody();

        $db = $this->db();
        $stmt = $db->prepare("UPDATE line_contacts SET household_id=? WHERE id=?");
        $stmt->execute([$body['household_id'] ?? null, $id]);

        $this->json(['message' => '世帯に紐付けました']);
    }

    public function resolve(array $params = []): void
    {
        Auth::requireAuth();
        $id = $params['id'] ?? 0;

        $db = $this->db();
        $stmt = $db->prepare("UPDATE line_contacts SET status='対応済み' WHERE id=?");
        $stmt->execute([$id]);

        $this->json(['message' => '対応済みにしました']);
    }
}