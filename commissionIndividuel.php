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



/*
 * Actions
 */
 $sqlCommissionList = "SELECT c.rowid, c.amount, c.date_creation, c.commission_rate, c.fk_facture, c.fk_user, f.ref as invoice_ref";
 $sqlCommissionList .= " FROM ".MAIN_DB_PREFIX."commissions_commissionsobjectif c";
$sqlCommissionList .= " INNER JOIN ".MAIN_DB_PREFIX."facture f ON c.fk_facture = f.rowid";
$sqlCommissionList .= " INNER JOIN ".MAIN_DB_PREFIX."user u ON c.fk_user = u.rowid";
$sqlCommissionList .= " WHERE c.fk_user = ". GETPOST('id', 'int');
$sqlCommissionList .= " AND f.entity IN (" . getEntity('facture') . ")";
$sqlCommissionList .= " AND u.entity IN (" . getEntity('user') . ")";
$sqlCommissionList .= " AND c.status <> 9";

$resqlCommissionList = $db->query($sqlCommissionList);
if (!$resqlCommissionList) {
    dol_print_error($db);
}



/*
 * View
 */

$form = new Form($db);
$formfile = new FormFile($db);

llxHeader("", $langs->trans("DashboardCommissionIndividual"), '', '', 0, 0, '', '', '', 'mod-commissions page-index');

print load_fiche_titre($langs->trans("DashboardCommissionIndividual"), '', 'commissions.png@commissions');
 ?>
<div class="fichecenter">


<table class="tagtable liste" id="we-recommend-always-adding-a-unique-identifier" >

	<!-- Table header -->
	<thead>
		<tr class="liste_titre">
			<th>Date</th>
			<th>Facture</th>
			<th>Taux de commission</th>
			<th>Montant</th>
		</tr>
	</thead>

	<tbody>
		<!-- Data lines -->
		 <?php
		  if($db->num_rows($resqlCommissionList) > 0) {; 
		   while($obj = $db->fetch_object($resqlCommissionList)){
			
		  ?>
		<tr class="oddeven">
			<td class="left" data-col="ProductRef" > <?= $obj->date_creation ?></td> 
			<td><?= $obj->invoice_ref ?></td>
			<td><?= $obj->commission_rate ?></td>
			<td><?= $obj->amount ?></td>
		</tr>
		<?php
		 	}
		  }
		 ?>
	</tbody>

	

</table>


</div>';
<?php
// End of page
llxFooter();
$db->close();
