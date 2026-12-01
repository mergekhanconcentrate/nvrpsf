<?php
declare(strict_types=1);

namespace OCA\CryptoInvestmentTracker\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method string getUserId()
 * @method void setUserId(string $userId)
 * @method string getName()
 * @method void setName(string $name)
 * @method int getCreatedAt()
 * @method void setCreatedAt(int $createdAt)
 */
class Portfolio extends Entity {
    protected $userId;
    protected $name;
    protected $createdAt;

    public function __construct() {
        $this->addType('createdAt', 'integer');
    }
}
