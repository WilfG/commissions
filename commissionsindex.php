<?php
/* Copyright (C) 2001-2005  Rodolphe Quiedeville    <rodolphe@quiedeville.org>
 * Copyright (C) 2004-2015  Laurent Destailleur     <eldy@users.sourceforge.net>
 * Copyright (C) 2005-2012  Regis Houssin           <regis.houssin@inodbox.com>
 * Copyright (C) 2015       Jean-François Ferry     <jfefe@aternatik.fr>
 * Copyright (C) 2024       Frédéric France         <frederic.france@free.fr>
 * Copyright (C) 2026		SuperAdmin
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 *	\file       commissions/commissionsindex.php
 *	\ingroup    commissions
 *	\brief      Home page of commissions top menu
 */

// Load Dolibarr environment
$res = 0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include str_replace("..", "", $_SERVER["CONTEXT_DOCUMENT_ROOT"])."/main.inc.php";
}
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1;
$j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) {
	$res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
}
// Try main.inc.php using relative path
if (!$res && file_exists("../main.inc.php")) {
	$res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}
/**
 * The main.inc.php has been included so the following variable are now defined:
 * @var Conf $conf
 * @var DoliDB $db
 * @var HookManager $hookmanager
 * @var Translate $langs
 * @var User $user
 */
include_once DOL_DOCUMENT_ROOT.'/core/class/html.formfile.class.php';

// Load translation files required by the page
$langs->loadLangs(array("commissions@commissions"));

$action = GETPOST('action', 'aZ09');

$now = dol_now();
$max = getDolGlobalInt('MAIN_SIZE_SHORTLIST_LIMIT', 5);

// Security check - Protection if external user
$socid = GETPOSTINT('socid');
if (!empty($user->socid) && $user->socid > 0) {
	$action = '';
	$socid = $user->socid;
}

// Initialize a technical object to manage hooks. Note that conf->hooks_modules contains array
//$hookmanager->initHooks(array($object->element.'index'));

// Security check (enable the most restrictive one)
//if ($user->socid > 0) accessforbidden();
//if ($user->socid > 0) $socid = $user->socid;
//if (!isModEnabled('commissions')) {
//	accessforbidden('Module not enabled');
//}
//if (! $user->hasRight('commissions', 'myobject', 'read')) {
//	accessforbidden();
//}
//restrictedArea($user, 'commissions', 0, 'commissions_myobject', 'myobject', '', 'rowid');
//if (empty($user->admin)) {
//	accessforbidden('Must be admin');
//}

$timestamp = dol_now();
$currentDate = dol_getdate($timestamp);
$currentYear = $currentDate['year'];
$currentMonth = $currentDate['mon'];
$nextMonth = $currentMonth == 12 ? dol_get_first_day($currentYear + 1, 1) : dol_get_first_day($currentYear, $currentMonth + 1);
$dateStartMonth = $db->escape($db->idate(dol_get_first_day($currentYear, $currentMonth)));
$dateStartNextMonth = $db->escape($db->idate($nextMonth));
$dateStartYear = $db->escape($db->idate(dol_get_first_day($currentYear, 1)));
$dateStartNextYear = $db->escape($db->idate(dol_get_first_day($currentYear + 1, 1)));

/*
 * Actions
 */
// Summary bloc
$sqlDashboardStats = "SELECT SUM(CASE WHEN c.date_creation >= '" . $dateStartMonth . "' AND c.date_creation < '" . $dateStartNextMonth . "' THEN c.amount ELSE 0 END) AS amount_month";
$sqlDashboardStats .= ", SUM(CASE WHEN c.date_creation >= '" . $dateStartYear . "' AND c.date_creation < '" . $dateStartNextYear . "' THEN c.amount ELSE 0 END) AS amount_year";
$sqlDashboardStats .= ", SUM(CASE WHEN c.date_creation >= '" . $dateStartMonth . "' AND c.date_creation < '" . $dateStartNextMonth . "' THEN 1 ELSE 0 END) AS count_month";
$sqlDashboardStats .= ", COUNT(DISTINCT CASE WHEN c.date_creation >= '" . $dateStartMonth . "' AND c.date_creation < '" . $dateStartNextMonth . "' THEN c.fk_user ELSE 0 END) AS salespeople_month";
$sqlDashboardStats .= " FROM " . MAIN_DB_PREFIX . "commissions_commissionsobjectif AS c";
$sqlDashboardStats .= " INNER JOIN " . MAIN_DB_PREFIX . "facture AS f ON f.rowid = c.fk_facture";
$sqlDashboardStats .= " WHERE f.entity IN (" . getEntity('facture') . ") AND c.status <> 9";

$resqlDashboardStats = $db->query($sqlDashboardStats);

if (!$resqlDashboardStats) {
	dol_print_error($db);
}

$resqlDashboardStats = $db->fetch_object($resqlDashboardStats);
$amountMonth = (float) $resqlDashboardStats->amount_month;
$amountYear = (float) $resqlDashboardStats->amount_year;
$countMonth = (int) $resqlDashboardStats->count_month;
$salespeopleMonth = (int) $resqlDashboardStats->salespeople_month;

// Recents commission board
$sqlDashboardRecents = "SELECT c.rowid, c.date_creation, c.amount, c.fk_facture, c.fk_user, f.ref AS invoice_ref, u.firstname, u.lastname";
$sqlDashboardRecents .= " FROM ". MAIN_DB_PREFIX . "commissions_commissionsobjectif AS c";
$sqlDashboardRecents .= " INNER JOIN ". MAIN_DB_PREFIX ."facture AS f ON f.rowid = c.fk_facture";
$sqlDashboardRecents .= " LEFT JOIN ". MAIN_DB_PREFIX . "user AS u ON u.rowid = c.fk_user AND u.entity IN (" . getEntity('user') . ")";
$sqlDashboardRecents .= " WHERE f.entity IN (" . getEntity('facture') . ") AND c.status <> 9";
$sqlDashboardRecents .= " ORDER BY c.date_creation DESC, c.rowid DESC";
$sqlDashboardRecents .= $db->plimit(10, 1);

$resqlDashboardRecents = $db->query($sqlDashboardRecents);
if (!$sqlDashboardRecents) {
	dol_print_error($db);
}


/*
 * View
 */

$form = new Form($db);
$formfile = new FormFile($db);

llxHeader("", $langs->trans("DashboardCommission"), '', '', 0, 0, '', '', '', 'mod-commissions page-index');

print load_fiche_titre($langs->trans("DashboardCommission"), '', 'commissions.png@commissions');

print '<div class="fichecenter"><div class="fichethirdleft">'; ?>
<table class="tagtable liste" id="we-recommend-always-adding-a-unique-identifier" >

	<!-- Table header -->
	<thead>
		<tr class="liste_titre">
			<th class="wrapcolumntitle left liste_titre" data-col="ProductRef " colspan="2" title="<?php echo dol_escape_htmltag($langs->trans('ProductRef')); ?>"><?php echo "Synthese" ?></th>
		</tr>
	</thead>

	<tbody>
		<!-- Data lines -->
		<tr class="oddeven">
			<td class="left" data-col="ProductRef" >Montant des commissions du mois</td> <td><?=  $amountMonth ?></td>
		</tr>
		<tr class="oddeven">
			<td class="left" data-col="ProductRef" >Montant des commissions de l'annee</td><td><?=  $amountYear ?></td>
		</tr>
		<tr class="oddeven">
				<td class="left" data-col="qty" >Commissions generees ce mois</td> <td> <?= $countMonth ?></td>
		</tr>
		<tr class="oddeven">
			<td class="left" data-col="qty" >Commerciaux commissionnes ce mois</td> <td> <?= $salespeopleMonth  ?></td>
		</tr>
		
	</tbody>

	

</table>

<?php


/* BEGIN MODULEBUILDER DRAFT MYOBJECT
// Draft MyObject
if (isModEnabled('commissions') && $user->hasRight('commissions', 'read')) {
	$langs->load("orders");

	$sql = "SELECT c.rowid, c.ref, c.ref_client, c.total_ht, c.tva as total_tva, c.total_ttc, s.rowid as socid, s.nom as name, s.client, s.canvas";
	$sql.= ", s.code_client";
	$sql.= " FROM ".$db->prefix()."commande as c";
	$sql.= ", ".$db->prefix()."societe as s";
	$sql.= " WHERE c.fk_soc = s.rowid";
	$sql.= " AND c.fk_statut = 0";
	$sql.= " AND c.entity IN (".getEntity('commande').")";
	if ($socid)	$sql.= " AND c.fk_soc = ".((int) $socid);

	$resql = $db->query($sql);
	if ($resql)
	{
		$total = 0;
		$num = $db->num_rows($resql);

		print '<table class="noborder centpercent">';
		print '<tr class="liste_titre">';
		print '<th colspan="3">'.$langs->trans("DraftMyObjects").($num?'<span class="badge marginleftonlyshort">'.$num.'</span>':'').'</th></tr>';

		$var = true;
		if ($num > 0)
		{
			$i = 0;
			while ($i < $num)
			{

				$obj = $db->fetch_object($resql);
				print '<tr class="oddeven"><td class="nowrap">';

				$myobjectstatic->id=$obj->rowid;
				$myobjectstatic->ref=$obj->ref;
				$myobjectstatic->ref_client=$obj->ref_client;
				$myobjectstatic->total_ht = $obj->total_ht;
				$myobjectstatic->total_tva = $obj->total_tva;
				$myobjectstatic->total_ttc = $obj->total_ttc;

				print $myobjectstatic->getNomUrl(1);
				print '</td>';
				print '<td class="nowrap">';
				print '</td>';
				print '<td class="right" class="nowrap">'.price($obj->total_ttc).'</td></tr>';
				$i++;
				$total += $obj->total_ttc;
			}
			if ($total>0)
			{

				print '<tr class="liste_total"><td>'.$langs->trans("Total").'</td><td colspan="2" class="right">'.price($total)."</td></tr>";
			}
		}
		else
		{

			print '<tr class="oddeven"><td colspan="3" class="opacitymedium">'.$langs->trans("NoOrder").'</td></tr>';
		}
		print "</table><br>";

		$db->free($resql);
	}
	else
	{
		dol_print_error($db);
	}
}
END MODULEBUILDER DRAFT MYOBJECT */


print '</div><div class="fichetwothirdright">'; ?>

<table class="tagtable liste" id="we-recommend-always-adding-a-unique-identifier" >

	<!-- Table header -->
	<thead>
		<tr class="liste_titre">
			<th>Commission recentes</th>
			<th>Commercial</th>
			<th>Facture</th>
			<th>Montant</th>
		</tr>
	</thead>

	<tbody>
		<!-- Data lines -->
		 <?php
		  if($db->num_rows($resqlDashboardRecents) > 0) {; 
		   while($obj = $db->fetch_object($resqlDashboardRecents)){
			$salesperson = $obj->firstname . ' ' . $obj->lastname;
		  ?>
		<tr class="oddeven">
			<td class="left" data-col="ProductRef" >commission # <?= $obj->rowid ?></td> 
			<td><?= $salesperson ?></td>
			<td><?= $obj->invoice_ref ?></td>
			<td><?= $obj->amount ?></td>
		</tr>
		<?php
		 	}
		  }
		 ?>
	</tbody>

	

</table>

<?php


/* BEGIN MODULEBUILDER LASTMODIFIED MYOBJECT
// Last modified myobject
if (isModEnabled('commissions') && $user->hasRight('commissions', 'read')) {
	$sql = "SELECT s.rowid, s.ref, s.label, s.date_creation, s.tms";
	$sql.= " FROM ".$db->prefix()."commissions_myobject as s";
	$sql.= " WHERE s.entity IN (".getEntity($myobjectstatic->element).")";
	//if ($socid)	$sql.= " AND s.rowid = $socid";
	$sql .= " ORDER BY s.tms DESC";
	$sql .= $db->plimit($max, 0);

	$resql = $db->query($sql);
	if ($resql)
	{
		$num = $db->num_rows($resql);
		$i = 0;

		print '<table class="noborder centpercent">';
		print '<tr class="liste_titre">';
		print '<th colspan="2">';
		print $langs->trans("BoxTitleLatestModifiedMyObjects", $max);
		print '</th>';
		print '<th class="right">'.$langs->trans("DateModificationShort").'</th>';
		print '</tr>';
		if ($num)
		{
			while ($i < $num)
			{
				$objp = $db->fetch_object($resql);

				$myobjectstatic->id=$objp->rowid;
				$myobjectstatic->ref=$objp->ref;
				$myobjectstatic->label=$objp->label;
				$myobjectstatic->status = $objp->status;

				print '<tr class="oddeven">';
				print '<td class="nowrap">'.$myobjectstatic->getNomUrl(1).'</td>';
				print '<td class="right nowrap">';
				print "</td>";
				print '<td class="right nowrap">'.dol_print_date($db->jdate($objp->tms), 'day')."</td>";
				print '</tr>';
				$i++;
			}

			$db->free($resql);
		} else {
			print '<tr class="oddeven"><td colspan="3" class="opacitymedium">'.$langs->trans("None").'</td></tr>';
		}
		print "</table><br>";
	}
}
*/

print '</div></div>';

// End of page
llxFooter();
$db->close();
