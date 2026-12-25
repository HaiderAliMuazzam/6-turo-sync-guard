<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseEvent extends Model
{
    protected $fillable = ['sync_case_id', 'type', 'description'];

    public function syncCase(): BelongsTo
    {
        return $this->belongsTo(SyncCase::class);
    }
}
