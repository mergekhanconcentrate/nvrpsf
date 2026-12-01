<?php
declare(strict_types=1);

namespace OCA\CryptoInvestmentTracker\Controller;

use OCA\CryptoInvestmentTracker\AppInfo\Application;
use OCA\CryptoInvestmentTracker\Db\Holding;
use OCA\CryptoInvestmentTracker\Db\HoldingMapper;
use OCA\CryptoInvestmentTracker\Db\Portfolio;
use OCA\CryptoInvestmentTracker\Db\PortfolioMapper;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

/**
 * Imports a Binance Spot Order History CSV.
 *
 * CSV columns (from Binance "Export complete trade history"):
 *   Time, OrderNo, Pair, Type, Side, Order Price, Order Amount, Time,
 *   Executed, Average Price, Trading total, Status
 *
 * Algorithm:
 *   1. Parse every FILLED trade on a USDT pair (BUY or SELL).
 *   2. Sort chronologically (oldest first).
 *   3. Walk trades. Maintain a per-coin FIFO queue of buy lots, each tagged
 *      with the YYYY-MM it was bought in and its cost basis (USDT spent).
 *   4. On SELL: consume from the oldest lot first, reducing amount and cost
 *      basis proportionally.
 *   5. What's left in each lot is the user's actual remaining position. Group
 *      by (yearMonth, coin), summing amount and cost basis.
 *   6. For each (yearMonth, coin) bucket, create or reuse a portfolio named
 *      YYYY-MM and add the holding (skipping coins already present so we
 *      don't overwrite manual edits).
 */
class ImportController extends Controller {
    public function __construct(
        IRequest $request,
        private PortfolioMapper $portfolios,
        private HoldingMapper $holdings,
        private ?string $userId,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    /**
     * @NoAdminRequired
     */
    public function run(string $csv = ''): DataResponse {
        if ($this->userId === null) {
            return new DataResponse(['error' => 'no user'], Http::STATUS_UNAUTHORIZED);
        }

        if (substr($csv, 0, 3) === "\xEF\xBB\xBF") {
            $csv = substr($csv, 3);
        }
        $csv = trim($csv);
        if ($csv === '') {
            return new DataResponse(['error' => 'empty csv'], Http::STATUS_BAD_REQUEST);
        }

        $lines = preg_split("/\r\n|\n|\r/", $csv) ?: [];
        if (!empty($lines)) {
            $first = $lines[0];
            if (stripos($first, 'pair') !== false && stripos($first, 'side') !== false) {
                array_shift($lines);
            }
        }

        $skippedNotFilled = 0;
        $skippedNotUsdt = 0;
        $skippedParseError = 0;
        $rowCount = 0;
        $trades = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $rowCount++;
            $cols = str_getcsv($line);
            if (count($cols) < 12) {
                $skippedParseError++;
                continue;
            }

            $time         = $cols[0];
            $pair         = strtoupper(trim($cols[2]));
            $side         = strtoupper(trim($cols[4]));
            $executed     = $cols[8];
            $tradingTotal = $cols[10];
            $status       = strtoupper(trim($cols[11]));

            if ($status !== 'FILLED') {
                $skippedNotFilled++;
                continue;
            }
            if ($side !== 'BUY' && $side !== 'SELL') {
                $skippedParseError++;
                continue;
            }
            if (!str_ends_with($pair, 'USDT')) {
                $skippedNotUsdt++;
                continue;
            }
            $coin = substr($pair, 0, -4);
            if ($coin === '' || $coin === 'USDT' || $coin === 'USDC') {
                $skippedNotUsdt++;
                continue;
            }
            if (!preg_match('/^(\d{2})-(\d{2})-\d{2}/', $time, $m)) {
                $skippedParseError++;
                continue;
            }

            $amount = (float) $executed;
            $invested = (float) $tradingTotal;
            if ($amount <= 0 || $invested <= 0) {
                $skippedParseError++;
                continue;
            }

            $trades[] = [
                'ts'       => '20' . $time,            // "2026-06-05 20:01:53" — sortable as string
                'ym'       => '20' . $m[1] . '-' . $m[2],
                'coin'     => $coin,
                'side'     => $side,
                'amount'   => $amount,
                'invested' => $invested,
            ];
        }

        // Chronological order — oldest first. FIFO depends on this.
        usort($trades, static fn(array $a, array $b): int => strcmp($a['ts'], $b['ts']));

        $buysProcessed   = 0;
        $sellsProcessed  = 0;
        $orphanSellCount = 0;

        /** @var array<string, array<int, array{ym:string,amount:float,invested:float}>> */
        $positions = [];

        foreach ($trades as $t) {
            $coin = $t['coin'];
            if ($t['side'] === 'BUY') {
                $positions[$coin][] = [
                    'ym'       => $t['ym'],
                    'amount'   => $t['amount'],
                    'invested' => $t['invested'],
                ];
                $buysProcessed++;
                continue;
            }

            // SELL — consume from oldest lot first
            $sellsProcessed++;
            $remaining = $t['amount'];
            if (!isset($positions[$coin]) || empty($positions[$coin])) {
                $orphanSellCount++;
                continue;
            }

            while ($remaining > 1e-12 && !empty($positions[$coin])) {
                $idx = array_key_first($positions[$coin]);
                $lotAmount   = $positions[$coin][$idx]['amount'];
                $lotInvested = $positions[$coin][$idx]['invested'];

                if ($lotAmount <= $remaining + 1e-9) {
                    // Lot fully consumed.
                    $remaining -= $lotAmount;
                    unset($positions[$coin][$idx]);
                } else {
                    // Partial consumption — reduce amount and cost basis proportionally.
                    $soldFraction = $remaining / $lotAmount;
                    $positions[$coin][$idx]['amount']   = $lotAmount - $remaining;
                    $positions[$coin][$idx]['invested'] = $lotInvested * (1.0 - $soldFraction);
                    $remaining = 0;
                }
            }
            if ($remaining > 1e-9) {
                // Sold more than the user ever bought via USDT — likely came from
                // cross-pair conversion, deposit, or earn product. Counted but ignored.
                $orphanSellCount++;
            }
        }

        // Aggregate remaining lots into per-month buckets.
        /** @var array<string, array<string, array{amount:float,invested:float}>> */
        $buckets = [];
        foreach ($positions as $coin => $lots) {
            foreach ($lots as $lot) {
                if ($lot['amount'] <= 1e-12) {
                    continue;
                }
                $ym = $lot['ym'];
                if (!isset($buckets[$ym][$coin])) {
                    $buckets[$ym][$coin] = ['amount' => 0.0, 'invested' => 0.0];
                }
                $buckets[$ym][$coin]['amount']   += $lot['amount'];
                $buckets[$ym][$coin]['invested'] += $lot['invested'];
            }
        }
        ksort($buckets);

        // Insert.
        $portfoliosCreated       = 0;
        $portfoliosTouched       = 0;
        $holdingsCreated         = 0;
        $holdingsSkippedExisting = 0;

        $userPortfolios = [];
        foreach ($this->portfolios->findAllForUser($this->userId) as $p) {
            $userPortfolios[$p->getName()] = $p;
        }

        foreach ($buckets as $yearMonth => $coins) {
            if (isset($userPortfolios[$yearMonth])) {
                $portfolio = $userPortfolios[$yearMonth];
            } else {
                $portfolio = new Portfolio();
                $portfolio->setUserId($this->userId);
                $portfolio->setName($yearMonth);
                $portfolio->setCreatedAt(time());
                $portfolio = $this->portfolios->insert($portfolio);
                $userPortfolios[$yearMonth] = $portfolio;
                $portfoliosCreated++;
            }
            $portfoliosTouched++;

            $existingCoins = [];
            foreach ($this->holdings->findAllForPortfolio($portfolio->getId()) as $h) {
                $existingCoins[strtoupper($h->getCoin())] = true;
            }

            ksort($coins);
            foreach ($coins as $coin => $totals) {
                if (isset($existingCoins[$coin])) {
                    $holdingsSkippedExisting++;
                    continue;
                }
                $buyPrice = $totals['amount'] > 0 ? $totals['invested'] / $totals['amount'] : 0.0;
                $h = new Holding();
                $h->setPortfolioId($portfolio->getId());
                $h->setCoin($coin);
                $h->setInvested($this->fmt($totals['invested']));
                $h->setBuyPrice($this->fmt($buyPrice));
                $this->holdings->insert($h);
                $holdingsCreated++;
            }
        }

        return new DataResponse([
            'rowCount'                => $rowCount,
            'buysProcessed'           => $buysProcessed,
            'sellsProcessed'          => $sellsProcessed,
            'orphanSellCount'         => $orphanSellCount,
            'portfoliosCreated'       => $portfoliosCreated,
            'portfoliosTouched'       => $portfoliosTouched,
            'holdingsCreated'         => $holdingsCreated,
            'holdingsSkippedExisting' => $holdingsSkippedExisting,
            'skippedNotFilled'        => $skippedNotFilled,
            'skippedNotUsdt'          => $skippedNotUsdt,
            'skippedParseError'       => $skippedParseError,
        ]);
    }

    private function fmt(float $n): string {
        $s = number_format($n, 8, '.', '');
        $s = rtrim(rtrim($s, '0'), '.');
        return $s === '' ? '0' : $s;
    }
}
