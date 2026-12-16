<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Addresses that must not receive email (hard bounces, complaints, manual blocks). */
class EmailSuppression extends Model
{
    public const REASON_BOUNCE = 'bounce';
    public const REASON_COMPLAINT = 'complaint';
    public const REASON_MANUAL = 'manual';

    protected $fillable = ['email', 'reason', 'detail'];

    public static function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public static function isSuppressed(string $email): bool
    {
        return static::where('email', static::normalize($email))->exists();
    }

    public static function suppress(string $email, string $reason, ?string $detail = null): self
    {
        return static::updateOrCreate(
            ['email' => static::normalize($email)],
            ['reason' => $reason, 'detail' => $detail ? mb_substr($detail, 0, 1000) : null]
        );
    }
}
