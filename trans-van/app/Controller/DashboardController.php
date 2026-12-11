<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\DashboardModel;
use DateTimeImmutable;
use flight\Engine;

class DashboardController
{
    /** @var Engine */
    private $app;

    /** @var DashboardModel */
    private $modele;

    public function __construct(Engine $app, DashboardModel $modele)
    {
        $this->app = $app;
        $this->modele = $modele;
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $debut = $query['debut'];
        $fin = $query['fin'];
        $debut = is_string($debut) && $this->dateValide($debut)
            ? $debut
            : date('Y-m-d', strtotime('-30 days'));
        $fin = is_string($fin) && $this->dateValide($fin)
            ? $fin
            : date('Y-m-d');

        $parJour = $this->modele->parJour($debut, $fin);
        $jours = [];
        $totaux = [];
        foreach ($parJour as $ligne) {
            $jours[] = (string) $ligne['jour'];
            $totaux[] = (int) $ligne['total'];
        }

        $this->app->render('dashboard/index', [
            'debut' => $debut,
            'fin' => $fin,
            'jour' => $this->modele->commandesDuJour(),
            'attente' => $this->modele->commandesEnAttente(),
            'ca' => array_sum($totaux),
            'jours' => $jours,
            'totaux' => $totaux,
            'nonce' => (string) $this->app->get('csp_nonce'),
        ]);
    }

    private function dateValide(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();

        return $parsed !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $parsed->format('Y-m-d') === $date;
    }
}
