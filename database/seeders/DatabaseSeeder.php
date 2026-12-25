<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Car;
use App\Models\SyncCase;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $cars = collect([
            ['name' => 'Toyota Corolla', 'plate' => 'TXR-104'],
            ['name' => 'Honda Civic', 'plate' => 'TXR-208'],
            ['name' => 'Mazda CX-5', 'plate' => 'TXR-316'],
            ['name' => 'Hyundai Elantra', 'plate' => 'TXR-421'],
        ])->mapWithKeys(fn (array $attributes) => [$attributes['plate'] => Car::query()->updateOrCreate(['plate' => $attributes['plate']], $attributes)]);

        $now = CarbonImmutable::now();
        $urgentPickup = $now->copy()->addMinutes(95);
        $noCarPickup = $urgentPickup->copy()->addHours(6);
        $bookings = [
            ['reference' => 'TU-8421', 'renter_name' => 'Maya Bennett', 'plate' => 'TXR-104', 'pickup_at' => $urgentPickup, 'return_at' => $urgentPickup->addDays(3)],
            ['reference' => 'TU-8422', 'renter_name' => 'Jordan Lee', 'plate' => 'TXR-104', 'pickup_at' => $urgentPickup->copy()->subMinutes(30), 'return_at' => $urgentPickup->copy()->subMinutes(30)->addDays(2)->addHours(4)],
            ['reference' => 'TU-8430', 'renter_name' => 'Avery Chen', 'plate' => 'TXR-208', 'pickup_at' => $noCarPickup, 'return_at' => $noCarPickup->copy()->addDays(2)],
            ['reference' => 'TU-8431', 'renter_name' => 'Sam Rivera', 'plate' => 'TXR-208', 'pickup_at' => $noCarPickup->copy()->addMinutes(30), 'return_at' => $noCarPickup->copy()->addDays(1)->addHours(20)],
            ['reference' => 'TU-8440', 'renter_name' => 'Taylor Brooks', 'plate' => 'TXR-316', 'pickup_at' => $now->copy()->addDays(4), 'return_at' => $now->copy()->addDays(7)],
            ['reference' => 'TU-8450', 'renter_name' => 'Riley Morgan', 'plate' => 'TXR-421', 'pickup_at' => $noCarPickup->copy()->subHours(1), 'return_at' => $noCarPickup->copy()->addDays(3)],
        ];

        foreach ($bookings as $attributes) {
            Booking::query()->updateOrCreate(['reference' => $attributes['reference']], [
                'renter_name' => $attributes['renter_name'],
                'car_id' => $cars[$attributes['plate']]->id,
                'pickup_at' => $attributes['pickup_at'],
                'return_at' => $attributes['return_at'],
                'status' => 'confirmed',
            ]);
        }

        $urgent = Booking::query()->where('reference', 'TU-8421')->firstOrFail();
        $urgentConflict = Booking::query()->where('reference', 'TU-8422')->firstOrFail();
        SyncCase::query()->firstOrCreate(['booking_id' => $urgent->id, 'conflicting_booking_id' => $urgentConflict->id], ['status' => 'open']);

        $noCar = Booking::query()->where('reference', 'TU-8430')->firstOrFail();
        $noCarConflict = Booking::query()->where('reference', 'TU-8431')->firstOrFail();
        SyncCase::query()->firstOrCreate(['booking_id' => $noCar->id, 'conflicting_booking_id' => $noCarConflict->id], ['status' => 'open']);
    }
}
