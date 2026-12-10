<?php

namespace App\Entity;

use App\Repository\MessagerieRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;


#[ORM\Entity(repositoryClass: MessagerieRepository::class)]
#[ORM\HasLifecycleCallbacks()]
class Messagerie
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $FirstName = null;

    #[ORM\Column(length: 255)]
    private ?string $LastName = null;

    #[ORM\Column(length: 255)]
    private ?string $Company = null;

    #[ORM\Column(length: 255)]
    private ?string $WorkEmail = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $Details = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $CreatedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $consentAt = null;

    #[ORM\Column(length: 32, nullable: true, unique: true)]
    private ?string $submissionId = null;

    #[ORM\Column(length: 16, options: ['default' => 'unknown'])]
    private string $notificationStatus = 'pending';

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $attribution = null;

    public function getAttribution(): ?array { return $this->attribution; }
    public function setAttribution(array $attribution): self { $this->attribution = $attribution; return $this; }

    public function getSubmissionId(): ?string { return $this->submissionId; }
    public function setSubmissionId(string $id): self { $this->submissionId = $id; return $this; }
    public function getNotificationStatus(): string { return $this->notificationStatus; }
    public function setNotificationStatus(string $status): self { $this->notificationStatus = $status; return $this; }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFirstName(): ?string
    {
        return $this->FirstName;
    }

    public function setFirstName(string $FirstName): self
    {
        $this->FirstName = $FirstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->LastName;
    }

    public function setLastName(string $LastName): self
    {
        $this->LastName = $LastName;

        return $this;
    }

    public function getCompany(): ?string
    {
        return $this->Company;
    }

    public function setCompany(string $Company): self
    {
        $this->Company = $Company;

        return $this;
    }

    public function getWorkEmail(): ?string
    {
        return $this->WorkEmail;
    }

    public function setWorkEmail(string $WorkEmail): self
    {
        $this->WorkEmail = $WorkEmail;

        return $this;
    }

    public function getDetails(): ?string
    {
        return $this->Details;
    }

    public function setDetails(string $Details): self
    {
        $this->Details = $Details;

        return $this;
    }

    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        $this->CreatedAt = new \DateTimeImmutable();
    }

    public function getConsentAt(): ?\DateTimeImmutable
    {
        return $this->consentAt;
    }

    public function setConsentAt(?\DateTimeImmutable $consentAt): static
    {
        $this->consentAt = $consentAt;

        return $this;
    }
}
