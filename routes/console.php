<?php

use Illuminate\Support\Facades\Schedule;

// Unpaid bookings hold their slot for Booking::HOLD_MINUTES; this frees them again.
Schedule::command('bookings:expire')->everyMinute()->withoutOverlapping();
