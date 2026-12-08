<?php

namespace App\Controller;

use App\Model\ClientModel;

class ClientController
{
    private $app;
    private $modele;

    public function __construct($app)
    {
        $this->app = $app;
        $this->modele = new ClientModel();
    }

    public function liste()
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $this->app->render('clients/liste', [
            'clients' => $this->modele->lister($page),
            'page'    => $page,
            'nbPages' => max(1, (int) ceil($this->modele->compter() / 10)),
        ]);
    }

    public function detail($id)
    {
        $client = $this->modele->trouver($id);
        if (!$client) {
            $this->app->notFound();
            return;
        }
        $this->app->render('clients/detail', ['client' => $client]);
    }

    public function formulaire($id = null)
    {
        $client = $id ? $this->modele->trouver($id) : [];
        if ($id && !$client) {
            $this->app->notFound();
            return;
        }
        $this->app->render('clients/formulaire', ['client' => $client, 'erreurs' => []]);
    }

    public function enregistrer($id = null)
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
        if ($d['prenom'] === '') $erreurs[] = 'Le prénom est obligatoire.';
        if ($d['nom'] === '') $erreurs[] = 'Le nom est obligatoire.';
        if ($d['telephone'] === '') $erreurs[] = 'Le téléphone est obligatoire.';
        if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = 'E-mail invalide.';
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
        $this->app->redirect('/clients');
    }

    public function supprimer($id)
    {
        $this->modele->supprimer($id);
        $this->app->redirect('/clients');
    }
}