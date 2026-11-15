<?php

namespace App\Console\Commands;

use App\Services\Fees\ChallanService;
use Illuminate\Console\Command;

class ExpireChallans extends Command
{
    protected $signature = 'fees:expire-challans';

    protected $description = 'Mark open bank challans past their valid-until date as Expired';

    public function handle(ChallanService $challans): int
    {
        $this->info($challans->expireOverdue() . ' challan(s) expired.');

        return self::SUCCESS;
    }
}
