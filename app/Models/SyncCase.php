<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SyncCase extends Model
{
    protected $fillable = ['booking_id', 'conflicting_booking_id', 'proposed_car_id', 'status', 'renter_response', 'last_sync_at', 'last_sync_result', 'message_draft', 'closed_at'];

    protected function casts(): array
    {
        return ['last_sync_at' => 'immutable_datetime', 'closed_at' => 'immutable_datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function conflictingBooking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'conflicting_booking_id');
    }

    public function proposedCar(): BelongsTo
    {
        return $this->belongsTo(Car::class, 'proposed_car_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(CaseEvent::class);
    }
}
