<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'household_id',
        'branch_id',
        'name',
        'name_kana',
        'birth_date',
        'grade',
        'enrollment_date',
        'withdrawal_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'enrollment_date' => 'date',
        'withdrawal_date' => 'date',
    ];

    // ステータス定数
    const STATUS_ENROLLED = 'enrolled';
    const STATUS_TRIAL = 'trial';
    const STATUS_WITHDRAWN = 'withdrawn';
    const STATUS_PENDING = 'pending';

    public function household()
    {
        return $this->belongsTo(Household::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function churnPredictions()
    {
        return $this->hasMany(ChurnPrediction::class);
    }
}