<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KnowledgeSearch extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'query',
        'answer',
        'sources',
        'feedback',
    ];

    protected $casts = [
        'sources' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}