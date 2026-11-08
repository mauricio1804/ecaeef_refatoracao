<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\AppointmentOccurrence;
use App\Models\Sheet;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Appointments already held for a student: attended, missed or missed with justification.
 */
class AttendanceReport
{
    public const STATUSES = [
        Appointment::STATUS_PRESENT,
        Appointment::STATUS_ABSENT,
        Appointment::STATUS_JUSTIFIED_ABSENCE,
    ];

    /**
     * @param  Collection<int, AppointmentOccurrence>  $occurrences
     * @param  array<int, int>  $totals  number of occurrences indexed by status
     */
    private function __construct(
        public readonly Collection $occurrences,
        public readonly array $totals,
        public readonly ?string $from,
        public readonly ?string $to,
    ) {}

    /**
     * @param  string|null  $from  Y-m-d
     * @param  string|null  $to  Y-m-d
     */
    public static function forSheet(Sheet $sheet, ?string $from = null, ?string $to = null): self
    {
        $occurrences = AppointmentOccurrence::query()
            ->with(['appointment', 'rescheduledAppointment'])
            ->whereIn('appointment_id', Appointment::query()->select('id')->where('sheet_id', $sheet->id))
            ->whereIn('status', self::STATUSES)
            ->when($from, fn ($query) => $query->whereDate('appointment_date', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('appointment_date', '<=', $to))
            ->orderBy('appointment_date')
            ->get();

        $totals = collect(self::STATUSES)
            ->mapWithKeys(fn (int $status): array => [$status => $occurrences->where('status', $status)->count()])
            ->all();

        return new self($occurrences, $totals, $from, $to);
    }

    public function total(): int
    {
        return $this->occurrences->count();
    }

    /**
     * Share of the held appointments the student attended, from 0 to 100.
     */
    public function attendanceRate(): ?float
    {
        return $this->total() === 0
            ? null
            : round($this->totals[Appointment::STATUS_PRESENT] / $this->total() * 100, 1);
    }

    public function periodLabel(): string
    {
        $format = fn (string $date): string => Carbon::parse($date)->format('d/m/Y');

        return match (true) {
            $this->from && $this->to => "{$format($this->from)} a {$format($this->to)}",
            (bool) $this->from => "A partir de {$format($this->from)}",
            (bool) $this->to => "Até {$format($this->to)}",
            default => 'Todo o período',
        };
    }

    public static function badgeClass(int $status): string
    {
        return match ($status) {
            Appointment::STATUS_PRESENT => 'present',
            Appointment::STATUS_ABSENT => 'absent',
            default => 'justified',
        };
    }
}
