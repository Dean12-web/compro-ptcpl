<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $fillable = [
        'name',
        'company',
        'country',
        'email',
        'phone',
        'message',
        'is_read',
        'is_spam',
        'spam_reason',
        'spam_marked_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'is_spam' => 'boolean',
        'spam_marked_at' => 'datetime',
    ];

    public function scopeInbox(Builder $query): Builder
    {
        return $query->where('is_spam', false);
    }

    public function scopeSpam(Builder $query): Builder
    {
        return $query->where('is_spam', true);
    }

}
