<?php

namespace App\Tests;

use App\Service\Crm\CrmConfig;
use App\Service\Crm\CrmSchema;
use App\Service\Crm\CrmStore;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CrmContactFormTest extends WebTestCase
{
    private string $queueDir;

    protected function tearDown(): void
    {
        if (isset($this->queueDir)) {
            foreach (glob($this->queueDir.'/*') ?: [] as $file) {
                unlink($file);
            }
            rmdir($this->queueDir);
        }
        parent::tearDown();
    }

    public function testContactReceiptIsIdempotentAndDeliveredToCrm(): void
    {
        $_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = 'sqlite:///:memory:';
        $_ENV['MAILER_DSN'] = $_SERVER['MAILER_DSN'] = 'null://null';
        $client = self::createClient();
        $client->disableReboot();
        $container = self::getContainer();
        $em = $container->get('doctrine')->getManager();
        $db = $em->getConnection();
        (new SchemaTool($em))->createSchema($em->getMetadataFactory()->getAllMetadata());
        $schema = new Schema();
        CrmSchema::add($schema);
        foreach ($schema->toSql($db->getDatabasePlatform()) as $sql) {
            $db->executeStatement($sql);
        }

        $this->queueDir = sys_get_temp_dir().'/crm-contact-test-'.bin2hex(random_bytes(6));
        mkdir($this->queueDir, 0700);
        $config = $container->get(CrmConfig::class);
        (new \ReflectionProperty($config, 'environment'))->setValue($config, 'prod');
        (new \ReflectionProperty($config, 'settings'))->setValue($config, [
            'forms_enabled' => true,
            'scheduler_enabled' => true,
            'forms_dir' => $this->queueDir,
        ]);

        $session = $container->get('session.factory')->createSession();
        $session->set('_csrf/contact_form', 'fixture-contact-token');
        $session->save();
        $client->getCookieJar()->set(new \Symfony\Component\BrowserKit\Cookie($session->getName(), $session->getId()));
        $payload = [
            '_token' => 'fixture-contact-token',
            'submissionId' => 'submission-crm-contact-1234',
            'website' => '',
            'contactFirstName' => 'Camille',
            'contactLastName' => 'Test',
            'contactCompany' => 'Société Fictive',
            'contactWorkEmail' => 'camille@example.invalid',
            'contactDetails' => 'Besoin synthétique de cadrage ERP pour recette.',
            'consent' => '1',
            'demandCtaSource' => 'erp',
            'demandConversionPage' => '/contact',
        ];

        $client->request('POST', '/send-email', $payload);
        self::assertResponseIsSuccessful();
        $receipt = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertTrue($receipt['success']);
        self::assertSame('delivered', $receipt['crm_status']);
        self::assertSame(1, (int) $db->fetchOne('SELECT COUNT(*) FROM messagerie'));
        $store = new CrmStore($db);
        self::assertCount(1, $store->all());
        self::assertSame('contact', $store->all()[0]['form_name']);

        $client->request('POST', '/send-email', $payload);
        self::assertResponseIsSuccessful();
        self::assertSame(1, (int) $db->fetchOne('SELECT COUNT(*) FROM messagerie'));
        self::assertCount(1, $store->all());
    }
}
