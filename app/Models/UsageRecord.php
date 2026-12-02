<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Model;

class UsageRecord extends Model
{
    use BelongsToWorkspace;

    protected $guarded = [];
}
