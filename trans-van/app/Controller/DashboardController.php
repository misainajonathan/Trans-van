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
        $debutRaw = $this->queryString($query, 'debut');
        $finRaw = $this->queryString($query, 'fin');

        $debut = $this->dateValide($debutRaw) ? $debutRaw : date('Y-m-d', strtotime('-30 days'));
        $fin = $this->dateValide($finRaw) ? $finRaw : date('Y-m-d');

        $parJour = $this->modele->parJour($debut, $fin);
        $jours = [];
        $totaux = [];
        foreach ($parJour as $ligne) {
            $jours[] = (string) $ligne['jour'];
            $totaux[] = (int) $ligne['total'];
        }

        $nonce = $this->app->get('csp_nonce');

        $this->app->render('dashboard/index', [
            'debut' => $debut,
            'fin' => $fin,
            'jour' => $this->modele->commandesDuJour(),
            'attente' => $this->modele->commandesEnAttente(),
            'ca' => array_sum($totaux),
            'jours' => $jours,
            'totaux' => $totaux,
            'nonce' => is_string($nonce) ? $nonce : '',
        ]);
    }

    private function dateValide(string $date): bool
    {
        if ($date === '') {
            return false;
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();

        return $parsed !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $parsed->format('Y-m-d') === $date;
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