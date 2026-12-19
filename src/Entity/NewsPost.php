<?php
// src/Entity/NewsPost.php

namespace App\Entity;

use App\Repository\NewsPostRepository;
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
use ApiPlatform\Metadata\ApiProperty;

#[ApiResource(
    operations: [
        // Public listing — published posts, no auth
        new GetCollection(
            uriTemplate: '/public/news',
            normalizationContext: ['groups' => ['news:public']],
            order: ['publishedOn' => 'DESC'],
        ),
        // Public detail by slug — no auth
        new Get(
            uriTemplate: '/public/news/{slug}',
            normalizationContext: ['groups' => ['news:public']],
            requirements: ['slug' => '[a-z0-9-]+'],
            provider: \App\State\NewsPostPublicProvider::class,
        ),
        // Admin list
        new GetCollection(
            uriTemplate: '/news-posts',
            normalizationContext: ['groups' => ['news:list']],
            security: 'is_granted("ROLE_ADMIN")',
            order: ['publishedOn' => 'DESC', 'createdOn' => 'DESC'],
        ),
        // Admin detail
        new Get(
            uriTemplate: '/news-posts/{id}',
            normalizationContext: ['groups' => ['news:read']],
            security: 'is_granted("ROLE_ADMIN")',
        ),
        // Admin create
        new Post(
            uriTemplate: '/news-posts',
            denormalizationContext: ['groups' => ['news:create']],
            normalizationContext: ['groups' => ['news:read']],
            validationContext: ['groups' => ['news:create']],
            security: 'is_granted("ROLE_ADMIN")',
        ),
        // Admin update
        new Patch(
            uriTemplate: '/news-posts/{id}',
            denormalizationContext: ['groups' => ['news:update']],
            normalizationContext: ['groups' => ['news:read']],
            validationContext: ['groups' => ['news:update']],
            security: 'is_granted("ROLE_ADMIN")',
        ),
        // Admin delete
        new Delete(
            uriTemplate: '/news-posts/{id}',
            security: 'is_granted("ROLE_ADMIN")',
        ),
    ]
)]

#[ApiFilter(SearchFilter::class, properties: [
    'tag' => 'exact',
    'title' => 'partial',
    'slug' => 'exact',
])]
#[ApiFilter(BooleanFilter::class, properties: ['published'])]

#[ORM\Entity(repositoryClass: NewsPostRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['slug'], name: 'idx_news_slug', options: ['unique' => true])]
#[ORM\Index(columns: ['published'], name: 'idx_news_published')]
#[ORM\Index(columns: ['published_on'], name: 'idx_news_published_on')]
#[ORM\Index(columns: ['tag'], name: 'idx_news_tag')]
class NewsPost
{
    public const TAGS = [
        'announcement',
        'partner',
        'program',
        'speaker',
        'media',
        'general',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['news:read', 'news:list', 'news:public'])]
    #[ApiProperty(identifier: false)]
    private ?int $id = null;

    #[ORM\Column(length: 255, unique: true)]
    #[Groups(['news:create', 'news:read', 'news:list', 'news:update', 'news:public'])]
    #[Assert\NotBlank(groups: ['news:create'])]
    #[Assert\Length(max: 255, groups: ['news:create', 'news:update'])]
    #[Assert\Regex(
        pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
        message: 'Slug must be lowercase letters, numbers, and hyphens only.',
        groups: ['news:create', 'news:update']
    )]
    private ?string $slug = null;

    #[ORM\Column(length: 255)]
    #[Groups(['news:create', 'news:read', 'news:list', 'news:update', 'news:public'])]
    #[Assert\NotBlank(groups: ['news:create'])]
    #[Assert\Length(max: 255, groups: ['news:create', 'news:update'])]
    private ?string $title = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Groups(['news:create', 'news:read', 'news:list', 'news:update', 'news:public'])]
    #[Assert\Length(max: 500, groups: ['news:create', 'news:update'])]
    private ?string $excerpt = null;

    #[ORM\Column(type: 'text')]
    #[Groups(['news:create', 'news:read', 'news:update', 'news:public'])]
    #[Assert\NotBlank(groups: ['news:create'])]
    private ?string $body = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Groups(['news:create', 'news:read', 'news:list', 'news:update', 'news:public'])]
    #[Assert\Length(max: 500, groups: ['news:create', 'news:update'])]
    private ?string $imageUrl = null;

    #[ORM\Column(length: 50)]
    #[Groups(['news:create', 'news:read', 'news:list', 'news:update', 'news:public'])]
    #[Assert\NotBlank(groups: ['news:create'])]
    #[Assert\Choice(choices: self::TAGS, groups: ['news:create', 'news:update'])]
    private string $tag = 'general';

    #[ORM\Column]
    #[Groups(['news:create', 'news:read', 'news:list', 'news:update', 'news:public'])]
    private bool $published = false;

    #[ORM\Column(nullable: true)]
    #[Groups(['news:create', 'news:read', 'news:list', 'news:update', 'news:public'])]
    private ?\DateTime $publishedOn = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['news:read', 'news:list'])]
    private ?\DateTime $createdOn = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['news:read', 'news:list'])]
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

    public function getSlug(): ?string { return $this->slug; }
    public function setSlug(string $slug): static { $this->slug = $slug; return $this; }

    public function getTitle(): ?string { return $this->title; }
    public function setTitle(string $title): static { $this->title = $title; return $this; }

    public function getExcerpt(): ?string { return $this->excerpt; }
    public function setExcerpt(?string $excerpt): static { $this->excerpt = $excerpt; return $this; }

    public function getBody(): ?string { return $this->body; }
    public function setBody(string $body): static { $this->body = $body; return $this; }

    public function getImageUrl(): ?string { return $this->imageUrl; }
    public function setImageUrl(?string $imageUrl): static { $this->imageUrl = $imageUrl; return $this; }

    public function getTag(): string { return $this->tag; }
    public function setTag(string $tag): static { $this->tag = $tag; return $this; }

    public function isPublished(): bool { return $this->published; }
    public function setPublished(bool $published): static { $this->published = $published; return $this; }

    public function getPublishedOn(): ?\DateTime { return $this->publishedOn; }
    public function setPublishedOn(?\DateTime $publishedOn): static { $this->publishedOn = $publishedOn; return $this; }

    public function getCreatedOn(): ?\DateTime { return $this->createdOn; }
    public function setCreatedOn(?\DateTime $createdOn): static { $this->createdOn = $createdOn; return $this; }

    public function getUpdatedOn(): ?\DateTime { return $this->updatedOn; }
    public function setUpdatedOn(?\DateTime $updatedOn): static { $this->updatedOn = $updatedOn; return $this; }
}