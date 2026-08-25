<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250612143908 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE comment ADD is_disabled_by_id INT DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE comment ADD CONSTRAINT FK_9474526C3030C5BD FOREIGN KEY (is_disabled_by_id) REFERENCES user (id)
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_9474526C3030C5BD ON comment (is_disabled_by_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE project ADD is_disabled_by_id INT DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE project ADD CONSTRAINT FK_2FB3D0EE3030C5BD FOREIGN KEY (is_disabled_by_id) REFERENCES user (id)
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_2FB3D0EE3030C5BD ON project (is_disabled_by_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE user ADD is_disabled_by_id INT DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE user ADD CONSTRAINT FK_8D93D6493030C5BD FOREIGN KEY (is_disabled_by_id) REFERENCES user (id)
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_8D93D6493030C5BD ON user (is_disabled_by_id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE comment DROP FOREIGN KEY FK_9474526C3030C5BD
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX IDX_9474526C3030C5BD ON comment
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE comment DROP is_disabled_by_id
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE project DROP FOREIGN KEY FK_2FB3D0EE3030C5BD
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX IDX_2FB3D0EE3030C5BD ON project
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE project DROP is_disabled_by_id
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE user DROP FOREIGN KEY FK_8D93D6493030C5BD
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX IDX_8D93D6493030C5BD ON user
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE user DROP is_disabled_by_id
        SQL);
    }
}
