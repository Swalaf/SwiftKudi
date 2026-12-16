<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A browser that asked for alerts without signing in. */
class PushVisitor extends Model
{
    protected $fillable = ['endpoint', 'endpoint_hash', 'p256dh', 'auth_token', 'content_encoding'];
}
