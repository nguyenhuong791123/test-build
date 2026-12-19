<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Branch;
use App\Models\Household;
use App\Models\ParentContact;
use App\Models\Student;
use App\Models\Lead;
use App\Models\Trial;
use App\Models\Attendance;
use App\Models\ContactHistory;
use App\Models\Task;
use App\Models\ChurnPrediction;
use App\Models\LineMessage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 校舎（ブランド別）
        $branches = [
            Branch::create(['name' => '渋谷校', 'brand' => 'J PREP', 'address' => '東京都渋谷区', 'phone' => '03-1234-5678']),
            Branch::create(['name' => '池袋校', 'brand' => 'J PREP', 'address' => '東京都豊島区', 'phone' => '03-2345-6789']),
            Branch::create(['name' => '自由が丘校', 'brand' => 'Sunnyside', 'address' => '東京都目黒区', 'phone' => '03-3456-7890']),
            Branch::create(['name' => '二子玉川校', 'brand' => 'Kids A+', 'address' => '東京都世田谷区', 'phone' => '03-4567-8901']),
        ];

        // ユーザー
        $admin = User::create([
            'name' => '佐藤 管理者',
            'email' => 'admin@jprep.jp',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'branch_id' => null,
            'is_active' => true,
        ]);

        $manager1 = User::create([
            'name' => '田中 校舎長',
            'email' => 'manager@jprep.jp',
            'password' => Hash::make('password'),
            'role' => 'manager',
            'branch_id' => $branches[0]->id,
            'is_active' => true,
        ]);

        $staff1 = User::create([
            'name' => '鈴木 受付',
            'email' => 'staff@jprep.jp',
            'password' => Hash::make('password'),
            'role' => 'staff',
            'branch_id' => $branches[0]->id,
            'is_active' => true,
        ]);

        // 世帯・保護者・生徒データ
        $householdData = [
            ['山田家', '東京都渋谷区神宮前1-1-1', '090-1234-5678', 'yamada@example.com', 0],
            ['佐藤家', '東京都豊島区池袋2-2-2', '090-2345-6789', 'sato@example.com', 0],
            ['田中家', '東京都目黒区自由が丘3-3-3', '090-3456-7890', 'tanaka@example.com', 2],
            ['鈴木家', '東京都世田谷区4-4-4', '090-4567-8901', 'suzuki@example.com', 1],
            ['高橋家', '東京都渋谷区5-5-5', '090-5678-9012', 'takahashi@example.com', 0],
            ['伊藤家', '東京都豊島区6-6-6', '090-6789-0123', 'ito@example.com', 3],
            ['渡辺家', '東京都目黒区7-7-7', '090-7890-1234', 'watanabe@example.com', 2],
            ['中村家', '東京都世田谷区8-8-8', '090-8901-2345', 'nakamura@example.com', 1],
        ];

        $parentNames = ['花子', '次郎', '三郎', '四郎', '五郎', '六郎', '七郎', '八郎'];
        $studentNames = [
            ['太郎', '次郎'], ['一花', '二葉'], ['健一'], ['美咲', '悠斗', '心'],
            ['蓮'], ['彩花', '大翔'], ['柚葉'], ['颯太'],
        ];
        $grades = ['小学1年', '小学2年', '小学3年', '小学4年', '小学5年', '小学6年', '中学1年', '中学2年', '中学3年', '高校1年', '高校2年', '高校3年'];

        $households = [];
        foreach ($householdData as $i => $data) {
            [$name, $address, $phone, $email, $branchIndex] = $data;
            $household = Household::create([
                'name' => $name,
                'address' => $address,
                'phone' => $phone,
                'email' => $email,
                'branch_id' => $branches[$branchIndex]->id,
            ]);
            $households[] = $household;

            // 保護者
            ParentContact::create([
                'household_id' => $household->id,
                'name' => str_replace('家', ' ' . $parentNames[$i], $name),
                'name_kana' => 'サンプル カナ',
                'phone' => $phone,
                'email' => $email,
                'line_user_id' => 'U' . str_pad($i + 1, 10, '0', STR_PAD_LEFT),
                'relationship' => $i % 2 === 0 ? '母' : '父',
                'is_primary' => true,
            ]);

            // 生徒
            foreach ($studentNames[$i] as $studentName) {
                $lastName = str_replace('家', '', $name);
                $status = $i < 6 ? Student::STATUS_ENROLLED : Student::STATUS_WITHDRAWN;
                Student::create([
                    'household_id' => $household->id,
                    'branch_id' => $branches[$branchIndex]->id,
                    'name' => $lastName . ' ' . $studentName,
                    'name_kana' => 'サンプル カナ',
                    'birth_date' => now()->subYears(mt_rand(7, 16))->format('Y-m-d'),
                    'grade' => $grades[mt_rand(0, 11)],
                    'enrollment_date' => now()->subMonths(mt_rand(1, 24))->format('Y-m-d'),
                    'withdrawal_date' => $status === Student::STATUS_WITHDRAWN ? now()->subDays(mt_rand(1, 30))->format('Y-m-d') : null,
                    'status' => $status,
                ]);
            }

            // コンタクト履歴
            $channels = ['LINE', 'phone', 'visit', 'email'];
            for ($j = 0; $j < mt_rand(2, 5); $j++) {
                ContactHistory::create([
                    'household_id' => $household->id,
                    'user_id' => $staff1->id,
                    'channel' => $channels[array_rand($channels)],
                    'direction' => mt_rand(0, 1) ? 'inbound' : 'outbound',
                    'summary' => ['体験授業のご案内', '月謝についてのお問い合わせ', '欠席連絡を受けた', '入塾手続きの確認', '面談の日程調整'][array_rand([0,1,2,3,4])],
                    'detail' => 'サンプルの対応詳細テキストです。',
                ]);
            }

            // タスク
            Task::create([
                'household_id' => $household->id,
                'assigned_user_id' => $staff1->id,
                'title' => ['フォローアップ電話', '面談日程調整', '資料送付', '入塾手続き確認'][array_rand([0,1,2,3])],
                'due_date' => now()->addDays(mt_rand(1, 14))->format('Y-m-d'),
                'status' => ['pending', 'in_progress'][array_rand([0,1])],
                'priority' => ['high', 'medium', 'low'][array_rand([0,1,2])],
            ]);
        }

        // リードデータ
        $sources = ['Web問い合わせ', 'LINE', '紹介', '電話', 'チラシ'];
        $stages = [Lead::STAGE_NEW, Lead::STAGE_CONTACTED, Lead::STAGE_TRIAL_SCHEDULED, Lead::STAGE_TRIAL_DONE, Lead::STAGE_NEGOTIATING, Lead::STAGE_WON, Lead::STAGE_LOST];
        $leadNames = ['木村 花子', '林 太郎', '小林 次郎', '加藤 美咲', '吉田 健一', '山口 愛', '松本 蓮', '井上 彩', '木下 大翔', '橋本 颯太'];

        foreach ($leadNames as $i => $name) {
            $lead = Lead::create([
                'name' => $name,
                'phone' => '090-' . str_pad(mt_rand(1000, 9999), 4, '0', STR_PAD_LEFT) . '-' . str_pad(mt_rand(1000, 9999), 4, '0', STR_PAD_LEFT),
                'email' => strtolower(str_replace(' ', '.', $name)) . '@example.com',
                'source' => $sources[array_rand($sources)],
                'stage' => $stages[$i % count($stages)],
                'branch_id' => $branches[array_rand($branches)]->id,
                'assigned_user_id' => $staff1->id,
                'notes' => 'サンプルリードのメモ',
            ]);

            // 体験予約（trial_scheduled以降のリードに作成）
            if (in_array($lead->stage, [Lead::STAGE_TRIAL_SCHEDULED, Lead::STAGE_TRIAL_DONE, Lead::STAGE_WON])) {
                Trial::create([
                    'lead_id' => $lead->id,
                    'student_name' => $name . 'の子ども',
                    'branch_id' => $lead->branch_id,
                    'trial_date' => now()->addDays(mt_rand(-10, 10)),
                    'status' => $lead->stage === Lead::STAGE_TRIAL_SCHEDULED ? Trial::STATUS_SCHEDULED : Trial::STATUS_COMPLETED,
                    'day0_sent' => true,
                    'day2_sent' => mt_rand(0, 1) === 1,
                    'day5_sent' => false,
                ]);
            }
        }

        // 出席データ
        $students = Student::where('status', Student::STATUS_ENROLLED)->get();
        $statuses = ['present', 'present', 'present', 'absent', 'makeup'];
        foreach ($students as $student) {
            for ($d = 0; $d < 20; $d++) {
                $date = now()->subDays($d * 2);
                Attendance::create([
                    'student_id' => $student->id,
                    'branch_id' => $student->branch_id,
                    'date' => $date->format('Y-m-d'),
                    'status' => $statuses[array_rand($statuses)],
                ]);
            }
        }

        // 退塾予兆データ
        foreach ($students as $student) {
            $riskScore = round(mt_rand(5, 95) / 100, 2);
            $riskLevel = $riskScore >= 0.7 ? 'high' : ($riskScore >= 0.4 ? 'medium' : 'low');

            ChurnPrediction::create([
                'student_id' => $student->id,
                'household_id' => $student->household_id,
                'risk_score' => $riskScore,
                'risk_level' => $riskLevel,
                'shap_values' => [
                    ['feature' => '欠席回数（今月）', 'value' => round(mt_rand(1, 50) / 100, 2)],
                    ['feature' => '在籍期間', 'value' => -round(mt_rand(1, 30) / 100, 2)],
                    ['feature' => '保護者コンタクト頻度', 'value' => -round(mt_rand(1, 20) / 100, 2)],
                    ['feature' => '成績変化', 'value' => round(mt_rand(1, 25) / 100, 2)],
                    ['feature' => '兄弟の退塾履歴', 'value' => round(mt_rand(0, 15) / 100, 2)],
                ],
                'nba_actions' => [
                    '保護者へのフォローアップ電話',
                    '担当講師との面談設定',
                    '特別補講の提案',
                ],
                'predicted_at' => now(),
            ]);
        }

        // LINEメッセージデータ
        $lineContacts = [
            ['U0000000001', $households[0]->id, '体験授業について聞きたいのですが、空きはありますか？'],
            ['U0000000002', $households[1]->id, '来週の授業を欠席します。よろしくお願いします。'],
            ['U0000000003', $households[2]->id, '月謝の引き落とし日を教えていただけますか？'],
            ['U0000000004', $households[3]->id, '振替授業の申し込みをしたいです。'],
        ];

        foreach ($lineContacts as $contact) {
            [$lineUserId, $householdId, $message] = $contact;

            LineMessage::create([
                'household_id' => $householdId,
                'line_user_id' => $lineUserId,
                'direction' => 'inbound',
                'message' => $message,
                'message_type' => 'text',
                'status' => 'open',
            ]);

            LineMessage::create([
                'household_id' => $householdId,
                'line_user_id' => $lineUserId,
                'direction' => 'outbound',
                'message' => 'お問い合わせありがとうございます。担当者より折り返しご連絡いたします。',
                'message_type' => 'text',
                'status' => 'open',
                'read_at' => now(),
            ]);
        }
    }
}