<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['appointment_id', 'appointment_date', 'status', 'note', 'rescheduled_appointment_id'])]
class AppointmentOccurrence extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'appointment_date' => 'date',
            'status' => 'integer',
        ];
    }

    /** @return BelongsTo<Appointment, $this> */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /**
     * One-off make-up appointment created when a justified absence was rescheduled.
     *
     * @return BelongsTo<Appointment, $this>
     */
    public function rescheduledAppointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'rescheduled_appointment_id');
    }
}
