<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'branch_id',
        'date',
        'status',
        'makeup_date',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'makeup_date' => 'date',
    ];

    // ステータス定数
    const STATUS_PRESENT = 'present';
    const STATUS_ABSENT = 'absent';
    const STATUS_MAKEUP = 'makeup';
    const STATUS_LATE = 'late';

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}