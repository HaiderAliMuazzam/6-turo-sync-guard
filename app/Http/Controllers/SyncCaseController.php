<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Car;
use App\Models\SyncCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SyncCaseController extends Controller
{
    public function show(SyncCase $syncCase): View
    {
        $syncCase->load(['booking.car', 'conflictingBooking.car', 'proposedCar', 'events' => fn ($query) => $query->latest()]);
        $booking = $syncCase->booking;
        $conflictingBooking = $syncCase->conflictingBooking;
        if ($booking->pickup_at->greaterThan($conflictingBooking->pickup_at)) {
            [$booking, $conflictingBooking] = [$conflictingBooking, $booking];
        }
        $freeCars = Car::query()->where('active', true)->whereKeyNot($conflictingBooking->car_id)->whereDoesntHave('bookings', fn ($query) => $query->where('status', 'confirmed')->where('id', '!=', $booking->id)->where('pickup_at', '<', $booking->return_at)->where('return_at', '>', $booking->pickup_at))->orderBy('name')->get();

        return view('cases.show', compact('syncCase', 'freeCars'));
    }

    public function draft(Request $request, SyncCase $syncCase): RedirectResponse
    {
        $validated = $request->validate(['message_draft' => ['required', 'string', 'max:2000']]);
        $syncCase->update(['message_draft' => $validated['message_draft']]);
        $syncCase->events()->create(['type' => 'message_drafted', 'description' => 'A renter message was drafted for operator review.']);

        return back()->with('status', 'Message draft saved. Copy it into your normal renter conversation.');
    }

    public function response(Request $request, SyncCase $syncCase): RedirectResponse
    {
        $validated = $request->validate(['renter_response' => ['required', 'in:accepted,declined,no_reply']]);
        if ($validated['renter_response'] === 'accepted') {
            $proposedCarId = $syncCase->proposed_car_id;
            if (! $proposedCarId) {
                return back()->withErrors(['renter_response' => 'Choose a replacement car before recording acceptance.']);
            }
            $booking = $syncCase->booking;
            $isStillAvailable = Car::query()->whereKey($proposedCarId)->where('active', true)->whereDoesntHave('bookings', fn ($query) => $query->where('status', 'confirmed')->where('id', '!=', $booking->id)->where('pickup_at', '<', $booking->return_at)->where('return_at', '>', $booking->pickup_at))->exists();
            if (! $isStillAvailable) {
                return back()->withErrors(['renter_response' => 'That replacement car is no longer free. Choose another car before recording acceptance.']);
            }
            DB::transaction(function () use ($booking, $proposedCarId, $syncCase): void {
                $booking->update(['car_id' => $proposedCarId]);
                $syncCase->conflictingBooking->update(['status' => 'cancelled']);
            });
            $syncCase->events()->create(['type' => 'replacement_accepted', 'description' => "Renter accepted the replacement car for booking {$booking->reference}."]);
        }
        if ($validated['renter_response'] !== 'accepted' && $syncCase->proposed_car_id) {
            $syncCase->update(['proposed_car_id' => null]);
            $syncCase->events()->create(['type' => 'replacement_withdrawn', 'description' => 'The replacement proposal was cleared because the renter did not accept it.']);
        }
        $syncCase->update(['renter_response' => $validated['renter_response']]);
        $syncCase->events()->create(['type' => 'renter_response', 'description' => 'Renter response recorded: '.str_replace('_', ' ', $validated['renter_response']).'.']);

        return back()->with('status', 'Renter response recorded.');
    }

    public function replace(Request $request, SyncCase $syncCase): RedirectResponse
    {
        $validated = $request->validate(['car_id' => ['required', 'integer', 'exists:cars,id']]);
        $booking = $syncCase->booking;
        $assigned = DB::transaction(function () use ($validated, $syncCase, $booking): bool {
            $car = Car::query()->whereKey($validated['car_id'])->where('active', true)->lockForUpdate()->first();
            if (! $car) {
                return false;
            }
            $hasConflict = Booking::query()->where('car_id', $car->id)->where('status', 'confirmed')->where('id', '!=', $booking->id)->where('pickup_at', '<', $booking->return_at)->where('return_at', '>', $booking->pickup_at)->exists();
            if ($hasConflict) {
                return false;
            }
            $syncCase->update(['proposed_car_id' => $car->id]);
            $syncCase->events()->create(['type' => 'replacement_proposed', 'description' => "{$car->name} was offered as a replacement for booking {$booking->reference}."]);

            return true;
        });
        if (! $assigned) {
            return back()->withErrors(['car_id' => 'That car is no longer free for the full booking window. Choose another car or escalate.']);
        }

        return back()->with('status', 'Replacement car proposed. Record the renter response; acceptance will confirm the move.');
    }

    public function escalate(SyncCase $syncCase): RedirectResponse
    {
        $syncCase->update(['status' => 'escalated']);
        $syncCase->events()->create(['type' => 'escalated', 'description' => 'Case escalated to 1Now support for operator follow-up.']);

        return back()->with('status', 'Case escalated to support. It remains open until the clash is resolved and synced.');
    }

    public function sync(SyncCase $syncCase): RedirectResponse
    {
        $booking = $syncCase->booking->fresh();
        $conflict = Booking::query()->where('car_id', $booking->car_id)->where('status', 'confirmed')->where('id', '!=', $booking->id)->where('pickup_at', '<', $booking->return_at)->where('return_at', '>', $booking->pickup_at)->exists();
        $syncCase->update(['last_sync_at' => now(), 'last_sync_result' => $conflict ? 'clash_detected' : 'clear']);
        $syncCase->events()->create(['type' => 'sync', 'description' => $conflict ? 'Fresh simulated sync still detected a booking clash.' : 'Fresh simulated sync confirmed no booking clash.']);
        if (! $conflict && $syncCase->renter_response === 'accepted' && $syncCase->conflictingBooking->fresh()->status !== 'confirmed') {
            $syncCase->update(['status' => 'closed', 'closed_at' => now()]);
            $syncCase->events()->create(['type' => 'closed', 'description' => 'Clash cleared, renter acceptance recorded, and fresh sync confirmed.']);

            return back()->with('status', 'Fresh sync is clear. Case closed.');
        }

        return back()->with('status', $conflict ? 'Fresh sync still shows a clash. Case remains open.' : 'Fresh sync is clear, but record renter acceptance before closing this case.');
    }
}
