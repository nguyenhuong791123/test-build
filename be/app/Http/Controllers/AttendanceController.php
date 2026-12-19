<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    /**
     * 出席一覧
     */
    public function index(Request $request)
    {
        $query = Attendance::with(['student.household', 'branch']);

        if ($request->branch_id) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->date_from) {
            $query->where('date', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->where('date', '<=', $request->date_to);
        }

        $attendances = $query->orderBy('date', 'desc')->paginate(30);

        // 欠席超過アラート（今月3回以上欠席の生徒）
        $absentAlerts = DB::table('attendances')
            ->join('students', 'attendances.student_id', '=', 'students.id')
            ->select('students.id', 'students.name', DB::raw('count(*) as absent_count'))
            ->where('attendances.status', Attendance::STATUS_ABSENT)
            ->whereMonth('attendances.date', now()->month)
            ->groupBy('students.id', 'students.name')
            ->having('absent_count', '>=', 3)
            ->get();

        return response()->json([
            'attendances' => $attendances,
            'absent_alerts' => $absentAlerts,
        ]);
    }

    /**
     * 出席記録作成
     */
    public function store(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'branch_id' => 'required|exists:branches,id',
            'date' => 'required|date',
            'status' => 'required|in:present,absent,makeup,late',
        ]);

        $attendance = Attendance::updateOrCreate(
            ['student_id' => $request->student_id, 'date' => $request->date],
            $request->all()
        );

        return response()->json($attendance, 201);
    }

    /**
     * 出席更新
     */
    public function update(Request $request, $id)
    {
        $attendance = Attendance::findOrFail($id);
        $attendance->update($request->all());

        return response()->json($attendance);
    }
}