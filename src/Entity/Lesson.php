<?php

namespace App\Entity;

use App\Repository\LessonRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Vich\UploaderBundle\Mapping\Attribute as Vich;

#[ORM\Entity(repositoryClass: LessonRepository::class)]
#[Vich\Uploadable]
class Lesson
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(
        message: 'Le titre de la leçon est obligatoire.',
        normalizer: 'trim'
    )]
    #[Assert\Length(
        max: 180,
        maxMessage: 'Le titre ne peut pas dépasser {{ limit }} caractères.'
    )]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(
        max: 30000,
        maxMessage: 'Le contenu ne peut pas dépasser {{ limit }} caractères.'
    )]
    private ?string $content = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'La position est obligatoire.')]
    #[Assert\Positive(message: 'La position doit être supérieure à zéro.')]
    private ?int $position = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'La durée est obligatoire.')]
    #[Assert\Positive(message: 'La durée doit être supérieure à zéro.')]
    private ?int $durationMinutes = null;

    #[ORM\ManyToOne(inversedBy: 'lessons')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'La leçon doit appartenir à un module.')]
    private ?Module $module = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $documentName = null;

    #[Vich\UploadableField(
        mapping: 'lesson_documents',
        fileNameProperty: 'documentName'
    )]
    #[Assert\File(
        maxSize: '2M',
        extensions: ['pdf'],
        maxSizeMessage: 'Le PDF ne doit pas dépasser {{ limit }} {{ suffix }}.',
        extensionsMessage: 'Choisissez un document PDF valide.'
    )]
    private ?File $documentFile = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = trim($title);

        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(?string $content): static
    {
        $content = $content !== null ? trim($content) : null;
        $this->content = $content === '' ? null : $content;

        return $this;
    }

    public function getPosition(): ?int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    public function getDurationMinutes(): ?int
    {
        return $this->durationMinutes;
    }

    public function setDurationMinutes(int $durationMinutes): static
    {
        $this->durationMinutes = $durationMinutes;

        return $this;
    }

    public function getModule(): ?Module
    {
        return $this->module;
    }

    public function setModule(?Module $module): static
    {
        $this->module = $module;

        return $this;
    }

    public function getDocumentName(): ?string
    {
        return $this->documentName;
    }

    public function setDocumentName(?string $documentName): static
    {
        $this->documentName = $documentName;

        return $this;
    }

    public function getDocumentFile(): ?File
    {
        return $this->documentFile;
    }

    public function setDocumentFile(?File $documentFile = null): static
    {
        $this->documentFile = $documentFile;

        if ($documentFile !== null) {
            $this->updatedAt = new \DateTimeImmutable();
        }

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    #[Assert\Callback]
    public function validateLearningContent(
        ExecutionContextInterface $context,
        mixed $payload
    ): void {
        $hasText = trim($this->content ?? '') !== '';
        $hasExistingPdf = trim($this->documentName ?? '') !== '';
        $hasNewPdf = $this->documentFile !== null;

        if (!$hasText && !$hasExistingPdf && !$hasNewPdf) {
            $context
                ->buildViolation(
                    'Ajoutez un contenu texte ou un document PDF.'
                )
                ->atPath('content')
                ->addViolation();
        }
    }
}