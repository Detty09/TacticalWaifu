<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

class Weapon extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    public function characters(): BelongsToMany
    {
        return $this->belongsToMany(Character::class);
    }

    protected function casts(): array
    {
        return [
            'is_official' => 'boolean',
        ];
    }

    #[Scope]
    protected function official(Builder $query): void
    {
        $query->where('is_official', true);
    }
}
