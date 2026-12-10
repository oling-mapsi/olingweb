<?php

namespace App\Tests;

use App\Command\BackfillLandingNarrativesCommand;
use App\Entity\SitePage;
use App\Entity\SitePageTranslation;
use App\Repository\SitePageRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpKernel\KernelInterface;

class BackfillLandingNarrativesCommandTest extends TestCase
{
    public function testDryRunTreatsReorderedJsonAsUnchanged(): void
    {
        $rows = json_decode((string) file_get_contents(dirname(__DIR__) . '/data/i18n/landing_narratives.fr.json'), true, 512, JSON_THROW_ON_ERROR);
        $bySlug = array_column($rows, null, 'slug');
        $narrative = $bySlug['erp-progiciel']['narrative'];
        ksort($narrative);

        $translation = (new SitePageTranslation())
            ->setLocale('fr')
            ->setSlug('erp-progiciel')
            ->setTitle('ERP')
            ->setStructuredData(['landingNarrative' => $narrative]);
        $page = (new SitePage())->setSlug('erp-progiciel');
        $page->addTranslation($translation);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        $repository = $this->createMock(SitePageRepository::class);
        $repository->method('findOneBy')->willReturn($page);
        $kernel = $this->createMock(KernelInterface::class);
        $kernel->method('getProjectDir')->willReturn(dirname(__DIR__));

        $tester = new CommandTester(new BackfillLandingNarrativesCommand($entityManager, $repository, $kernel));
        $exitCode = $tester->execute([
            '--dry-run' => true,
            '--overwrite' => true,
            '--slug' => ['erp-progiciel'],
        ]);

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('UNCHANGED', $tester->getDisplay());
        self::assertStringNotContainsString('WOULD_WRITE', $tester->getDisplay());
    }
}
