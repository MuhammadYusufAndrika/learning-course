<?php

namespace App\Modules\Analytics\Console;

use App\Modules\Analytics\Actions\SyncRewards;
use Illuminate\Console\Command;

class SyncRewardsCommand extends Command
{
    protected $signature = 'rewards:sync';

    protected $description = 'Add missing XP, streaks, and achievements from the learning history of all students';

    public function handle(SyncRewards $rewards): int
    {
        $rewards->everyone();
        $this->info('Done.');

        return self::SUCCESS;
    }
}
