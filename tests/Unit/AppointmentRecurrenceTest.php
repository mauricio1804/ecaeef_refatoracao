<?php

namespace Tests\Unit;

use App\Models\Appointment;
use Carbon\Carbon;
use Tests\TestCase;

class AppointmentRecurrenceTest extends TestCase
{
    public function test_appointment_occurs_weekly_only_on_selected_weekday_within_range(): void
    {
        $appointment = new Appointment([
            'start_at' => '2026-09-01 08:00:00',
            'end_at' => '2026-09-30 09:00:00',
            'weekday' => Appointment::MONDAY,
        ]);

        $this->assertTrue($appointment->occursOn(Carbon::parse('2026-09-07')));
        $this->assertTrue($appointment->occursOn(Carbon::parse('2026-09-28')));
        $this->assertFalse($appointment->occursOn(Carbon::parse('2026-09-08')));
        $this->assertFalse($appointment->occursOn(Carbon::parse('2026-10-05')));
    }
}
