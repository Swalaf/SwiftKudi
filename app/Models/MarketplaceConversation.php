<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketplaceConversation extends Model
{
    protected $fillable = [
        'type',
        'reference_id',
        'buyer_id',
        'seller_id',
        'status',
        'last_message_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function messages()
    {
        return $this->hasMany(MarketplaceMessage::class, 'conversation_id')->orderBy('created_at', 'asc');
    }

    public function latestMessage()
    {
        return $this->hasOne(MarketplaceMessage::class, 'conversation_id')->latestOfMany();
    }

    public function unreadMessages()
    {
        return $this->hasMany(MarketplaceMessage::class, 'conversation_id')->where('is_read', false);
    }

    public function unreadCount()
    {
        return $this->unreadMessages()->count();
    }

    public function reference()
    {
        return $this->morphTo('reference', 'type', 'reference_id');
    }

    public function markAsRead()
    {
        $this->unreadMessages()->update(['is_read' => true]);
    }

    /**
     * Mark the messages the other person sent as read for this member.
     */
    public function markAsReadFor($userId)
    {
        $this->unreadMessages()->where('sender_id', '!=', $userId)->update(['is_read' => true]);
    }

    public function hasParticipant($userId): bool
    {
        return (int) $this->buyer_id === (int) $userId || (int) $this->seller_id === (int) $userId;
    }

    public function close()
    {
        $this->update(['status' => 'closed']);
    }

    public function resolve()
    {
        $this->update(['status' => 'resolved']);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where(function ($q) use ($userId) {
            $q->where('buyer_id', $userId)->orWhere('seller_id', $userId);
        });
    }

    /** The existing conversation between two members about one listing, either way round. */
    public static function between($type, $referenceId, $userA, $userB): ?self
    {
        return self::where('type', $type)
            ->where('reference_id', $referenceId)
            ->where(function ($q) use ($userA, $userB) {
                $q->where(function ($q2) use ($userA, $userB) {
                    $q2->where('buyer_id', $userA)->where('seller_id', $userB);
                })->orWhere(function ($q2) use ($userA, $userB) {
                    $q2->where('buyer_id', $userB)->where('seller_id', $userA);
                });
            })
            ->first();
    }

    public static function findOrCreate($type, $referenceId, $buyerId, $sellerId)
    {
        $conversation = self::between($type, $referenceId, $buyerId, $sellerId);

        if (!$conversation) {
            $conversation = self::create([
                'type' => $type,
                'reference_id' => $referenceId,
                'buyer_id' => $buyerId,
                'seller_id' => $sellerId,
                'status' => 'active',
            ]);
        }

        return $conversation;
    }
}
