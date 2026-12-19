<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PasswordResetCode extends Model
{
    protected $fillable = [
        'user_id', 'challenge_id', 'subject_key', 'binding_hash', 'code_hash',
        'attempts', 'expires_at', 'verified_at', 'used_at', 'revoked_at', 'sent_at', 'resend_at',
    ];

    protected $hidden = ['code_hash', 'binding_hash', 'challenge_id', 'subject_key'];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'used_at' => 'datetime',
            'revoked_at' => 'datetime',
            'sent_at' => 'datetime',
            'resend_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isLive(): bool
    {
        return ! $this->used_at && ! $this->revoked_at && $this->expires_at->isFuture();
    }
}
