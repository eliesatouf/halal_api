<?php
// src/Entity/HomepageBlock.php

namespace App\Entity;

use App\Repository\HomepageBlockRepository;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiResource(
    operations: [
        // Public — published blocks, no auth
        new GetCollection(
            uriTemplate: '/public/homepage',
            normalizationContext: ['groups' => ['homepage:public']],
            order: ['sortOrder' => 'ASC'],
        ),
        new GetCollection(
            uriTemplate: '/homepage-blocks',
            normalizationContext: ['groups' => ['homepage:list']],
            security: 'is_granted("ROLE_ADMIN")',
            order: ['section' => 'ASC', 'sortOrder' => 'ASC'],
        ),
        new Get(
            uriTemplate: '/homepage-blocks/{id}',
            normalizationContext: ['groups' => ['homepage:read']],
            security: 'is_granted("ROLE_ADMIN")',
        ),
        new Post(
            uriTemplate: '/homepage-blocks',
            denormalizationContext: ['groups' => ['homepage:create']],
            normalizationContext: ['groups' => ['homepage:read']],
            validationContext: ['groups' => ['homepage:create']],
            security: 'is_granted("ROLE_ADMIN")',
        ),
        new Patch(
            uriTemplate: '/homepage-blocks/{id}',
            denormalizationContext: ['groups' => ['homepage:update']],
            normalizationContext: ['groups' => ['homepage:read']],
            validationContext: ['groups' => ['homepage:update']],
            security: 'is_granted("ROLE_ADMIN")',
        ),
        new Delete(
            uriTemplate: '/homepage-blocks/{id}',
            security: 'is_granted("ROLE_ADMIN")',
        ),
    ]
)]

#[ApiFilter(SearchFilter::class, properties: [
    'section' => 'exact',
    'published' => 'exact',
])]
#[ApiFilter(OrderFilter::class, properties: ['sortOrder', 'createdOn'])]

#[ORM\Entity(repositoryClass: HomepageBlockRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['section'], name: 'idx_homepage_section')]
#[ORM\Index(columns: ['published'], name: 'idx_homepage_published')]
#[ORM\Index(columns: ['section', 'sort_order'], name: 'idx_homepage_section_sort')]
class HomepageBlock
{
    public const SECTION_HERO      = 'hero';
    public const SECTION_PILLAR    = 'pillar';
    public const SECTION_COMPONENT = 'component';
    public const SECTION_CTA       = 'cta';
    public const SECTION_PILLARS_HEADING    = 'pillars_heading';
    public const SECTION_COMPONENTS_HEADING = 'components_heading';

    public const SECTIONS = [
        self::SECTION_HERO,
        self::SECTION_PILLAR,
        self::SECTION_COMPONENT,
        self::SECTION_CTA,
        self::SECTION_PILLARS_HEADING,
        self::SECTION_COMPONENTS_HEADING,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['homepage:read', 'homepage:list', 'homepage:public'])]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    #[Groups(['homepage:create', 'homepage:read', 'homepage:list', 'homepage:update', 'homepage:public'])]
    #[Assert\NotBlank(groups: ['homepage:create'])]
    #[Assert\Choice(choices: self::SECTIONS, groups: ['homepage:create', 'homepage:update'])]
    private ?string $section = null;

    #[ORM\Column(length: 255)]
    #[Groups(['homepage:create', 'homepage:read', 'homepage:list', 'homepage:update', 'homepage:public'])]
    #[Assert\NotBlank(groups: ['homepage:create'])]
    #[Assert\Length(max: 255, groups: ['homepage:create', 'homepage:update'])]
    private ?string $title = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Groups(['homepage:create', 'homepage:read', 'homepage:list', 'homepage:update', 'homepage:public'])]
    #[Assert\Length(max: 500, groups: ['homepage:create', 'homepage:update'])]
    private ?string $subtitle = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['homepage:create', 'homepage:read', 'homepage:list', 'homepage:update', 'homepage:public'])]
    #[Assert\Length(max: 100, groups: ['homepage:create', 'homepage:update'])]
    private ?string $icon = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Groups(['homepage:create', 'homepage:read', 'homepage:list', 'homepage:update', 'homepage:public'])]
    #[Assert\Length(max: 500, groups: ['homepage:create', 'homepage:update'])]
    private ?string $imageUrl = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['homepage:create', 'homepage:read', 'homepage:list', 'homepage:update', 'homepage:public'])]
    #[Assert\Length(max: 100, groups: ['homepage:create', 'homepage:update'])]
    private ?string $ctaLabel = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['homepage:create', 'homepage:read', 'homepage:list', 'homepage:update', 'homepage:public'])]
    #[Assert\Length(max: 255, groups: ['homepage:create', 'homepage:update'])]
    private ?string $ctaHref = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['homepage:create', 'homepage:read', 'homepage:list', 'homepage:update', 'homepage:public'])]
    #[Assert\Length(max: 100, groups: ['homepage:create', 'homepage:update'])]
    private ?string $cta2Label = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['homepage:create', 'homepage:read', 'homepage:list', 'homepage:update', 'homepage:public'])]
    #[Assert\Length(max: 255, groups: ['homepage:create', 'homepage:update'])]
    private ?string $cta2Href = null;

    #[ORM\Column]
    #[Groups(['homepage:create', 'homepage:read', 'homepage:list', 'homepage:update', 'homepage:public'])]
    #[Assert\PositiveOrZero(groups: ['homepage:create', 'homepage:update'])]
    private int $sortOrder = 0;

    #[ORM\Column]
    #[Groups(['homepage:create', 'homepage:read', 'homepage:list', 'homepage:update', 'homepage:public'])]
    private bool $published = true;

    #[ORM\Column(nullable: true)]
    #[Groups(['homepage:read', 'homepage:list'])]
    private ?\DateTime $createdOn = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['homepage:read', 'homepage:list'])]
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

    public function getSection(): ?string { return $this->section; }
    public function setSection(string $section): static { $this->section = $section; return $this; }

    public function getTitle(): ?string { return $this->title; }
    public function setTitle(string $title): static { $this->title = $title; return $this; }

    public function getSubtitle(): ?string { return $this->subtitle; }
    public function setSubtitle(?string $subtitle): static { $this->subtitle = $subtitle; return $this; }

    public function getIcon(): ?string { return $this->icon; }
    public function setIcon(?string $icon): static { $this->icon = $icon; return $this; }

    public function getImageUrl(): ?string { return $this->imageUrl; }
    public function setImageUrl(?string $imageUrl): static { $this->imageUrl = $imageUrl; return $this; }

    public function getCtaLabel(): ?string { return $this->ctaLabel; }
    public function setCtaLabel(?string $ctaLabel): static { $this->ctaLabel = $ctaLabel; return $this; }

    public function getCtaHref(): ?string { return $this->ctaHref; }
    public function setCtaHref(?string $ctaHref): static { $this->ctaHref = $ctaHref; return $this; }

    public function getCta2Label(): ?string { return $this->cta2Label; }
    public function setCta2Label(?string $cta2Label): static { $this->cta2Label = $cta2Label; return $this; }

    public function getCta2Href(): ?string { return $this->cta2Href; }
    public function setCta2Href(?string $cta2Href): static { $this->cta2Href = $cta2Href; return $this; }

    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $sortOrder): static { $this->sortOrder = $sortOrder; return $this; }

    public function isPublished(): bool { return $this->published; }
    public function setPublished(bool $published): static { $this->published = $published; return $this; }

    public function getCreatedOn(): ?\DateTime { return $this->createdOn; }
    public function setCreatedOn(?\DateTime $createdOn): static { $this->createdOn = $createdOn; return $this; }

    public function getUpdatedOn(): ?\DateTime { return $this->updatedOn; }
    public function setUpdatedOn(?\DateTime $updatedOn): static { $this->updatedOn = $updatedOn; return $this; }
}