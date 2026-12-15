<?php
// composants.php — petits helpers partagés par les vues PHP (chargé par haut.php)
 
if (!function_exists('tv_statut_reservation')) {
    /** Badge de statut d'une réservation (mêmes libellés et couleurs partout). */
    function tv_statut_reservation(string $statut): string
    {
        $map = [
            'brouillon' => ['En attente', 'tv-badge-warning'],
            'validee'   => ['Confirmée', 'tv-badge-success'],
            'terminee'  => ['Terminée', ''],
            'annulee'   => ['Annulée', 'tv-badge-danger'],
        ];
        [$libelle, $classe] = $map[$statut] ?? [$statut, ''];
 
        return '<span class="tv-badge' . ($classe !== '' ? ' ' . $classe : '') . '">'
            . htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') . '</span>';
    }
}
 