<?php
/* Copyright (C) 2026		SuperAdmin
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
 * \file    budgetanalyse/core/triggers/interface_99_modBudgetanalyse_BudgetanalyseTriggers.class.php
 * \ingroup budgetanalyse
 * \brief   Triggers of the Budgetanalyse module: remove the budget allocations of a deleted object
 */

require_once DOL_DOCUMENT_ROOT.'/core/triggers/dolibarrtriggers.class.php';


/**
 *  Class of triggers for Budgetanalyse module
 */
class InterfaceBudgetanalyseTriggers extends DolibarrTriggers
{
	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		parent::__construct($db);
		$this->family = "financial";
		$this->description = "Budgetanalyse triggers: remove the budget allocations of a deleted object.";
		$this->version = self::VERSIONS['dev'];
		$this->picto = 'fa-chart-bar';
	}

	/**
	 * Function called when a Dolibarr business event is done.
	 * All functions "runTrigger" are triggered if the file is inside the directory core/triggers
	 *
	 * @param string 		$action 	Event action code
	 * @param CommonObject 	$object 	Object
	 * @param User 			$user 		Object user
	 * @param Translate 	$langs 		Object langs
	 * @param Conf 			$conf 		Object conf
	 * @return int              		Return integer <0 if KO, 0 if no triggered ran, >0 if OK
	 */
	public function runTrigger($action, $object, User $user, Translate $langs, Conf $conf)
	{
		if (!isModEnabled('budgetanalyse')) {
			return 0; // If module is not enabled, we do nothing
		}

		// Delete event of each object type supported by allocations => elementtype stored into the allocations
		$elementtypeOfDeleteAction = array(
			'BILL_SUPPLIER_DELETE' => 'invoice_supplier',
			'BILL_DELETE' => 'facture',
			'ORDER_DELETE' => 'commande',
			'ORDER_SUPPLIER_DELETE' => 'supplier_order',
			'PROPAL_DELETE' => 'propal',
			'EXPENSE_REPORT_DELETE' => 'expensereport',
		);

		switch ($action) {
			case 'BILL_SUPPLIER_DELETE':
			case 'BILL_DELETE':
			case 'ORDER_DELETE':
			case 'ORDER_SUPPLIER_DELETE':
			case 'PROPAL_DELETE':
			case 'EXPENSE_REPORT_DELETE':
				dol_syslog("Trigger '".$this->name."' for action '".$action."' launched by ".__FILE__.". id=".$object->id);

				dol_include_once('/budgetanalyse/class/allocation.class.php');
				$allocation = new BudgetanalyseAllocation($this->db);
				// Run inside the transaction of the deletion: an error here cancels the deletion of the object
				$result = $allocation->deleteByElement($elementtypeOfDeleteAction[$action], (int) $object->id, $user);
				if ($result < 0) {
					$this->errors = array_merge($this->errors, $allocation->errors);
					if ($allocation->error) {
						$this->errors[] = $allocation->error;
					}
					return -1;
				}
				return 1;

			default:
				break;
		}

		return 0;
	}
}
