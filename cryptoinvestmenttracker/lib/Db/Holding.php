<?php
declare(strict_types=1);

namespace OCA\CryptoInvestmentTracker\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method int getPortfolioId()
 * @method void setPortfolioId(int $portfolioId)
 * @method string getCoin()
 * @method void setCoin(string $coin)
 * @method string getInvested()
 * @method void setInvested(string $invested)
 * @method string getBuyPrice()
 * @method void setBuyPrice(string $buyPrice)
 */
class Holding extends Entity {
    protected $portfolioId;
    protected $coin;
    protected $invested;
    protected $buyPrice;

    public function __construct() {
        $this->addType('portfolioId', 'integer');
    }
}
