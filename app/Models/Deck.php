<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Deck extends Model
{
    protected $fillable = [
        'user_id',
        'deck_count',
        'stack',
        'piles',
        'shuffled',
        'last_used',
    ];

    protected function casts(): array
    {
        return [
            'stack' => 'array',
            'piles' => 'array',
            'shuffled' => 'boolean',
            'last_used' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
