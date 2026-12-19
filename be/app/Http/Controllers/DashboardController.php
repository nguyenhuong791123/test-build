<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Student;
use App\Models\Lead;
use App\Models\ChurnPrediction;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * 経営ダッシュボードのKPIデータを返す
     */
    public function index(Request $request)
    {
        $branchId = $request->query('branch_id');
        $brand = $request->query('brand');

        // 在籍生徒数
        $studentsQuery = Student::where('status', Student::STATUS_ENROLLED);
        if ($branchId) $studentsQuery->where('branch_id', $branchId);
        if ($brand) {
            $branchIds = Branch::where('brand', $brand)->pluck('id');
            $studentsQuery->whereIn('branch_id', $branchIds);
        }
        $totalStudents = $studentsQuery->count();

        // 今月新規リード数
        $leadsQuery = Lead::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year);
        if ($branchId) $leadsQuery->where('branch_id', $branchId);
        $newLeads = $leadsQuery->count();

        // 体験→入塾成約率（今月）
        $trialDone = Lead::where('stage', Lead::STAGE_TRIAL_DONE)
            ->orWhere('stage', Lead::STAGE_WON)
            ->whereMonth('created_at', now()->month)
            ->count();
        $won = Lead::where('stage', Lead::STAGE_WON)
            ->whereMonth('created_at', now()->month)
            ->count();
        $conversionRate = $trialDone > 0 ? round(($won / $trialDone) * 100, 1) : 0;

        // 退塾率（今月）
        $withdrawnThisMonth = Student::where('status', Student::STATUS_WITHDRAWN)
            ->whereMonth('withdrawal_date', now()->month)
            ->whereYear('withdrawal_date', now()->year)
            ->count();
        $churnRate = $totalStudents > 0 ? round(($withdrawnThisMonth / $totalStudents) * 100, 1) : 0;

        // 退塾リスク分布
        $riskDistribution = ChurnPrediction::select('risk_level', DB::raw('count(*) as count'))
            ->whereIn('id', function($query) {
                $query->select(DB::raw('MAX(id)'))
                    ->from('churn_predictions')
                    ->groupBy('student_id');
            })
            ->groupBy('risk_level')
            ->pluck('count', 'risk_level')
            ->toArray();

        // 月別入塾・退塾トレンド（過去6ヶ月）
        $monthlyTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $enrolled = Student::whereMonth('enrollment_date', $month->month)
                ->whereYear('enrollment_date', $month->year)
                ->count();
            $withdrawn = Student::whereMonth('withdrawal_date', $month->month)
                ->whereYear('withdrawal_date', $month->year)
                ->count();
            $monthlyTrend[] = [
                'month' => $month->format('Y年n月'),
                'enrolled' => $enrolled,
                'withdrawn' => $withdrawn,
            ];
        }

        // アラート・タスク
        $alerts = $this->getAlerts();

        // ブランド・校舎一覧
        $branches = Branch::where('is_active', true)->get(['id', 'name', 'brand']);

        return response()->json([
            'kpi' => [
                'total_students' => $totalStudents,
                'new_leads' => $newLeads,
                'conversion_rate' => $conversionRate,
                'churn_rate' => $churnRate,
            ],
            'risk_distribution' => [
                'high' => $riskDistribution[ChurnPrediction::RISK_HIGH] ?? 0,
                'medium' => $riskDistribution[ChurnPrediction::RISK_MEDIUM] ?? 0,
                'low' => $riskDistribution[ChurnPrediction::RISK_LOW] ?? 0,
            ],
            'monthly_trend' => $monthlyTrend,
            'alerts' => $alerts,
            'branches' => $branches,
        ]);
    }

    private function getAlerts(): array
    {
        $highRiskCount = ChurnPrediction::where('risk_level', ChurnPrediction::RISK_HIGH)
            ->whereIn('id', function($query) {
                $query->select(DB::raw('MAX(id)'))
                    ->from('churn_predictions')
                    ->groupBy('student_id');
            })
            ->count();

        $pendingTasks = Task::where('status', Task::STATUS_PENDING)
            ->where('due_date', '<=', now()->addDays(3))
            ->count();

        $alerts = [];
        if ($highRiskCount > 0) {
            $alerts[] = [
                'type' => 'danger',
                'message' => "退塾リスク高の生徒が {$highRiskCount} 名います",
                'link' => '/churn',
            ];
        }
        if ($pendingTasks > 0) {
            $alerts[] = [
                'type' => 'warning',
                'message' => "期限が近いタスクが {$pendingTasks} 件あります",
                'link' => '/tasks',
            ];
        }

        return $alerts;
    }
}