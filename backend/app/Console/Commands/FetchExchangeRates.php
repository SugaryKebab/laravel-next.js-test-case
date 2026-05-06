<?php

namespace App\Console\Commands;

use App\Services\ExchangeRateService;
use Illuminate\Console\Command;

class FetchExchangeRates extends Command
{
    protected $signature = 'rates:fetch';

    protected $description = 'Harici API uzerinden gunluk kurlari ceker (TRY -> USD/EUR).';

    public function handle(ExchangeRateService $service): int
    {
        $rates = $service->fetchAndStore();

        foreach ($rates as $cur => $rate) {
            $this->info(" 1 TRY = {$rate} {$cur}");
        }

        return self::SUCCESS;
    }
}
