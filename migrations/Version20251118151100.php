<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Add profile_photo_url to whatsapp_contact table
 */
final class Version20251118151100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add profile_photo_url column to whatsapp_contact table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE whatsapp_contact ADD profile_photo_url VARCHAR(500) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE whatsapp_contact DROP profile_photo_url');
    }
}
