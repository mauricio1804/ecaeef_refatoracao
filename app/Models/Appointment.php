<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'sheet_id',
    'start_at',
    'end_at',
    'weekday',
    'status',
    'comment',
    'category',
])]
class Appointment extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const STATUS_SCHEDULED = 0;

    public const STATUS_PRESENT = 1;

    public const STATUS_ABSENT = 2;

    public const STATUS_JUSTIFIED_ABSENCE = 3;

    public const CATEGORY_ASSESSMENT = 0;

    public const CATEGORY_TRAINING = 1;

    public const CATEGORY_CONSULTATION = 2;

    public const CATEGORY_OTHER = 3;

    public const SUNDAY = 0;

    public const MONDAY = 1;

    public const TUESDAY = 2;

    public const WEDNESDAY = 3;

    public const THURSDAY = 4;

    public const FRIDAY = 5;

    public const SATURDAY = 6;

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'weekday' => 'integer',
            'status' => 'integer',
            'category' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Sheet, $this>
     */
    public function sheet(): BelongsTo
    {
        return $this->belongsTo(Sheet::class);
    }

    /** @return HasMany<AppointmentOccurrence, $this> */
    public function occurrences(): HasMany
    {
        return $this->hasMany(AppointmentOccurrence::class);
    }

    /**
     * The justified absence this appointment makes up for (only for make-up appointments).
     *
     * @return HasOne<AppointmentOccurrence, $this>
     */
    public function rescheduledFrom(): HasOne
    {
        return $this->hasOne(AppointmentOccurrence::class, 'rescheduled_appointment_id');
    }

    /**
     * @return array<int, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_SCHEDULED => 'Agendado',
            self::STATUS_PRESENT => 'Presente',
            self::STATUS_ABSENT => 'Falta',
            self::STATUS_JUSTIFIED_ABSENCE => 'Falta justificada',
        ];
    }

    /** @return array<int, string> */
    public static function attendanceStatuses(): array
    {
        return [
            self::STATUS_PRESENT => 'Presente',
            self::STATUS_ABSENT => 'Falta',
            self::STATUS_JUSTIFIED_ABSENCE => 'Falta justificada',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function categories(): array
    {
        return [
            self::CATEGORY_ASSESSMENT => 'Avaliação',
            self::CATEGORY_TRAINING => 'Treinamento',
            self::CATEGORY_CONSULTATION => 'Consulta',
            self::CATEGORY_OTHER => 'Outro',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function weekdays(): array
    {
        return [
            self::SUNDAY => 'Domingo',
            self::MONDAY => 'Segunda-feira',
            self::TUESDAY => 'Terça-feira',
            self::WEDNESDAY => 'Quarta-feira',
            self::THURSDAY => 'Quinta-feira',
            self::FRIDAY => 'Sexta-feira',
            self::SATURDAY => 'Sábado',
        ];
    }

    public function occursOn(CarbonInterface $date): bool
    {
        return $this->start_at->copy()->startOfDay()->lte($date)
            && $this->end_at->copy()->endOfDay()->gte($date)
            && $date->dayOfWeek === $this->weekday;
    }
}
