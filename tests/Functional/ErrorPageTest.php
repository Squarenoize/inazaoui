<?php

namespace App\Tests\Functional;

use Twig\Environment;

/**
 * Vérifie la page 404 personnalisée demandée après la soutenance :
 * - une URL inconnue répond bien 404 ;
 * - la vue d'erreur surchargée est celle du projet (et non celle de TwigBundle).
 */
class ErrorPageTest extends FunctionalTestCase
{
    public function testUnknownUrlReturns404(): void
    {
        $this->client->request('GET', '/cette-page-nexiste-pas');

        self::assertResponseStatusCodeSame(404);
    }

    public function testCustomError404TemplateIsUsed(): void
    {
        $twig = self::getContainer()->get(Environment::class);
        if (!$twig instanceof Environment) {
            throw new \LogicException('Twig service is unavailable.');
        }

        $html = $twig->render('@Twig/Exception/error404.html.twig', [
            'statusCode' => 404,
            'statusText' => 'Not Found',
        ]);

        self::assertStringContainsString('Page introuvable', $html);
        self::assertStringContainsString('Retour à l\'accueil', $html);
    }
}
