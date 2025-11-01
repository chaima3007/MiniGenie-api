<?php

namespace App\Entity;

use App\Repository\ActivityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use App\Entity\Category;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ActivityRepository::class)]
class Activity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $description = null;

    #[ORM\Column(length: 255)]
    private ?string $image = null;

    #[ORM\Column(length: 255)]
    private ?string $video = null;

    #[ORM\ManyToOne(inversedBy: 'activities')]
    private ?Category $category = null;

    #[ORM\OneToMany(targetEntity: Work::class, mappedBy: 'activity',orphanRemoval: true)]            
    private Collection $works;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    /**
     * @var Collection<int, SavedActivity>
     */
    #[ORM\OneToMany(targetEntity: SavedActivity::class, mappedBy: 'activity')]
    private Collection $savedByChildren;

    public function __construct()
    {
        $this->savedByChildren = new ArrayCollection();
        $this->works = new ArrayCollection();
    }

    public function getWorks(): Collection
    {
        return $this->works;
    }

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
        $this->title = $title;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(string $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function getVideo(): ?string
    {
        return $this->video;
    }

    public function setVideo(string $video): static
    {
        $this->video = $video;

        return $this;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    /**
     * @return Collection<int, SavedActivity>
     */
    public function getSavedByChildren(): Collection
    {
        return $this->savedByChildren;
    }

    public function addSavedByChild(SavedActivity $savedByChild): static
    {
        if (!$this->savedByChildren->contains($savedByChild)) {
            $this->savedByChildren->add($savedByChild);
            $savedByChild->setActivity($this);
        }

        return $this;
    }

    public function removeSavedByChild(SavedActivity $savedByChild): static
    {
        if ($this->savedByChildren->removeElement($savedByChild)) {
            // set the owning side to null (unless already changed)
            if ($savedByChild->getActivity() === $this) {
                $savedByChild->setActivity(null);
            }
        }

        return $this;
    }
}
