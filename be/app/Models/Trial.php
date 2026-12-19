<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Trial extends Model
{
    use HasFactory;

    protected $fillable = [
        'lead_id',
        'student_name',
        'branch_id',
        'trial_date',
        'status',
        'day0_sent',
        'day2_sent',
        'day5_sent',
        'notes',
    ];

    protected $casts = [
        'trial_date' => 'datetime',
        'day0_sent' => 'boolean',
        'day2_sent' => 'boolean',
        'day5_sent' => 'boolean',
    ];

    // ステータス定数
    const STATUS_SCHEDULED = 'scheduled';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_NO_SHOW = 'no_show';

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}