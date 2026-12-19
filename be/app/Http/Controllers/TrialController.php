<?php

namespace App\Http\Controllers;

use App\Models\Trial;
use App\Models\Branch;
use Illuminate\Http\Request;

class TrialController extends Controller
{
    /**
     * 体験予約一覧
     */
    public function index(Request $request)
    {
        $query = Trial::with(['lead', 'branch']);

        if ($request->search) {
            $search = $request->search;
            $query->where('student_name', 'ilike', "%{$search}%")
                  ->orWhereHas('lead', function($q) use ($search) {
                      $q->where('name', 'ilike', "%{$search}%");
                  });
        }

        if ($request->branch_id) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $trials = $query->orderBy('trial_date', 'desc')->paginate(20);

        return response()->json($trials);
    }

    /**
     * 体験予約作成
     */
    public function store(Request $request)
    {
        $request->validate([
            'lead_id' => 'required|exists:leads,id',
            'student_name' => 'required|string',
            'branch_id' => 'required|exists:branches,id',
            'trial_date' => 'required|date',
        ]);

        $trial = Trial::create(array_merge($request->all(), [
            'status' => Trial::STATUS_SCHEDULED,
            'day0_sent' => false,
            'day2_sent' => false,
            'day5_sent' => false,
        ]));

        return response()->json($trial->load(['lead', 'branch']), 201);
    }

    /**
     * フォローワークフロー更新（Day0/2/5送信済みにする）
     */
    public function updateFollowUp(Request $request, $id)
    {
        $trial = Trial::findOrFail($id);
        $day = $request->day;

        if ($day === 'day0') $trial->day0_sent = true;
        elseif ($day === 'day2') $trial->day2_sent = true;
        elseif ($day === 'day5') $trial->day5_sent = true;

        $trial->save();

        return response()->json($trial);
    }

    /**
     * ステータス更新
     */
    public function update(Request $request, $id)
    {
        $trial = Trial::findOrFail($id);
        $trial->update($request->all());

        return response()->json($trial);
    }
}