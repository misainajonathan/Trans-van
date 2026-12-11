<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Config;
use flight\Engine;
use PHPUnit\Framework\TestCase;

class ClientViewsTest extends TestCase
{
    public function testGuestNavigationShowsAuthenticationLinksOnly(): void
    {
        $html = $this->renderView('auth/connexion', [
            'erreur' => '',
            'email' => '',
        ], []);

        $this->assertStringContainsString('aria-label="Navigation principale"', $html);
        $this->assertStringContainsString('href="/connexion">Connexion</a>', $html);
        $this->assertStringContainsString('href="/inscription">Inscription</a>', $html);
        $this->assertStringNotContainsString('href="/clients">Clients</a>', $html);
    }

    public function testLoginFormDisablesItsSubmitButtonAfterSubmission(): void
    {
        $html = $this->renderView('auth/connexion', [
            'erreur' => '',
            'email' => '',
        ], []);

        $this->assertStringContainsString("onsubmit=\"setTimeout(() => this.querySelector('button').disabled = true, 0)\"", $html);
    }

    public function testSignupFormDisablesItsSubmitButtonAfterSubmission(): void
    {
        $html = $this->renderView('auth/inscription', [
            'erreurs' => [],
            'nom' => '',
            'email' => '',
        ], []);

        $this->assertStringContainsString("onsubmit=\"setTimeout(() => this.querySelector('button').disabled = true, 0)\"", $html);
    }

    public function testClientFormDisablesItsSubmitButtonAfterSubmission(): void
    {
        $html = $this->renderView('clients/formulaire', [
            'client' => [],
            'erreurs' => [],
        ], []);

        $this->assertStringContainsString("onsubmit=\"setTimeout(() => this.querySelector('button').disabled = true, 0)\"", $html);
    }

    public function testAuthenticatedNavigationShowsClientAndLogoutLinks(): void
    {
        $html = $this->renderView('auth/connexion', [
            'erreur' => '',
            'email' => '',
        ], [
            'utilisateur' => [
                'id' => 3,
                'nom' => '<script>Employe</script>',
                'role' => 'utilisateur',
            ],
        ]);

        $this->assertStringContainsString('href="/clients">Clients</a>', $html);
        $this->assertStringContainsString('href="/trips">Trajets</a>', $html);
        $this->assertStringContainsString('action="/deconnexion"', $html);
        $this->assertStringContainsString('&lt;script&gt;Employe&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('href="/connexion">Connexion</a>', $html);
    }

    public function testPhpClientViewIsRenderedAndEscapesDatabaseValues(): void
    {
        $html = $this->renderView('clients/detail', [
            'client' => [
                'id' => 7,
                'prenom' => '<script>alert(1)</script>',
                'nom' => '<b>Client</b>',
                'telephone' => '555-1234',
                'email' => '<img src=x>',
            ],
        ], []);

        $this->assertStringContainsString('<html lang="fr">', $html);
        $this->assertStringContainsString('href="/connexion">Connexion</a>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;b&gt;Client&lt;/b&gt;', $html);
        $this->assertStringContainsString('&lt;img src=x&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('<nav><a href="/">Accueil</a> &gt; <a href="/clients">Clients</a> &gt; &lt;script&gt;alert(1)&lt;/script&gt; &lt;b&gt;Client&lt;/b&gt;</nav>', $html);
        $this->assertStringContainsString('href="/clients">Clients</a>', $html);
    }

    public function testClientFormBreadcrumbLinksToListAndNamesCurrentPage(): void
    {
        $html = $this->renderView('clients/formulaire', [
            'client' => ['id' => 7],
            'erreurs' => [],
        ], []);

        $this->assertStringContainsString('<nav><a href="/">Accueil</a> &gt; <a href="/clients">Clients</a> &gt; Modifier</nav>', $html);
    }

    public function testClientFormShowsEscapedErrorsBesideTheirFieldsAndPreservesInput(): void
    {
        $html = $this->renderView('clients/formulaire', [
            'client' => [
                'prenom' => '<script>prenom</script>',
                'nom' => '',
                'telephone' => '',
                'email' => 'invalid',
            ],
            'erreurs' => [
                'prenom' => '<script>erreur prénom</script>',
                'nom' => 'Le nom est obligatoire.',
                'telephone' => 'Le téléphone est obligatoire.',
                'email' => 'E-mail invalide.',
            ],
        ], []);

        $this->assertStringContainsString('value="&lt;script&gt;prenom&lt;/script&gt;"', $html);
        $this->assertStringContainsString('✖ &lt;script&gt;erreur prénom&lt;/script&gt;', $html);
        $this->assertStringContainsString('✖ Le nom est obligatoire.', $html);
        $this->assertStringContainsString('✖ Le téléphone est obligatoire.', $html);
        $this->assertStringContainsString('✖ E-mail invalide.', $html);
        $this->assertStringNotContainsString('<script>erreur prénom</script>', $html);
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $session
     */
    private function renderView(string $view, array $data, array $session): string
    {
        $previousSession = $_SESSION ?? null;
        $_SESSION = $session;

        try {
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
