<?php
/* Copyright (C) 2026		SuperAdmin
 * Copyright (C) 2025       Frédéric France         <frederic.france@free.fr>
 *
 * This program is free software: you can redistribute it and/or modify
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
 * \file    budgetanalyse/lib/budgetanalyse.lib.php
 * \ingroup budgetanalyse
 * \brief   Library files with common functions for Budgetanalyse
 */

/**
 * Prepare admin pages header
 *
 * @return array<array{string,string,string}>
 */
function budgetanalyseAdminPrepareHead()
{
	global $langs, $conf;

	$langs->load("budgetanalyse@budgetanalyse");

	$h = 0;
	$head = array();

	$head[$h][0] = dolBuildUrl(dol_buildpath("/budgetanalyse/admin/setup.php", 1));
	$head[$h][1] = $langs->trans("BudgetanalyseSettings");
	$head[$h][2] = 'settings';
	$h++;

	$head[$h][0] = dolBuildUrl(dol_buildpath("/budgetanalyse/admin/about.php", 1));
	$head[$h][1] = $langs->trans("BudgetanalyseAboutTab");
	$head[$h][2] = 'about';
	$h++;

	complete_head_from_modules($conf, $langs, null, $head, $h, 'budgetanalyse@budgetanalyse');

	complete_head_from_modules($conf, $langs, null, $head, $h, 'budgetanalyse@budgetanalyse', 'remove');

	return $head;
}

/**
 * Return the list of element types supported by budget allocations.
 * Each entry maps a Dolibarr element type (value of $object->element) to its date field,
 * a translation key for the label, the arguments of restrictedArea() used by the core card of the object,
 * and the lib file and function that build the tabs of the object card.
 *
 * @return array<string,array{label:string,datefield:string,features:string,tableandshare:string,feature2:string,headlib:string,headfunction:string,listurl:string}>	Array keyed by elementtype
 */
function budgetanalyseGetSupportedElementTypes()
{
	return array(
		'invoice_supplier' => array('label' => 'BudgetanalyseSupplierInvoice', 'datefield' => 'datef', 'features' => 'fournisseur', 'tableandshare' => 'facture_fourn', 'feature2' => 'facture', 'headlib' => '/core/lib/fourn.lib.php', 'headfunction' => 'facturefourn_prepare_head', 'listurl' => '/fourn/facture/list.php'),
		'facture' => array('label' => 'BudgetanalyseInvoice', 'datefield' => 'datef', 'features' => 'facture', 'tableandshare' => '', 'feature2' => '', 'headlib' => '/core/lib/invoice.lib.php', 'headfunction' => 'facture_prepare_head', 'listurl' => '/compta/facture/list.php'),
		'commande' => array('label' => 'BudgetanalyseCustomerOrder', 'datefield' => 'date_commande', 'features' => 'commande', 'tableandshare' => '', 'feature2' => '', 'headlib' => '/core/lib/order.lib.php', 'headfunction' => 'commande_prepare_head', 'listurl' => '/commande/list.php'),
		'supplier_order' => array('label' => 'BudgetanalyseSupplierOrder', 'datefield' => 'date_commande', 'features' => 'fournisseur', 'tableandshare' => 'commande_fournisseur', 'feature2' => 'commande', 'headlib' => '/core/lib/fourn.lib.php', 'headfunction' => 'ordersupplier_prepare_head', 'listurl' => '/fourn/commande/list.php'),
		'propal' => array('label' => 'BudgetanalyseProposal', 'datefield' => 'datep', 'features' => 'propal', 'tableandshare' => '', 'feature2' => '', 'headlib' => '/core/lib/propal.lib.php', 'headfunction' => 'propal_prepare_head', 'listurl' => '/comm/propal/list.php'),
		'expensereport' => array('label' => 'BudgetanalyseExpenseReport', 'datefield' => 'date_debut', 'features' => 'expensereport', 'tableandshare' => 'expensereport', 'feature2' => '', 'headlib' => '/core/lib/expensereport.lib.php', 'headfunction' => 'expensereport_prepare_head', 'listurl' => '/expensereport/list.php'),
	);
}

/**
 * Check if an element type is supported for budget allocation.
 *
 * @param	string	$elementtype	Element type (value of $object->element)
 * @return	bool					True if supported
 */
function budgetanalyseIsElementTypeSupported($elementtype)
{
	$supported = budgetanalyseGetSupportedElementTypes();
	return isset($supported[$elementtype]);
}

/**
 * Return the date of a linked object for budget range validation.
 * Uses fetchObjectByElement() to load the object and reads its date field.
 *
 * @param	string				$elementtype	Element type (value of $object->element)
 * @param	int					$elementid		Id of the object
 * @param	?CommonObject		$object			Object already loaded, to avoid fetching it again
 * @return	int|null							Timestamp of the object date, null if not found
 */
function budgetanalyseGetObjectDate($elementtype, $elementid, $object = null)
{
	$supported = budgetanalyseGetSupportedElementTypes();
	if (!isset($supported[$elementtype])) {
		return null;
	}

	if (!is_object($object)) {
		$object = fetchObjectByElement($elementid, $elementtype);
	}
	if (!is_object($object) || $object->id <= 0) {
		return null;
	}

	$datefield = $supported[$elementtype]['datefield'];
	// Map SQL field name to object property (some classes use 'date' as property for 'datef')
	if ($datefield === 'datef' && property_exists($object, 'date')) {
		return $object->date;
	}
	if (property_exists($object, $datefield)) {
		return $object->{$datefield};
	}

	return null;
}

/**
 * Return an amount field of a linked object (total_ht, total_ttc, ...).
 *
 * @param	string				$elementtype	Element type
 * @param	int					$elementid		Id of the object
 * @param	string				$field			Amount field to read (default 'total_ht')
 * @param	?CommonObject		$object			Object already loaded, to avoid fetching it again
 * @return	float								Amount value (0 if not found)
 */
function budgetanalyseGetObjectAmount($elementtype, $elementid, $field = 'total_ht', $object = null)
{
	if (!is_object($object)) {
		$object = fetchObjectByElement($elementid, $elementtype);
	}
	if (!is_object($object) || $object->id <= 0) {
		return 0;
	}
	if (property_exists($object, $field)) {
		return (float) $object->{$field};
	}
	return 0;
}

/**
 * Return a link (getNomUrl) to a linked object.
 *
 * @param	string	$elementtype	Element type
 * @param	int		$elementid		Id of the object
 * @return	string					HTML link, empty if not found
 */
function budgetanalyseGetObjectLink($elementtype, $elementid)
{
	$object = fetchObjectByElement($elementid, $elementtype);
	if (!is_object($object) || $object->id <= 0) {
		return '';
	}
	if (method_exists($object, 'getNomUrl')) {
		return $object->getNomUrl(1);
	}
	return (string) $elementid;
}
