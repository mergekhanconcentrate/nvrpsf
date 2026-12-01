<?php
declare(strict_types=1);

namespace OCA\CryptoInvestmentTracker\Controller;

use OCA\CryptoInvestmentTracker\AppInfo\Application;
use OCA\CryptoInvestmentTracker\Db\Holding;
use OCA\CryptoInvestmentTracker\Db\HoldingMapper;
use OCA\CryptoInvestmentTracker\Db\Portfolio;
use OCA\CryptoInvestmentTracker\Db\PortfolioMapper;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

class PortfolioController extends Controller {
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
    public function index(): DataResponse {
        if ($this->userId === null) {
            return new DataResponse(['error' => 'no user'], Http::STATUS_UNAUTHORIZED);
        }
        $list = $this->portfolios->findAllForUser($this->userId);
        return new DataResponse(array_map(fn(Portfolio $p) => [
            'id' => $p->getId(),
            'name' => $p->getName(),
            'createdAt' => $p->getCreatedAt(),
        ], $list));
    }

    /**
     * @NoAdminRequired
     */
    public function create(string $name): DataResponse {
        if ($this->userId === null) {
            return new DataResponse(['error' => 'no user'], Http::STATUS_UNAUTHORIZED);
        }
        $name = trim($name);
        if ($name === '') {
            return new DataResponse(['error' => 'name required'], Http::STATUS_BAD_REQUEST);
        }
        // If a portfolio with this name already exists, return it instead of
        // erroring. This means a frontend that has somehow lost track of the
        // tab (display bug, stale state) can recover by re-creating it.
        foreach ($this->portfolios->findAllForUser($this->userId) as $existing) {
            if (strcasecmp($existing->getName(), $name) === 0) {
                return new DataResponse([
                    'id' => $existing->getId(),
                    'name' => $existing->getName(),
                    'createdAt' => $existing->getCreatedAt(),
                ]);
            }
        }
        $p = new Portfolio();
        $p->setUserId($this->userId);
        $p->setName($name);
        $p->setCreatedAt(time());
        $saved = $this->portfolios->insert($p);
        return new DataResponse([
            'id' => $saved->getId(),
            'name' => $saved->getName(),
            'createdAt' => $saved->getCreatedAt(),
        ], Http::STATUS_CREATED);
    }

    /**
     * @NoAdminRequired
     */
    public function destroy(int $id): DataResponse {
        if ($this->userId === null) {
            return new DataResponse(['error' => 'no user'], Http::STATUS_UNAUTHORIZED);
        }
        try {
            $p = $this->portfolios->findForUser($id, $this->userId);
        } catch (DoesNotExistException) {
            return new DataResponse(['error' => 'not found'], Http::STATUS_NOT_FOUND);
        }
        $this->holdings->deleteAllForPortfolio($p->getId());
        $this->portfolios->delete($p);
        return new DataResponse(['ok' => true]);
    }
}
