<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeSearch;
use Illuminate\Http\Request;

class KnowledgeSearchController extends Controller
{
    // ナレッジベース（デモ用）
    private array $knowledgeBase = [
        [
            'id' => 1,
            'question' => '入塾手続きに必要な書類',
            'answer' => '入塾手続きには以下の書類が必要です：①入塾申込書、②保護者身分証明書のコピー、③月謝引き落とし用の通帳・印鑑、④生徒の学校名・学年の確認書類。面談後にお渡しするパッケージをご確認ください。',
            'source' => '入塾手続きマニュアル.pdf',
            'page' => 3,
        ],
        [
            'id' => 2,
            'question' => '月謝・料金体系',
            'answer' => 'J PREPの月謝は学年・コースにより異なります。小5〜中3は週2回コース：月額28,000円（税込）、週3回コース：月額38,000円（税込）。高校生コースは月額35,000円〜45,000円（税込）。詳細は最新料金表をご参照ください。',
            'source' => '料金表2024.pdf',
            'page' => 1,
        ],
        [
            'id' => 3,
            'question' => '欠席・振替のルール',
            'answer' => '振替授業は月2回まで対応可能です。欠席の場合は授業開始2時間前までにご連絡ください。LINEまたはお電話でのご連絡をお願いします。振替の有効期限は翌月末までとなります。',
            'source' => '校舎運営規約.pdf',
            'page' => 7,
        ],
        [
            'id' => 4,
            'question' => '退塾手続きについて',
            'answer' => '退塾は退塾希望月の前月末（20日）までにお申し出ください。退塾届は校舎窓口またはメールにてご提出いただけます。教材費の返金はございません。在籍証明書は退塾後1年間発行可能です。',
            'source' => '校舎運営規約.pdf',
            'page' => 12,
        ],
        [
            'id' => 5,
            'question' => 'Sunnysideの対象年齢',
            'answer' => 'Sunnyside（英語幼児園）は2歳〜6歳（未就学児）を対象としています。認可外保育施設として運営しており、週3〜5日の通園が可能です。保育時間は7:30〜18:30（延長保育含む）です。',
            'source' => 'Sunnysideパンフレット2024.pdf',
            'page' => 2,
        ],
    ];

    /**
     * ナレッジ検索
     */
    public function search(Request $request)
    {
        $request->validate([
            'query' => 'required|string|min:2',
        ]);

        $query = $request->query;

        // デモ用：キーワードマッチングで回答を返す
        $results = [];
        foreach ($this->knowledgeBase as $item) {
            $score = 0;
            $keywords = preg_split('/[\s　]+/', $query);
            foreach ($keywords as $keyword) {
                if (mb_strlen($keyword) < 2) continue;
                if (mb_stripos($item['question'], $keyword) !== false) $score += 2;
                if (mb_stripos($item['answer'], $keyword) !== false) $score += 1;
            }
            if ($score > 0) {
                $results[] = array_merge($item, ['score' => $score]);
            }
        }

        // スコア順にソート
        usort($results, fn($a, $b) => $b['score'] - $a['score']);

        $topResult = $results[0] ?? null;
        $answer = $topResult ? $topResult['answer'] : 'ご質問の内容に関する情報が見つかりませんでした。校舎スタッフにお問い合わせください。';

        // 検索履歴を保存
        $search = KnowledgeSearch::create([
            'user_id' => auth()->id(),
            'query' => $query,
            'answer' => $answer,
            'sources' => $topResult ? [['name' => $topResult['source'], 'page' => $topResult['page']]] : [],
        ]);

        return response()->json([
            'id' => $search->id,
            'query' => $query,
            'answer' => $answer,
            'sources' => $search->sources,
            'related' => array_slice($results, 1, 3),
        ]);
    }

    /**
     * フィードバック送信
     */
    public function feedback(Request $request, $id)
    {
        $search = KnowledgeSearch::findOrFail($id);
        $search->update(['feedback' => $request->feedback]);

        return response()->json(['message' => 'フィードバックを送信しました']);
    }

    /**
     * 検索履歴一覧
     */
    public function history(Request $request)
    {
        $history = KnowledgeSearch::where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get(['id', 'query', 'created_at', 'feedback']);

        return response()->json($history);
    }
}