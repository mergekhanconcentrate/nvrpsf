<?php
declare(strict_types=1);

namespace OCA\CryptoInvestmentTracker\Db;

use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<Holding>
 */
class HoldingMapper extends QBMapper {
    public function __construct(IDBConnection $db) {
        parent::__construct($db, 'cit_holdings', Holding::class);
    }

    /**
     * @return Holding[]
     */
    public function findAllForPortfolio(int $portfolioId): array {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')
            ->from($this->getTableName())
            ->where($qb->expr()->eq('portfolio_id', $qb->createNamedParameter($portfolioId, IQueryBuilder::PARAM_INT)))
            ->orderBy('id', 'ASC');
        return $this->findEntities($qb);
    }

    /**
     * @throws DoesNotExistException
     */
    public function findForPortfolio(int $id, int $portfolioId): Holding {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')
            ->from($this->getTableName())
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
            ->andWhere($qb->expr()->eq('portfolio_id', $qb->createNamedParameter($portfolioId, IQueryBuilder::PARAM_INT)));
        return $this->findEntity($qb);
    }

    /**
     * Returns every holding owned by $userId across all of their portfolios.
     * Used by the all-time totals row in the UI.
     *
     * @return Holding[]
     */
    public function findAllForUser(string $userId): array {
        $qb = $this->db->getQueryBuilder();
        $qb->select('h.*')
            ->from($this->getTableName(), 'h')
            ->innerJoin('h', 'cit_portfolios', 'p', $qb->expr()->eq('h.portfolio_id', 'p.id'))
            ->where($qb->expr()->eq('p.user_id', $qb->createNamedParameter($userId, IQueryBuilder::PARAM_STR)))
            ->orderBy('h.id', 'ASC');
        return $this->findEntities($qb);
    }

    public function deleteAllForPortfolio(int $portfolioId): void {
        $qb = $this->db->getQueryBuilder();
        $qb->delete($this->getTableName())
            ->where($qb->expr()->eq('portfolio_id', $qb->createNamedParameter($portfolioId, IQueryBuilder::PARAM_INT)));
        $qb->executeStatement();
    }
}
