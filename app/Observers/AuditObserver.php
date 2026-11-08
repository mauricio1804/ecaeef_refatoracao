<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * Records who created, changed or deleted a model, keeping the previous and new values.
 */
class AuditObserver
{
    /**
     * Attributes that must never be stored in the audit log.
     */
    private const EXCLUDED_ATTRIBUTES = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'created_at',
        'updated_at',
    ];

    public function created(Model $model): void
    {
        $this->write($model, 'created', [], $model->getAttributes());
    }

    public function updated(Model $model): void
    {
        $changes = Arr::except($model->getChanges(), self::EXCLUDED_ATTRIBUTES);

        if ($changes === []) {
            return;
        }

        $this->write($model, 'updated', Arr::only($model->getPrevious(), array_keys($changes)), $changes);
    }

    public function deleted(Model $model): void
    {
        $this->write($model, 'deleted', $model->getAttributes(), []);
    }

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    private function write(Model $model, string $event, array $oldValues, array $newValues): void
    {
        $request = app()->runningInConsole() ? null : request();

        AuditLog::query()->create([
            'user_id' => auth()->id(),
            'event' => $event,
            'auditable_type' => $model->getMorphClass(),
            'auditable_id' => $model->getKey(),
            'old_values' => Arr::except($oldValues, self::EXCLUDED_ATTRIBUTES) ?: null,
            'new_values' => Arr::except($newValues, self::EXCLUDED_ATTRIBUTES) ?: null,
            'ip_address' => $request?->ip(),
            'url' => $request ? mb_substr($request->fullUrl(), 0, 255) : null,
        ]);
    }
}
