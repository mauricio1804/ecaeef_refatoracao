<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name',
    'priority',
    'phone',
    'comment',
    'contacted_at',
    'other_contact',
])]
class WaitingList extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'contacted_at' => 'datetime',
            'priority' => 'integer',
        ];
    }
}
