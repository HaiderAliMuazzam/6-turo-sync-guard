@extends('layout')
@section('title', 'Bookings')
@section('content')
<div class="heading"><div><div class="eyebrow">Operator workspace / bookings</div><h1 class="title">Keep every handover clear.</h1><p class="sub">Upcoming reservations, ordered by pickup. Same-car overlaps are surfaced as cases to work.</p></div><div class="stats"><div class="stat"><strong>{{ $bookings->count() }}</strong><span>bookings</span></div><div class="stat"><strong style="color:#b5452d">{{ count($conflicts) }}</strong><span>open clashes</span></div><div class="stat"><strong>Just now</strong><span>simulated sync</span></div></div></div>
<div class="card"><table class="table"><thead><tr><th>Renter / booking</th><th>Vehicle</th><th>Pickup</th><th>Return</th><th>Sync / risk</th><th>Next step</th></tr></thead><tbody>
@foreach($bookings as $booking)
    @php($case = collect($conflicts)->first(fn ($pair) => $pair[0]->id === $booking->id || $pair[1]->id === $booking->id))
    <tr><td><strong>{{ $booking->renter_name }}</strong><div class="muted">{{ $booking->reference }}</div></td><td><strong>{{ $booking->car->name }}</strong><div class="muted">{{ $booking->car->plate }}</div></td><td>{{ $booking->pickup_at->format('D, M j · g:i A') }}</td><td>{{ $booking->return_at->format('D, M j · g:i A') }}</td><td>@if($case)<span class="pill red">Overlap detected</span><div class="muted" style="margin-top:5px">Last sync: {{ $case[2]->last_sync_at?->diffForHumans() ?? 'Needs confirmation' }}</div>@else<span class="pill green">No overlap</span><div class="muted" style="margin-top:5px">Last sync: {{ now()->subMinutes(4)->diffForHumans() }}</div>@endif</td><td>@if($case)<a class="rowlink" href="{{ route('cases.show', $case[2]) }}">Review clash →</a><div class="muted">{{ $case[0]->reference }} + {{ $case[1]->reference }}</div>@else<span class="muted">Monitor</span>@endif</td></tr>
@endforeach
</tbody></table></div>
<p class="footer-note">Overlap means the same active car has two confirmed bookings whose time windows intersect. Pickup times use the demo operator’s local timezone.</p>
@endsection
