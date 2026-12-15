<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Config;
use flight\Engine;
use PHPUnit\Framework\TestCase;

class AuthViewsTest extends TestCase
{
    public function testRegistrationViewEscapesUserProvidedValues(): void
    {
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

        $app->render('auth/inscription', [
            'erreurs' => ['<script>alert(1)</script>'],
            'nom' => '<b>Compte</b>',
            'email' => 'user&test@example.com',
        ]);

        $html = $app->response()->getBody();

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;b&gt;Compte&lt;/b&gt;', $html);
        $this->assertStringContainsString('user&amp;test@example.com', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }
}
