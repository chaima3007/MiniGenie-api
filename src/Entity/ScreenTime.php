<?php

// src/Entity/ScreenTime.php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\ScreenTimeRepository;

#[ORM\Entity(repositoryClass: ScreenTimeRepository::class)]
class ScreenTime
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Child::class, inversedBy: 'screenTimes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Child $child = null;

    #[ORM\Column(type: 'date')]
    private ?\DateTimeInterface $date = null;

    #[ORM\Column(type: 'integer')]
    private int $timeAllowed = 60; // Temps autorisé en minutes (par défaut 1h)

    #[ORM\Column(type: 'integer')]
    private int $timeSpent = 0; // Temps passé en minutes

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getChild(): ?Child
    {
        return $this->child;
    }
    public function setChild(?Child $child): self
    {
        $this->child = $child;
        return $this;
    }
    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }
    public function setDate(\DateTimeInterface $date): self
    {
        $this->date = $date;
        return $this;
    }
    public function getTimeAllowed(): int
    {
        return $this->timeAllowed;
    }
    public function setTimeAllowed(int $timeAllowed): self
    {
        $this->timeAllowed = $timeAllowed;
        return $this;
    }
    public function getTimeSpent(): int
    {
        return $this->timeSpent;
    }
    public function setTimeSpent(int $timeSpent): self
    {
        $this->timeSpent = $timeSpent;
        return $this;
    }



}