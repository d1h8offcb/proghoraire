<?php
/* This file is part of the plugin "Programmateur horaire" pour Jeedom.
 * Licence AGPL.
 */

try {
    require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';
    include_file('core', 'authentification', 'php', '', false);
    if (!isConnect('admin')) {
        throw new Exception(__('401 - Accès non autorisé', __FILE__), -1234);
    }
    include_file('core', 'proghoraire', 'class', 'proghoraire');
    ajax::init();

    $action = init('action');

    if ($action == 'getCommands') {
        $return = array();
        foreach (cmd::all() as $cmd) {
            if ($cmd->getType() != 'action') {
                continue;
            }
            $eqLogic = $cmd->getEqLogic();
            if (!is_object($eqLogic)) {
                continue;
            }
            $return[] = array(
                'id' => $cmd->getId(),
                'human' => $cmd->getHumanName(),
                'subtype' => $cmd->getSubType(),
            );
        }
        ajax::success($return);
    }

    if ($action == 'getEtat') {
        $eqLogic = proghoraire::byId(intval(init('id')));
        if (!is_object($eqLogic)) {
            throw new Exception(__('Equipement introuvable', __FILE__));
        }
        $etatCmd = $eqLogic->getCmd(null, 'etat');
        $nextCmd = $eqLogic->getCmd(null, 'next_run');
        $jours = $eqLogic->getConfiguration('jours', array());
        if (!is_array($jours)) {
            $jours = array();
        }
        ajax::success(array(
            'enable' => $eqLogic->getIsEnable(),
            'etat' => (is_object($etatCmd)) ? $etatCmd->execCmd() : '',
            'next' => (is_object($nextCmd)) ? $nextCmd->execCmd() : '',
            'jours' => array_map('intval', $jours),
            'heure_debut' => $eqLogic->getConfiguration('heure_debut', ''),
            'heure_fin' => $eqLogic->getConfiguration('heure_fin', ''),
        ));
    }

    if ($action == 'getCmd') {
        $cmd = cmd::byId(intval(init('id')));
        if (!is_object($cmd)) {
            throw new Exception(__('Commande introuvable', __FILE__));
        }
        ajax::success(array(
            'id' => $cmd->getId(),
            'human' => $cmd->getHumanName(),
            'subtype' => $cmd->getSubType(),
            'type' => $cmd->getType(),
        ));
    }

    if ($action == 'get') {
        $eqLogic = proghoraire::byId(intval(init('id')));
        if (!is_object($eqLogic)) {
            throw new Exception(__('Equipement introuvable', __FILE__));
        }
        ajax::success(array(
            'id' => $eqLogic->getId(),
            'name' => $eqLogic->getName(),
            'object_id' => $eqLogic->getObject_id(),
            'isEnable' => $eqLogic->getIsEnable(),
            'isVisible' => $eqLogic->getIsVisible(),
            'category' => $eqLogic->getConfiguration('category', array()),
            'jours' => $eqLogic->getConfiguration('jours', array()),
            'heure_debut' => $eqLogic->getConfiguration('heure_debut', ''),
            'heure_fin' => $eqLogic->getConfiguration('heure_fin', ''),
            'actions_debut' => $eqLogic->getConfiguration('actions_debut', array()),
            'actions_fin' => $eqLogic->getConfiguration('actions_fin', array()),
        ));
    }

    if ($action == 'save') {
        $id = intval(init('id'));
        if ($id > 0) {
            $eqLogic = proghoraire::byId($id);
            if (!is_object($eqLogic)) {
                throw new Exception(__('Equipement introuvable', __FILE__));
            }
        } else {
            $eqLogic = new proghoraire();
            $eqLogic->setEqType_name('proghoraire');
        }

        $nom = trim(init('name'));
        if ($nom === '') {
            throw new Exception(__('Le nom de la programmation ne peut pas être vide', __FILE__));
        }
        $eqLogic->setName($nom);

        $objectId = intval(init('object_id', 0));
        $eqLogic->setObject_id($objectId > 0 ? $objectId : null);

        // Jours (1 = lundi ... 7 = dimanche)
        $jours = json_decode(init('jours', '[]'), true);
        if (!is_array($jours)) {
            $jours = array();
        }
        $jours = array_map('intval', $jours);
        $jours = array_values(array_intersect($jours, array(1, 2, 3, 4, 5, 6, 7)));
        $eqLogic->setConfiguration('jours', $jours);

        // Heures
        $heureDebut = init('heure_debut');
        $heureFin = init('heure_fin');
        if (!proghoraire::heureValide($heureDebut)) {
            throw new Exception(__('Heure de début invalide (format HH:MM)', __FILE__));
        }
        if (!proghoraire::heureValide($heureFin)) {
            throw new Exception(__('Heure de fin invalide (format HH:MM)', __FILE__));
        }
        $eqLogic->setConfiguration('heure_debut', $heureDebut);
        $eqLogic->setConfiguration('heure_fin', $heureFin);

        // Actions début / fin
        foreach (array('actions_debut', 'actions_fin') as $cle) {
            $actions = json_decode(init($cle, '[]'), true);
            if (!is_array($actions)) {
                $actions = array();
            }
            $nettoyees = array();
            foreach ($actions as $a) {
                if (!isset($a['cmd'])) {
                    continue;
                }
                $cmdId = intval($a['cmd']);
                if ($cmdId <= 0) {
                    continue;
                }
                $cmd = cmd::byId($cmdId);
                if (!is_object($cmd) || $cmd->getType() != 'action') {
                    continue;
                }
                $nettoyees[] = array(
                    'cmd' => $cmdId,
                    'value' => (isset($a['value']) ? trim(strval($a['value'])) : ''),
                );
            }
            $eqLogic->setConfiguration($cle, $nettoyees);
        }

        $eqLogic->setIsEnable(init('isEnable', 1) ? 1 : 0);
        $eqLogic->setIsVisible(init('isVisible', 1) ? 1 : 0);

        // Catégories
        $categories = json_decode(init('categories', '[]'), true);
        if (!is_array($categories)) {
            $categories = array();
        }
        $categoriesAutorisees = array('heating', 'security', 'energy', 'light', 'opening', 'automatism', 'multimedia', 'other');
        $cats = array();
        foreach ($categories as $categorie) {
            if (in_array($categorie, $categoriesAutorisees)) {
                $cats[$categorie] = 1;
            }
        }
        $eqLogic->setConfiguration('category', $cats);

        $eqLogic->save();
        ajax::success(array('id' => $eqLogic->getId()));
    }

    if ($action == 'toggle') {
        $eqLogic = proghoraire::byId(intval(init('id')));
        if (!is_object($eqLogic)) {
            throw new Exception(__('Equipement introuvable', __FILE__));
        }
        $eqLogic->setIsEnable(init('isEnable', 1) ? 1 : 0);
        $eqLogic->save();
        ajax::success();
    }

    if ($action == 'remove') {
        $eqLogic = proghoraire::byId(intval(init('id')));
        if (!is_object($eqLogic)) {
            throw new Exception(__('Equipement introuvable', __FILE__));
        }
        $eqLogic->remove();
        ajax::success();
    }

    if ($action == 'start') {
        $eqLogic = proghoraire::byId(intval(init('id')));
        if (!is_object($eqLogic)) {
            throw new Exception(__('Equipement introuvable', __FILE__));
        }
        $eqLogic->runActions('debut');
        ajax::success();
    }

    if ($action == 'stop') {
        $eqLogic = proghoraire::byId(intval(init('id')));
        if (!is_object($eqLogic)) {
            throw new Exception(__('Equipement introuvable', __FILE__));
        }
        $eqLogic->runActions('fin');
        ajax::success();
    }

    throw new Exception(__('Aucune méthode correspondante', __FILE__));
} catch (Exception $e) {
    ajax::error($e->getMessage());
}
