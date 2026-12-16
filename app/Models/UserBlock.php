<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserBlock extends Model
{
    protected $fillable = ['blocker_id', 'blocked_id'];

    public function blocked()
    {
        return $this->belongsTo(User::class, 'blocked_id');
    }

    /** Ids of members this user has blocked. */
    public static function blockedBy(int $userId): array
    {
        return static::where('blocker_id', $userId)->pluck('blocked_id')->map(fn ($id) => (int) $id)->all();
    }

    /** True when either member has blocked the other. */
    public static function between(int $a, int $b): bool
    {
        return static::where(fn ($q) => $q->where('blocker_id', $a)->where('blocked_id', $b))
            ->orWhere(fn ($q) => $q->where('blocker_id', $b)->where('blocked_id', $a))
            ->exists();
    }
}
