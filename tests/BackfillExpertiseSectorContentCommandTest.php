<?php

namespace App\Tests;

use App\Command\BackfillExpertiseSectorContentCommand;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\AbstractSchemaManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpKernel\KernelInterface;

class BackfillExpertiseSectorContentCommandTest extends TestCase
{
    public function testNativePracticeNarrativeIsSynchronizedWhenAvailable(): void
    {
        $source = json_decode((string) file_get_contents(dirname(__DIR__) . '/data/i18n/practice_narratives.fr.json'), true, 512, JSON_THROW_ON_ERROR);
        $payload = $source['narratives']['consulting'];
        $encodedPayload = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $schemaManager = $this->createMock(AbstractSchemaManager::class);
        $schemaManager->method('listTableColumns')->with('practice_translation')->willReturn([
            'public_narrative' => new \stdClass(),
        ]);

        $connection = $this->createMock(Connection::class);
        $connection->method('createSchemaManager')->willReturn($schemaManager);
        $connection->method('fetchAssociative')->willReturnOnConsecutiveCalls(
            ['content_id' => 1, 'translation_id' => 2, 'body_html' => $encodedPayload],
            ['id' => 3, 'public_narrative' => '{"headline":"Ancienne narrative"}'],
        );
        $connection->expects(self::once())
            ->method('update')
            ->with(
                'practice_translation',
                self::callback(static fn (array $values): bool => $values['public_narrative'] === $encodedPayload && isset($values['updated_at'])),
                ['id' => 3],
            );

        $kernel = $this->createMock(KernelInterface::class);
        $kernel->method('getProjectDir')->willReturn(dirname(__DIR__));

        $tester = new CommandTester(new BackfillExpertiseSectorContentCommand($connection, $kernel));
        $exitCode = $tester->execute([
            '--overwrite' => true,
            '--practice-slug' => ['consulting'],
        ]);

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('practice_translation:consulting', $tester->getDisplay());
        self::assertStringContainsString('OVERWRITE', $tester->getDisplay());
    }
}
