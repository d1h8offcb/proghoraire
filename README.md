# Prog Horaire

## Installation (Jeedom)

Plugins → Gestion des plugins → Ajouter depuis une autre source → **GitHub**
- ID logique du plugin : `proghoraire`
- Dépôt GitHub : `d1h8offcb/proghoraire-`

Mises à jour : Plugins → Gestion des plugins → « Vérifier les mises à jour ». (plugin Jeedom)

Plugin Jeedom simple de programmation horaire :

- jours de fonctionnement (lundi à dimanche)
- heure de début et heure de fin
- une ou plusieurs actions à exécuter au début de la plage
- une ou plusieurs actions à exécuter à la fin de la plage
- plages pouvant traverser minuit (ex : 22:00 -> 06:00)

## Installation

1. Copiez le dossier `proghoraire` dans le répertoire `plugins/` de votre
   Jeedom (souvent `/var/www/html/plugins/`), par exemple :

   ```bash
   cd /var/www/html/plugins
   unzip proghoraire_1.0.0.zip
   chown -R www-data:www-data proghoraire
   ```

2. Rechargez l'interface, puis Plugins -> Gestion des plugins -> activez
   « Prog Horaire ».

3. Ouvrez le plugin : Plugins -> Programmation -> Prog Horaire.

## Fonctionnement

- Le plugin est appelé automatiquement toutes les minutes par Jeedom.
- À la minute exacte de début (si le jour est coché), les actions de début sont exécutées.
- À la minute exacte de fin, les actions de fin sont exécutées.
- Les boutons « Début » et « Fin » permettent de tester les actions immédiatement.
- Commandes créées par équipement : `Actif` (info binaire), `Prochaine exécution`
  (info texte), `Démarrer` et `Arrêter` (actions).

## Compatibilité

Jeedom >= 4.2. Aucune dépendance externe.
