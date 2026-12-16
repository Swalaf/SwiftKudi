<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailDeliveryLog extends Model
{
    use HasFactory;

    public const STATUS_SENDING = 'sending';
    public const STATUS_SENT = 'sent';
    // Accepted by a log/array mailer only: recorded, never delivered.
    public const STATUS_LOGGED = 'logged';
    public const STATUS_RETRYING = 'retrying';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'correlation_id', 'user_id', 'recipient_email', 'subject', 'status',
        'attempts', 'last_error', 'sent_at', 'category', 'campaign', 'is_optional', 'dedupe_key',
        'payload', 'next_attempt_at',
    ];

    protected $casts = [
        'attempts' => 'integer',
        'is_optional' => 'boolean',
        'sent_at' => 'datetime',
        'next_attempt_at' => 'datetime',
        'payload' => 'array',
    ];

    protected $hidden = ['payload'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
