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
