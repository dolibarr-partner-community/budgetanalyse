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
 * \file        htdocs/budgetanalyse/class/allocation.class.php
 * \ingroup     budgetanalyse
 * \brief       CRUD class file for BudgetanalyseAllocation (Create/Read/Update/Delete)
 */

require_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';
dol_include_once('/budgetanalyse/lib/budgetanalyse.lib.php');

/**
 * Class for BudgetanalyseAllocation
 * An allocation links any Dolibarr element (elementtype + elementid) to a budget analysis axis with an amount.
 */
class BudgetanalyseAllocation extends CommonObject
{
	/**
	 * @var string 		ID of module.
	 */
	public $module = 'budgetanalyse';

	/**
	 * @var string 		ID to identify managed object.
	 */
	public $element = 'budgetanalyse_allocation';

	/**
	 * @var string		Prefix to check for any trigger code.
	 */
	public $TRIGGER_PREFIX = 'BUDGETANALYSE_ALLOCATION';

	/**
	 * @var string 		Name of table without prefix where object is stored.
	 */
	public $table_element = 'budgetanalyse_allocation';

	/**
	 * @var string 		String with name of icon.
	 */
	public $picto = 'fa-link';

	/**
	 * @var int<0,1>	Does object support extrafields ? 0=No, 1=Yes
	 */
	public $isextrafieldmanaged = 0;

	/**
	 * @var int<0,1>|string		Does this object support multicompany module ?
	 */
	public $ismultientitymanaged = 1;

	/**
	 * @inheritdoc
	 * Array with all fields and their property.
	 */
	public $fields = array(
		'rowid' => array('type' => 'integer', 'label' => 'TechnicalID', 'enabled' => 1, 'position' => 1, 'notnull' => 1, 'visible' => -1, 'noteditable' => 1, 'index' => 1, 'css' => 'left'),
		'entity' => array('type' => 'integer', 'label' => 'Entity', 'default' => '1', 'enabled' => 1, 'visible' => 0, 'notnull' => 1, 'position' => 10, 'index' => 1),
		'fk_axis' => array('type' => 'integer:BudgetanalyseAxis:budgetanalyse/class/axis.class.php', 'label' => 'BudgetAnalysisAxis', 'picto' => 'fa-chart-bar', 'enabled' => 1, 'position' => 20, 'notnull' => 1, 'visible' => 1, 'index' => 1, 'validate' => 1),
		'elementtype' => array('type' => 'varchar(50)', 'label' => 'BudgetanalyseElementType', 'enabled' => 1, 'position' => 30, 'notnull' => 1, 'visible' => 1, 'index' => 1, 'validate' => 1),
		'elementid' => array('type' => 'integer', 'label' => 'BudgetanalyseElementId', 'enabled' => 1, 'position' => 35, 'notnull' => 1, 'visible' => 1, 'index' => 1, 'validate' => 1),
		'amount_ttc' => array('type' => 'price', 'label' => 'AllocatedAmount', 'enabled' => 1, 'position' => 40, 'notnull' => 1, 'visible' => 1, 'default' => '0', 'isameasure' => 1, 'validate' => 1),
		'note' => array('type' => 'varchar(255)', 'label' => 'Note', 'enabled' => 1, 'position' => 50, 'notnull' => 0, 'visible' => 1),
		'date_creation' => array('type' => 'datetime', 'label' => 'DateCreation', 'enabled' => 1, 'position' => 500, 'notnull' => 1, 'visible' => -2),
		'tms' => array('type' => 'timestamp', 'label' => 'DateModification', 'enabled' => 1, 'position' => 501, 'notnull' => 0, 'visible' => -2),
		'fk_user_creat' => array('type' => 'integer:User:user/class/user.class.php', 'label' => 'UserAuthor', 'picto' => 'user', 'enabled' => 1, 'position' => 510, 'notnull' => 1, 'visible' => -2),
		'fk_user_modif' => array('type' => 'integer:User:user/class/user.class.php', 'label' => 'UserModif', 'picto' => 'user', 'enabled' => 1, 'position' => 511, 'notnull' => -1, 'visible' => -2),
		'import_key' => array('type' => 'varchar(14)', 'label' => 'ImportId', 'enabled' => 1, 'position' => 1000, 'notnull' => -1, 'visible' => -2),
	);

	/**
	 * @var int ID
	 */
	public $rowid;

	/**
	 * @var int Entity
	 */
	public $entity;

	/**
	 * @var int ID of the budget analysis axis
	 */
	public $fk_axis;

	/**
	 * @var string Element type (value of $object->element, e.g. 'invoice_supplier')
	 */
	public $elementtype;

	/**
	 * @var int ID of the linked element
	 */
	public $elementid;

	/**
	 * @var float Allocated amount (including tax)
	 */
	public $amount_ttc;

	/**
	 * @var string|null Note
	 */
	public $note;

	/**
	 * @var int ID
	 */
	public $fk_user_creat;

	/**
	 * @var int|null ID
	 */
	public $fk_user_modif;

	/**
	 * @var string|null Import key
	 */
	public $import_key;

	/**
	 * Constructor
	 *
	 * @param	DoliDB $db Database handler
	 */
	public function __construct(DoliDB $db)
	{
		$this->db = $db;

		if (!getDolGlobalInt('MAIN_SHOW_TECHNICAL_ID') && isset($this->fields['rowid'])) {
			$this->fields['rowid']['visible'] = 0;
		}
		if (!isModEnabled('multicompany') && isset($this->fields['entity'])) {
			$this->fields['entity']['enabled'] = 0;
		}

		// Unset fields that are disabled
		foreach ($this->fields as $key => $val) {
			if (isset($val['enabled']) && empty($val['enabled'])) {
				unset($this->fields[$key]);
			}
		}
	}

	/**
	 * Create object into database
	 *
	 * @param	User		$user		User that creates
	 * @param	int<0,1> 	$notrigger	0=launch triggers after, 1=disable triggers
	 * @return	int<-1,max>				Return integer <0 if KO, Id of created object if OK
	 */
	public function create(User $user, $notrigger = 0)
	{
		return $this->createCommon($user, $notrigger);
	}

	/**
	 * Load object in memory from the database
	 *
	 * @param	int    		$id   			Id object
	 * @param	int<0,1>	$noextrafields	0=Default to load extrafields, 1=No extrafields
	 * @return	int<-1,1>					Return integer <0 if KO, 0 if not found, >0 if OK
	 */
	public function fetch($id, $noextrafields = 0)
	{
		return $this->fetchCommon($id, '', '', $noextrafields);
	}

	/**
	 * Load list of allocations for a given element (elementtype + elementid).
	 *
	 * @param	string	$elementtype	Element type (value of $object->element)
	 * @param	int		$elementid		Id of the element
	 * @return	array<int,self>|int<-1,-1>	 <0 if KO, array of allocations if OK
	 */
	public function fetchByElement($elementtype, $elementid)
	{
		$records = array();

		$sql = "SELECT ";
		$sql .= $this->getFieldList('t');
		$sql .= " FROM ".$this->db->prefix().$this->table_element." as t";
		$sql .= " WHERE t.elementtype = '".$this->db->escape($elementtype)."'";
		$sql .= " AND t.elementid = ".((int) $elementid);
		$sql .= " AND t.entity IN (".getEntity($this->element).")";
		$sql .= " ORDER BY t.date_creation ASC";

		$resql = $this->db->query($sql);
		if ($resql) {
			$num = $this->db->num_rows($resql);
			$i = 0;
			while ($i < $num) {
				$obj = $this->db->fetch_object($resql);
				$record = new self($this->db);
				$record->setVarsFromFetchObj($obj);
				$records[$record->id] = $record;
				$i++;
			}
			$this->db->free($resql);
			return $records;
		} else {
			$this->errors[] = 'Error '.$this->db->lasterror();
			dol_syslog(__METHOD__.' '.implode(',', $this->errors), LOG_ERR);
			return -1;
		}
	}

	/**
	 * Load list of allocations for a given axis.
	 *
	 * @param	int			$fk_axis	Id of the axis
	 * @param	int<0,max>	$limit		Limit
	 * @return	array<int,self>|int<-1,-1>	 <0 if KO, array of allocations if OK
	 */
	public function fetchByAxis($fk_axis, $limit = 1000)
	{
		$records = array();

		$sql = "SELECT ";
		$sql .= $this->getFieldList('t');
		$sql .= " FROM ".$this->db->prefix().$this->table_element." as t";
		$sql .= " WHERE t.fk_axis = ".((int) $fk_axis);
		$sql .= " AND t.entity IN (".getEntity($this->element).")";
		$sql .= " ORDER BY t.date_creation ASC";
		$sql .= $this->db->plimit($limit, 0);

		$resql = $this->db->query($sql);
		if ($resql) {
			$num = $this->db->num_rows($resql);
			$i = 0;
			while ($i < $num) {
				$obj = $this->db->fetch_object($resql);
				$record = new self($this->db);
				$record->setVarsFromFetchObj($obj);
				$records[$record->id] = $record;
				$i++;
			}
			$this->db->free($resql);
			return $records;
		} else {
			$this->errors[] = 'Error '.$this->db->lasterror();
			dol_syslog(__METHOD__.' '.implode(',', $this->errors), LOG_ERR);
			return -1;
		}
	}

	/**
	 * Update object into database
	 *
	 * @param	User		$user		User that modifies
	 * @param	int<0,1>	$notrigger	0=launch triggers after, 1=disable triggers
	 * @return	int<-1,1>				Return integer <0 if KO, >0 if OK
	 */
	public function update(User $user, $notrigger = 0)
	{
		return $this->updateCommon($user, $notrigger);
	}

	/**
	 * Delete object in database
	 *
	 * @param	User		$user		User that deletes
	 * @param	int<0,1> 	$notrigger	0=launch triggers, 1=disable triggers
	 * @return	int<-1,1>				Return integer <0 if KO, >0 if OK
	 */
	public function delete(User $user, $notrigger = 0)
	{
		return $this->deleteCommon($user, $notrigger);
	}

	/**
	 * Delete all allocations for a given element (elementtype + elementid).
	 *
	 * @param	string	$elementtype	Element type
	 * @param	int		$elementid		Id of the element
	 * @param	User	$user			User that deletes
	 * @return	int<-1,1>				Return integer <0 if KO, >0 if OK
	 */
	public function deleteByElement($elementtype, $elementid, User $user)
	{
		$allocations = $this->fetchByElement($elementtype, $elementid);
		if (!is_array($allocations)) {
			return -1;
		}
		foreach ($allocations as $allocation) {
			$result = $allocation->delete($user);
			if ($result < 0) {
				return -1;
			}
		}
		return 1;
	}

	/**
	 * Return the sum of all allocations for a given element.
	 *
	 * @param	string	$elementtype	Element type
	 * @param	int		$elementid		Id of the element
	 * @return	float					Sum of allocated amounts (0 if none)
	 */
	public function getAllocatedAmountByElement($elementtype, $elementid)
	{
		$sql = "SELECT COALESCE(SUM(a.amount_ttc), 0) as total";
		$sql .= " FROM ".$this->db->prefix().$this->table_element." as a";
		$sql .= " WHERE a.elementtype = '".$this->db->escape($elementtype)."'";
		$sql .= " AND a.elementid = ".((int) $elementid);
		$sql .= " AND a.entity IN (".getEntity($this->element).")";

		$resql = $this->db->query($sql);
		if ($resql) {
			$obj = $this->db->fetch_object($resql);
			$this->db->free($resql);
			return (float) $obj->total;
		}
		return 0;
	}
}
