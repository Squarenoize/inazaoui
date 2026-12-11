<?php

namespace App\Tests\Functional;

use App\Entity\Media;
use App\Entity\User;

class MediaDeleteTest extends FunctionalTestCase
{
    public function testGuestCannotDeleteAnotherGuestsMedia(): void
    {
        $john = $this->findUser('john@example.com');
        $mediaId = $this->mediaId('Promenade en forêt');

        $this->client->loginUser($john);
        // Jeton pris sur une ligne de John : il ne correspond pas au média de Jane.
        $token = $this->deleteTokenOf('Lac brumeux');

        $this->client->request('POST', '/admin/media/delete/' . $mediaId, ['_csrf_token' => $token]);

        self::assertResponseStatusCodeSame(403);
        self::assertNotNull($this->entityManager->find(Media::class, $mediaId));
    }

    public function testGuestCanDeleteHisOwnMedia(): void
    {
        $john = $this->findUser('john@example.com');
        $mediaId = $this->mediaId('Lac brumeux');

        $this->client->loginUser($john);
        $token = $this->deleteTokenOf('Lac brumeux');

        $this->client->request('POST', '/admin/media/delete/' . $mediaId, ['_csrf_token' => $token]);

        self::assertResponseRedirects('/admin/media');
        self::assertNull($this->entityManager->find(Media::class, $mediaId));
    }

    public function testAdminCanDeleteAnotherGuestsMedia(): void
    {
        $admin = $this->findUser('admin@example.com');
        $mediaId = $this->mediaId('Promenade en forêt');

        $this->client->loginUser($admin);
        $token = $this->deleteTokenOf('Promenade en forêt');

        $this->client->request('POST', '/admin/media/delete/' . $mediaId, ['_csrf_token' => $token]);

        self::assertResponseRedirects('/admin/media');
        self::assertNull($this->entityManager->find(Media::class, $mediaId));
    }

    public function testDeleteWithoutCsrfTokenIsRejected(): void
    {
        $john = $this->findUser('john@example.com');
        $mediaId = $this->mediaId('Architecture');

        $this->client->loginUser($john);

        $this->client->request('POST', '/admin/media/delete/' . $mediaId);

        self::assertResponseStatusCodeSame(403);
        self::assertNotNull($this->entityManager->find(Media::class, $mediaId));
    }

    public function testDeletionDisplaysAConfirmationMessage(): void
    {
        $john = $this->findUser('john@example.com');
        $mediaId = $this->mediaId('Lac brumeux');

        $this->client->loginUser($john);
        $token = $this->deleteTokenOf('Lac brumeux');

        $this->client->request('POST', '/admin/media/delete/' . $mediaId, ['_csrf_token' => $token]);
        self::assertResponseRedirects('/admin/media');

        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.alert-success', 'a été supprimé');
    }

    private function findUser(string $email): User
    {
        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        if (!$user instanceof User) {
            throw new \RuntimeException(sprintf('Utilisateur %s introuvable.', $email));
        }

        return $user;
    }

    private function mediaId(string $title): int
    {
        $media = $this->entityManager->getRepository(Media::class)->findOneBy(['title' => $title]);
        if (!$media instanceof Media) {
            throw new \RuntimeException(sprintf('Média %s introuvable.', $title));
        }

        $id = $media->getId();
        if (null === $id) {
            throw new \RuntimeException(sprintf('Identifiant du média %s introuvable.', $title));
        }

        return $id;
    }

    /**
     * Récupère le jeton CSRF du formulaire de suppression d'un média
     * affiché sur la liste des médias de l'utilisateur connecté.
     */
    private function deleteTokenOf(string $title): string
    {
        $mediaId = $this->mediaId($title);

        $crawler = $this->client->request('GET', '/admin/media');
        self::assertResponseIsSuccessful();

        $token = $crawler
            ->filter('form[action$="/delete/' . $mediaId . '"] input[name="_csrf_token"]')
            ->attr('value');

        if (!\is_string($token)) {
            throw new \RuntimeException(sprintf('Jeton CSRF introuvable pour le média %s.', $title));
        }

        return $token;
    }
}