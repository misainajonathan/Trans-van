<?php

namespace App\Controller;

use App\Model\UtilisateurModel;
use flight\Engine;

class AuthController
{
    /** @var Engine */
    private $app;

    /** @var UtilisateurModel */
    private $modele;

    public function __construct(Engine $app, UtilisateurModel $modele)
    {
        $this->app = $app;
        $this->modele = $modele;
    }

    public function formInscription(): void
    {
        $this->app->render('auth/inscription', ['erreurs' => [], 'nom' => '', 'email' => '']);
    }

    public function inscription(): void
    {
        $nom = trim($this->postString('nom'));
        $email = strtolower(trim($this->postString('email')));
        $mdp = $this->postString('mot_de_passe');

        $erreurs = [];
        if ($nom === '') {
            $erreurs[] = 'Le nom est obligatoire.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = 'E-mail invalide.';
        }
        if (strlen($mdp) < 8) {
            $erreurs[] = 'Mot de passe : 8 caractères minimum.';
        }
        if (!$erreurs && $this->modele->trouverParEmail($email)) {
            $erreurs[] = 'Cet e-mail est déjà utilisé.';
        }

        if ($erreurs) {
            $this->app->render('auth/inscription', [
                'erreurs' => $erreurs,
                'nom' => $nom,
                'email' => $email,
            ]);
            return;
        }

        $this->modele->creer($nom, $email, password_hash($mdp, PASSWORD_DEFAULT));
        $_SESSION['flash'] = ['succes', 'Compte créé, vous pouvez vous connecter.'];
        $this->app->redirect('/connexion');
    }

    public function formConnexion(): void
    {
        $this->app->render('auth/connexion', ['erreur' => '', 'email' => '']);
    }

    public function connexion(): void
    {
        $email = strtolower(trim($this->postString('email')));
        $mdp = $this->postString('mot_de_passe');

        $utilisateur = $this->modele->trouverParEmail($email);
        if (!$utilisateur || !password_verify($mdp, (string) $utilisateur['mot_de_passe_hash'])) {
            $this->app->render('auth/connexion', [
                'erreur' => 'E-mail ou mot de passe incorrect.',
                'email' => $email,
            ]);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['utilisateur'] = [
            'id' => (int) $utilisateur['id'],
            'nom' => (string) $utilisateur['nom'],
            'role' => (string) $utilisateur['role'],
        ];
        $this->app->redirect('/');
    }

    public function deconnexion(): void
    {
        $_SESSION = [];
        session_destroy();
        $this->app->redirect('/connexion');
    }

    private function postString(string $key): string
    {
        $value = $this->app->request()->data->$key;

        return is_string($value) ? $value : '';
    }
}
