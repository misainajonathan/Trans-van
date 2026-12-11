<?php

namespace App\Controller;

use App\Model\ClientModel;
use flight\Engine;

class ClientController
{
    /** @var Engine */
    private $app;

    /** @var ClientModel */
    private $modele;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->modele = new ClientModel();
    }

    public function liste(): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $this->app->render('clients/liste', [
            'clients' => $this->modele->lister($page),
            'page'    => $page,
            'nbPages' => max(1, (int) ceil($this->modele->compter() / 10)),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function detail($id): void
    {
        $client = $this->modele->trouver($id);
        if (!$client) {
            $this->app->notFound();
            return;
        }
        $this->app->render('clients/detail', ['client' => $client]);
    }

    /**
     * @param string|int|null $id
     */
    public function formulaire($id = null): void
    {
        $client = $id ? $this->modele->trouver($id) : [];
        if ($id && !$client) {
            $this->app->notFound();
            return;
        }
        $this->app->render('clients/formulaire', ['client' => $client, 'erreurs' => []]);
    }

    /**
     * @param string|int|null $id
     */
    public function enregistrer($id = null): void
    {
        if ($id && !$this->modele->trouver($id)) {
            $this->app->notFound();
            return;
        }

        $d = [
            'prenom'    => trim($_POST['prenom'] ?? ''),
            'nom'       => trim($_POST['nom'] ?? ''),
            'telephone' => trim($_POST['telephone'] ?? ''),
            'email'     => trim($_POST['email'] ?? ''),
        ];

        $erreurs = [];
        if ($d['prenom'] === '') $erreurs['prenom'] = 'Le prénom est obligatoire.';
        if ($d['nom'] === '') $erreurs['nom'] = 'Le nom est obligatoire.';
        if ($d['telephone'] === '') $erreurs['telephone'] = 'Le téléphone est obligatoire.';
        if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'E-mail invalide.';
        }

        if ($erreurs) {
            $this->app->render('clients/formulaire', ['client' => $d, 'erreurs' => $erreurs]);
            return;
        }

        $d['email'] = $d['email'] === '' ? null : $d['email'];
        if ($id) {
            $this->modele->modifier($id, $d);
        } else {
            $this->modele->creer($d);
        }
        $_SESSION['flash'] = ['succes', $id ? 'Client modifié.' : 'Client créé.'];
        $this->app->redirect('/clients');
    }

    /**
     * @param string|int $id
     */
    public function supprimer($id): void
    {
        $this->modele->supprimer($id);
        $_SESSION['flash'] = ['succes', 'Client supprimé.'];
        $this->app->redirect('/clients');
    }
}