<?php

namespace App\Services;

use App\Models\ExchangeRate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use SimpleXMLElement;

class ExchangeRateService
{
    public function __construct(
        private readonly string $apiUrl,
        private readonly string $base,
        /** @var array<int,string> */
        private readonly array $targets,
        private readonly int $refreshHours = 24,
    ) {
    }

    /**
     * TCMB today.xml'i ceker, USD/EUR icin ForexSelling alir,
     * TRY-base oranlara cevirip veritabanina yazar.
     *
     * TCMB formati: 1 USD = N TRY  =>  store edilen oran: 1 TRY = 1/N USD
     *
     * @return array<string,float> ['USD' => 0.026, 'EUR' => 0.028]
     */
    public function fetchAndStore(): array
    {
        $response = Http::timeout(15)->get($this->apiUrl)->throw();

        $xml = @simplexml_load_string($response->body());
        if (! $xml instanceof SimpleXMLElement) {
            throw new RuntimeException('TCMB XML parse edilemedi');
        }

        // Tarih="DD.MM.YYYY"
        $rateDate = isset($xml['Tarih'])
            ? Carbon::createFromFormat('d.m.Y', (string) $xml['Tarih'])->startOfDay()
            : Carbon::today();

        $stored = [];

        foreach ($xml->Currency as $currency) {
            $code = (string) $currency['CurrencyCode'];

            if (! in_array($code, $this->targets, true)) {
                continue;
            }

            $unit = (float) ($currency->Unit ?? 1);
            $forexSelling = (float) ($currency->ForexSelling ?? 0);

            if ($forexSelling <= 0 || $unit <= 0) {
                continue;
            }

            // 1 TRY = unit / forexSelling hedef birim
            $rateTryToTarget = round($unit / $forexSelling, 6);

            ExchangeRate::updateOrCreate(
                [
                    'base_currency'   => $this->base,
                    'target_currency' => $code,
                    'rate_date'       => $rateDate,
                ],
                [
                    'rate'       => $rateTryToTarget,
                    'fetched_at' => now(),
                ],
            );

            $stored[$code] = $rateTryToTarget;
        }

        return $stored;
    }

    /**
     * DB bossa veya en taze kayit refreshHours saatten eski ise fetchAndStore() cagirir.
     * Hata olursa logla ve mevcut datayi kullanmaya devam et — uygulama akisini bozma.
     */
    public function ensureFresh(): void
    {
        $latest = ExchangeRate::query()
            ->where('base_currency', $this->base)
            ->orderByDesc('fetched_at')
            ->value('fetched_at');

        $stale = $latest === null
            || Carbon::parse($latest)->lt(now()->subHours($this->refreshHours));

        if (! $stale) {
            return;
        }

        try {
            $this->fetchAndStore();
        } catch (\Throwable $e) {
            Log::warning('TCMB kuru cekilemedi: ' . $e->getMessage());
        }
    }

    /**
     * @return array<string,float>  ['TRY' => 1.0, 'USD' => ..., 'EUR' => ...]
     */
    public function currentRates(): array
    {
        $this->ensureFresh();

        $rates = [$this->base => 1.0];

        foreach ($this->targets as $target) {
            $row = ExchangeRate::query()
                ->where('base_currency', $this->base)
                ->where('target_currency', $target)
                ->orderByDesc('rate_date')
                ->first();

            if ($row) {
                $rates[$target] = (float) $row->rate;
            }
        }

        return $rates;
    }

    public function convert(float $amountInBase, string $targetCurrency): float
    {
        if ($targetCurrency === $this->base) {
            return round($amountInBase, 2);
        }

        $rates = $this->currentRates();

        if (! isset($rates[$targetCurrency])) {
            return round($amountInBase, 2);
        }

        return round($amountInBase * $rates[$targetCurrency], 2);
    }

    /**
     * @return array<string,float>
     */
    public function convertAll(float $amountInBase): array
    {
        $rates = $this->currentRates();
        $out = [];

        foreach ($rates as $cur => $rate) {
            $out[$cur] = round($amountInBase * $rate, 2);
        }

        return $out;
    }
}
