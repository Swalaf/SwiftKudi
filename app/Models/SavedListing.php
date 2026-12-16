<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Saved tasks, services and collected opportunities. Saved jobs keep using job_bookmarks,
 * which the job board and saved-job reminder emails already read.
 */
class SavedListing extends Model
{
    public const TYPES = [
        'task' => Task::class,
        'service' => ProfessionalService::class,
        'opportunity' => OpportunityCandidate::class,
    ];

    protected $fillable = ['user_id', 'listing_type', 'listing_id'];

    public function listing()
    {
        $class = self::TYPES[$this->listing_type] ?? null;

        return $class ? $class::find($this->listing_id) : null;
    }
}
