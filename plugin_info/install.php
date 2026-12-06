<?php
/* This file is part of the plugin "Programmateur horaire" pour Jeedom.
 * Licence AGPL.
 */

function proghoraire_install() {
    // Rien de particulier : la méthode statique cron() du plugin
    // est appelée automatiquement par Jeedom toutes les minutes
    // dès que le plugin est actif.
}

function proghoraire_update() {
}

function proghoraire_remove() {
    // Supprime tous les équipements du plugin
    foreach (eqLogic::byType('proghoraire') as $eqLogic) {
        try {
            $eqLogic->remove();
        } catch (Exception $e) {
            // on continue malgré tout
        }
    }
}
