<?php

namespace App\Models\Estoque;

use App\Models\Estoque\Enums\EquipmentLoanStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['loanee_id', 'registered_by_id', 'loaned_at', 'due_at', 'returned_at', 'status'])]
class EquipmentLoan extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'loaned_at' => 'datetime',
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
            'status' => EquipmentLoanStatus::class,
        ];
    }

    /** @return BelongsTo<Loanee, $this> */
    public function loanee(): BelongsTo
    {
        return $this->belongsTo(Loanee::class);
    }

    /** @return BelongsTo<User, $this> */
    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by_id');
    }

    /** @return HasMany<EquipmentLoanItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(EquipmentLoanItem::class, 'loan_id');
    }
}
