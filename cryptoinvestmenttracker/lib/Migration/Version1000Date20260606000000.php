<?php
declare(strict_types=1);

namespace OCA\CryptoInvestmentTracker\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version1000Date20260606000000 extends SimpleMigrationStep {

    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if (!$schema->hasTable('cit_portfolios')) {
            $table = $schema->createTable('cit_portfolios');
            $table->addColumn('id', 'bigint', [
                'autoincrement' => true,
                'notnull' => true,
            ]);
            $table->addColumn('user_id', 'string', [
                'notnull' => true,
                'length' => 64,
            ]);
            $table->addColumn('name', 'string', [
                'notnull' => true,
                'length' => 128,
            ]);
            $table->addColumn('created_at', 'bigint', [
                'notnull' => true,
                'default' => 0,
            ]);
            $table->setPrimaryKey(['id']);
            $table->addIndex(['user_id'], 'cit_portfolios_user_idx');
        }

        if (!$schema->hasTable('cit_holdings')) {
            $table = $schema->createTable('cit_holdings');
            $table->addColumn('id', 'bigint', [
                'autoincrement' => true,
                'notnull' => true,
            ]);
            $table->addColumn('portfolio_id', 'bigint', [
                'notnull' => true,
            ]);
            $table->addColumn('coin', 'string', [
                'notnull' => true,
                'length' => 32,
            ]);
            $table->addColumn('invested', 'decimal', [
                'notnull' => true,
                'precision' => 24,
                'scale' => 8,
                'default' => 0,
            ]);
            $table->addColumn('buy_price', 'decimal', [
                'notnull' => true,
                'precision' => 24,
                'scale' => 8,
                'default' => 0,
            ]);
            $table->setPrimaryKey(['id']);
            $table->addIndex(['portfolio_id'], 'cit_holdings_portfolio_idx');
        }

        return $schema;
    }
}
