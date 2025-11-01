<?php

namespace App\Tests\Unit;

use App\Entity\Activity;
use App\Entity\Category;
use PHPUnit\Framework\TestCase;

class ActivityTest extends TestCase
{
    public function testActivityEntity(): void
    {
        $activity = new Activity();
        $category = new Category();

        $activity->setTitle('Peinture magique');
        $activity->setDescription('Créer un dessin coloré');
        $activity->setImage('test.jpg');
        $activity->setVideo('video.mp4');
        $activity->setCategory($category);
        $activity->setCreatedAt(new \DateTimeImmutable('2025-01-01'));

        $this->assertSame('Peinture magique', $activity->getTitle());
        $this->assertSame('Créer un dessin coloré', $activity->getDescription());
        $this->assertSame('test.jpg', $activity->getImage());
        $this->assertSame('video.mp4', $activity->getVideo());
        $this->assertSame($category, $activity->getCategory());
        $this->assertEquals('2025-01-01', $activity->getCreatedAt()->format('Y-m-d'));
    }
}
