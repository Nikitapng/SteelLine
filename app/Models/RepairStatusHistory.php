<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['repair_id', 'user_id', 'old_status_id', 'new_status_id', 'comment'])]
class RepairStatusHistory extends Model
{
    /** @return BelongsTo<Repair, $this> */
    public function repair(): BelongsTo
    {
        return $this->belongsTo(Repair::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Status, $this> */
    public function oldStatus(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'old_status_id');
    }

    /** @return BelongsTo<Status, $this> */
    public function newStatus(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'new_status_id');
    }
}
