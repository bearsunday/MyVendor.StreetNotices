<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20261215000001 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'Create shops, notices and notice_shops tables';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $shops = $schema->createTable('shops');
        $shops->addColumn('id', 'integer');
        $shops->addColumn('name', 'string', ['length' => 50]);
        $shops->addColumn('intro', 'string', ['length' => 200]);
        $shops->setPrimaryKey(['id']);

        $notices = $schema->createTable('notices');
        $notices->addColumn('id', 'string', ['length' => 36]);
        $notices->addColumn('title', 'string', ['length' => 50]);
        $notices->addColumn('body', 'text');
        $notices->addColumn('posted_at', 'datetime');
        $notices->setPrimaryKey(['id']);
        $notices->addIndex(['posted_at', 'id'], 'idx_notices_posted');

        $noticeShops = $schema->createTable('notice_shops');
        $noticeShops->addColumn('notice_id', 'string', ['length' => 36]);
        $noticeShops->addColumn('shop_id', 'integer');
        $noticeShops->setPrimaryKey(['notice_id', 'shop_id']);
        $noticeShops->addIndex(['shop_id'], 'idx_notice_shops_shop');
        $noticeShops->addForeignKeyConstraint('notices', ['notice_id'], ['id'], [], 'fk_notice_shops_notice');
        $noticeShops->addForeignKeyConstraint('shops', ['shop_id'], ['id'], [], 'fk_notice_shops_shop');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $schema->dropTable('notice_shops');
        $schema->dropTable('notices');
        $schema->dropTable('shops');
    }
}
