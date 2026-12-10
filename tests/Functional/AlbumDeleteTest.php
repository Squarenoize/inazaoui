<?php

namespace App\Tests\Functional;

use App\Entity\Album;
use App\Entity\Media;
use App\Entity\User;

class AlbumDeleteTest extends FunctionalTestCase
{
    public function testAdminCanDeleteAnAlbum(): void
    {
        $album = $this->findAlbum('Vacances 2024');

        $this->client->loginUser($this->findUser('admin@example.com'));
        $token = $this->deleteTokenOf($album);

        $this->client->request('POST', '/admin/album/delete/' . $album->getId(), [
            '_csrf_token' => $token,
        ]);

        self::assertResponseRedirects('/admin/album');
        self::assertNull($this->entityManager->find(Album::class, $album->getId()));
    }

    public function testDeletingAnAlbumKeepsItsMedia(): void
    {
        $album = $this->findAlbum('Nature');
        $media = $this->findMedia('Chemin forestier');

        $this->client->loginUser($this->findUser('admin@example.com'));
        $token = $this->deleteTokenOf($album);

        $this->client->request('POST', '/admin/album/delete/' . $album->getId(), [
            '_csrf_token' => $token,
        ]);

        self::assertResponseRedirects('/admin/album');
        self::assertNull($this->entityManager->find(Album::class, $album->getId()));

        $mediaId = $media->getId();
        $this->entityManager->clear();
        $remainingMedia = $this->entityManager->find(Media::class, $mediaId);

        self::assertInstanceOf(Media::class, $remainingMedia);
        self::assertNull($remainingMedia->getAlbum());
    }

    public function testDeleteWithoutCsrfTokenIsRejected(): void
    {
        $album = $this->findAlbum('Portraits');

        $this->client->loginUser($this->findUser('admin@example.com'));
        $this->client->request('POST', '/admin/album/delete/' . $album->getId());

        self::assertResponseStatusCodeSame(403);
        self::assertNotNull($this->entityManager->find(Album::class, $album->getId()));
    }

    private function findUser(string $email): User
    {
        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        if (!$user instanceof User) {
            throw new \RuntimeException(sprintf('Utilisateur %s introuvable.', $email));
        }

        return $user;
    }

    private function findAlbum(string $name): Album
    {
        $album = $this->entityManager->getRepository(Album::class)->findOneBy(['name' => $name]);
        if (!$album instanceof Album) {
            throw new \RuntimeException(sprintf('Album %s introuvable.', $name));
        }

        return $album;
    }

    private function findMedia(string $title): Media
    {
        $media = $this->entityManager->getRepository(Media::class)->findOneBy(['title' => $title]);
        if (!$media instanceof Media) {
            throw new \RuntimeException(sprintf('Média %s introuvable.', $title));
        }

        return $media;
    }

    private function deleteTokenOf(Album $album): string
    {
        $crawler = $this->client->request('GET', '/admin/album');
        self::assertResponseIsSuccessful();

        $token = $crawler
            ->filter('form[action$="/delete/' . $album->getId() . '"] input[name="_csrf_token"]')
            ->attr('value');

        if (!\is_string($token)) {
            throw new \RuntimeException(sprintf('Jeton CSRF introuvable pour l’album %s.', $album->getName()));
        }

        return $token;
    }
}
