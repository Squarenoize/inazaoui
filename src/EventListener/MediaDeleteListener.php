<?php

namespace App\EventListener;

use App\Entity\Media;
use Doctrine\ORM\Events;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;

#[AsDoctrineListener(event: Events::preRemove)]
final class MediaDeleteListener
{
    public function __construct(
        private readonly string $uploadsDirectory,
    ) {
    }

    public function preRemove(PreRemoveEventArgs $args): void
    {
        $entity = $args->getObject();

        if (!$entity instanceof Media) {
            return;
        }

        $path = $entity->getPath();
        if (!str_starts_with($path, 'uploads/') || str_starts_with($path, 'uploads/demo/')) {
            return;
        }

        $filename = substr($path, strlen('uploads/'));
        if ($filename !== basename($filename)) {
            return;
        }

        $absolutePath = $this->uploadsDirectory . DIRECTORY_SEPARATOR . $filename;
        if (file_exists($absolutePath)) {
            unlink($absolutePath);
        }
    }
}
