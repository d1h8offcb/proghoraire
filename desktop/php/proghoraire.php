<?php
/* This file is part of the plugin "Programmateur horaire" pour Jeedom.
 * Licence AGPL.
 */

if (!isConnect('admin')) {
    throw new Exception(__('401 - Accès non autorisé', __FILE__));
}

$eqLogics = eqLogic::byType('proghoraire');
$objects = jeeObject::all();
$joursCourts = array(1 => 'L', 2 => 'M', 3 => 'M', 4 => 'J', 5 => 'V', 6 => 'S', 7 => 'D');
$joursLongs = array(1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche');
$categories = array('heating' => 'Chauffage', 'security' => 'Sécurité', 'energy' => 'Energie', 'light' => 'Lumière', 'opening' => 'Ouvrant', 'automatism' => 'Automatisme', 'multimedia' => 'Multimédia', 'other' => 'Autre');
?>

<style>
.ph-card {
    border: 1px solid #444;
    border-radius: 6px;
    padding: 10px;
    margin-bottom: 8px;
    background-color: #2b2b2b;
    min-height: 100px;
}
.ph-card.ph-disabled {
    opacity: 0.45;
}
.ph-card-title {
    font-size: 1.1em;
    font-weight: bold;
    margin-bottom: 6px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.ph-day {
    display: inline-block;
    width: 26px;
    height: 26px;
    line-height: 26px;
    text-align: center;
    border-radius: 50%;
    margin-right: 2px;
    background-color: #555;
    color: #aaa;
    font-size: 0.85em;
}
.ph-day.on {
    background-color: #4caf50;
    color: #fff;
    font-weight: bold;
}
.ph-info {
    margin-top: 6px;
    font-size: 0.9em;
}
.ph-buttons {
    margin-top: 8px;
}
</style>

<div class="row row-overflow" id="ph_page">
    <div class="col-xs-12">

        <div class="pull-right" style="margin-bottom: 8px;">
            <a class="btn btn-success btn-sm roundedLeft" id="ph_add"><i class="fas fa-plus-circle"></i> {{Ajouter une programmation}}</a>
        </div>
        <div class="clearfix"></div>

        <?php if (count($eqLogics) == 0) { ?>
            <div class="alert alert-info">{{Aucune programmation pour le moment. Cliquez sur "Ajouter une programmation".}}</div>
        <?php } ?>

        <div class="row" id="ph_list">
            <?php
            foreach ($eqLogics as $eqLogic) {
                $jours = $eqLogic->getConfiguration('jours', array());
                if (!is_array($jours)) {
                    $jours = array();
                }
                $etatCmd = $eqLogic->getCmd(null, 'etat');
                $nextCmd = $eqLogic->getCmd(null, 'next_run');
                $actif = (is_object($etatCmd) && $etatCmd->execCmd() == 1) ? true : false;
                $prochaine = (is_object($nextCmd)) ? $nextCmd->execCmd() : '';
                $actionsDebut = $eqLogic->getConfiguration('actions_debut', array());
                $actionsFin = $eqLogic->getConfiguration('actions_fin', array());
                if (!is_array($actionsDebut)) { $actionsDebut = array(); }
                if (!is_array($actionsFin)) { $actionsFin = array(); }
            ?>
            <div class="col-lg-3 col-md-4 col-sm-6" style="padding: 4px;">
                <div class="ph-card <?php echo ($eqLogic->getIsEnable() == 1) ? '' : 'ph-disabled'; ?>" data-id="<?php echo $eqLogic->getId(); ?>">
                    <div class="ph-card-title">
                        <span class="label <?php echo ($eqLogic->getIsEnable() == 1) ? ($actif ? 'label-success' : 'label-default') : 'label-warning'; ?>">
                            <?php echo ($eqLogic->getIsEnable() != 1) ? 'DESACTIVE' : ($actif ? 'ACTIF' : 'REPOS'); ?>
                        </span>
                        &nbsp;<?php echo $eqLogic->getName(); ?>
                    </div>
                    <div>
                        <?php foreach ($joursCourts as $num => $lettre) { ?>
                            <span class="ph-day <?php echo in_array($num, $jours) ? 'on' : ''; ?>"><?php echo $lettre; ?></span>
                        <?php } ?>
                    </div>
                    <div class="ph-info">
                        <i class="fas fa-clock"></i> <?php echo $eqLogic->getConfiguration('heure_debut', '--:--'); ?>
                        &rarr; <?php echo $eqLogic->getConfiguration('heure_fin', '--:--'); ?>
                    </div>
                    <div class="ph-info">
                        <i class="fas fa-forward"></i> <?php echo ($prochaine != '' && $eqLogic->getIsEnable() == 1) ? $prochaine : '-'; ?>
                    </div>
                    <div class="ph-info" style="font-size:0.8em;">
                        Début : <?php echo count($actionsDebut); ?> action(s) &nbsp;|&nbsp; Fin : <?php echo count($actionsFin); ?> action(s)
                    </div>
                    <div class="ph-buttons">
                        <input type="checkbox" class="ph_enable" data-size="mini" <?php echo ($eqLogic->getIsEnable() == 1) ? 'checked' : ''; ?> title="Activer/Désactiver">
                        <a class="btn btn-default btn-xs ph-edit" title="Configurer"><i class="fas fa-cogs"></i></a>
                        <a class="btn btn-success btn-xs ph-start" title="Exécuter les actions de début"><i class="fas fa-play"></i> Test début</a>
                        <a class="btn btn-danger btn-xs ph-stop" title="Exécuter les actions de fin"><i class="fas fa-stop"></i> Test fin</a>
                        <a class="btn btn-warning btn-xs ph-remove" title="Supprimer"><i class="fas fa-trash"></i></a>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>
</div>

<!-- ============================ MODALE DE CONFIGURATION ============================ -->
<div class="modal fade" id="ph_modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                <h4 class="modal-title"><i class="fas fa-clock-o"></i> {{Programmation horaire}}</h4>
            </div>
            <div class="modal-body">
                <input type="hidden" id="ph_edit_id" value="0">

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{Nom de l'équipement}}</label>
                    <div class="col-sm-9">
                        <input class="form-control" id="ph_name" placeholder="Ex : Arrosage EV1 off">
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{Equipement}}</label>
                    <div class="col-sm-9" style="padding-top:6px;">
                        <label class="checkbox-inline" style="margin-right:15px;"><input type="checkbox" id="ph_isEnable"> {{Activer}}</label>
                        <label class="checkbox-inline"><input type="checkbox" id="ph_isVisible"> {{Visible}}</label>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{Objet parent}}</label>
                    <div class="col-sm-9">
                        <select class="form-control" id="ph_object">
                            <option value="0">{{Aucun}}</option>
                            <?php
                            foreach ($objects as $object) {
                                echo '<option value="' . $object->getId() . '">' . $object->getName() . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{Catégorie}}</label>
                    <div class="col-sm-9" style="padding-top:6px;">
                        <?php foreach ($categories as $catKey => $catLabel) { ?>
                            <label class="checkbox-inline" style="margin-right:10px;">
                                <input type="checkbox" class="ph_categorie" value="<?php echo $catKey; ?>"> <?php echo $catLabel; ?>
                            </label>
                        <?php } ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{Jours}}</label>
                    <div class="col-sm-9" style="padding-top:6px;">
                        <?php foreach ($joursLongs as $num => $nom) { ?>
                            <label class="checkbox-inline" style="margin-right:10px;">
                                <input type="checkbox" class="ph_jour" value="<?php echo $num; ?>"> <?php echo $nom; ?>
                            </label>
                        <?php } ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{Heure de début}}</label>
                    <div class="col-sm-3">
                        <input type="time" class="form-control" id="ph_start">
                    </div>
                    <label class="col-sm-2 control-label">{{Heure de fin}}</label>
                    <div class="col-sm-3">
                        <input type="time" class="form-control" id="ph_end">
                    </div>
                </div>
                <div class="col-sm-9 col-sm-offset-2" style="font-size:0.8em;color:#888;">
                    Si l'heure de fin est antérieure à l'heure de début, la plage traverse minuit (ex : 22:00 &rarr; 06:00).
                </div>

                <hr>

                <div class="form-group">
                    <div class="col-sm-12">
                        <fieldset style="border:1px solid #4caf50; border-radius:6px; padding:10px 15px 15px; margin:0 0 18px 0; background:#232323;">
                            <legend style="border:0; width:auto; margin:0 8px; padding:0 8px; color:#4caf50; font-weight:bold; font-size:1em;">
                                <i class="fas fa-play"></i> {{Actions au début}}
                            </legend>
                            <div id="ph_actions_debut" style="margin-bottom:8px;"></div>
                            <a class="btn btn-default btn-sm ph_add_action" data-list="ph_actions_debut"><i class="fas fa-plus"></i> {{Ajouter une action}}</a>
                        </fieldset>
                    </div>
                </div>

                <div class="form-group">
                    <div class="col-sm-12">
                        <fieldset style="border:1px solid #e74c3c; border-radius:6px; padding:10px 15px 15px; margin:0; background:#232323;">
                            <legend style="border:0; width:auto; margin:0 8px; padding:0 8px; color:#e74c3c; font-weight:bold; font-size:1em;">
                                <i class="fas fa-stop"></i> {{Actions à la fin}}
                            </legend>
                            <div id="ph_actions_fin" style="margin-bottom:8px;"></div>
                            <a class="btn btn-default btn-sm ph_add_action" data-list="ph_actions_fin"><i class="fas fa-plus"></i> {{Ajouter une action}}</a>
                        </fieldset>
                    </div>
                </div>

                <div class="col-sm-9 col-sm-offset-3" style="font-size:0.8em;color:#888;">
                    Pour une commande de type curseur, indiquez la valeur (ex : 70). Pour une couleur, ex : #FF0000. Pour un message, le texte à envoyer.
                </div>
            </div>
            <div class="modal-footer">
                <a class="btn btn-danger" data-dismiss="modal">{{Annuler}}</a>
                <a class="btn btn-success" id="ph_save"><i class="fas fa-check"></i> {{Enregistrer}}</a>
            </div>
        </div>
    </div>
</div>

<script>
/* Prog Horaire - logique de la page */
var phAjaxUrl = 'plugins/proghoraire/core/php/proghoraire.ajax.php';
var phCommands = [];
var phCmdMap = {};

function phAjax(params, cb) {
    params.ajax = 1;
    jQuery.post(phAjaxUrl, params, function (res) {
        if (res.state !== 'ok') {
            alert(res.result || 'Erreur');
            return;
        }
        cb(res.result);
    }, 'json').fail(function () {
        alert('Erreur de communication avec Jeedom');
    });
}

function phLoadCommands() {
    phAjax({action: 'getCommands'}, function (cmds) {
        phCommands = cmds || [];
        phCmdMap = {};
        jQuery.each(phCommands, function (i, c) {
            phCmdMap[c.id] = c;
        });
    });
}

function phValuePlaceholderFromSubType(subtype, value) {
    if (subtype === 'slider') {
        value.show().attr('placeholder', 'Valeur (ex : 70)');
    } else if (subtype === 'color') {
        value.show().attr('placeholder', 'Couleur (ex : #FF0000)');
    } else if (subtype === 'message') {
        value.show().attr('placeholder', 'Message à envoyer');
    } else {
        value.hide().attr('placeholder', '');
    }
}

function phActionRow(listId, data) {
    data = data || {};
    var cmdId = data.cmd || '';
    var row = jQuery('<div class="ph_action_row" style="display:flex;gap:6px;margin-bottom:6px;">');
    var display = jQuery('<input class="form-control input-sm ph_action_human" readonly="readonly" placeholder="Aucune commande sélectionnée" style="flex:1 1 42%;">');
    var hidden = jQuery('<input type="hidden" class="ph_action_cmd">').val(cmdId);
    var pick = jQuery('<a class="btn btn-default btn-sm ph_action_pick" title="Choisir une commande" style="flex:0 0 auto;"><i class="fas fa-list-alt"></i></a>');
    var value = jQuery('<input class="form-control input-sm ph_action_value" style="flex:1 1 30%;">').val(data.value || '');
    var del = jQuery('<a class="btn btn-danger btn-sm ph_action_del" title="Supprimer cette action" style="flex:0 0 auto;"><i class="fas fa-trash"></i></a>');

    // Affichage du nom humain de la commande
    if (cmdId && phCmdMap[cmdId]) {
        display.val(phCmdMap[cmdId].human);
        phValuePlaceholderFromSubType(phCmdMap[cmdId].subtype, value);
    } else if (cmdId) {
        value.hide();
        phAjax({action: 'getCmd', id: cmdId}, function (c) {
            display.val(c.human);
            phValuePlaceholderFromSubType(c.subtype, value);
        });
    } else {
        value.hide();
    }

    pick.on('click', function () {
        jeedom.cmd.getSelectModal({cmd: {type: 'action'}}, function (result) {
            hidden.val(result.cmd.id);
            display.val(result.human);
            phValuePlaceholderFromSubType(result.cmd.subType, value);
        });
    });

    del.on('click', function () {
        row.remove();
    });

    row.append(display).append(hidden).append(pick).append(value).append(del);
    jQuery('#' + listId).append(row);
}

function phFillActions(listId, actions) {
    jQuery('#' + listId).empty();
    jQuery.each(actions || [], function (i, a) {
        phActionRow(listId, a);
    });
}

function phCollectActions(listId) {
    var actions = [];
    jQuery('#' + listId + ' .ph_action_row').each(function () {
        var cmd = jQuery(this).find('.ph_action_cmd').val();
        if (cmd) {
            actions.push({
                cmd: parseInt(cmd, 10),
                value: jQuery(this).find('.ph_action_value').val() || ''
            });
        }
    });
    return actions;
}

function phOpenModal(id) {
    jQuery('#ph_edit_id').val(id || 0);
    jQuery('#ph_name').val('');
    jQuery('#ph_object').val('0');
    jQuery('#ph_start').val('');
    jQuery('#ph_end').val('');
    jQuery('#ph_isEnable').prop('checked', true);
    jQuery('#ph_isVisible').prop('checked', true);
    jQuery('.ph_jour').prop('checked', false);
    jQuery('.ph_categorie').prop('checked', false);
    phFillActions('ph_actions_debut', []);
    phFillActions('ph_actions_fin', []);
    if (!id) {
        jQuery('#ph_modal').modal('show');
        return;
    }
    phAjax({action: 'get', id: id}, function (eq) {
        jQuery('#ph_name').val(eq.name);
        jQuery('#ph_object').val(eq.object_id || 0);
        jQuery('#ph_start').val(eq.heure_debut);
        jQuery('#ph_end').val(eq.heure_fin);
        jQuery('#ph_isEnable').prop('checked', eq.isEnable == 1);
        jQuery('#ph_isVisible').prop('checked', (eq.isVisible == 1));
        jQuery('.ph_jour').each(function () {
            jQuery(this).prop('checked', (eq.jours || []).indexOf(parseInt(jQuery(this).val(), 10)) !== -1);
        });
        var cats = eq.category || {};
        jQuery('.ph_categorie').each(function () {
            jQuery(this).prop('checked', cats[jQuery(this).val()] == 1);
        });
        phFillActions('ph_actions_debut', eq.actions_debut);
        phFillActions('ph_actions_fin', eq.actions_fin);
        jQuery('#ph_modal').modal('show');
    });
}

function phSave() {
    var jours = [];
    jQuery('.ph_jour:checked').each(function () {
        jours.push(parseInt(jQuery(this).val(), 10));
    });
    if (jQuery('#ph_name').val().trim() === '') {
        alert('Le nom de la programmation ne peut pas être vide');
        return;
    }
    if (!jQuery('#ph_start').val() || !jQuery('#ph_end').val()) {
        alert('Indiquez une heure de début et une heure de fin');
        return;
    }
    var categoriesCochees = [];
    jQuery('.ph_categorie:checked').each(function () {
        categoriesCochees.push(jQuery(this).val());
    });
    phAjax({
        action: 'save',
        id: jQuery('#ph_edit_id').val() || 0,
        name: jQuery('#ph_name').val(),
        object_id: jQuery('#ph_object').val(),
        isVisible: jQuery('#ph_isVisible').is(':checked') ? 1 : 0,
        categories: JSON.stringify(categoriesCochees),
        jours: JSON.stringify(jours),
        heure_debut: jQuery('#ph_start').val(),
        heure_fin: jQuery('#ph_end').val(),
        actions_debut: JSON.stringify(phCollectActions('ph_actions_debut')),
        actions_fin: JSON.stringify(phCollectActions('ph_actions_fin')),
        isEnable: jQuery('#ph_isEnable').is(':checked') ? 1 : 0
    }, function () {
        jQuery('#ph_modal').modal('hide');
        window.location.reload();
    });
}

function phExec(action, id) {
    phAjax({action: action, id: id}, function () {
        window.location.reload();
    });
}

jQuery(function () {
    phLoadCommands();

    jQuery('#ph_add').on('click', function () {
        phOpenModal(0);
    });

    jQuery('#ph_save').on('click', phSave);

    jQuery('.ph_add_action').on('click', function () {
        phActionRow(jQuery(this).data('list'), {});
    });

    jQuery('#ph_list')
        .on('click', '.ph-edit', function () {
            phOpenModal(jQuery(this).closest('.ph-card').data('id'));
        })
        .on('click', '.ph-start', function () {
            phExec('start', jQuery(this).closest('.ph-card').data('id'));
        })
        .on('click', '.ph-stop', function () {
            phExec('stop', jQuery(this).closest('.ph-card').data('id'));
        })
        .on('click', '.ph-remove', function () {
            if (confirm('Supprimer cette programmation ?')) {
                phExec('remove', jQuery(this).closest('.ph-card').data('id'));
            }
        })
        .on('change', '.ph_enable', function () {
            var card = jQuery(this).closest('.ph-card');
            phAjax({
                action: 'toggle',
                id: card.data('id'),
                isEnable: jQuery(this).is(':checked') ? 1 : 0
            }, function () {
                window.location.reload();
            });
        });
});
</script>
