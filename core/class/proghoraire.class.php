<?php
/* This file is part of the plugin "Programmateur horaire" pour Jeedom.
 * Licence AGPL.
 *
 * Plugin simple de programmation horaire :
 *  - jours de fonctionnement (lundi à dimanche)
 *  - heure de début et heure de fin
 *  - liste d'actions à exécuter au début de la plage
 *  - liste d'actions à exécuter à la fin de la plage
 *
 * La vérification est faite par la méthode cron() appelée
 * automatiquement par Jeedom toutes les minutes.
 */

class proghoraire extends eqLogic {

    /* --------------------------------------------------------------------- */
    /*                          CRON (toutes les minutes)                    */
    /* --------------------------------------------------------------------- */

    public static function cron() {
        foreach (self::byType('proghoraire', true) as $eqLogic) {
            try {
                $eqLogic->check();
            } catch (Exception $e) {
                log::add('proghoraire', 'error', 'Erreur cron sur ' . $eqLogic->getHumanName() . ' : ' . $e->getMessage());
            }
        }
    }

    /* --------------------------------------------------------------------- */
    /*                              EQUIPEMENT                               */
    /* --------------------------------------------------------------------- */

    public function postSave() {
        $this->createCommands();
        $this->check();
    }

    private function createCommands() {
        $commands = array(
            array(
                'logicalId' => 'etat',
                'name' => 'Actif',
                'type' => 'info',
                'subtype' => 'binary',
                'isVisible' => 1,
                'isHistorized' => 1,
            ),
            array(
                'logicalId' => 'next_run',
                'name' => 'Prochaine exécution',
                'type' => 'info',
                'subtype' => 'string',
                'isVisible' => 1,
                'isHistorized' => 0,
            ),
            array(
                'logicalId' => 'demarrer',
                'name' => 'Démarrer',
                'type' => 'action',
                'subtype' => 'other',
                'isVisible' => 1,
                'isHistorized' => 0,
            ),
            array(
                'logicalId' => 'arreter',
                'name' => 'Arrêter',
                'type' => 'action',
                'subtype' => 'other',
                'isVisible' => 1,
                'isHistorized' => 0,
            ),
        );
        foreach ($commands as $command) {
            $cmd = $this->getCmd(null, $command['logicalId']);
            if (!is_object($cmd)) {
                $cmd = new proghoraireCmd();
                $cmd->setName(__($command['name'], __FILE__));
                $cmd->setEqLogic_id($this->getId());
                $cmd->setLogicalId($command['logicalId']);
                $cmd->setType($command['type']);
                $cmd->setSubType($command['subtype']);
                $cmd->setIsVisible($command['isVisible']);
                $cmd->setIsHistorized(isset($command['isHistorized']) ? $command['isHistorized'] : 0);
                $cmd->save();
            }
        }
    }

    /**
     * Vérifie l'état de la programmation et déclenche les actions
     * aux minutes exactes de début et de fin.
     */
    public function check() {
        $etatCmd = $this->getCmd(null, 'etat');
        $nextCmd = $this->getCmd(null, 'next_run');

        if ($this->getIsEnable() != 1) {
            if (is_object($etatCmd)) {
                $etatCmd->event(0);
            }
            if (is_object($nextCmd)) {
                $nextCmd->event('');
            }
            return;
        }

        $jours = $this->getConfiguration('jours', array());
        if (!is_array($jours)) {
            $jours = array();
        }
        $jours = array_map('intval', $jours);

        $heureDebut = trim($this->getConfiguration('heure_debut', ''));
        $heureFin = trim($this->getConfiguration('heure_fin', ''));

        $actionsDebut = $this->getConfiguration('actions_debut', array());
        $actionsFin = $this->getConfiguration('actions_fin', array());
        if (!is_array($actionsDebut)) {
            $actionsDebut = array();
        }
        if (!is_array($actionsFin)) {
            $actionsFin = array();
        }

        $estValide = (self::heureValide($heureDebut)
            && self::heureValide($heureFin)
            && count($jours) > 0
            && (count($actionsDebut) > 0 || count($actionsFin) > 0));

        if (!$estValide) {
            if (is_object($etatCmd)) {
                $etatCmd->event(0);
            }
            if (is_object($nextCmd)) {
                $nextCmd->event('');
            }
            return;
        }

        $jourCourant = intval(date('N')); // 1 = lundi ... 7 = dimanche
        $heureCourante = date('H:i');
        $jourPrecedent = ($jourCourant == 1) ? 7 : $jourCourant - 1;
        $traverseMinuit = ($heureDebut > $heureFin); // ex : 22:00 -> 06:00

        $jourActif = in_array($jourCourant, $jours);
        $jourPrecedentActif = in_array($jourPrecedent, $jours);

        if ($traverseMinuit) {
            $actif = ($jourActif && $heureCourante >= $heureDebut)
                || ($jourPrecedentActif && $heureCourante < $heureFin);
        } else {
            $actif = $jourActif && $heureCourante >= $heureDebut && $heureCourante < $heureFin;
        }

        if (is_object($etatCmd)) {
            $etatCmd->event($actif ? 1 : 0);
        }
        if (is_object($nextCmd)) {
            $nextCmd->event($this->calculProchaineExecution($jours, $heureDebut, $heureCourante, $jourCourant));
        }

        // Déclenchement aux minutes exactes (avec anti-double-exécution)
        $occurrence = date('Y-m-d') . ' ' . $heureCourante;
        if ($heureCourante == $heureDebut && $jourActif) {
            $this->declencher('debut', $occurrence);
        }
        if ($traverseMinuit) {
            if ($heureCourante == $heureFin && $jourPrecedentActif) {
                $this->declencher('fin', $occurrence);
            }
        } else {
            if ($heureCourante == $heureFin && $jourActif) {
                $this->declencher('fin', $occurrence);
            }
        }
    }

    /**
     * Valide une heure au format HH:MM.
     */
    public static function heureValide($heure) {
        return is_string($heure) && preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $heure);
    }

    /**
     * Déclenche un jeu d'actions une seule fois par occurrence.
     */
    private function declencher($type, $occurrence) {
        $cle = 'last_fire_' . $type;
        if ($this->getCache($cle) == $occurrence) {
            return;
        }
        $this->setCache($cle, $occurrence);
        log::add('proghoraire', 'info', $this->getHumanName() . ' : déclenchement (' . $type . ')');
        $this->runActions($type);
    }

    /**
     * Exécute les actions configurées ("debut" ou "fin").
     */
    public function runActions($type) {
        $cle = ($type == 'debut') ? 'actions_debut' : 'actions_fin';
        $actions = $this->getConfiguration($cle, array());
        if (!is_array($actions)) {
            return;
        }
        foreach ($actions as $action) {
            $cmd = cmd::byId(isset($action['cmd']) ? intval($action['cmd']) : 0);
            if (!is_object($cmd)) {
                log::add('proghoraire', 'warning', $this->getHumanName() . ' : commande introuvable dans ' . $cle);
                continue;
            }
            if ($cmd->getType() != 'action') {
                continue;
            }
            $options = array();
            $valeur = (isset($action['value'])) ? trim(strval($action['value'])) : '';
            if ($valeur !== '') {
                switch ($cmd->getSubType()) {
                    case 'slider':
                        $options['slider'] = floatval(str_replace(',', '.', $valeur));
                        break;
                    case 'color':
                        $options['color'] = $valeur;
                        break;
                    case 'message':
                        $options['title'] = $this->getName();
                        $options['message'] = $valeur;
                        break;
                }
            }
            try {
                $cmd->execCmd($options);
                log::add('proghoraire', 'info', $this->getHumanName() . ' : ' . $cmd->getHumanName() . ' exécutée (' . $type . ')');
            } catch (Exception $e) {
                log::add('proghoraire', 'error', $this->getHumanName() . ' : erreur exécution ' . $cmd->getHumanName() . ' : ' . $e->getMessage());
            }
        }
    }

    /**
     * Calcule la prochaine exécution (affichage sur la tuile).
     */
    public function calculProchaineExecution($jours, $heureDebut, $heureCourante, $jourCourant) {
        if (count($jours) == 0 || !self::heureValide($heureDebut)) {
            return '';
        }
        $nomsJours = array(
            1 => 'lundi', 2 => 'mardi', 3 => 'mercredi', 4 => 'jeudi',
            5 => 'vendredi', 6 => 'samedi', 7 => 'dimanche',
        );
        for ($i = 0; $i < 8; $i++) {
            $jour = (($jourCourant - 1 + $i) % 7) + 1;
            if (!in_array($jour, $jours)) {
                continue;
            }
            if ($i == 0 && $heureCourante >= $heureDebut) {
                continue;
            }
            if ($i == 0) {
                return "aujourd'hui " . $heureDebut;
            }
            if ($i == 1) {
                return 'demain ' . $heureDebut;
            }
            return $nomsJours[$jour] . ' ' . $heureDebut;
        }
        return '';
    }
}

class proghoraireCmd extends cmd {

    public function execute($_options = array()) {
        $eqLogic = $this->getEqLogic();
        if (!is_object($eqLogic)) {
            return '';
        }
        if ($this->getLogicalId() == 'demarrer') {
            $eqLogic->runActions('debut');
        } elseif ($this->getLogicalId() == 'arreter') {
            $eqLogic->runActions('fin');
        }
        return '';
    }
}
