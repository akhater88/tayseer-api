<?php

namespace App\Events;

use App\Models\Interest;
use Illuminate\Foundation\Events\Dispatchable;

class InterestAccepted
{
    use Dispatchable;

    public function __construct(public Interest $interest) {}
}
