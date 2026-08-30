<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Chaînes françaises pour auth_emailapproval.
 *
 * @package    auth_emailapproval
 * @copyright  2026 Camaths
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['adminnotificationsubject'] = '{$a->sitename} : demande de compte à approuver';
$string['adminnotificationtext'] = 'L’adresse électronique d’une nouvelle demande de compte a été vérifiée.

Nom : {$a->fullname}
Identifiant : {$a->username}
Adresse électronique : {$a->email}

Examiner et approuver la demande : {$a->link}';
$string['alreadyapprovedmessage'] = 'Votre adresse électronique et votre compte ont déjà été approuvés. Vous pouvez maintenant vous connecter.';
$string['alreadyapprovedtitle'] = 'Compte déjà approuvé';
$string['approvalbusy'] = 'Cette demande est déjà en cours de traitement. Veuillez réessayer dans quelques secondes.';
$string['approvedemailfailed'] = 'Le compte est actif, mais le courriel de notification n’a pas pu être envoyé.';
$string['approvedsuccess'] = 'Le compte a été approuvé et l’utilisateur a été averti.';
$string['approvalnotready'] = 'Ce compte n’a pas achevé l’étape de vérification de l’adresse électronique ou se trouve dans un état incohérent.';
$string['approvalnotificationtext'] = 'Bonjour {$a->fullname},

Votre compte sur {$a->sitename} a été approuvé. Vous pouvez maintenant vous connecter :
{$a->link}';
$string['approvalnotificationsubject'] = '{$a->sitename} : votre compte a été approuvé';
$string['approvalrequestnotfound'] = 'Cette demande d’approbation n’existe plus.';
$string['approve'] = 'Approuver';
$string['auth_emailapprovaldescription'] = '<p>Auto-inscription par adresse électronique en deux étapes distinctes : l’utilisateur vérifie d’abord qu’il possède l’adresse, puis un administrateur approuve le compte avant son premier accès.</p><p>Le lien de vérification ne connecte jamais le compte en attente. Seuls les utilisateurs disposant de la capacité d’approbation peuvent lever la suspension temporaire.</p>';
$string['auth_emailapprovalnoemail'] = 'Le courriel de vérification n’a pas pu être envoyé.';
$string['auth_emailapprovalrecaptcha'] = 'Ajoute l’élément reCAPTCHA du site au formulaire d’auto-inscription, lorsque reCAPTCHA est configuré globalement.';
$string['auth_emailapprovalrecaptcha_key'] = 'Activer reCAPTCHA';
$string['awaitingapprovalmessage'] = 'Votre adresse électronique a été vérifiée. Votre compte attend maintenant l’approbation d’un administrateur. Vous recevrez un autre courriel lorsque l’accès sera activé.';
$string['emailconfirmedat'] = 'Adresse vérifiée';
$string['emailapproval:approve'] = 'Approuver les demandes de compte en attente';
$string['emailverificationsent'] = 'Un courriel de vérification a été envoyé à {$a}. Suivez son lien pour vérifier votre adresse. Votre compte devra ensuite être approuvé par un administrateur.';
$string['emailverificationrequiredtitle'] = 'Vérification de l’adresse requise';
$string['emailverificationtitle'] = 'Adresse électronique vérifiée';
$string['nopendingrequests'] = 'Aucune demande de compte vérifiée n’attend d’approbation.';
$string['pendingrequests'] = 'Approbations de comptes en attente';
$string['pendingrequestsdesc'] = 'Ces utilisateurs ont vérifié leur adresse électronique, mais ne peuvent pas se connecter avant l’approbation de leur compte.';
$string['pluginname'] = 'Auto-inscription par courriel avec approbation administrative';
$string['privacy:metadata:request'] = 'État temporaire conservé pendant qu’un compte auto-inscrit attend la vérification de son adresse ou l’approbation administrative.';
$string['privacy:metadata:request:timeconfirmed'] = 'Date et heure de vérification de l’adresse électronique.';
$string['privacy:metadata:request:timecreated'] = 'Date et heure de création de la demande de compte.';
$string['privacy:metadata:request:userid'] = 'Utilisateur dont le compte attend une vérification ou une approbation.';
$string['privacy:path'] = 'Demande d’approbation de compte';
