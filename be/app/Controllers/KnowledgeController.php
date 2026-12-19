<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BaseController;

class KnowledgeController extends BaseController
{
    public function search(array $params = []): void
    {
        Auth::requireAuth();
        $user = Auth::getCurrentUser();
        $body = $this->getBody();
        $query = $body['query'] ?? '';

        if (empty($query)) {
            $this->json(['error' => '質問を入力してください'], 400);
            return;
        }

        // デモ用RAG回答生成
        $answers = [
            '体験' => [
                'answer' => 'J PREPの体験授業は完全予約制です。Webフォーム・LINE・お電話にてご予約いただけます。体験日程は毎週土曜日（10:00〜11:30）が標準です。体験後2日以内に担当スタッフからフォローアップのご連絡を差し上げます。',
                'sources' => [
                    ['document' => '体験・入塾ガイドライン.pdf', 'page' => 3],
                    ['document' => 'スタッフマニュアル2024.pdf', 'page' => 12],
                ],
            ],
            '料金' => [
                'answer' => '月謝は学年・コースにより異なります。J PREP（小5〜高3）：月額32,000円〜、J PREP Kids（小1〜小4）：月額28,000円〜、Sunnyside（2〜6歳）：月額45,000円〜。詳細は各校舎にお問い合わせください。',
                'sources' => [
                    ['document' => '料金表2024年度.pdf', 'page' => 1],
                ],
            ],
            '退塾' => [
                'answer' => '退塾をご希望の場合、退塾希望月の前月末日までにお申し出いただく必要があります。退塾手続きは校舎受付にて書面でのお手続きとなります。なお、退塾後の再入塾は可能ですが、入塾金が再度必要となります。',
                'sources' => [
                    ['document' => '入塾・退塾規約.pdf', 'page' => 7],
                ],
            ],
        ];

        $answer = null;
        foreach ($answers as $keyword => $data) {
            if (mb_strpos($query, $keyword) !== false) {
                $answer = $data;
                break;
            }
        }

        if (!$answer) {
            $answer = [
                'answer' => 'ご質問の内容について、現在登録されているナレッジベースから関連情報を検索しました。より詳細な情報は各校舎スタッフにお問い合わせいただくか、スタッフマニュアルをご参照ください。',
                'sources' => [
                    ['document' => 'スタッフマニュアル2024.pdf', 'page' => 1],
                ],
            ];
        }

        // 検索履歴保存
        $db = $this->db();
        $stmt = $db->prepare("INSERT INTO knowledge_searches (user_id, query, answer) VALUES (?, ?, ?) RETURNING id");
        $stmt->execute([$user['user_id'], $query, $answer['answer']]);
        $searchId = $stmt->fetchColumn();

        $this->json([
            'id' => $searchId,
            'query' => $query,
            'answer' => $answer['answer'],
            'sources' => $answer['sources'],
        ]);
    }

    public function history(array $params = []): void
    {
        Auth::requireAuth();
        $user = Auth::getCurrentUser();

        $db = $this->db();
        $stmt = $db->prepare("SELECT id, query, answer, feedback, created_at FROM knowledge_searches WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
        $stmt->execute([$user['user_id']]);
        $history = $stmt->fetchAll();

        $this->json(['data' => $history]);
    }

    public function feedback(array $params = []): void
    {
        Auth::requireAuth();
        $body = $this->getBody();

        $db = $this->db();
        $stmt = $db->prepare("UPDATE knowledge_searches SET feedback=? WHERE id=?");
        $stmt->execute([$body['feedback'] ?? 'helpful', $body['id'] ?? 0]);

        $this->json(['message' => 'フィードバックを受け付けました']);
    }
}