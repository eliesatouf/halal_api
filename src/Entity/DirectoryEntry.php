<?php
// src/Entity/DirectoryEntry.php

namespace App\Entity;

use App\Repository\DirectoryEntryRepository;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Doctrine\Orm\Filter\BooleanFilter;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiResource(
    operations: [
        // Public listing — only published entries, no auth
        new GetCollection(
            uriTemplate: '/public/directory',
            normalizationContext: ['groups' => ['directory:public']],
            security: 'true',
        ),
        // Public detail
        new Get(
            uriTemplate: '/public/directory/{id}',
            normalizationContext: ['groups' => ['directory:public']],
            security: 'true',
        ),
        // Admin list
        new GetCollection(
            uriTemplate: '/directory',
            normalizationContext: ['groups' => ['directory:list']],
            security: 'is_granted("ROLE_ADMIN") or is_granted("ROLE_STAFF")'
        ),
        new Get(
            uriTemplate: '/directory/{id}',
            normalizationContext: ['groups' => ['directory:read']],
            security: 'is_granted("ROLE_ADMIN") or is_granted("ROLE_STAFF")'
        ),
        new Post(
            uriTemplate: '/directory',
            denormalizationContext: ['groups' => ['directory:create']],
            normalizationContext: ['groups' => ['directory:read']],
            validationContext: ['groups' => ['directory:create']],
            security: 'is_granted("ROLE_ADMIN") or is_granted("ROLE_STAFF")'
        ),
        new Patch(
            uriTemplate: '/directory/{id}',
            denormalizationContext: ['groups' => ['directory:update']],
            normalizationContext: ['groups' => ['directory:read']],
            validationContext: ['groups' => ['directory:update']],
            security: 'is_granted("ROLE_ADMIN") or is_granted("ROLE_STAFF")'
        ),
        new Delete(
            uriTemplate: '/directory/{id}',
            security: 'is_granted("ROLE_ADMIN")'
        ),
    ]
)]

#[ApiFilter(SearchFilter::class, properties: [
    'name' => 'partial',
    'category' => 'exact',
    'city' => 'partial',
    'halalStatus' => 'exact',
])]
#[ApiFilter(BooleanFilter::class, properties: ['published', 'featured'])]

#[ORM\Entity(repositoryClass: DirectoryEntryRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['category'], name: 'idx_directory_category')]
#[ORM\Index(columns: ['halal_status'], name: 'idx_directory_halal_status')]
#[ORM\Index(columns: ['city'], name: 'idx_directory_city')]
#[ORM\Index(columns: ['published'], name: 'idx_directory_published')]
class DirectoryEntry
{
    public const CATEGORY_HOTEL       = 'hotel';
    public const CATEGORY_RESTAURANT  = 'restaurant';
    public const CATEGORY_ATTRACTION  = 'attraction';
    public const CATEGORY_SHOP        = 'shop';
    public const CATEGORY_TRANSPORT   = 'transport';
    public const CATEGORY_SERVICE     = 'service';

    public const HALAL_CERTIFIED = 'certified';
    public const HALAL_FRIENDLY  = 'friendly';
    public const HALAL_AWARE     = 'aware';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['directory:read', 'directory:list', 'directory:public'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['directory:create', 'directory:read', 'directory:list', 'directory:update', 'directory:public'])]
    #[Assert\NotBlank(groups: ['directory:create'])]
    #[Assert\Length(max: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 30)]
    #[Groups(['directory:create', 'directory:read', 'directory:list', 'directory:update', 'directory:public'])]
    #[Assert\NotBlank(groups: ['directory:create'])]
    #[Assert\Choice(choices: [
        self::CATEGORY_HOTEL, self::CATEGORY_RESTAURANT, self::CATEGORY_ATTRACTION,
        self::CATEGORY_SHOP, self::CATEGORY_TRANSPORT, self::CATEGORY_SERVICE,
    ])]
    private ?string $category = null;

    #[ORM\Column(length: 30)]
    #[Groups(['directory:create', 'directory:read', 'directory:list', 'directory:update', 'directory:public'])]
    #[Assert\NotBlank(groups: ['directory:create'])]
    #[Assert\Choice(choices: [self::HALAL_CERTIFIED, self::HALAL_FRIENDLY, self::HALAL_AWARE])]
    private ?string $halalStatus = self::HALAL_FRIENDLY;

    #[ORM\Column(length: 255)]
    #[Groups(['directory:create', 'directory:read', 'directory:list', 'directory:update', 'directory:public'])]
    #[Assert\NotBlank(groups: ['directory:create'])]
    private ?string $address = null;

    #[ORM\Column(length: 255)]
    #[Groups(['directory:create', 'directory:read', 'directory:list', 'directory:update', 'directory:public'])]
    #[Assert\NotBlank(groups: ['directory:create'])]
    private ?string $city = null;

    #[ORM\Column(length: 100)]
    #[Groups(['directory:create', 'directory:read', 'directory:list', 'directory:update', 'directory:public'])]
    private ?string $country = 'Philippines';

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['directory:create', 'directory:read', 'directory:update', 'directory:public'])]
    private ?string $phone = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['directory:create', 'directory:read', 'directory:update', 'directory:public'])]
    private ?string $email = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Groups(['directory:create', 'directory:read', 'directory:update', 'directory:public'])]
    private ?string $website = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Groups(['directory:create', 'directory:read', 'directory:update', 'directory:public'])]
    private ?string $logoUrl = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Groups(['directory:create', 'directory:read', 'directory:update', 'directory:public'])]
    private ?string $imageUrl = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['directory:create', 'directory:read', 'directory:update', 'directory:public'])]
    private ?string $description = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['directory:create', 'directory:read', 'directory:update'])]
    private ?string $certifier = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['directory:create', 'directory:read', 'directory:update'])]
    private ?string $certificateNumber = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['directory:create', 'directory:read', 'directory:update'])]
    private ?\DateTime $certificateExpiry = null;

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['directory:create', 'directory:read', 'directory:update', 'directory:public'])]
    private ?array $facilities = null;

    #[ORM\Column]
    #[Groups(['directory:read', 'directory:list', 'directory:update'])]
    private bool $published = false;

    #[ORM\Column]
    #[Groups(['directory:create','directory:read', 'directory:list','directory:update'])]
    private bool $featured = false;

    #[ORM\Column(nullable: true)]
    #[Groups(['directory:read', 'directory:list'])]
    private ?\DateTime $createdOn = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['directory:read'])]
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

    public function getName(): ?string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }

    public function getCategory(): ?string { return $this->category; }
    public function setCategory(string $category): static { $this->category = $category; return $this; }

    public function getHalalStatus(): ?string { return $this->halalStatus; }
    public function setHalalStatus(string $halalStatus): static { $this->halalStatus = $halalStatus; return $this; }

    public function getAddress(): ?string { return $this->address; }
    public function setAddress(string $address): static { $this->address = $address; return $this; }

    public function getCity(): ?string { return $this->city; }
    public function setCity(string $city): static { $this->city = $city; return $this; }

    public function getCountry(): ?string { return $this->country; }
    public function setCountry(string $country): static { $this->country = $country; return $this; }

    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): static { $this->phone = $phone; return $this; }

    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $email): static { $this->email = $email; return $this; }

    public function getWebsite(): ?string { return $this->website; }
    public function setWebsite(?string $website): static { $this->website = $website; return $this; }

    public function getLogoUrl(): ?string { return $this->logoUrl; }
    public function setLogoUrl(?string $logoUrl): static { $this->logoUrl = $logoUrl; return $this; }

    public function getImageUrl(): ?string { return $this->imageUrl; }
    public function setImageUrl(?string $imageUrl): static { $this->imageUrl = $imageUrl; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }

    public function getCertifier(): ?string { return $this->certifier; }
    public function setCertifier(?string $certifier): static { $this->certifier = $certifier; return $this; }

    public function getCertificateNumber(): ?string { return $this->certificateNumber; }
    public function setCertificateNumber(?string $certificateNumber): static { $this->certificateNumber = $certificateNumber; return $this; }

    public function getCertificateExpiry(): ?\DateTime { return $this->certificateExpiry; }
    public function setCertificateExpiry(?\DateTime $certificateExpiry): static { $this->certificateExpiry = $certificateExpiry; return $this; }

    public function getFacilities(): ?array { return $this->facilities; }
    public function setFacilities(?array $facilities): static { $this->facilities = $facilities; return $this; }

    public function isPublished(): bool { return $this->published; }
    public function setPublished(bool $published): static { $this->published = $published; return $this; }

    public function isFeatured(): bool { return $this->featured; }
    public function setFeatured(bool $featured): static { $this->featured = $featured; return $this; }

    public function getCreatedOn(): ?\DateTime { return $this->createdOn; }
    public function setCreatedOn(?\DateTime $createdOn): static { $this->createdOn = $createdOn; return $this; }

    public function getUpdatedOn(): ?\DateTime { return $this->updatedOn; }
    public function setUpdatedOn(?\DateTime $updatedOn): static { $this->updatedOn = $updatedOn; return $this; }
}