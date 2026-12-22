<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['workshop', 'equipment', 'inventory', 'priority', 'date', 'description', 'status_id', 'comment'])]
class Repair extends Model
{
    public const WORKSHOPS = ['Доменный цех', 'Сталеплавильный цех', 'Прокатный цех', 'Литейный цех'];

    public const EQUIPMENT = ['Доменная печь', 'Конвертер', 'Прокатный стан', 'Мостовой кран', 'Ленточный конвейер'];

    /** Первый приоритет выбран в форме по умолчанию */
    public const PRIORITIES = ['плановый', 'срочный', 'аварийный'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    /**
     * Аварийные заявки первыми, остальные — по дате ремонта.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderByRaw('CASE WHEN priority = ? THEN 0 ELSE 1 END', ['аварийный'])
            ->orderBy('date')
            ->orderByDesc('id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Status, $this> */
    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    /** @return HasMany<RepairStatusHistory, $this> */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(RepairStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }
}
