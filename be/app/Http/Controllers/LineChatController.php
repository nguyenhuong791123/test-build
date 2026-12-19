<?php

namespace App\Http\Controllers;

use App\Models\LineMessage;
use App\Models\Household;
use App\Models\ParentContact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LineChatController extends Controller
{
    /**
     * LINEコンタクト一覧（左ペイン）
     */
    public function contacts(Request $request)
    {
        $status = $request->status;

        $query = LineMessage::select(
                'line_user_id',
                'household_id',
                DB::raw('MAX(created_at) as last_message_at'),
                DB::raw('COUNT(CASE WHEN direction = \'inbound\' AND read_at IS NULL THEN 1 END) as unread_count'),
                DB::raw('MAX(message) as last_message'),
                DB::raw('MAX(status) as status')
            )
            ->groupBy('line_user_id', 'household_id');

        if ($status) {
            $query->having(DB::raw('MAX(status)'), $status);
        }

        $contacts = $query->orderBy('last_message_at', 'desc')->paginate(30);

        // 世帯情報を追加
        foreach ($contacts as $contact) {
            if ($contact->household_id) {
                $contact->household = Household::with('parents')
                    ->find($contact->household_id, ['id', 'name']);
            }
        }

        return response()->json($contacts);
    }

    /**
     * チャット履歴（右ペイン）
     */
    public function messages(Request $request, $lineUserId)
    {
        $messages = LineMessage::where('line_user_id', $lineUserId)
            ->orderBy('created_at', 'asc')
            ->paginate(50);

        // 未読を既読に
        LineMessage::where('line_user_id', $lineUserId)
            ->where('direction', 'inbound')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json($messages);
    }

    /**
     * メッセージ送信
     */
    public function send(Request $request)
    {
        $request->validate([
            'line_user_id' => 'required|string',
            'message' => 'required|string',
        ]);

        $message = LineMessage::create([
            'household_id' => $request->household_id,
            'line_user_id' => $request->line_user_id,
            'direction' => LineMessage::DIRECTION_OUTBOUND,
            'message' => $request->message,
            'message_type' => 'text',
            'status' => LineMessage::STATUS_OPEN,
        ]);

        return response()->json($message, 201);
    }

    /**
     * 世帯に紐付ける
     */
    public function linkHousehold(Request $request, $lineUserId)
    {
        $request->validate([
            'household_id' => 'required|exists:households,id',
        ]);

        LineMessage::where('line_user_id', $lineUserId)
            ->update(['household_id' => $request->household_id]);

        return response()->json(['message' => '世帯に紐付けました']);
    }

    /**
     * 対応済みにする
     */
    public function resolve(Request $request, $lineUserId)
    {
        LineMessage::where('line_user_id', $lineUserId)
            ->update(['status' => LineMessage::STATUS_RESOLVED]);

        return response()->json(['message' => '対応済みにしました']);
    }
}