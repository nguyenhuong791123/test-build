<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParentContact extends Model
{
    use HasFactory;

    protected $table = 'parent_contacts';

    protected $fillable = [
        'household_id',
        'name',
        'name_kana',
        'phone',
        'email',
        'line_user_id',
        'relationship',
        'is_primary',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
    ];

    public function household()
    {
        return $this->belongsTo(Household::class);
    }
}