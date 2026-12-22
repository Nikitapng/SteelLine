<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title'])]
class Status extends Model
{
    public const TITLES = ['новая', 'в работе', 'выполнена', 'отклонена'];

    public const NEW = 'новая';

    public const REJECTED = 'отклонена';

    /** @return HasMany<Repair, $this> */
    public function repairs(): HasMany
    {
        return $this->hasMany(Repair::class);
    }
}
