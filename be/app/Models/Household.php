<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Household extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'phone',
        'email',
        'branch_id',
        'notes',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function parents()
    {
        return $this->hasMany(ParentContact::class);
    }

    public function students()
    {
        return $this->hasMany(Student::class);
    }

    public function contacts()
    {
        return $this->hasMany(ContactHistory::class)->orderBy('created_at', 'desc');
    }

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    public function churnPrediction()
    {
        return $this->hasOne(ChurnPrediction::class)->latest();
    }
}