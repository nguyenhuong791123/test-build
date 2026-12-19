<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChurnPrediction extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'household_id',
        'risk_score',
        'risk_level',
        'shap_values',
        'nba_actions',
        'predicted_at',
    ];

    protected $casts = [
        'risk_score' => 'float',
        'shap_values' => 'array',
        'nba_actions' => 'array',
        'predicted_at' => 'datetime',
    ];

    // リスクレベル定数
    const RISK_HIGH = 'high';
    const RISK_MEDIUM = 'medium';
    const RISK_LOW = 'low';

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function household()
    {
        return $this->belongsTo(Household::class);
    }
}