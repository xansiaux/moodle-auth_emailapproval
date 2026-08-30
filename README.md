# Moodle self-registration with admin approval (`auth_emailapproval`)

Self-registration authentication plugin for Moodle 5.2 (PHP 8.4): users
register themselves, confirm their email address, and the account stays
suspended until an administrator approves it from a protected admin page.
Drop-in replacement for the abandoned `auth_emailadmin` plugin.
Licensed GPL-3.0-or-later. Documentation in French below.

---

# Auto-inscription Moodle avec approbation administrative

`auth_emailapproval` fournit le workflow suivant pour Moodle 5.2 :

1. l'utilisateur remplit le formulaire d'auto-inscription ;
2. Moodle lui envoie le lien standard de vérification de l'adresse ;
3. le lien marque l'adresse comme vérifiée, mais suspend immédiatement le
   compte ;
4. l'administrateur principal reçoit une notification et approuve la demande
   depuis une page protégée de l'administration ;
5. la suspension est levée et l'utilisateur reçoit le lien de connexion.

Le lien envoyé à l'administrateur n'est pas un jeton d'approbation. Il ouvre
une page qui exige une session Moodle autorisée ; l'action d'approbation est
envoyée en `POST` avec le `sesskey` Moodle.

## Compatibilité ciblée

- Moodle 5.2, à partir de la version interne `2026042000` ;
- PHP 8.4, qui est la version de la cible de production ;
- arborescence Moodle 5.2 avec répertoire Web `public/`.

La recette fonctionnelle complète a été exécutée sur un clone isolé de la
cible le 25/08/2026, puis sur la production ; le plugin conserve néanmoins
la mention bêta dans `version.php`.

## Validation hors production

La version 0.1.0 a été contrôlée avec le code exact de Moodle
`5.2.2+ (Build: 20260818)` :

- syntaxe de tous les fichiers PHP et standard de codage Moodle sans écart ;
- schéma XMLDB valide et installation complète sur une base vierge ;
- 12 tests PHPUnit et 40 assertions sur les états, les droits, les courriels et
  l'interface de confidentialité ;
- recette avec navigateur : compte bloqué avant approbation, page refusée à un
  utilisateur ordinaire, trois courriels capturés, approbation par
  l'administrateur puis connexion réussie.

Le banc local utilisait PostgreSQL 18 et PHP 8.5. Les avertissements de
dépréciation venaient du cœur Moodle, dont cette branche cible PHP 8.4. La
recette finale a donc été refaite sur un clone de la cible de production
(PHP 8.4, MariaDB 11.8.6) avant l'activation publique du 25/08/2026.

## Installation prévue

Le contenu de ce répertoire doit être placé dans :

```text
/var/www/html/moodle/public/auth/emailapproval
```

L'installation en production devra aussi ajouter ce répertoire à la liste
explicite des plugins conservés par `moodle-auto-update.sh`. Sans cette
adaptation, le contrôle des fichiers non suivis interrompra les mises à jour
automatiques.

Après l'installation et la mise à niveau Moodle, il faut :

1. activer le plugin dans la gestion des méthodes d'authentification ;
2. le choisir comme méthode d'auto-inscription ;
3. vérifier l'adresse et le nom du contact de support ;
4. exécuter une recette avec une adresse de test, de la création du compte
   jusqu'à la première connexion après approbation.

Aucune de ces opérations ne doit être exécutée sur la production sans dump de
la base, snapshot du CT et autorisation explicite.
