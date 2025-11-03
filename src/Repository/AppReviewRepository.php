<?php

namespace App\Repository;

use App\Entity\AppReview;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AppReview>
 */
class AppReviewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AppReview::class);
    }

    // 👉 Tu peux ajouter ici des requêtes personnalisées plus tard
}
