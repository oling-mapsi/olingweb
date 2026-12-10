<?php

namespace App\Tests;

use App\Controller\ContactController;
use App\Entity\Messagerie;
use App\Service\Analytics\AnalyticsConversionAttributionService;
use App\Service\ContactNotificationService;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ObjectRepository;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ContactControllerTest extends TestCase
{
    private int $persisted = 0;
    private int $flushed = 0;
    private int $emailed = 0;

    public function testValidSubmissionPersistsAndSendsEmail(): void
    {
        $response = $this->submit($this->validPayload());

        self::assertSame(200, $response->getStatusCode());
        self::assertTrue($this->payload($response)['success']);
        self::assertTrue($this->payload($response)['persisted']);
        self::assertSame(str_repeat('a', 32), $this->payload($response)['submission_id']);
        self::assertSame(1, $this->persisted);
        self::assertSame(1, $this->flushed);
        self::assertSame(1, $this->emailed);
    }

    public function testMissingAndInvalidCsrfAreRejectedWithoutSideEffects(): void
    {
        foreach (['', 'invalid'] as $token) {
            $payload = $this->validPayload();
            $payload['_token'] = $token;
            $response = $this->submit($payload, false);

            self::assertSame(403, $response->getStatusCode());
            self::assertFalse($this->payload($response)['success']);
        }
        self::assertSame(0, $this->persisted);
        self::assertSame(0, $this->emailed);
    }

    public function testFilledHoneypotIsRejectedWithoutSideEffects(): void
    {
        $payload = $this->validPayload();
        $payload['website'] = 'https://spam.example';

        $response = $this->submit($payload);

        self::assertSame(400, $response->getStatusCode());
        self::assertFalse($this->payload($response)['success']);
        self::assertSame(0, $this->persisted);
        self::assertSame(0, $this->emailed);
    }

    public function testRateLimitRejectsBurstWithoutSecondWriteOrEmail(): void
    {
        $limiter = $this->limiter(1);

        $first = $this->submit($this->validPayload(), true, $limiter);
        $second = $this->submit($this->validPayload(), true, $limiter);

        self::assertSame(200, $first->getStatusCode());
        self::assertSame(429, $second->getStatusCode());
        self::assertFalse($this->payload($second)['success']);
        self::assertSame(1, $this->persisted);
        self::assertSame(1, $this->emailed);
    }

    public function testInvalidEmailAndOversizedMessageAreRejectedWithoutSideEffects(): void
    {
        $payload = $this->validPayload();
        $payload['contactWorkEmail'] = "bad\nBcc:test@example.test";
        $payload['contactDetails'] = str_repeat('A', 201);

        $response = $this->submit($payload);

        self::assertSame(200, $response->getStatusCode());
        self::assertFalse($this->payload($response)['success']);
        self::assertSame(0, $this->persisted);
        self::assertSame(0, $this->emailed);
    }

    public function testConfirmedSubmissionIsIdempotent(): void
    {
        $message = (new Messagerie())
            ->setSubmissionId(str_repeat('a', 32))
            ->setFirstName('Élodie')
            ->setLastName("D'Aubigné")
            ->setCompany('Société Exemple')
            ->setWorkEmail('elodie@example.test')
            ->setDetails("Bonjour,\nNous souhaitons cadrer notre projet ERP.")
            ->setConsentAt(new \DateTimeImmutable())
            ->setNotificationStatus('sent');

        $response = $this->submit($this->validPayload(), true, $this->limiter(), $message);

        self::assertTrue($this->payload($response)['success']);
        self::assertTrue($this->payload($response)['replayed']);
        self::assertSame(str_repeat('a', 32), $this->payload($response)['submission_id']);
        self::assertSame(0, $this->persisted);
        self::assertSame(0, $this->emailed);
    }

    private function submit(
        array $payload,
        bool $validCsrf = true,
        ?RateLimiterFactory $limiter = null,
        ?Messagerie $existing = null
    ) {
        $controller = new ContactController();
        $controller->setContainer(new Container());

        $csrf = $this->createMock(CsrfTokenManagerInterface::class);
        $csrf->method('isTokenValid')->willReturn($validCsrf);

        $messages = $this->createMock(ObjectRepository::class);
        $messages->method('findOneBy')->willReturn($existing);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($messages);
        $entityManager->method('persist')->willReturnCallback(function (object $entity): void {
            ++$this->persisted;
            if ($entity instanceof Messagerie && $entity->getId() === null) {
                (new \ReflectionProperty(Messagerie::class, 'id'))->setValue($entity, 1);
            }
        });
        $entityManager->method('flush')->willReturnCallback(function (): void {
            ++$this->flushed;
        });

        $mailer = $this->createMock(MailerInterface::class);
        $mailer->method('send')->willReturnCallback(function (): void {
            ++$this->emailed;
        });
        $connection = $this->createMock(Connection::class);
        $connection->method('executeStatement')->willReturn(1);
        $notifications = new ContactNotificationService($connection, $mailer);

        $validator = $this->createMock(ValidatorInterface::class);
        $validator->method('validate')->willReturn(new ConstraintViolationList());

        $request = Request::create('/send-email', 'POST', $payload, server: ['REMOTE_ADDR' => '203.0.113.10']);

        return $controller->sendEmail(
            $request,
            $entityManager,
            $validator,
            $notifications,
            $csrf,
            $limiter ?? $this->limiter(),
            $this->createMock(AnalyticsConversionAttributionService::class),
            $this->createMock(LoggerInterface::class)
        );
    }

    private function limiter(int $limit = 5): RateLimiterFactory
    {
        return new RateLimiterFactory([
            'id' => 'contact_form_test',
            'policy' => 'fixed_window',
            'limit' => $limit,
            'interval' => '10 minutes',
        ], new InMemoryStorage());
    }

    private function validPayload(): array
    {
        return [
            '_token' => 'valid',
            'website' => '',
            'contactSubmissionId' => str_repeat('a', 32),
            'contactFirstName' => 'Élodie',
            'contactLastName' => "D'Aubigné",
            'contactCompany' => 'Société Exemple',
            'contactWorkEmail' => 'elodie@example.test',
            'contactDetails' => "Bonjour,\nNous souhaitons cadrer notre projet ERP.",
            'consent' => '1',
            'demandConversionPage' => '/contact',
        ];
    }

    private function payload($response): array
    {
        return json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}
