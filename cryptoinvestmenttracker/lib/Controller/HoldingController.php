<?php
declare(strict_types=1);

namespace OCA\CryptoInvestmentTracker\Controller;

use OCA\CryptoInvestmentTracker\AppInfo\Application;
use OCA\CryptoInvestmentTracker\Db\Holding;
use OCA\CryptoInvestmentTracker\Db\HoldingMapper;
use OCA\CryptoInvestmentTracker\Db\PortfolioMapper;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

class HoldingController extends Controller {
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
    public function all(): DataResponse {
        if ($this->userId === null) {
            return new DataResponse(['error' => 'no user'], Http::STATUS_UNAUTHORIZED);
        }
        $rows = $this->holdings->findAllForUser($this->userId);
        return new DataResponse(array_map([$this, 'serialize'], $rows));
    }

    /**
     * @NoAdminRequired
     */
    public function index(int $portfolioId): DataResponse {
        $owned = $this->assertOwnedPortfolio($portfolioId);
        if ($owned instanceof DataResponse) {
            return $owned;
        }
        $rows = $this->holdings->findAllForPortfolio($portfolioId);
        return new DataResponse(array_map([$this, 'serialize'], $rows));
    }

    /**
     * @NoAdminRequired
     */
    public function create(int $portfolioId, string $coin, $invested, $buyPrice): DataResponse {
        $owned = $this->assertOwnedPortfolio($portfolioId);
        if ($owned instanceof DataResponse) {
            return $owned;
        }
        $coin = strtoupper(trim($coin));
        if ($coin === '') {
            return new DataResponse(['error' => 'coin required'], Http::STATUS_BAD_REQUEST);
        }
        $h = new Holding();
        $h->setPortfolioId($portfolioId);
        $h->setCoin($coin);
        $h->setInvested($this->normalizeDecimal($invested));
        $h->setBuyPrice($this->normalizeDecimal($buyPrice));
        $saved = $this->holdings->insert($h);
        return new DataResponse($this->serialize($saved), Http::STATUS_CREATED);
    }

    /**
     * @NoAdminRequired
     */
    public function update(int $portfolioId, int $id, string $coin, $invested, $buyPrice): DataResponse {
        $owned = $this->assertOwnedPortfolio($portfolioId);
        if ($owned instanceof DataResponse) {
            return $owned;
        }
        try {
            $h = $this->holdings->findForPortfolio($id, $portfolioId);
        } catch (DoesNotExistException) {
            return new DataResponse(['error' => 'not found'], Http::STATUS_NOT_FOUND);
        }
        $h->setCoin(strtoupper(trim($coin)));
        $h->setInvested($this->normalizeDecimal($invested));
        $h->setBuyPrice($this->normalizeDecimal($buyPrice));
        $saved = $this->holdings->update($h);
        return new DataResponse($this->serialize($saved));
    }

    /**
     * @NoAdminRequired
     */
    public function destroy(int $portfolioId, int $id): DataResponse {
        $owned = $this->assertOwnedPortfolio($portfolioId);
        if ($owned instanceof DataResponse) {
            return $owned;
        }
        try {
            $h = $this->holdings->findForPortfolio($id, $portfolioId);
        } catch (DoesNotExistException) {
            return new DataResponse(['error' => 'not found'], Http::STATUS_NOT_FOUND);
        }
        $this->holdings->delete($h);
        return new DataResponse(['ok' => true]);
    }

    /**
     * Returns true if the caller owns the portfolio, or a DataResponse error to short-circuit.
     */
    private function assertOwnedPortfolio(int $portfolioId): bool|DataResponse {
        if ($this->userId === null) {
            return new DataResponse(['error' => 'no user'], Http::STATUS_UNAUTHORIZED);
        }
        try {
            $this->portfolios->findForUser($portfolioId, $this->userId);
        } catch (DoesNotExistException) {
            return new DataResponse(['error' => 'portfolio not found'], Http::STATUS_NOT_FOUND);
        }
        return true;
    }

    private function normalizeDecimal($value): string {
        if (is_string($value)) {
            $value = str_replace(',', '.', trim($value));
        }
        if (!is_numeric($value)) {
            return '0';
        }
        return rtrim(rtrim(number_format((float)$value, 8, '.', ''), '0'), '.') ?: '0';
    }

    private function serialize(Holding $h): array {
        return [
            'id' => $h->getId(),
            'portfolioId' => $h->getPortfolioId(),
            'coin' => $h->getCoin(),
            'invested' => (float)$h->getInvested(),
            'buyPrice' => (float)$h->getBuyPrice(),
        ];
    }
}
