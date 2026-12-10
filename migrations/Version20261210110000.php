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
            $messages->addColumn('submission_id', Types::STRING, ['length' => 32, 'notnull' => false]);
        }
        if (!$messages->hasColumn('notification_status')) {
            $messages->addColumn('notification_status', Types::STRING, ['length' => 16, 'default' => 'unknown']);
        }
        if (!$messages->hasColumn('attribution')) {
            $messages->addColumn('attribution', Types::JSON, ['notnull' => false]);
        }
        $hasSubmissionUniqueIndex = false;
        foreach ($messages->getIndexes() as $index) {
            if ($index->isUnique() && array_map('strtolower', $index->getColumns()) === ['submission_id']) {
                $hasSubmissionUniqueIndex = true;
                break;
            }
        }
        if (!$hasSubmissionUniqueIndex) {
            $messages->addUniqueIndex(['submission_id'], 'uniq_messagerie_submission_id');
        }

        $events = $schema->getTable('analytics_event');
        if (!$events->hasColumn('event_context')) {
            $events->addColumn('event_context', Types::JSON, ['notnull' => false]);
        }
    }

    public function down(Schema $schema): void
    {
        $events = $schema->getTable('analytics_event');
        if ($events->hasColumn('event_context')) {
            $events->dropColumn('event_context');
        }
    }
}
