<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Config;
use flight\Engine;
use PHPUnit\Framework\TestCase;

class ReservationViewsTest extends TestCase
{
    public function testReservationDetailBreadcrumbLinksToReservationList(): void
    {
        $html = $this->renderView('reservations/detail', [
            'r' => [
                'id' => 42,
                'prenom' => 'Tiana',
                'nom' => 'Rakoto',
                'statut' => 'brouillon',
                'total' => 0,
            ],
            'lignes' => [],
            'trajets' => [],
            'editable' => false,
            'gestionnaire' => false,
            'peutModifier' => false,
        ]);

        self::assertStringContainsString('<nav><a href="/">Accueil</a> &gt; <a href="/reservations">Réservations</a> &gt; N° 42</nav>', $html);
        self::assertStringContainsString('href="/reservations">Réservations</a>', $html);
    }

    public function testNewReservationBreadcrumbLinksToReservationList(): void
    {
        $html = $this->renderView('reservations/nouveau', [
            'clients' => [],
        ]);

        self::assertStringContainsString('<nav><a href="/">Accueil</a> &gt; <a href="/reservations">Réservations</a> &gt; Nouvelle</nav>', $html);
    }

    public function testEmptyReservationListSuggestsCreatingAReservation(): void
    {
        $html = $this->renderView('reservations/liste', [
            'reservations' => [],
        ]);

        self::assertStringContainsString(
            '<p>Aucune réservation pour l\'instant. <a href="/reservations/nouveau">Créez une réservation</a> en choisissant un client.</p>',
            $html
        );
    }

    public function testEmptyEditableReservationExplainsHowToAddALine(): void
    {
        $html = $this->renderView('reservations/detail', [
            'r' => [
                'id' => 42,
                'prenom' => 'Tiana',
                'nom' => 'Rakoto',
                'statut' => 'brouillon',
                'total' => 0,
            ],
            'lignes' => [],
            'trajets' => [
                ['id' => 1, 'origine' => 'A', 'destination' => 'B', 'depart_le' => '2026-12-11', 'prix' => 100],
            ],
            'editable' => true,
            'gestionnaire' => false,
            'peutModifier' => true,
        ]);

        self::assertStringContainsString(
            'Cette réservation est vide. Choisissez un trajet et une quantité ci-dessous, puis cliquez sur « Ajouter ».',
            $html
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderView(string $view, array $data): string
    {
        $previousSession = $_SESSION ?? null;
        $_SESSION = [];

        try {
            $projectRoot = dirname(__DIR__, 2);
            $ds = DIRECTORY_SEPARATOR;
            $nonce = 'test-nonce';
            $app = new Engine();
            $app->set('csp_nonce', $nonce);
            $config = new Config([
                'app' => [
                    'debug' => false,
                    'env' => 'testing',
                ],
                'database' => [
                    'driver' => '',
                ],
            ]);

            require $projectRoot . $ds . 'app' . $ds . 'config' . $ds . 'services.php';
            $app->render($view, $data);

            return $app->response()->getBody();
        } finally {
            if ($previousSession === null) {
                unset($_SESSION);
            } else {
                $_SESSION = $previousSession;
            }
        }
    }
}
