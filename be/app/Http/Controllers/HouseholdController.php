<?php

namespace App\Http\Controllers;

use App\Models\Household;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HouseholdController extends Controller
{
    /**
     * 世帯一覧
     */
    public function index(Request $request)
    {
        $query = Household::with(['branch', 'parents', 'students', 'churnPrediction']);

        if ($request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                  ->orWhere('phone', 'ilike', "%{$search}%")
                  ->orWhereHas('parents', function($pq) use ($search) {
                      $pq->where('name', 'ilike', "%{$search}%");
                  });
            });
        }

        if ($request->branch_id) {
            $query->where('branch_id', $request->branch_id);
        }

        $households = $query->orderBy('created_at', 'desc')->paginate(20);

        return response()->json($households);
    }

    /**
     * 世帯詳細（360ビュー）
     */
    public function show($id)
    {
        $household = Household::with([
            'branch',
            'parents',
            'students.branch',
            'students.churnPredictions',
            'contacts.user',
            'tasks.assignedUser',
            'churnPrediction',
        ])->findOrFail($id);

        return response()->json($household);
    }

    /**
     * 世帯作成
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email',
            'branch_id' => 'required|exists:branches,id',
        ]);

        $household = Household::create($request->all());

        return response()->json($household, 201);
    }

    /**
     * 世帯更新
     */
    public function update(Request $request, $id)
    {
        $household = Household::findOrFail($id);
        $household->update($request->all());

        return response()->json($household);
    }

    /**
     * コンタクト履歴追加
     */
    public function addContact(Request $request, $id)
    {
        $request->validate([
            'channel' => 'required|string',
            'direction' => 'required|string',
            'summary' => 'required|string',
            'detail' => 'nullable|string',
        ]);

        $household = Household::findOrFail($id);
        $contact = $household->contacts()->create([
            'user_id' => auth()->id(),
            'channel' => $request->channel,
            'direction' => $request->direction,
            'summary' => $request->summary,
            'detail' => $request->detail,
        ]);

        return response()->json($contact->load('user'), 201);
    }

    /**
     * タスク追加
     */
    public function addTask(Request $request, $id)
    {
        $request->validate([
            'title' => 'required|string',
            'due_date' => 'required|date',
            'priority' => 'required|in:high,medium,low',
        ]);

        $household = Household::findOrFail($id);
        $task = $household->tasks()->create([
            'assigned_user_id' => auth()->id(),
            'title' => $request->title,
            'description' => $request->description,
            'due_date' => $request->due_date,
            'priority' => $request->priority,
            'status' => 'pending',
        ]);

        return response()->json($task, 201);
    }
}