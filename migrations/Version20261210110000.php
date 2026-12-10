<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210110000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'L0 acquisition: contact idempotency, CRM receipt and non-personal analytics context.';
    }

    public function up(Schema $schema): void
    {
        $messages = $schema->getTable('messagerie');
        if (!$messages->hasColumn('submission_id')) {
            $messages->addColumn('submission_id', Types::STRING, ['length' => 64, 'notnull' => false]);
        }
        if (!$messages->hasColumn('email_sent_at')) {
            $messages->addColumn('email_sent_at', Types::DATETIME_IMMUTABLE, ['notnull' => false]);
        }
        if (!$messages->hasIndex('uniq_messagerie_submission_id')) {
            $messages->addUniqueIndex(['submission_id'], 'uniq_messagerie_submission_id');
        }

        $events = $schema->getTable('analytics_event');
        if (!$events->hasColumn('event_context')) {
            $events->addColumn('event_context', Types::JSON, ['notnull' => false]);
        }
    }

    public function down(Schema $schema): void
    {
        $messages = $schema->getTable('messagerie');
        if ($messages->hasIndex('uniq_messagerie_submission_id')) {
            $messages->dropIndex('uniq_messagerie_submission_id');
        }
        if ($messages->hasColumn('submission_id')) {
            $messages->dropColumn('submission_id');
        }
        if ($messages->hasColumn('email_sent_at')) {
            $messages->dropColumn('email_sent_at');
        }
        $events = $schema->getTable('analytics_event');
        if ($events->hasColumn('event_context')) {
            $events->dropColumn('event_context');
        }
    }
}
