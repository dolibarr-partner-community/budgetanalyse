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
 *    \file       htdocs/budgetanalyse/element_budget.php
 *    \ingroup    budgetanalyse
 *    \brief      Generic tab on any supported element to manage budget allocations
 *                Parameters: elementtype (value of $object->element), id (rowid of the object)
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
dol_include_once('/budgetanalyse/class/axis.class.php');
dol_include_once('/budgetanalyse/class/allocation.class.php');
dol_include_once('/budgetanalyse/lib/budgetanalyse.lib.php');

// Load translation files required by the page
$langs->loadLangs(array("budgetanalyse@budgetanalyse", "bills", "orders", "propal", "expensereport"));

// Get parameters
$id = GETPOSTINT('id');
$elementtype = GETPOST('elementtype', 'aZ09');
$action = GETPOST('action', 'aZ09');
$confirm = GETPOST('confirm', 'alpha');
$cancel = GETPOST('cancel');

$permissiontoread = $user->hasRight('budgetanalyse', 'allocation', 'read');
$permissiontowrite = $user->hasRight('budgetanalyse', 'allocation', 'write');

// Security check on the module, before loading anything
if (!isModEnabled('budgetanalyse')) {
	accessforbidden('Module not enabled');
}
if (!$permissiontoread) {
	accessforbidden();
}

// Validate elementtype
if (!budgetanalyseIsElementTypeSupported($elementtype)) {
	accessforbidden('Unsupported element type: '.$elementtype);
}
$supportedTypes = budgetanalyseGetSupportedElementTypes();
$typeinfo = $supportedTypes[$elementtype];

// Load the linked object generically
$object = fetchObjectByElement($id, $elementtype);
if (!is_object($object) || $object->id <= 0) {
	accessforbidden('Object not found');
}

// Security check on the linked object: same check as its own card, so the user can only see objects he is allowed to read
restrictedArea($user, $typeinfo['features'], $object->id, $typeinfo['tableandshare'], $typeinfo['feature2']);

// Initialize technical objects
$extrafields = new ExtraFields($db);
$hookmanager->initHooks(array('budgetanalyse_element_budget'));

// Object date for range checking
$objectDate = budgetanalyseGetObjectDate($elementtype, $id, $object);
if (empty($objectDate)) {
	$objectDate = !empty($object->date_creation) ? $object->date_creation : dol_now();
}

// Object amount
$objectAmount = budgetanalyseGetObjectAmount($elementtype, $id, 'total_ht', $object);
$objectTTC = budgetanalyseGetObjectAmount($elementtype, $id, 'total_ttc', $object);


/*
 * Actions
 */

$parameters = array('elementtype' => $elementtype, 'elementid' => $id);
$reshook = $hookmanager->executeHooks('doActions', $parameters, $object, $action);
if ($reshook < 0) {
	setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
}

if (empty($reshook)) {
	// Add allocation
	if ($action == 'add_allocation' && $permissiontowrite) {
		$fk_axis = GETPOSTINT('fk_axis');
		$amount = (float) price2num(GETPOST('amount', 'alpha'));
		$note = GETPOST('note', 'restricthtml');

		$error = 0;

		if ($fk_axis <= 0) {
			setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("BudgetAnalysisAxis")), null, 'errors');
			$error++;
		}
		if ($amount <= 0) {
			setEventMessages($langs->trans("ErrorFieldMustBePositive", $langs->transnoentitiesnoconv("AllocatedAmount")), null, 'errors');
			$error++;
		}

		// Block if total allocations on this element would exceed the object TTC
		if (!$error && $objectTTC > 0) {
			$allocationTmp = new BudgetanalyseAllocation($db);
			$alreadyAllocated = $allocationTmp->getAllocatedAmountByElement($elementtype, $id);
			if (($alreadyAllocated + $amount) > $objectTTC) {
				setEventMessages($langs->trans("ErrorAllocationExceedsObjectTTC", price($alreadyAllocated + $amount), price($objectTTC), price($alreadyAllocated)), null, 'errors');
				$error++;
			}
		}

		if (!$error) {
			// Fetch axis and validate
			$axis = new BudgetanalyseAxis($db);
			$resultFetch = $axis->fetch($fk_axis);
			if ($resultFetch <= 0) {
				setEventMessages($langs->trans("ErrorRecordNotFound"), null, 'errors');
				$error++;
			} else {
				// Check axis is enabled
				if ($axis->status != BudgetanalyseAxis::STATUS_ENABLED) {
					setEventMessages($langs->trans("ErrorAxisNotEnabled"), null, 'errors');
					$error++;
				}
				// Check object date is within axis date range
				if (!$axis->isDateInRange($objectDate)) {
					setEventMessages($langs->trans("ErrorObjectDateOutOfAxisRange", dol_print_date($objectDate, 'day'), dol_print_date($axis->date_start, 'day'), dol_print_date($axis->date_end, 'day')), null, 'errors');
					$error++;
				}
				// Check budget not exceeded (warning, not blocking)
				$allocated = $axis->getAllocatedAmount();
				$remaining = (float) $axis->amount_ttc - $allocated;
				if ($amount > $remaining && $remaining >= 0) {
					setEventMessages($langs->trans("WarningOverAllocation", price($amount), $axis->ref, price($remaining)), null, 'warnings');
				}
			}
		}

		if (!$error) {
			$allocation = new BudgetanalyseAllocation($db);
			$allocation->fk_axis = $fk_axis;
			$allocation->elementtype = $elementtype;
			$allocation->elementid = $id;
			$allocation->amount_ttc = $amount;
			$allocation->note = $note;
			$allocation->entity = $object->entity ?? $conf->entity;

			$resultCreate = $allocation->create($user);
			if ($resultCreate > 0) {
				setEventMessages($langs->trans("BudgetAllocationAdded"), null, 'mesgs');
				header("Location: ".$_SERVER["PHP_SELF"].'?elementtype='.urlencode($elementtype).'&id='.$id);
				exit;
			} else {
				setEventMessages($allocation->error, $allocation->errors, 'errors');
			}
		}
	}

	// Delete allocation
	if ($action == 'confirm_delete_allocation' && $confirm == 'yes' && $permissiontowrite) {
		$allocationid = GETPOSTINT('allocationid');
		$allocation = new BudgetanalyseAllocation($db);
		$resultFetch = $allocation->fetch($allocationid);
		if ($resultFetch > 0 && $allocation->elementtype == $elementtype && $allocation->elementid == $id) {
			$resultDelete = $allocation->delete($user);
			if ($resultDelete > 0) {
				setEventMessages($langs->trans("BudgetAllocationDeleted"), null, 'mesgs');
			} else {
				setEventMessages($allocation->error, $allocation->errors, 'errors');
			}
		}
		header("Location: ".$_SERVER["PHP_SELF"].'?elementtype='.urlencode($elementtype).'&id='.$id);
		exit;
	}
}


/*
 * View
 */

$form = new Form($db);

$elementLabel = $langs->trans($typeinfo['label']);

$title = $langs->trans("BudgetAnalysis");
$help_url = '';

llxHeader('', $title, $help_url, '', 0, 0, '', '', '', 'mod-budgetanalyse page-element-budget');

// Show existing allocations for this element
$allocation = new BudgetanalyseAllocation($db);
$allocations = $allocation->fetchByElement($elementtype, $id);
$totalAllocated = 0;
$axisIdsOfAllocations = array();
if (is_array($allocations)) {
	foreach ($allocations as $alloc) {
		$totalAllocated += (float) $alloc->amount_ttc;
		$axisIdsOfAllocations[] = (int) $alloc->fk_axis;
	}
}

// Load in one query the axes used by the allocations of this element and the enabled axes, with their allocated amount
$axisstatic = new BudgetanalyseAxis($db);
$axes = array();
$allocatedByAxis = array();
$sql = "SELECT ".$axisstatic->getFieldList('t');
$sql .= ", (SELECT COALESCE(SUM(a.amount_ttc), 0) FROM ".$db->prefix()."budgetanalyse_allocation as a";
$sql .= " WHERE a.fk_axis = t.rowid AND a.entity IN (".getEntity('budgetanalyse_allocation').")) as allocated";
$sql .= " FROM ".$db->prefix().$axisstatic->table_element." as t";
$sql .= " WHERE t.entity IN (".getEntity($axisstatic->element).")";
$sql .= " AND (t.status = ".((int) BudgetanalyseAxis::STATUS_ENABLED);
if (count($axisIdsOfAllocations) > 0) {
	$sql .= " OR t.rowid IN (".$db->sanitize(implode(',', $axisIdsOfAllocations)).")";
}
$sql .= ")";
$sql .= $db->order('t.ref', 'ASC');
$resql = $db->query($sql);
if ($resql) {
	while ($obj = $db->fetch_object($resql)) {
		$axisTmp = new BudgetanalyseAxis($db);
		$axisTmp->setVarsFromFetchObj($obj);
		$axes[$axisTmp->id] = $axisTmp;
		$allocatedByAxis[$axisTmp->id] = (float) $obj->allocated;
	}
	$db->free($resql);
} else {
	dol_print_error($db);
}

// Tabs and banner of the linked object, as on its own card
$head = array();
require_once DOL_DOCUMENT_ROOT.$typeinfo['headlib'];
$headfunction = $typeinfo['headfunction'];
if (function_exists($headfunction)) {
	$head = $headfunction($object);
}
print dol_get_fiche_head($head, 'budgetanalyse', $elementLabel, -1, $object->picto);

// Confirmation to delete an allocation
if ($action == 'delete_allocation' && $permissiontowrite) {
	print $form->formconfirm(dolBuildUrl($_SERVER["PHP_SELF"], ['elementtype' => $elementtype, 'id' => $id, 'allocationid' => GETPOSTINT('allocationid')]), $langs->trans('DeleteBudgetAllocation'), $langs->trans('ConfirmDeleteObject'), 'confirm_delete_allocation', '', 0, 1);
}

$linkback = '<a href="'.DOL_URL_ROOT.$typeinfo['listurl'].'?restore_lastsearch_values=1">'.$langs->trans("BackToList").'</a>';
dol_banner_tab($object, 'ref', $linkback, 1, 'ref', 'ref');

// Object info summary
print '<div class="fichecenter">';
print '<div class="fichehalfleft">';
print '<div class="underbanner clearboth"></div>';
print '<table class="border centpercent tableforfield">';
print '<tr><td class="titlefield">'.$langs->trans("ObjectDate").'</td><td>'.dol_print_date($objectDate, 'day').'</td></tr>';
if ($objectAmount > 0) {
	print '<tr><td>'.$langs->trans("TotalHT").'</td><td>'.price($objectAmount).'</td></tr>';
}
if ($objectTTC > 0) {
	print '<tr><td>'.$langs->trans("BudgetanalyseTotalTTC").'</td><td>'.price($objectTTC).'</td></tr>';
}
print '<tr><td>'.$langs->trans("TotalAllocated").'</td><td>'.price($totalAllocated).'</td></tr>';
if ($objectTTC > 0) {
	$remainingTTC = $objectTTC - $totalAllocated;
	$remainingClass = ($remainingTTC < 0) ? 'error' : '';
	print '<tr><td class="'.$remainingClass.'">'.$langs->trans("TotalNotAllocated").' ('.$langs->trans("BudgetanalyseTotalTTC").')</td><td class="right '.$remainingClass.'">'.price($remainingTTC).'</td></tr>';
} elseif ($objectAmount > 0) {
	print '<tr><td>'.$langs->trans("TotalNotAllocated").'</td><td>'.price($objectAmount - $totalAllocated).'</td></tr>';
}
print '</table>';
print '</div>';
print '</div>';

print '<div class="clearboth"></div>';

// List of existing allocations
if (is_array($allocations) && count($allocations) > 0) {
	print '<h3>'.$langs->trans("ExistingBudgetAllocations").'</h3>';
	print '<div class="div-table-responsive">';
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre">';
	print '<td>'.$langs->trans("BudgetAnalysisAxis").'</td>';
	print '<td class="right">'.$langs->trans("AllocatedAmount").'</td>';
	print '<td>'.$langs->trans("Note").'</td>';
	print '<td class="center">'.$langs->trans("DateCreation").'</td>';
	if ($permissiontowrite) {
		print '<td class="center">'.$langs->trans("Action").'</td>';
	}
	print '</tr>';

	foreach ($allocations as $alloc) {
		print '<tr class="oddeven">';
		print '<td>'.(isset($axes[$alloc->fk_axis]) ? $axes[$alloc->fk_axis]->getNomUrl(1) : '').'</td>';
		print '<td class="right">'.price($alloc->amount_ttc).'</td>';
		print '<td>'.dolPrintHTML($alloc->note).'</td>';
		print '<td class="center">'.dol_print_date($db->jdate($alloc->date_creation), 'dayhour').'</td>';
		if ($permissiontowrite) {
			print '<td class="center">';
			print '<a href="'.dolBuildUrl($_SERVER["PHP_SELF"], ['elementtype' => $elementtype, 'id' => $id, 'action' => 'delete_allocation', 'allocationid' => $alloc->id, 'token' => newToken()]).'">'.img_delete().'</a>';
			print '</td>';
		}
		print '</tr>';
	}

	print '</table>';
	print '</div>';
	print '<br>';
}

// Form to add new allocation
if ($permissiontowrite) {
	print '<h3>'.$langs->trans("AddBudgetAllocation").'</h3>';

	// Enabled axes whose date range includes the object date (loaded above)
	$availableAxes = array();
	foreach ($axes as $axisTmp) {
		if ($axisTmp->status == BudgetanalyseAxis::STATUS_ENABLED && $axisTmp->isDateInRange($objectDate)) {
			$availableAxes[$axisTmp->id] = $axisTmp;
		}
	}

	if (count($availableAxes) > 0) {
		print '<form method="POST" action="'.dolBuildUrl($_SERVER["PHP_SELF"]).'">';
		print '<input type="hidden" name="token" value="'.newToken().'">';
		print '<input type="hidden" name="action" value="add_allocation">';
		print '<input type="hidden" name="elementtype" value="'.dolPrintHTMLForAttribute($elementtype).'">';
		print '<input type="hidden" name="id" value="'.$id.'">';

		print '<div class="div-table-responsive">';
		print '<table class="noborder centpercent">';
		print '<tr class="liste_titre">';
		print '<td>'.$langs->trans("BudgetAnalysisAxis").'</td>';
		print '<td class="right">'.$langs->trans("AllocatedAmount").'</td>';
		print '<td>'.$langs->trans("Note").'</td>';
		print '</tr>';

		print '<tr class="oddeven">';
		print '<td>';
		$axisOptions = array();
		foreach ($availableAxes as $axisItem) {
			$allocatedAxis = $allocatedByAxis[$axisItem->id];
			$remainingAxis = (float) $axisItem->amount_ttc - $allocatedAxis;
			$axisOptions[$axisItem->id] = $axisItem->ref.' - '.dol_trunc($axisItem->label, 30).' ('.price($remainingAxis).' '.$langs->trans("RemainingShort").')';
		}
		print $form->selectarray('fk_axis', $axisOptions, GETPOSTINT('fk_axis'), 1, 0, 0, '', 0, 0, 0, '', 'maxwidth400');
		print '</td>';

		print '<td class="right"><input type="text" class="flat right width100" name="amount" value="'.dolPrintHTMLForAttribute(GETPOST('amount', 'alpha')).'"></td>';
		print '<td><input type="text" class="flat minwidth200" name="note" value="'.dolPrintHTMLForAttribute(GETPOST('note', 'restricthtml')).'"></td>';
		print '</tr>';

		print '</table>';
		print '</div>';

		// Show details of available axes
		print '<br><table class="noborder centpercent">';
		print '<tr class="liste_titre">';
		print '<td>'.$langs->trans("Axis").'</td>';
		print '<td class="right">'.$langs->trans("Budget").'</td>';
		print '<td class="right">'.$langs->trans("Allocated").'</td>';
		print '<td class="right">'.$langs->trans("Remaining").'</td>';
		print '<td class="center">'.$langs->trans("Completion").'</td>';
		print '</tr>';
		foreach ($availableAxes as $axisItem) {
			$allocatedAxis = $allocatedByAxis[$axisItem->id];
			$remainingAxis = (float) $axisItem->amount_ttc - $allocatedAxis;
			$percentAxis = (empty($axisItem->amount_ttc) ? 0 : round(100 * $allocatedAxis / (float) $axisItem->amount_ttc, 2));
			$barClass = ($percentAxis >= 100) ? 'progress-bar-danger' : (($percentAxis >= 80) ? 'progress-bar-warning' : 'progress-bar-success');

			print '<tr class="oddeven">';
			print '<td>'.$axisItem->getNomUrl(1).'</td>';
			print '<td class="right">'.price($axisItem->amount_ttc).'</td>';
			print '<td class="right">'.price($allocatedAxis).'</td>';
			print '<td class="right">'.price($remainingAxis).'</td>';
			print '<td class="center">';
			print '<div class="progress" style="min-width: 80px; height: 16px; margin-bottom: 0;">';
			print '<div class="progress-bar '.$barClass.'" role="progressbar" style="width: '.min(100, $percentAxis).'%;" aria-valuenow="'.(float) $percentAxis.'" aria-valuemin="0" aria-valuemax="100">';
			print (float) $percentAxis.'%';
			print '</div></div>';
			print '</td>';
			print '</tr>';
		}
		print '</table>';

		print '<div class="center marginTop10">';
		print '<input type="submit" class="button" value="'.dolPrintHTMLForAttribute($langs->trans("Add")).'">';
		print '</div>';

		print '</form>';
	} else {
		print '<div class="opacitymedium padding10">'.$langs->trans("NoAxisAvailableForObjectDate", dol_print_date($objectDate, 'day')).'</div>';
	}
} else {
	print '<div class="opacitymedium padding10">'.$langs->trans("NoRightToAddAllocation").'</div>';
}

print dol_get_fiche_end();

// End of page
llxFooter();
$db->close();
