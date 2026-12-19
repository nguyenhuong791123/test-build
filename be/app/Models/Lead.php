<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'source',
        'stage',
        'branch_id',
        'assigned_user_id',
        'notes',
        'lost_reason',
    ];

    // パイプラインステージ定数
    const STAGE_NEW = 'new';
    const STAGE_CONTACTED = 'contacted';
    const STAGE_TRIAL_SCHEDULED = 'trial_scheduled';
    const STAGE_TRIAL_DONE = 'trial_done';
    const STAGE_NEGOTIATING = 'negotiating';
    const STAGE_WON = 'won';
    const STAGE_LOST = 'lost';

    public static function stages(): array
    {
        return [
            self::STAGE_NEW => '新規',
            self::STAGE_CONTACTED => '接触済み',
            self::STAGE_TRIAL_SCHEDULED => '体験予定',
            self::STAGE_TRIAL_DONE => '体験済み',
            self::STAGE_NEGOTIATING => '商談中',
            self::STAGE_WON => '成約',
            self::STAGE_LOST => '失注',
        ];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }
}