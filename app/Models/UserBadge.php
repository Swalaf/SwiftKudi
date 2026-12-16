<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;

class UserBadge extends Pivot
{
    use HasFactory;

    // Used as the pivot of User::badges() and Badge::users(), so it must be a Pivot (a plain Model
    // made every badge award fail, including the welcome badge at the end of onboarding).
    protected $table = 'user_badges';

    public $incrementing = true;

    protected $fillable = [
        'user_id',
        'badge_id',
        'earned_at',
    ];

    protected $casts = [
        'earned_at' => 'datetime',
    ];

    /**
     * Relationship: User
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relationship: Badge
     */
    public function badge()
    {
        return $this->belongsTo(Badge::class);
    }
}
