<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\SyncCase;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(): View
    {
        $bookings = Booking::query()
            ->with('car')
            ->where('status', 'confirmed')
            ->orderBy('pickup_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();
        $conflicts = [];
        foreach ($bookings as $booking) {
            foreach ($bookings->where('pickup_at', '>=', $booking->pickup_at) as $candidate) {
                if ($candidate->id === $booking->id || $candidate->status !== 'confirmed' || $candidate->car_id !== $booking->car_id || $candidate->pickup_at >= $booking->return_at || $candidate->return_at <= $booking->pickup_at) {
                    continue;
                }
                $pair = collect([$booking->id, $candidate->id])->sort()->implode('-');
                if (isset($conflicts[$pair])) {
                    continue;
                }
                $caseBooking = $booking;
                $caseConflict = $candidate;
                if ($caseBooking->pickup_at->greaterThan($caseConflict->pickup_at)) {
                    [$caseBooking, $caseConflict] = [$caseConflict, $caseBooking];
                }
                $case = SyncCase::query()->firstOrCreate(['booking_id' => $caseBooking->id, 'conflicting_booking_id' => $caseConflict->id], ['status' => 'open']);
                $conflicts[$pair] = [$caseBooking, $caseConflict, $case];
            }
        }

        return view('bookings.index', compact('bookings', 'conflicts'));
    }
}
