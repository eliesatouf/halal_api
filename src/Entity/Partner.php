<?php
// src/Entity/Partner.php

namespace App\Entity;

use App\Repository\PartnerRepository;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiResource(
    operations: [
        // Public listing — no auth, only confirmed partners
        new GetCollection(
            uriTemplate: '/public/partners',
            normalizationContext: ['groups' => ['partner:public']],
            security: 'is_granted("PUBLIC_ACCESS")',
        ),
        // Admin list — all partners
        new GetCollection(
            uriTemplate: '/partners',
            normalizationContext: ['groups' => ['partner:list', 'user:list']],
            security: 'is_granted("ROLE_ADMIN") or is_granted("ROLE_STAFF")'
        ),
        new Get(
            normalizationContext: ['groups' => ['partner:read', 'user:list']],
            security: 'is_granted("ROLE_ADMIN") or is_granted("ROLE_STAFF")'
        ),
        new Post(
            denormalizationContext: ['groups' => ['partner:create']],
            normalizationContext: ['groups' => ['partner:read']],
            validationContext: ['groups' => ['partner:create']],
            security: 'is_granted("ROLE_ADMIN") or is_granted("ROLE_STAFF")'
        ),
        new Patch(
            denormalizationContext: ['groups' => ['partner:update']],
            normalizationContext: ['groups' => ['partner:read', 'user:list']],
            validationContext: ['groups' => ['partner:update']],
            security: 'is_granted("ROLE_ADMIN") or is_granted("ROLE_STAFF")'
        ),
    ]
)]

#[ApiFilter(SearchFilter::class, properties: [
    'organization' => 'partial',
    'contactEmail' => 'partial',
    'contactName'  => 'partial',
    'type'         => 'exact',
    'tier'         => 'exact',
    'status'       => 'exact',
])]
#[ApiFilter(DateFilter::class, properties: ['createdOn'])]

#[ORM\Entity(repositoryClass: PartnerRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['status'], name: 'idx_partner_status')]
#[ORM\Index(columns: ['tier'], name: 'idx_partner_tier')]
#[ORM\Index(columns: ['type'], name: 'idx_partner_type')]
class Partner
{
    public const TYPE_EMBASSY     = 'embassy';
    public const TYPE_ASSOCIATION = 'association';
    public const TYPE_LGU         = 'lgu';
    public const TYPE_CORPORATE   = 'corporate';
    public const TYPE_MEDIA       = 'media';

    public const TIER_STRATEGIC  = 'strategic';
    public const TIER_SUPPORTING = 'supporting';

    public const STATUS_PROSPECT  = 'prospect';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_DECLINED  = 'declined';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['partner:read', 'partner:list', 'partner:public'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['partner:create', 'partner:read', 'partner:list', 'partner:update', 'partner:public'])]
    #[Assert\NotBlank(groups: ['partner:create'])]
    #[Assert\Length(max: 255)]
    private ?string $organization = null;

    #[ORM\Column(length: 255)]
    #[Groups(['partner:create', 'partner:read', 'partner:list', 'partner:update'])]
    #[Assert\NotBlank(groups: ['partner:create'])]
    #[Assert\Length(max: 255)]
    private ?string $contactName = null;

    #[ORM\Column(length: 255)]
    #[Groups(['partner:create', 'partner:read', 'partner:list', 'partner:update'])]
    #[Assert\NotBlank(groups: ['partner:create'])]
    #[Assert\Email(mode: 'strict')]
    private ?string $contactEmail = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['partner:create', 'partner:read', 'partner:update'])]
    private ?string $phone = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Groups(['partner:create', 'partner:read', 'partner:update'])]
    private ?string $website = null;

    #[ORM\Column(length: 30)]
    #[Groups(['partner:create', 'partner:read', 'partner:list', 'partner:update', 'partner:public'])]
    #[Assert\NotBlank(groups: ['partner:create'])]
    #[Assert\Choice(choices: [
        self::TYPE_EMBASSY, self::TYPE_ASSOCIATION, self::TYPE_LGU,
        self::TYPE_CORPORATE, self::TYPE_MEDIA,
    ])]
    private ?string $type = null;

    #[ORM\Column(length: 30)]
    #[Groups(['partner:create', 'partner:read', 'partner:list', 'partner:update', 'partner:public'])]
    #[Assert\Choice(choices: [self::TIER_STRATEGIC, self::TIER_SUPPORTING])]
    private string $tier = self::TIER_SUPPORTING;

    #[ORM\Column(length: 30)]
    #[Groups(['partner:create', 'partner:read', 'partner:list', 'partner:update'])]
    #[Assert\Choice(choices: [
        self::STATUS_PROSPECT, self::STATUS_CONFIRMED, self::STATUS_DECLINED,
    ])]
    private string $status = self::STATUS_PROSPECT;

    #[ORM\Column(length: 500, nullable: true)]
    #[Groups(['partner:create', 'partner:read', 'partner:update', 'partner:public'])]
    private ?string $logoUrl = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['partner:create', 'partner:read', 'partner:update', 'partner:public'])]
    private ?string $description = null;

    #[ORM\Column]
    #[Groups(['partner:read', 'partner:list', 'partner:update'])]
    private bool $logoPermission = false;

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['partner:create', 'partner:read', 'partner:update'])]
    private ?array $benefits = null;

    #[ORM\Column]
    #[Groups(['partner:read', 'partner:list'])]
    private int $year = 2026;

    #[ORM\ManyToOne(targetEntity: Inquiry::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    #[Groups(['partner:read'])]
    private ?Inquiry $sourceInquiry = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    #[Groups(['partner:read', 'partner:list'])]
    private ?User $assignedTo = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['partner:read', 'partner:list'])]
    private ?\DateTime $createdOn = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['partner:read'])]
    private ?\DateTime $updatedOn = null;

    #[ORM\PrePersist]
    public function setCreatedOnValue(): void
    {
        if ($this->createdOn === null) {
            $this->createdOn = new \DateTime();
        }
        $this->updatedOn = new \DateTime();
    }

    #[ORM\PreUpdate]
    public function updateTimestamps(): void
    {
        $this->updatedOn = new \DateTime();
    }

    // --- Getters and setters ---

    public function getId(): ?int { return $this->id; }

    public function getOrganization(): ?string { return $this->organization; }
    public function setOrganization(string $organization): static { $this->organization = $organization; return $this; }

    public function getContactName(): ?string { return $this->contactName; }
    public function setContactName(string $contactName): static { $this->contactName = $contactName; return $this; }

    public function getContactEmail(): ?string { return $this->contactEmail; }
    public function setContactEmail(string $contactEmail): static { $this->contactEmail = $contactEmail; return $this; }

    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): static { $this->phone = $phone; return $this; }

    public function getWebsite(): ?string { return $this->website; }
    public function setWebsite(?string $website): static { $this->website = $website; return $this; }

    public function getType(): ?string { return $this->type; }
    public function setType(string $type): static { $this->type = $type; return $this; }

    public function getTier(): string { return $this->tier; }
    public function setTier(string $tier): static { $this->tier = $tier; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }

    public function getLogoUrl(): ?string { return $this->logoUrl; }
    public function setLogoUrl(?string $logoUrl): static { $this->logoUrl = $logoUrl; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }

    public function isLogoPermission(): bool { return $this->logoPermission; }
    public function setLogoPermission(bool $logoPermission): static { $this->logoPermission = $logoPermission; return $this; }

    public function getBenefits(): ?array { return $this->benefits; }
    public function setBenefits(?array $benefits): static { $this->benefits = $benefits; return $this; }

    public function getYear(): int { return $this->year; }
    public function setYear(int $year): static { $this->year = $year; return $this; }

    public function getSourceInquiry(): ?Inquiry { return $this->sourceInquiry; }
    public function setSourceInquiry(?Inquiry $sourceInquiry): static { $this->sourceInquiry = $sourceInquiry; return $this; }

    public function getAssignedTo(): ?User { return $this->assignedTo; }
    public function setAssignedTo(?User $assignedTo): static { $this->assignedTo = $assignedTo; return $this; }

    public function getCreatedOn(): ?\DateTime { return $this->createdOn; }
    public function setCreatedOn(?\DateTime $createdOn): static { $this->createdOn = $createdOn; return $this; }

    public function getUpdatedOn(): ?\DateTime { return $this->updatedOn; }
    public function setUpdatedOn(?\DateTime $updatedOn): static { $this->updatedOn = $updatedOn; return $this; }
}