<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'workshop', 'inventory'])]
class Equipment extends Model
{
    protected $table = 'equipment';
}
