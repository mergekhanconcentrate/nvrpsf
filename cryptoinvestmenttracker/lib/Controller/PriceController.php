<?php
declare(strict_types=1);

namespace OCA\CryptoInvestmentTracker\Controller;

use OCA\CryptoInvestmentTracker\AppInfo\Application;
use OCA\CryptoInvestmentTracker\Service\BinanceService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

class PriceController extends Controller {
    public function __construct(
        IRequest $request,
        private BinanceService $binance,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    /**
     * @NoAdminRequired
     */
    public function index(string $coins = ''): DataResponse {
        $list = array_values(array_filter(array_map('trim', explode(',', $coins))));
        if ($list === []) {
            return new DataResponse([]);
        }
        return new DataResponse($this->binance->getPrices($list));
    }
}
