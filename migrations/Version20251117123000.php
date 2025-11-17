<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251117123000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create WhatsApp related tables';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE whatsapp_account (id INT AUTO_INCREMENT NOT NULL, team_id INT NOT NULL, app_id INT DEFAULT NULL, meta_business_account_id VARCHAR(255) DEFAULT NULL, meta_waba_id VARCHAR(255) DEFAULT NULL, access_token LONGTEXT NOT NULL, phone_number_id VARCHAR(255) DEFAULT NULL, status VARCHAR(20) NOT NULL, webhook_verify_token VARCHAR(255) DEFAULT NULL, webhook_secret VARCHAR(255) DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE TABLE whatsapp_phone_number (id INT AUTO_INCREMENT NOT NULL, whatsapp_account_id INT NOT NULL, meta_phone_number_id VARCHAR(255) NOT NULL, display_phone_number VARCHAR(255) NOT NULL, is_default TINYINT(1) NOT NULL, status VARCHAR(20) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE TABLE whatsapp_contact (id INT AUTO_INCREMENT NOT NULL, team_id INT NOT NULL, principal_id INT DEFAULT NULL, wa_id VARCHAR(255) NOT NULL, display_name VARCHAR(255) NOT NULL, opt_in_status VARCHAR(20) NOT NULL, last_interaction_at DATETIME DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE TABLE whatsapp_conversation (id INT AUTO_INCREMENT NOT NULL, team_id INT NOT NULL, app_id INT NOT NULL, contact_id INT NOT NULL, channel VARCHAR(50) DEFAULT \'whatsapp\' NOT NULL, topic VARCHAR(255) DEFAULT NULL, state VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, closed_at DATETIME DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE TABLE whatsapp_message (id INT AUTO_INCREMENT NOT NULL, conversation_id INT NOT NULL, team_id INT NOT NULL, direction VARCHAR(10) NOT NULL, type VARCHAR(20) NOT NULL, meta_message_id VARCHAR(255) NOT NULL, body LONGTEXT NOT NULL, template_name VARCHAR(255) DEFAULT NULL, template_language VARCHAR(10) DEFAULT NULL, payload_json JSON DEFAULT NULL, status VARCHAR(20) NOT NULL, error_code VARCHAR(255) DEFAULT NULL, error_message LONGTEXT DEFAULT NULL, sent_at DATETIME DEFAULT NULL, delivered_at DATETIME DEFAULT NULL, read_at DATETIME DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE TABLE whatsapp_template (id INT AUTO_INCREMENT NOT NULL, whatsapp_account_id INT NOT NULL, name VARCHAR(255) NOT NULL, category VARCHAR(20) NOT NULL, language VARCHAR(10) NOT NULL, components_json JSON NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE TABLE outbox_job (id INT AUTO_INCREMENT NOT NULL, message_id INT NOT NULL, attempts INT NOT NULL, next_run_at DATETIME NOT NULL, status VARCHAR(20) NOT NULL, PRIMARY KEY(id))');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE whatsapp_account');
        $this->addSql('DROP TABLE whatsapp_phone_number');
        $this->addSql('DROP TABLE whatsapp_contact');
        $this->addSql('DROP TABLE whatsapp_conversation');
        $this->addSql('DROP TABLE whatsapp_message');
        $this->addSql('DROP TABLE whatsapp_template');
        $this->addSql('DROP TABLE outbox_job');
    }
}
