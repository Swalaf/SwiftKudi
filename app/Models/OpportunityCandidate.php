<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OpportunityCandidate extends Model
{
 protected $guarded = ['id'];
 protected $casts = ['payload'=>'array','eligible_countries'=>'array','worldwide'=>'boolean','published_at'=>'datetime','deadline'=>'datetime','checked_at'=>'datetime'];
}
