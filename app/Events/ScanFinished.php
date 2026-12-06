<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\ScanRun;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired once a schema scan reaches Done or Failed, so listeners such as the
 * desktop notification can react without the job knowing about them.
 */
class ScanFinished
{
    use Dispatchable;

    public function __construct(public ScanRun $run) {}
}
