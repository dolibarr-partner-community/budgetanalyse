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
 * \file    budgetanalyse/lib/budgetanalyse_axis.lib.php
 * \ingroup budgetanalyse
 * \brief   Library files with common functions for BudgetanalyseAxis
 */

/**
 * Prepare array of tabs for BudgetanalyseAxis
 *
 * @param	BudgetanalyseAxis	$object		Axis object
 * @return	array<array{string,string,string}>			Array of tabs
 */
function budgetanalyseAxisPrepareHead($object)
{
	global $langs, $conf, $user;

	$langs->load("budgetanalyse@budgetanalyse");

	$h = 0;
	$head = array();

	$head[$h][0] = dolBuildUrl(dol_buildpath("/budgetanalyse/axis_card.php", 1), ['id' => $object->id]);
	$head[$h][1] = $langs->trans("Card");
	$head[$h][2] = 'card';
	$h++;

	// Allocations tab
	if (!empty($object->id) && $user->hasRight('budgetanalyse', 'allocation', 'read')) {
		$head[$h][0] = dolBuildUrl(dol_buildpath("/budgetanalyse/axis_card.php", 1), ['id' => $object->id, 'tab' => 'allocations']);
		$head[$h][1] = $langs->trans("BudgetAllocations");
		// Count allocations
		global $db;
		$sql = "SELECT COUNT(*) as nb FROM ".$db->prefix()."budgetanalyse_allocation WHERE fk_axis = ".((int) $object->id);
		$sql .= " AND entity IN (".getEntity('budgetanalyse_allocation').")";
		$resql = $db->query($sql);
		$nb = 0;
		if ($resql) {
			$obj = $db->fetch_object($resql);
			$nb = (int) $obj->nb;
			$db->free($resql);
		}
		if ($nb > 0) {
			$head[$h][1] .= '<span class="badge marginleftonlyshort">'.$nb.'</span>';
		}
		$head[$h][2] = 'allocations';
		$h++;
	}

	complete_head_from_modules($conf, $langs, $object, $head, $h, 'budgetanalyse_axis@budgetanalyse');

	return $head;
}
