<?php
/**
 * Shim de compatibilité — fichier ajouté hors session normale du Lot 1.
 * Si un ancien fichier _tabs_header.php a été déposé en prod par erreur,
 * on redirige vers le vrai _header.php.
 */
include __DIR__ . '/_header.php';
