<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Config;
use flight\Engine;
use PHPUnit\Framework\TestCase;

class ClientViewsTest extends TestCase
{
    public function testPhpClientViewIsRenderedAndEscapesDatabaseValues(): void
    {
        $projectRoot = dirname(__DIR__, 2);
        $ds = DIRECTORY_SEPARATOR;
        $nonce = 'test-nonce';
        $app = new Engine();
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

        $app->render('clients/detail', [
            'client' => [
                'id' => 7,
                'prenom' => '<script>alert(1)</script>',
                'nom' => '<b>Client</b>',
                'telephone' => '555-1234',
                'email' => '<img src=x>',
            ],
        ]);

        $html = $app->response()->getBody();

        $this->assertStringContainsString('<html lang="fr">', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;b&gt;Client&lt;/b&gt;', $html);
        $this->assertStringContainsString('&lt;img src=x&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }
}
