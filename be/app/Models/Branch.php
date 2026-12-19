<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'brand',
        'address',
        'phone',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ブランド定数
    const BRAND_JPREP = 'J PREP';
    const BRAND_SUNNYSIDE = 'Sunnyside';
    const BRAND_KIDS_APLUS = 'Kids A+';

    public function households()
    {
        return $this->hasMany(Household::class);
    }

    public function students()
    {
        return $this->hasMany(Student::class);
    }
}