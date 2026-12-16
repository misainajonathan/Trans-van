<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ReservationModel;
use flight\Engine;

class ReservationController
{
    /** @var Engine */
    private $app;

    /** @var ReservationModel */
    private $modele;

    public function __construct(Engine $app, ReservationModel $modele)
    {
        $this->app = $app;
        $this->modele = $modele;
    }

    public function liste(): void
    {
        $query = $this->app->request()->query;
        $recherche = $this->queryString($query, 'q');
        $statut = strtolower($this->queryString($query, 'statut'));
        if (!in_array($statut, ['brouillon', 'validee', 'terminee', 'annulee'], true)) {
            $statut = '';
        }

        $tri = $this->queryString($query, 'tri');
        if (!in_array($tri, ['id', 'client', 'date', 'statut', 'total'], true)) {
            $tri = 'id';
        }

        $ordre = strtolower($this->queryString($query, 'ordre'));
        if (!in_array($ordre, ['asc', 'desc'], true)) {
            $ordre = 'desc';
        }

        $this->app->render('reservations/liste', [
            'nonce' => $this->cspNonce(),
            'reservations' => $this->modele->lister($recherche, $statut, $tri, $ordre),
            'recherche' => $recherche,
            'statut' => $statut,
            'tri' => $tri,
            'ordre' => $ordre,
        ]);
    }

    public function formulaire(): void
    {
        $this->app->render('reservations/nouveau', [
            'clients' => $this->modele->clients(),
            'nonce' => $this->cspNonce(),
        ]);
    }

    public function creer(): void
    {
        $clientId = $this->postInt('client_id');
        $user = $this->currentUser();
        if ($user === null) {
            $this->app->halt(400, 'Client ou utilisateur invalide.');
            return;
        }
        if ($clientId < 1) {
            $_SESSION['flash'] = ['erreur', 'Choisissez un client.'];
            $this->app->redirect('/reservations/nouveau');
            return;
        }

        $id = $this->modele->creer($clientId, $user['id']);
        if ($id === false) {
            $_SESSION['flash'] = ['erreur', 'Choisissez un client.'];
            $this->app->redirect('/reservations/nouveau');
            return;
        }

        $_SESSION['flash'] = ['succes', 'Réservation créée.'];
        $this->app->redirect('/reservations/' . $id);
    }

    /**
     * @param string|int $id
     */
    public function detail($id): void
    {
        $reservation = $this->modele->trouver($id);
        if ($reservation === false) {
            $this->app->notFound();
            return;
        }

        $editable = $this->peutModifier($reservation)
            && $reservation['statut'] === 'brouillon';
        $this->app->render('reservations/detail', [
            'r' => $reservation,
            'lignes' => $this->modele->lignes($id),
            'trajets' => $this->modele->trajets(),
            'editable' => $editable,
            'gestionnaire' => $this->estGestionnaire(),
            'peutModifier' => $this->peutModifier($reservation),
            'nonce' => $this->cspNonce(),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function ajouterLigne($id): void
    {
        $reservation = $this->modele->trouver($id);
        if ($reservation === false) {
            $this->app->notFound();
            return;
        }
        if (!$this->peutModifier($reservation) || $reservation['statut'] !== 'brouillon') {
            $this->app->halt(403, 'Accès interdit.');
            return;
        }

        $quantite = $this->postInt('quantite');
        $trajetId = $this->postInt('trajet_id');
        if ($quantite < 1 || $trajetId < 1) {
            $_SESSION['flash'] = ['erreur', 'Quantité invalide.'];
            $this->app->redirect('/reservations/' . $id);
            return;
        }
        if (!$this->modele->ajouterLigne($id, $trajetId, $quantite)) {
            $_SESSION['flash'] = ['erreur', 'Impossible d\'ajouter : trajet fermé ou plus assez de places disponibles.'];
            $this->app->redirect('/reservations/' . $id);
            return;
        }

        $_SESSION['flash'] = ['succes', 'Ligne ajoutée.'];
        $this->app->redirect('/reservations/' . $id);
    }

    /**
     * @param string|int $id
     * @param string|int $ligneId
     */
    public function supprimerLigne($id, $ligneId): void
    {
        $reservation = $this->modele->trouver($id);
        if ($reservation === false) {
            $this->app->notFound();
            return;
        }
        if (!$this->peutModifier($reservation) || $reservation['statut'] !== 'brouillon') {
            $this->app->halt(403, 'Accès interdit.');
            return;
        }
        if (!$this->modele->supprimerLigne($id, $ligneId)) {
            $this->app->halt(404, 'Ligne de réservation introuvable.');
            return;
        }

        $_SESSION['flash'] = ['succes', 'Ligne retirée.'];
        $this->app->redirect('/reservations/' . $id);
    }

    /**
     * @param string|int $id
     */
    public function statut($id): void
    {
        $reservation = $this->modele->trouver($id);
        if ($reservation === false) {
            $this->app->notFound();
            return;
        }

        $nouveau = $this->postString('statut');
        $ancien = (string) $reservation['statut'];
        $peutModifier = $this->peutModifier($reservation);
        $estGestionnaire = $this->estGestionnaire();

        $autorise = ($nouveau === 'validee' && $ancien === 'brouillon' && $peutModifier)
            || ($nouveau === 'terminee' && $ancien === 'validee' && $estGestionnaire)
            || ($nouveau === 'annulee'
                && in_array($ancien, ['brouillon', 'validee'], true)
                && $estGestionnaire);

        if (!$autorise) {
            $this->app->halt(403, 'Action interdite.');
            return;
        }

        $this->modele->changerStatut($id, $nouveau);
        $_SESSION['flash'] = ['succes', 'Statut mis à jour.'];
        $this->app->redirect('/reservations/' . $id);
    }

    private function cspNonce(): string
    {
        $nonce = $this->app->get('csp_nonce');

        return is_string($nonce) ? $nonce : '';
    }

    private function estGestionnaire(): bool
    {
        $user = $this->currentUser();

        return $user !== null
            && in_array($user['role'], ['gestionnaire', 'administrateur'], true);
    }

    /**
     * @param array<string, mixed> $reservation
     */
    private function peutModifier(array $reservation): bool
    {
        $user = $this->currentUser();

        return $user !== null
            && ($this->estGestionnaire() || (int) $reservation['utilisateur_id'] === $user['id']);
    }

    /**
     * @return array{id: int, role: string}|null
     */
    private function currentUser(): ?array
    {
        $user = $_SESSION['utilisateur'] ?? null;
        if (!is_array($user)
            || !isset($user['id'], $user['role'])
            || !is_numeric($user['id'])
            || !is_string($user['role'])
        ) {
            return null;
        }

        return [
            'id' => (int) $user['id'],
            'role' => $user['role'],
        ];
    }

    private function postInt(string $key): int
    {
        $value = $this->postString($key);

        return ctype_digit($value) ? (int) $value : 0;
    }

    private function postString(string $key): string
    {
        $value = $this->app->request()->data->$key;

        return is_string($value) || is_int($value) ? (string) $value : '';
    }

    /**
     * @param object $query
     */
    private function queryString($query, string $key): string
    {
        $value = $query->$key ?? '';

        return is_scalar($value) ? trim((string) $value) : '';
    }
}
