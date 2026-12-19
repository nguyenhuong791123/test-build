<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LineMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'household_id',
        'parent_contact_id',
        'line_user_id',
        'direction',
        'message',
        'message_type',
        'status',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    // 方向定数
    const DIRECTION_INBOUND = 'inbound';
    const DIRECTION_OUTBOUND = 'outbound';

    // ステータス定数
    const STATUS_OPEN = 'open';
    const STATUS_RESOLVED = 'resolved';

    public function household()
    {
        return $this->belongsTo(Household::class);
    }

    public function parentContact()
    {
        return $this->belongsTo(ParentContact::class);
    }
}