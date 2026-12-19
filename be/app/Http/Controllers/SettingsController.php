<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    /**
     * ユーザー一覧
     */
    public function users(Request $request)
    {
        $users = User::with('branch')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($users);
    }

    /**
     * ユーザー招待（作成）
     */
    public function inviteUser(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users',
            'role' => 'required|in:staff,manager,admin,parent',
            'branch_id' => 'nullable|exists:branches,id',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make('password123'),
            'role' => $request->role,
            'branch_id' => $request->branch_id,
            'is_active' => true,
        ]);

        return response()->json($user, 201);
    }

    /**
     * PII監査ログ（デモ用）
     */
    public function auditLog(Request $request)
    {
        // デモ用の監査ログデータ
        $logs = [
            [
                'id' => 1,
                'user' => '田中 太郎',
                'action' => 'PII閲覧',
                'target' => '山田 花子（世帯ID: 1023）',
                'ip_address' => '192.168.1.10',
                'created_at' => now()->subHours(2)->toISOString(),
            ],
            [
                'id' => 2,
                'user' => '佐藤 管理者',
                'action' => 'マスキング解除',
                'target' => '鈴木 一郎（世帯ID: 2041）',
                'ip_address' => '192.168.1.5',
                'created_at' => now()->subHours(5)->toISOString(),
            ],
            [
                'id' => 3,
                'user' => '高橋 受付',
                'action' => 'PII閲覧',
                'target' => '伊藤 次郎（世帯ID: 1156）',
                'ip_address' => '192.168.1.20',
                'created_at' => now()->subDay()->toISOString(),
            ],
        ];

        return response()->json(['data' => $logs]);
    }

    /**
     * 校舎一覧
     */
    public function branches()
    {
        $branches = Branch::all();
        return response()->json($branches);
    }
}