<?php

namespace App\Http\Controllers;

use App\Models\ChurnPrediction;
use App\Models\Student;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChurnController extends Controller
{
    /**
     * 退塾リスク一覧
     */
    public function index(Request $request)
    {
        $query = ChurnPrediction::with(['student.household.branch', 'student.branch'])
            ->whereIn('id', function($subQuery) {
                $subQuery->select(DB::raw('MAX(id)'))
                    ->from('churn_predictions')
                    ->groupBy('student_id');
            });

        if ($request->risk_level) {
            $query->where('risk_level', $request->risk_level);
        }

        if ($request->branch_id) {
            $query->whereHas('student', function($q) use ($request) {
                $q->where('branch_id', $request->branch_id);
            });
        }

        $predictions = $query->orderBy('risk_score', 'desc')->paginate(20);

        // サマリー
        $summary = ChurnPrediction::whereIn('id', function($subQuery) {
            $subQuery->select(DB::raw('MAX(id)'))
                ->from('churn_predictions')
                ->groupBy('student_id');
        })
        ->select('risk_level', DB::raw('count(*) as count'))
        ->groupBy('risk_level')
        ->pluck('count', 'risk_level');

        return response()->json([
            'predictions' => $predictions,
            'summary' => [
                'high' => $summary[ChurnPrediction::RISK_HIGH] ?? 0,
                'medium' => $summary[ChurnPrediction::RISK_MEDIUM] ?? 0,
                'low' => $summary[ChurnPrediction::RISK_LOW] ?? 0,
            ],
        ]);
    }

    /**
     * 退塾リスク詳細（SHAP・NBA）
     */
    public function show($id)
    {
        $prediction = ChurnPrediction::with(['student.household', 'student.branch'])
            ->findOrFail($id);

        return response()->json($prediction);
    }

    /**
     * 選択した生徒にタスクを一括作成
     */
    public function bulkCreateTasks(Request $request)
    {
        $request->validate([
            'student_ids' => 'required|array',
            'student_ids.*' => 'exists:students,id',
            'task_title' => 'required|string',
            'due_date' => 'required|date',
        ]);

        $tasks = [];
        foreach ($request->student_ids as $studentId) {
            $student = Student::with('household')->find($studentId);
            if ($student) {
                $task = Task::create([
                    'household_id' => $student->household_id,
                    'student_id' => $studentId,
                    'assigned_user_id' => auth()->id(),
                    'title' => $request->task_title,
                    'description' => "退塾リスク対応: {$student->name}",
                    'due_date' => $request->due_date,
                    'priority' => Task::PRIORITY_HIGH,
                    'status' => Task::STATUS_PENDING,
                ]);
                $tasks[] = $task;
            }
        }

        return response()->json([
            'message' => count($tasks) . '件のタスクを作成しました',
            'tasks' => $tasks,
        ]);
    }

    /**
     * 予測データを再生成（デモ用）
     */
    public function regenerate(Request $request)
    {
        $students = Student::where('status', Student::STATUS_ENROLLED)->get();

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

        return response()->json(['message' => '予測データを更新しました']);
    }
}