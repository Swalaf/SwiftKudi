<?php

namespace App\Console\Commands;

use App\Services\InvestorCollector;
use Illuminate\Console\Command;

class CollectInvestors extends Command
{
    protected $signature = 'investors:collect';

    protected $description = 'Refresh the worldwide investor directory (VC, PE, accelerators, incubators, development banks) from Wikidata.';

    public function handle(InvestorCollector $collector): int
    {
        $this->info(json_encode($collector->collect()));
        return 0;
    }
}
