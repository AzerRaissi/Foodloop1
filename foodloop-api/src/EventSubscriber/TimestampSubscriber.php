<?php

namespace App\EventSubscriber;

use App\Entity\Traits\TimestampableTrait;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;

#[AsDoctrineListener(event: Events::onFlush)]
final class TimestampSubscriber
{
    public function onFlush(OnFlushEventArgs $args): void
    {
        $em = $args->getObjectManager();
        $uow = $em->getUnitOfWork();
        $now = new \DateTimeImmutable();

        foreach ($uow->getScheduledEntityUpdates() as $entity) {
            if (!\in_array(TimestampableTrait::class, class_uses($entity), true)) {
                continue;
            }
            $entity->setUpdatedAt($now);
            $uow->recomputeSingleEntityChangeSet($em->getClassMetadata($entity::class), $entity);
        }
    }
}
