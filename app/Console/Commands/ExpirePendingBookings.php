<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpirePendingBookings extends Command
{
    protected $signature = 'bookings:expire {--minutes= : Override the hold window, in minutes}';

    protected $description = 'Release slots held by unpaid bookings whose hold window has passed';

    public function handle(BookingService $bookings): int
    {
        $query = Booking::query()->overdue();

        if ($this->option('minutes') !== null) {
            $cutoff = now()->subMinutes((int) $this->option('minutes'));
            $query = Booking::query()
                ->where('status', 'pending')
                ->whereNotNull('expires_at')
                ->where('expires_at', '<', $cutoff);
        }

        $expired = 0;

        $query->chunkById(100, function ($chunk) use ($bookings, &$expired): void {
            foreach ($chunk as $booking) {
                $bookings->expire($booking);
                $expired++;
            }
        });

        $this->info("Released {$expired} expired booking(s).");

        return self::SUCCESS;
    }
}
