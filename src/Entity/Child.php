<?php

namespace App\Entity;

use App\Repository\ChildRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ChildRepository::class)]
class Child
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $pseudo = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $birthdate = null;

    #[ORM\ManyToOne(inversedBy: 'children')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $parent = null;

    /**
     * @var Collection<int, SavedActivity>
     */
    #[ORM\OneToMany(targetEntity: SavedActivity::class, mappedBy: 'child')]
    private Collection $savedActivities;

    public function __construct()
    {
        $this->savedActivities = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPseudo(): ?string
    {
        return $this->pseudo;
    }

    public function setPseudo(string $pseudo): static
    {
        $this->pseudo = $pseudo;

        return $this;
    }

    public function getBirthdate(): ?\DateTimeImmutable
    {
        return $this->birthdate;
    }

    public function setBirthdate(\DateTimeImmutable $birthdate): static
    {
        $this->birthdate = $birthdate;

        return $this;
    }

    public function getParent(): ?User
    {
        return $this->parent;
    }

    public function setParent(?User $parent): static
    {
        $this->parent = $parent;

        return $this;
    }

    /**
     * @return Collection<int, SavedActivity>
     */
    public function getSavedActivities(): Collection
    {
        return $this->savedActivities;
    }

    public function addSavedActivity(SavedActivity $savedActivity): static
    {
        if (!$this->savedActivities->contains($savedActivity)) {
            $this->savedActivities->add($savedActivity);
            $savedActivity->setChild($this);
        }

        return $this;
    }

    public function removeSavedActivity(SavedActivity $savedActivity): static
    {
        if ($this->savedActivities->removeElement($savedActivity)) {
            // set the owning side to null (unless already changed)
            if ($savedActivity->getChild() === $this) {
                $savedActivity->setChild(null);
            }
        }

        return $this;
    }
}
