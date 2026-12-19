<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContactHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'household_id',
        'user_id',
        'channel',
        'direction',
        'summary',
        'detail',
    ];

    // チャンネル定数
    const CHANNEL_LINE = 'LINE';
    const CHANNEL_PHONE = 'phone';
    const CHANNEL_WEB = 'web';
    const CHANNEL_VISIT = 'visit';
    const CHANNEL_EMAIL = 'email';

    public function household()
    {
        return $this->belongsTo(Household::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}