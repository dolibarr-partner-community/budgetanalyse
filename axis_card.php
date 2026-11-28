<?php
/* Copyright (C) 2026		SuperAdmin
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 *    \file       htdocs/budgetanalyse/axis_card.php
 *    \ingroup    budgetanalyse
 *    \brief      Page to create/edit/view budget analysis axis
 */

// Load Dolibarr environment
$res = 0;
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include str_replace("..", "", $_SERVER["CONTEXT_DOCUMENT_ROOT"])."/main.inc.php";
}
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1;  // @phan-suppress-current-line DolibarrForbiddenFunctionPlugin
$j = strlen($tmp2) - 1;  // @phan-suppress-current-line DolibarrForbiddenFunctionPlugin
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
require_once DOL_DOCUMENT_ROOT . '/core/lib/functions.lib.php';
include_once DOL_DOCUMENT_ROOT.'/core/class/html.formcompany.class.php';
include_once DOL_DOCUMENT_ROOT.'/core/class/html.formfile.class.php';
dol_include_once('/budgetanalyse/class/axis.class.php');
dol_include_once('/budgetanalyse/class/allocation.class.php');
dol_include_once('/budgetanalyse/lib/budgetanalyse.lib.php');
dol_include_once('/budgetanalyse/lib/budgetanalyse_axis.lib.php');

// Load translation files required by the page
$langs->loadLangs(array("budgetanalyse@budgetanalyse"));

// Get parameters
$id = GETPOSTINT('id');
$ref = GETPOST('ref', 'alpha');
$action = GETPOST('action', 'aZ09');
$confirm = GETPOST('confirm', 'alpha');
$cancel = GETPOST('cancel');
$tab = GETPOST('tab', 'aZ09');
$backtopage = GETPOST('backtopage', 'alpha');
$backtopageforcancel = GETPOST('backtopageforcancel', 'alpha');
$optioncss = GETPOST('optioncss', 'aZ');

// Initialize technical objects
$object = new BudgetanalyseAxis($db);
$hookmanager->initHooks(array('budgetanalyse_axiscard', 'globalcard'));

// Fetch optionals attributes and labels
$extrafields = new ExtraFields($db);
$extrafields->fetch_name_optionals_label($object->table_element);

$search_array_options = $extrafields->getOptionalsFromPost($object->table_element, '', 'search_');

if (empty($action) && empty($id) && empty($ref)) {
	$action = 'view';
}

// Load object
include DOL_DOCUMENT_ROOT.'/core/actions_fetchobject.inc.php'; // Must be 'include', not 'include_once'.

$permissiontoread = $user->hasRight('budgetanalyse', 'axis', 'read');
$permissiontoadd = $user->hasRight('budgetanalyse', 'axis', 'write');
$permissiontodelete = $user->hasRight('budgetanalyse', 'axis', 'delete');

// Security check
if (!isModEnabled('budgetanalyse')) {
	accessforbidden('Module not enabled');
}
if (!$permissiontoread) {
	accessforbidden();
}

$upload_dir = $conf->budgetanalyse->multidir_output[isset($object->entity) ? $object->entity : 1];


/*
 * Actions
 */

$parameters = array();
$reshook = $hookmanager->executeHooks('doActions', $parameters, $object, $action);
if ($reshook < 0) {
	setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
}

if (empty($reshook)) {
	$backurlforlist = dol_buildpath('/budgetanalyse/axis_list.php', 1);

	if (empty($backtopage) || ($cancel && empty($id))) {
		if (empty($backtopage) || ($cancel && strpos($backtopage, '__ID__'))) {
			if (empty($id) && (($action != 'add' && $action != 'create') || $cancel)) {
				$backtopage = $backurlforlist;
			} else {
				$backtopage = dol_buildpath('/budgetanalyse/axis_card.php', 1).'?id='.((!empty($id) && $id > 0) ? $id : '__ID__');
			}
		}
	}

	$triggermodname = 'BUDGETANALYSE_AXIS_MODIFY';

	// Actions cancel, add, update, confirm_delete
	include DOL_DOCUMENT_ROOT.'/core/actions_addupdatedelete.inc.php';
	// Business rules (positive amount, date range, auto ref) are checked by BudgetanalyseAxis::create() and update()
}


/*
 * View
 */

$form = new Form($db);
$formfile = new FormFile($db);

$title = $langs->trans("BudgetAnalysisAxis");
if ($action == 'create') {
	$title = $langs->trans("NewBudgetAnalysisAxis");
}
$help_url = '';

llxHeader('', $title, $help_url, '', 0, 0, '', '', '', 'mod-budgetanalyse page-card');

// Part to create
if ($action == 'create') {
	if (empty($permissiontoadd)) {
		accessforbidden('NotEnoughPermissions', 0, 1);
	}

	print load_fiche_titre($langs->trans("NewBudgetAnalysisAxis"), '', $object->picto);

	print '<form method="POST" action="'.dolBuildUrl($_SERVER["PHP_SELF"]).'">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="action" value="add">';
	if ($backtopage) {
		print '<input type="hidden" name="backtopage" value="'.dolPrintHTMLForAttribute($backtopage).'">';
	}
	if ($backtopageforcancel) {
		print '<input type="hidden" name="backtopageforcancel" value="'.dolPrintHTMLForAttribute($backtopageforcancel).'">';
	}

	print dol_get_fiche_head(array(), '');

	print '<table class="border centpercent tableforfieldcreate">'."\n";

	// Ref (generated when the record is saved, shown for information)
	print '<tr><td class="titlefieldcreate">'.$langs->trans("Ref").'</td><td>';
	print dolPrintHTML($object->getNextNumRef());
	print '</td></tr>';

	// Label
	print '<tr><td>'.$langs->trans("Label").'</td><td>';
	print '<input type="text" class="flat minwidth300" name="label" value="'.dolPrintHTMLForAttribute(GETPOST('label', 'restricthtml')).'">';
	print '</td></tr>';

	// Description
	print '<tr><td class="tdtop">'.$langs->trans("Description").'</td><td>';
	print '<textarea class="flat centpercent" name="description" rows="'.ROWS_3.'">'.dolPrintHTMLForTextArea(GETPOST('description', 'restricthtml')).'</textarea>';
	print '</td></tr>';

	// Budget amount
	print '<tr><td class="fieldrequired">'.$langs->trans("BudgetAmount").'</td><td>';
	print '<input type="text" class="flat right width100" name="amount_ttc" value="'.dolPrintHTMLForAttribute(GETPOST('amount_ttc', 'alpha') ? GETPOST('amount_ttc', 'alpha') : '0').'">';
	print '</td></tr>';

	// Date start
	print '<tr><td>'.$langs->trans("BudgetanalyseDateStart").'</td><td>';
	print $form->selectDate((empty($object->date_start) ? '' : $object->date_start), 'date_start', 0, 0, 0, '', 1, 1);	// Keep the posted value when creation fails
	print '</td></tr>';

	// Date end
	print '<tr><td>'.$langs->trans("BudgetanalyseDateEnd").'</td><td>';
	print $form->selectDate((empty($object->date_end) ? '' : $object->date_end), 'date_end', 0, 0, 0, '', 1, 1);	// Keep the posted value when creation fails
	print '</td></tr>';

	// Status
	print '<tr><td>'.$langs->trans("Status").'</td><td>';
	print $form->selectarray('status', array(0 => $langs->trans('Disabled'), 1 => $langs->trans('Enabled')), GETPOSTINT('status') ? GETPOSTINT('status') : 1);
	print '</td></tr>';

	print '</table>'."\n";

	print dol_get_fiche_end();

	print $form->buttonsSaveCancel("Create");

	print '</form>';
}

// Part to edit record
if ($object->id > 0 && $action == 'edit') {
	print load_fiche_titre($langs->trans("BudgetAnalysisAxis"), '', $object->picto);

	print '<form method="POST" action="'.dolBuildUrl($_SERVER["PHP_SELF"]).'">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="action" value="update">';
	print '<input type="hidden" name="id" value="'.$object->id.'">';
	if ($backtopage) {
		print '<input type="hidden" name="backtopage" value="'.dolPrintHTMLForAttribute($backtopage).'">';
	}
	if ($backtopageforcancel) {
		print '<input type="hidden" name="backtopageforcancel" value="'.dolPrintHTMLForAttribute($backtopageforcancel).'">';
	}

	print dol_get_fiche_head();

	print '<table class="border centpercent tableforfieldedit">'."\n";

	// Ref (read-only)
	print '<tr><td class="titlefieldedit">'.$langs->trans("Ref").'</td><td>'.dolPrintHTML($object->ref).'</td></tr>';

	// Label
	print '<tr><td>'.$langs->trans("Label").'</td><td>';
	print '<input type="text" class="flat minwidth300" name="label" value="'.dolPrintHTMLForAttribute($object->label).'">';
	print '</td></tr>';

	// Description
	print '<tr><td class="tdtop">'.$langs->trans("Description").'</td><td>';
	print '<textarea class="flat centpercent" name="description" rows="'.ROWS_3.'">'.dolPrintHTMLForTextArea($object->description).'</textarea>';
	print '</td></tr>';

	// Budget amount
	print '<tr><td class="fieldrequired">'.$langs->trans("BudgetAmount").'</td><td>';
	print '<input type="text" class="flat right width100" name="amount_ttc" value="'.dolPrintHTMLForAttribute(price($object->amount_ttc, 0, '', 0, 0)).'">';
	print '</td></tr>';

	// Date start
	print '<tr><td>'.$langs->trans("BudgetanalyseDateStart").'</td><td>';
	print $form->selectDate($object->date_start, 'date_start', 0, 0, 0, '', 1, 1);
	print '</td></tr>';

	// Date end
	print '<tr><td>'.$langs->trans("BudgetanalyseDateEnd").'</td><td>';
	print $form->selectDate($object->date_end, 'date_end', 0, 0, 0, '', 1, 1);
	print '</td></tr>';

	// Status
	print '<tr><td>'.$langs->trans("Status").'</td><td>';
	print $form->selectarray('status', array(0 => $langs->trans('Disabled'), 1 => $langs->trans('Enabled')), $object->status);
	print '</td></tr>';

	print '</table>';

	print dol_get_fiche_end();

	print $form->buttonsSaveCancel();

	print '</form>';
}

// Part to show record
if ($object->id > 0 && (empty($action) || ($action != 'edit' && $action != 'create'))) {
	$formconfirm = '';

	// Confirmation to delete
	if ($action == 'delete' || ($conf->use_javascript_ajax && empty($conf->dol_use_jmobile))) {
		$formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('DeleteBudgetAnalysisAxis'), $langs->trans('ConfirmDeleteObject'), 'confirm_delete', '', 0, 'action-delete');
	}

	// Call Hook formConfirm
	$parameters = array('formConfirm' => $formconfirm);
	$reshook = $hookmanager->executeHooks('formConfirm', $parameters, $object, $action);
	if (empty($reshook)) {
		$formconfirm .= $hookmanager->resPrint;
	} elseif ($reshook > 0) {
		$formconfirm = $hookmanager->resPrint;
	}

	print $formconfirm;

	$head = budgetanalyseAxisPrepareHead($object);
	$tabKey = empty($tab) ? 'card' : $tab;

	print dol_get_fiche_head($head, $tabKey, $langs->trans("BudgetAnalysisAxis"), -1, $object->picto, 0, '', '', 0, '', 1);

	$linkback = '<a href="'.dol_buildpath('/budgetanalyse/axis_list.php', 1).'?restore_lastsearch_values=1">'.$langs->trans("BackToList").'</a>';

	dol_banner_tab($object, 'ref', $linkback, 1, 'ref', 'ref');

	print '<div class="fichecenter">';
	print '<div class="fichehalfleft">';
	print '<div class="underbanner clearboth"></div>';
	print '<table class="border centpercent tableforfield">'."\n";

	// Label
	print '<tr><td class="titlefield">'.$langs->trans("Label").'</td><td>'.dolPrintHTML($object->label).'</td></tr>';

	// Description
	print '<tr><td>'.$langs->trans("Description").'</td><td>'.dolPrintHTML($object->description).'</td></tr>';

	// Budget amount
	print '<tr><td>'.$langs->trans("BudgetAmount").'</td><td>'.price($object->amount_ttc).'</td></tr>';

	// Allocated (loaded once, remaining and completion are computed from it)
	$allocated = $object->getAllocatedAmount();
	print '<tr><td>'.$langs->trans("Allocated").'</td><td>'.price($allocated).'</td></tr>';

	// Remaining
	$remaining = (float) $object->amount_ttc - $allocated;
	print '<tr><td>'.$langs->trans("Remaining").'</td><td>'.price($remaining).'</td></tr>';

	// Completion percent
	$percent = (empty($object->amount_ttc) ? 0 : round(100 * $allocated / (float) $object->amount_ttc, 2));
	$barClass = ($percent >= 100) ? 'progress-bar-danger' : (($percent >= 80) ? 'progress-bar-warning' : 'progress-bar-success');
	$barWidth = min(100, $percent);
	print '<tr><td>'.$langs->trans("Completion").'</td><td>';
	print '<div class="progress" style="min-width: 200px; height: 20px;">';
	print '<div class="progress-bar '.$barClass.'" role="progressbar" style="width: '.$barWidth.'%;" aria-valuenow="'.(float) $percent.'" aria-valuemin="0" aria-valuemax="100">';
	print (float) $percent.'%';
	print '</div></div>';
	if ($percent > 100) {
		print ' <span class="error">('.$langs->trans("OverAllocated").')</span>';
	}
	print '</td></tr>';

	// Date start
	print '<tr><td>'.$langs->trans("BudgetanalyseDateStart").'</td><td>'.($object->date_start ? dol_print_date($object->date_start, 'day') : '').'</td></tr>';

	// Date end
	print '<tr><td>'.$langs->trans("BudgetanalyseDateEnd").'</td><td>'.($object->date_end ? dol_print_date($object->date_end, 'day') : '').'</td></tr>';

	// Status
	print '<tr><td>'.$langs->trans("Status").'</td><td>'.$object->getLibStatut(5).'</td></tr>';

	print '</table>';
	print '</div>';

	// Allocations tab content
	if ($tabKey == 'allocations') {
		print '<div class="fichehalfright">';
		$allocation = new BudgetanalyseAllocation($db);
		$allocations = $allocation->fetchByAxis($object->id);

		if (is_array($allocations) && count($allocations) > 0) {
			print '<div class="div-table-responsive">';
			print '<table class="noborder centpercent">';
			print '<tr class="liste_titre">';
			print '<td>'.$langs->trans("BudgetanalyseElement").'</td>';
			print '<td class="right">'.$langs->trans("AllocatedAmount").'</td>';
			print '<td>'.$langs->trans("Note").'</td>';
			print '<td class="center">'.$langs->trans("DateCreation").'</td>';
			print '</tr>';

			$supportedTypes = budgetanalyseGetSupportedElementTypes();
			foreach ($allocations as $alloc) {
				$elementLabel = isset($supportedTypes[$alloc->elementtype]) ? $langs->trans($supportedTypes[$alloc->elementtype]['label']) : $alloc->elementtype;

				print '<tr class="oddeven">';
				print '<td>'.dolPrintHTML($elementLabel).' '.budgetanalyseGetObjectLink($alloc->elementtype, $alloc->elementid).'</td>';
				print '<td class="right">'.price($alloc->amount_ttc).'</td>';
				print '<td>'.dolPrintHTML($alloc->note).'</td>';
				print '<td class="center">'.dol_print_date($db->jdate($alloc->date_creation), 'dayhour').'</td>';
				print '</tr>';
			}

			print '</table>';
			print '</div>';
		} else {
			print '<div class="opacitymedium">'.$langs->trans("NoBudgetAllocation").'</div>';
		}
		print '</div>';
	}

	print '</div>';

	print '<div class="clearboth"></div>';

	print dol_get_fiche_end();

	// Buttons for actions
	if ($action != 'edit' && $action != 'create') {
		print '<div class="tabsAction">'."\n";
		if ($permissiontoadd) {
			print dolGetButtonAction('', $langs->trans('Modify'), 'default', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=edit&token='.newToken(), '', $permissiontoadd);
		}
		if ($permissiontodelete) {
			print dolGetButtonAction($langs->trans("Delete"), $langs->trans("Delete"), 'delete', $_SERVER["PHP_SELF"].'?id='.$object->id.'&action=delete&token='.newToken(), 'action-delete-no-ajax', $permissiontodelete);
		}
		print '</div>'."\n";
	}
}

// End of page
llxFooter();
$db->close();
