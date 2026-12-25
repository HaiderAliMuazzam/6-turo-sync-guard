<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $fillable = ['car_id', 'renter_name', 'reference', 'pickup_at', 'return_at', 'status', 'replacement_for_id'];

    protected function casts(): array
    {
        return ['pickup_at' => 'immutable_datetime', 'return_at' => 'immutable_datetime'];
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function cases(): HasMany
    {
        return $this->hasMany(SyncCase::class);
    }
}
