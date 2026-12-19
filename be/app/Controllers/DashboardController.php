<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BaseController;

class DashboardController extends BaseController
{
    public function index(array $params = []): void
    {
        Auth::requireAuth();

        // ダッシュボードのサマリーデータ（デモ用固定データ）
        $data = [
            'summary' => [
                'trial_to_enrollment_rate' => 71.2,
                'trial_to_enrollment_rate_prev' => 69.0,
                'churn_rate' => 18.5,
                'churn_rate_prev' => 22.0,
                'total_students' => 847,
                'total_students_prev' => 821,
                'new_leads_this_month' => 63,
                'new_leads_prev' => 54,
            ],
            'monthly_trend' => [
                ['month' => '2026-07', 'enrollment' => 42, 'churn' => 18],
                ['month' => '2026-08', 'enrollment' => 38, 'churn' => 15],
                ['month' => '2026-09', 'enrollment' => 55, 'churn' => 20],
                ['month' => '2026-10', 'enrollment' => 61, 'churn' => 17],
                ['month' => '2026-11', 'enrollment' => 48, 'churn' => 14],
                ['month' => '2026-12', 'enrollment' => 52, 'churn' => 12],
            ],
            'churn_risk_distribution' => [
                'high' => 34,
                'medium' => 87,
                'low' => 726,
            ],
            'alerts' => [
                ['id' => 1, 'type' => 'danger', 'message' => '退塾リスク高：田中 花子（J PREP 渋谷）', 'created_at' => '2026-12-20T09:00:00'],
                ['id' => 2, 'type' => 'warning', 'message' => '欠席3回超：鈴木 太郎（Sunnyside 自由が丘）', 'created_at' => '2026-12-20T08:30:00'],
                ['id' => 3, 'type' => 'info', 'message' => '体験フォローDay2：佐藤 美咲（Kids A+ 中目黒）', 'created_at' => '2026-12-20T08:00:00'],
                ['id' => 4, 'type' => 'danger', 'message' => '退塾リスク高：山田 健一（J PREP 新宿）', 'created_at' => '2026-12-19T17:00:00'],
                ['id' => 5, 'type' => 'warning', 'message' => '未対応リード：伊藤 裕子（LINE問い合わせ）', 'created_at' => '2026-12-19T16:00:00'],
            ],
            'tasks' => [
                ['id' => 1, 'title' => '田中 花子 保護者面談設定', 'due_date' => '2026-12-21', 'priority' => 'high'],
                ['id' => 2, 'title' => '鈴木 太郎 欠席リマインド送信', 'due_date' => '2026-12-20', 'priority' => 'medium'],
                ['id' => 3, 'title' => '12月度KPIレポート作成', 'due_date' => '2026-12-25', 'priority' => 'low'],
            ],
            'brands' => ['J PREP', 'Kids A+', 'Sunnyside'],
            'schools' => [
                ['id' => 1, 'name' => '渋谷校', 'brand' => 'J PREP'],
                ['id' => 2, 'name' => '新宿校', 'brand' => 'J PREP'],
                ['id' => 3, 'name' => '中目黒校', 'brand' => 'Kids A+'],
                ['id' => 4, 'name' => '自由が丘校', 'brand' => 'Sunnyside'],
                ['id' => 5, 'name' => '二子玉川校', 'brand' => 'J PREP'],
            ],
        ];

        $this->json($data);
    }

    public function export(array $params = []): void
    {
        Auth::requireAuth();

        // CSVデータ生成（デモ用）
        $csv = "指標,値,前月比\n";
        $csv .= "体験→入塾成約率,71.2%,+2.2pt\n";
        $csv .= "退塾率,18.5%,-3.5pt\n";
        $csv .= "在籍生徒数,847名,+26名\n";
        $csv .= "今月新規リード数,63件,+9件\n";

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dashboard_' . date('Ymd') . '.csv"');
        echo "\xEF\xBB\xBF" . $csv; // BOM付きUTF-8
    }
}