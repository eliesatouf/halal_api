<?php
// src/Entity/InquiryStatusHistory.php

namespace App\Entity;

use App\Repository\InquiryStatusHistoryRepository;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InquiryStatusHistoryRepository::class)]
#[ORM\Index(columns: ['inquiry_id'], name: 'idx_history_inquiry')]
#[ORM\Index(columns: ['changed_on'], name: 'idx_history_changed_on')]
class InquiryStatusHistory
{
    public const FIELD_STATUS = 'status';
    public const FIELD_ASSIGNED_TO = 'assignedTo';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['history:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Inquiry::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Inquiry $inquiry = null;

    #[ORM\Column(length: 30)]
    #[Groups(['history:read'])]
    #[Assert\Choice(choices: [self::FIELD_STATUS, self::FIELD_ASSIGNED_TO])]
    private string $field = self::FIELD_STATUS;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['history:read'])]
    private ?string $fromValue = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['history:read'])]
    private ?string $toValue = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    #[Groups(['history:read'])]
    private ?User $changedBy = null;

    #[ORM\Column]
    #[Groups(['history:read'])]
    private \DateTime $changedOn;

    public function __construct()
    {
        $this->changedOn = new \DateTime();
    }

    public function getId(): ?int { return $this->id; }

    public function getInquiry(): ?Inquiry { return $this->inquiry; }
    public function setInquiry(?Inquiry $inquiry): static { $this->inquiry = $inquiry; return $this; }

    public function getField(): string { return $this->field; }
    public function setField(string $field): static { $this->field = $field; return $this; }

    public function getFromValue(): ?string { return $this->fromValue; }
    public function setFromValue(?string $fromValue): static { $this->fromValue = $fromValue; return $this; }

    public function getToValue(): ?string { return $this->toValue; }
    public function setToValue(?string $toValue): static { $this->toValue = $toValue; return $this; }

    public function getChangedBy(): ?User { return $this->changedBy; }
    public function setChangedBy(?User $changedBy): static { $this->changedBy = $changedBy; return $this; }

    public function getChangedOn(): \DateTime { return $this->changedOn; }
    public function setChangedOn(\DateTime $changedOn): static { $this->changedOn = $changedOn; return $this; }
}