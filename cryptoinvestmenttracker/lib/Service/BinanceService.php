<?php
declare(strict_types=1);

namespace OCA\CryptoInvestmentTracker\Service;

use OCP\Http\Client\IClientService;
use OCP\ICache;
use OCP\ICacheFactory;
use Psr\Log\LoggerInterface;
use Throwable;

class BinanceService {
    private const CACHE_KEY = 'cit_binance_prices_v1';
    private const CACHE_TTL = 20;
    private const SOURCE_URL = 'https://api.binance.com/api/v3/ticker/price';

    private ICache $cache;

    public function __construct(
        private IClientService $clientService,
        private LoggerInterface $logger,
        ICacheFactory $cacheFactory,
    ) {
        $this->cache = $cacheFactory->createLocal('cryptoinvestmenttracker');
    }

    /**
     * Returns a map of upper-case symbol (without USDT suffix) => current USDT price.
     * Only symbols in $coins are returned; unknown symbols are omitted.
     *
     * @param string[] $coins
     * @return array<string, float>
     */
    public function getPrices(array $coins): array {
        $all = $this->fetchAll();
        $wanted = [];
        foreach ($coins as $coin) {
            $upper = strtoupper(trim($coin));
            if ($upper === '') {
                continue;
            }
            $pair = $upper . 'USDT';
            if (isset($all[$pair])) {
                $wanted[$upper] = $all[$pair];
            }
        }
        return $wanted;
    }

    /**
     * @return array<string, float>
     */
    private function fetchAll(): array {
        $cached = $this->cache->get(self::CACHE_KEY);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $client = $this->clientService->newClient();
            $response = $client->get(self::SOURCE_URL, [
                'timeout' => 10,
                'connect_timeout' => 5,
            ]);
            $body = (string)$response->getBody();
            $decoded = json_decode($body, true);
        } catch (Throwable $e) {
            $this->logger->warning('Binance fetch failed: ' . $e->getMessage(), ['app' => 'cryptoinvestmenttracker']);
            return [];
        }

        if (!is_array($decoded)) {
            return [];
        }

        $map = [];
        foreach ($decoded as $row) {
            if (!isset($row['symbol'], $row['price'])) {
                continue;
            }
            $map[(string)$row['symbol']] = (float)$row['price'];
        }

        $this->cache->set(self::CACHE_KEY, $map, self::CACHE_TTL);
        return $map;
    }
}
