<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\Branch;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    /**
     * リード一覧（カンバン用）
     */
    public function index(Request $request)
    {
        $query = Lead::with(['branch', 'assignedUser']);

        if ($request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                  ->orWhere('phone', 'ilike', "%{$search}%")
                  ->orWhere('email', 'ilike', "%{$search}%");
            });
        }

        if ($request->branch_id) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->stage) {
            $query->where('stage', $request->stage);
        }

        $leads = $query->orderBy('created_at', 'desc')->get();

        // カンバンボード用にステージ別にグループ化
        $kanban = [];
        foreach (Lead::stages() as $stage => $label) {
            $kanban[$stage] = [
                'label' => $label,
                'leads' => $leads->where('stage', $stage)->values(),
            ];
        }

        return response()->json([
            'kanban' => $kanban,
            'total' => $leads->count(),
        ]);
    }

    /**
     * リード作成
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email',
            'source' => 'required|string',
            'branch_id' => 'required|exists:branches,id',
        ]);

        // 重複チェック（電話番号・メールアドレス）
        $duplicate = Lead::where(function($q) use ($request) {
            if ($request->phone) $q->orWhere('phone', $request->phone);
            if ($request->email) $q->orWhere('email', $request->email);
        })->first();

        $lead = Lead::create(array_merge($request->all(), ['stage' => Lead::STAGE_NEW]));

        return response()->json([
            'lead' => $lead,
            'duplicate_warning' => $duplicate ? "類似リードが存在します: {$duplicate->name}" : null,
        ], 201);
    }

    /**
     * リード更新（ステージ移動など）
     */
    public function update(Request $request, $id)
    {
        $lead = Lead::findOrFail($id);
        $lead->update($request->all());

        return response()->json($lead);
    }

    /**
     * リード削除
     */
    public function destroy($id)
    {
        $lead = Lead::findOrFail($id);
        $lead->delete();

        return response()->json(['message' => 'リードを削除しました']);
    }
}