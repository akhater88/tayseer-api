<?php

namespace App\Events;

use App\Models\UserMatch;
use Illuminate\Foundation\Events\Dispatchable;

class MatchCreated
{
    use Dispatchable;

    public function __construct(public UserMatch $match) {}
}
