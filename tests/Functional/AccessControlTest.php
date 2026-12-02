<?php

namespace App\Tests\Functional;

use App\Entity\Album;
use App\Entity\User;

class AccessControlTest extends FunctionalTestCase
{
    public function testHomePageIsAccessible(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('a[href="/guests"]');
        self::assertSelectorExists('a[href="/portfolio"]');
        self::assertSelectorExists('a[href="/about"]');
        self::assertSelectorTextContains('.home-title', 'Photographe');
    }

    public function testGuestsPageIsAccessible(): void
    {
        $crawler = $this->client->request('GET', '/guests');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h3', 'Invités');
        self::assertCount(2, $crawler->filter('.guest'));
        self::assertSelectorTextContains('.guests', 'John Doe (2)');
        self::assertSelectorTextContains('.guests', 'Jane Smith (2)');
        self::assertSelectorTextNotContains('.guests', 'Inactive User');
    }

    public function testLoginPageIsAccessible(): void
    {
        $crawler = $this->client->request('GET', '/login');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form');
        self::assertSelectorExists('input[name="_username"]');
        self::assertSelectorExists('input[name="_password"]');
        self::assertSelectorExists('input[name="_csrf_token"]');
        self::assertGreaterThan(0, $crawler->filter('form')->count());
    }

    public function testGuestPageIsAccessible(): void
    {
        $guest = $this->entityManager
            ->getRepository(User::class)
            ->findOneBy(['email' => 'john@example.com']);
        self::assertInstanceOf(User::class, $guest);

        $crawler = $this->client->request('GET', '/guests');
        $this->client->click($crawler->filter('a[href="/guest/' . $guest->getId() . '"]')->link());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h3', 'John Doe');
        self::assertSelectorTextContains('p', 'A regular user');
        self::assertCount(2, $this->client->getCrawler()->filter('.media img[alt]'));
        self::assertSelectorExists('img[alt="Lac brumeux"]');
        self::assertSelectorExists('img[alt="Architecture"]');
        self::assertSelectorNotExists('img[alt="Promenade en forêt"]');
    }

    public function testUnknownGuestReturnsNotFound(): void
    {
        $this->client->request('GET', '/guest/999999');

        self::assertResponseStatusCodeSame(404);
    }

    public function testPortfolioPageIsAccessible(): void
    {
        $crawler = $this->client->request('GET', '/portfolio');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h3', 'Portfolio');
        self::assertSelectorExists('a.active[href="/portfolio"]');
        self::assertCount(2, $crawler->filter('.media'));
        self::assertSelectorTextContains('.media-title', 'Chemin forestier');
        self::assertSelectorExists('img[alt="Chemin forestier"]');
        self::assertSelectorTextNotContains('.row', 'Lac brumeux');
        self::assertSelectorTextNotContains('.row', 'Architecture');
        self::assertCount(3, $crawler->filter('a[href^="/portfolio/"]'));
    }

    public function testPortfolioCanBeFilteredByAlbum(): void
    {
        $album = $this->entityManager
            ->getRepository(Album::class)
            ->findOneBy(['name' => 'Nature']);
        self::assertInstanceOf(Album::class, $album);

        $crawler = $this->client->request('GET', '/portfolio');
        $this->client->click(
            $crawler->filter('a[href="/portfolio/' . $album->getId() . '"]')->link()
        );

        self::assertResponseIsSuccessful();
        self::assertSelectorExists(
            'a.active[href="/portfolio/' . $album->getId() . '"]'
        );
        self::assertSelectorTextContains('.media-title', 'Chemin forestier');
        self::assertCount(1, $this->client->getCrawler()->filter('.media'));
    }

    public function testPortfolioDisplaysNoMediaForAnEmptyAlbum(): void
    {
        $album = $this->entityManager
            ->getRepository(Album::class)
            ->findOneBy(['name' => 'Vacances 2024']);
        self::assertInstanceOf(Album::class, $album);

        $crawler = $this->client->request('GET', '/portfolio/' . $album->getId());

        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->filter('.media'));
        self::assertSelectorExists(
            'a.active[href="/portfolio/' . $album->getId() . '"]'
        );
    }

    public function testAboutPageIsAccessible(): void
    {
        $crawler = $this->client->request('GET', '/about');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h2', 'Qui suis-je ?');
        self::assertSelectorExists('img.about-img[alt="Ina Zaoui"]');
        self::assertStringContainsString('photographe globe-trotteuse', $crawler->text());
    }

    public function testFrontNavigationReflectsAuthenticationState(): void
    {
        $crawler = $this->client->request('GET', '/');

        self::assertSelectorExists('a[href="/login"]');
        self::assertSelectorNotExists('a[href="/logout"]');
        self::assertSelectorNotExists('a[href="/admin/media"]');

        $this->client->click($crawler->selectLink('Connexion')->link());
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="_username"]');

        $this->client->request('GET', '/');
        $admin = $this->entityManager
            ->getRepository(User::class)
            ->findOneBy(['email' => 'admin@example.com']);
        self::assertInstanceOf(User::class, $admin);
        $this->client->loginUser($admin);
        $crawler = $this->client->request('GET', '/');

        self::assertSelectorNotExists('a[href="/login"]');
        self::assertSelectorExists('a[href="/logout"]');
        self::assertSelectorExists('a[href="/admin/media"]');

        $this->client->click($crawler->selectLink('Mon espace')->link());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main h1', 'Medias');

        $crawler = $this->client->request('GET', '/');
        $this->client->click($crawler->selectLink('Déconnexion')->link());
        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorExists('a[href="/login"]');
    }

    /**
     * @dataProvider restrictedRouteProvider
     */
    public function testAnonymousUserIsRedirectedFromRestrictedRoutes(string $route): void
    {
        $this->client->request('GET', $route);

        self::assertResponseRedirects('/login');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public function restrictedRouteProvider(): iterable
    {
        yield 'password change' => ['/change-password'];
        yield 'media administration' => ['/admin/media'];
        yield 'album administration' => ['/admin/album'];
        yield 'guest administration' => ['/admin/guest'];
    }
}
