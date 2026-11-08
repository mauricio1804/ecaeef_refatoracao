<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Estoque\EquipmentLoan;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

// id bigint [primary key]
// name varchar
// email varchar [unique]
// password varchar
// document_number varchar [unique]
// phone varchar
// date_birth date
// role varchar (admin | teacher)

#[Fillable(['name', 'email', 'password', 'document_number', 'phone', 'date_birth', 'role', 'deactivated_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_TEACHER = 'teacher';

    protected $attributes = [
        'role' => self::ROLE_TEACHER,
    ];

    /**
     * @return array<string, string>
     */
    public static function roles(): array
    {
        return [
            self::ROLE_TEACHER => 'Professor',
            self::ROLE_ADMIN => 'Administrador',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isActive(): bool
    {
        return $this->deactivated_at === null;
    }

    /** @param \Illuminate\Database\Eloquent\Builder<User> $query */
    public function scopeActive(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->whereNull('deactivated_at');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'date_birth' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    /**
     * @return HasMany<Sheet, $this>
     */
    public function sheets(): HasMany
    {
        return $this->hasMany(Sheet::class);
    }

    /**
     * @return HasMany<EquipmentLoan, $this>
     */
    public function registeredEquipmentLoans(): HasMany
    {
        return $this->hasMany(EquipmentLoan::class, 'registered_by_id');
    }
}
