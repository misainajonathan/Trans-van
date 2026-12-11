<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Config;
use flight\Engine;
use PHPUnit\Framework\TestCase;

class DashboardViewsTest extends TestCase
{
    public function testDashboardEscapesDateValuesAndUsesCspNonceForChartScripts(): void
    {
        $html = $this->renderView([
            'debut' => '2026-12-01',
            'fin' => '2026-12-11',
            'jour' => 0,
            'attente' => 2,
            'ca' => 835000,
            'jours' => ['2026-12-01'],
            'totaux' => [835000],
            'nonce' => 'nonce-test',
        ]);

        self::assertStringContainsString('Commandes en attente : 2', $html);
        self::assertStringContainsString('835 000 Ar', $html);
        self::assertSame(3, substr_count($html, 'nonce="nonce-test"'));
        self::assertStringContainsString('chart.js@4.4.1', $html);
        self::assertStringContainsString('href="/dashboard"', $html);
    }

    public function testDashboardNavigationIsHiddenFromRegularUsers(): void
    {
        $html = $this->renderView([
            'debut' => '2026-12-01',
            'fin' => '2026-12-11',
            'jour' => 0,
            'attente' => 0,
            'ca' => 0,
            'jours' => [],
            'totaux' => [],
            'nonce' => 'nonce-test',
        ], 'utilisateur');

        self::assertStringNotContainsString('href="/dashboard"', $html);
    }

    public function testDashboardEncodesChartLabelsAndOmitsChartWhenNoRevenueExists(): void
    {
        $html = $this->renderView([
            'debut' => '2026-12-01',
            'fin' => '2026-12-11',
            'jour' => 0,
            'attente' => 0,
            'ca' => 0,
            'jours' => ['</script><script>alert(1)</script>'],
            'totaux' => [1],
            'nonce' => 'nonce-test',
        ]);

        self::assertStringNotContainsString('</script><script>alert(1)</script>', $html);

        $emptyHtml = $this->renderView([
            'debut' => '2026-12-01',
            'fin' => '2026-12-11',
            'jour' => 0,
            'attente' => 0,
            'ca' => 0,
            'jours' => [],
            'totaux' => [],
            'nonce' => 'nonce-test',
        ]);
        self::assertStringContainsString(
            'Aucune réservation validée sur cette période. Changez les dates ci-dessus ou validez une réservation.',
            $emptyHtml
        );
        self::assertStringNotContainsString('chart.js', $emptyHtml);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderView(array $data, string $role = 'gestionnaire'): string
    {
        $previousSession = $_SESSION ?? null;
        $_SESSION = [
            'utilisateur' => [
                'id' => 1,
                'nom' => 'Gestionnaire',
                'role' => $role,
            ],
        ];

        try {
            $projectRoot = dirname(__DIR__, 2);
            $ds = DIRECTORY_SEPARATOR;
            $nonce = 'view-test-nonce';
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
            $app->render('dashboard/index', $data);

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
