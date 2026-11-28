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
 * \file        htdocs/budgetanalyse/class/axis.class.php
 * \ingroup     budgetanalyse
 * \brief       CRUD class file for BudgetanalyseAxis (Create/Read/Update/Delete)
 */

require_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';

/**
 * Class for BudgetanalyseAxis
 */
class BudgetanalyseAxis extends CommonObject
{
	/**
	 * @var string 		ID of module.
	 */
	public $module = 'budgetanalyse';

	/**
	 * @var string 		ID to identify managed object.
	 */
	public $element = 'budgetanalyse_axis';

	/**
	 * @var string		Prefix to check for any trigger code of any business class to prevent bad value for trigger code.
	 * @see CommonTrigger::call_trigger()
	 */
	public $TRIGGER_PREFIX = 'BUDGETANALYSE_AXIS';

	/**
	 * @var string 		Name of table without prefix where object is stored.
	 */
	public $table_element = 'budgetanalyse_axis';

	/**
	 * @var string 		String with name of icon for axis.
	 */
	public $picto = 'fa-chart-bar';

	/**
	 * @var int<0,1>	Does object support extrafields ? 0=No, 1=Yes
	 */
	public $isextrafieldmanaged = 0;

	/**
	 * @var int<0,1>|string		Does this object support multicompany module ?
	 */
	public $ismultientitymanaged = 1;

	const STATUS_DISABLED = 0;
	const STATUS_ENABLED = 1;

	/**
	 * @inheritdoc
	 * Array with all fields and their property.
	 */
	public $fields = array(
		'rowid' => array('type' => 'integer', 'label' => 'TechnicalID', 'enabled' => 1, 'position' => 1, 'notnull' => 1, 'visible' => -1, 'noteditable' => 1, 'index' => 1, 'css' => 'left', 'comment' => 'Id'),
		'ref' => array('type' => 'varchar(128)', 'label' => 'Ref', 'enabled' => 1, 'position' => 15, 'notnull' => 1, 'visible' => 1, 'index' => 1, 'searchall' => 1, 'showoncombobox' => 1, 'validate' => 1),
		'entity' => array('type' => 'integer', 'label' => 'Entity', 'default' => '1', 'enabled' => 1, 'visible' => 0, 'notnull' => 1, 'position' => 20, 'index' => 1),
		'label' => array('type' => 'varchar(255)', 'label' => 'Label', 'enabled' => 1, 'position' => 30, 'notnull' => 0, 'visible' => 1, 'alwayseditable' => 1, 'searchall' => 1, 'css' => 'minwidth300', 'cssview' => 'wordbreak', 'validate' => 1),
		'description' => array('type' => 'text', 'label' => 'Description', 'enabled' => 1, 'position' => 35, 'notnull' => 0, 'visible' => 3, 'validate' => 1),
		'amount_ttc' => array('type' => 'price', 'label' => 'BudgetAmount', 'enabled' => 1, 'position' => 40, 'notnull' => 1, 'visible' => 1, 'default' => '0', 'isameasure' => 1, 'validate' => 1),
		'date_start' => array('type' => 'date', 'label' => 'BudgetanalyseDateStart', 'enabled' => 1, 'position' => 50, 'notnull' => 0, 'visible' => 1, 'validate' => 1),
		'date_end' => array('type' => 'date', 'label' => 'BudgetanalyseDateEnd', 'enabled' => 1, 'position' => 55, 'notnull' => 0, 'visible' => 1, 'validate' => 1),
		'status' => array('type' => 'integer', 'label' => 'Status', 'enabled' => 1, 'position' => 2000, 'notnull' => 1, 'visible' => 1, 'index' => 1, 'arrayofkeyval' => array(0 => 'Disabled', 1 => 'Enabled'), 'validate' => 1),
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
	 * @var string Ref
	 */
	public $ref;

	/**
	 * @var int Entity
	 */
	public $entity;

	/**
	 * @var string Label
	 */
	public $label;

	/**
	 * @var string Description
	 */
	public $description;

	/**
	 * @var float Budget amount (including tax)
	 */
	public $amount_ttc;

	/**
	 * @var int|null Timestamp of start date
	 */
	public $date_start;

	/**
	 * @var int|null Timestamp of end date
	 */
	public $date_end;

	/**
	 * @var int Status
	 */
	public $status;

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
		global $langs;

		$this->db = $db;

		if (!getDolGlobalInt('MAIN_SHOW_TECHNICAL_ID') && isset($this->fields['rowid']) && !empty($this->fields['ref'])) {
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

		// Translate some data of arrayofkeyval
		if (is_object($langs)) {
			foreach ($this->fields as $key => $val) {
				if (!empty($val['arrayofkeyval']) && is_array($val['arrayofkeyval'])) {
					foreach ($val['arrayofkeyval'] as $key2 => $val2) {
						$this->fields[$key]['arrayofkeyval'][$key2] = $langs->trans($val2);
					}
				}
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
		// Auto-generate ref if empty
		if (empty($this->ref)) {
			$this->ref = $this->getNextNumRef();
		}
		if ($this->checkValues() < 0) {
			return -1;
		}
		return $this->createCommon($user, $notrigger);
	}

	/**
	 * Check business rules on the values of the axis before saving it
	 *
	 * @return	int<-1,1>				Return integer <0 if KO (errors are in $this->errors), >0 if OK
	 */
	public function checkValues()
	{
		global $langs;

		$langs->load("budgetanalyse@budgetanalyse");

		$error = 0;
		if ((float) $this->amount_ttc < 0) {
			$this->errors[] = $langs->trans("ErrorFieldMustBePositive", $langs->transnoentitiesnoconv("BudgetAmount"));
			$error++;
		}
		if (!empty($this->date_start) && !empty($this->date_end) && $this->date_end < $this->date_start) {
			$this->errors[] = $langs->trans("ErrorDateEndBeforeDateStart");
			$error++;
		}

		return ($error ? -1 : 1);
	}

	/**
	 * Load object in memory from the database
	 *
	 * @param	int    		$id   			Id object
	 * @param	string 		$ref  			Ref
	 * @param	int<0,1>	$noextrafields	0=Default to load extrafields, 1=No extrafields
	 * @return	int<-1,1>					Return integer <0 if KO, 0 if not found, >0 if OK
	 */
	public function fetch($id, $ref = null, $noextrafields = 0)
	{
		return $this->fetchCommon($id, $ref, '', $noextrafields);
	}

	/**
	 * Load list of objects in memory from the database.
	 *
	 * @param	string		$sortorder	Sort Order
	 * @param	string		$sortfield	Sort field
	 * @param	int<0,max>	$limit		Limit the number of lines returned
	 * @param	int<0,max>	$offset		Offset
	 * @param	string		$filter		Filter as an Universal Search string.
	 * @return	array<int,self>|int<-1,-1>	 <0 if KO, array of pages if OK
	 */
	public function fetchAll($sortorder = '', $sortfield = '', $limit = 1000, $offset = 0, string $filter = '')
	{
		dol_syslog(__METHOD__, LOG_DEBUG);

		$records = array();

		$sql = "SELECT ";
		$sql .= $this->getFieldList('t');
		$sql .= " FROM ".$this->db->prefix().$this->table_element." as t";
		if (!empty($this->ismultientitymanaged) && (int) $this->ismultientitymanaged == 1) {
			$sql .= " WHERE t.entity IN (".getEntity($this->element).")";
		} else {
			$sql .= " WHERE 1 = 1";
		}

		// Manage filter
		$errormessage = '';
		$sql .= forgeSQLFromUniversalSearchCriteria($filter, $errormessage);
		if ($errormessage) {
			$this->errors[] = $errormessage;
			dol_syslog(__METHOD__.' '.implode(',', $this->errors), LOG_ERR);
			return -1;
		}

		if (!empty($sortfield)) {
			$sql .= $this->db->order($sortfield, $sortorder);
		}
		if (!empty($limit)) {
			$sql .= $this->db->plimit($limit, $offset);
		}

		$resql = $this->db->query($sql);
		if ($resql) {
			$num = $this->db->num_rows($resql);
			$i = 0;
			while ($i < ($limit ? min($limit, $num) : $num)) {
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
		if ($this->checkValues() < 0) {
			return -1;
		}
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
		global $langs;

		// Allocations reference the axis with a foreign key, so refuse with a clear message instead of a SQL error
		$sql = "SELECT COUNT(a.rowid) as nb FROM ".$this->db->prefix()."budgetanalyse_allocation as a";
		$sql .= " WHERE a.fk_axis = ".((int) $this->id);
		$resql = $this->db->query($sql);
		if (!$resql) {
			$this->errors[] = $this->db->lasterror();
			return -1;
		}
		$obj = $this->db->fetch_object($resql);
		$this->db->free($resql);
		if ($obj && (int) $obj->nb > 0) {
			$langs->load("budgetanalyse@budgetanalyse");
			$this->errors[] = $langs->trans("ErrorAxisHasAllocations", $this->ref, (int) $obj->nb);
			return -1;
		}

		return $this->deleteCommon($user, $notrigger);
	}

	/**
	 *  Return the sum of all allocations (affectations) for this axis.
	 *
	 *  @return	float					Sum of allocated amounts (0 if none)
	 */
	public function getAllocatedAmount()
	{
		$sql = "SELECT COALESCE(SUM(a.amount_ttc), 0) as total";
		$sql .= " FROM ".$this->db->prefix()."budgetanalyse_allocation as a";
		$sql .= " WHERE a.fk_axis = ".((int) $this->id);
		$sql .= " AND a.entity IN (".getEntity('budgetanalyse_allocation').")";

		$resql = $this->db->query($sql);
		if ($resql) {
			$obj = $this->db->fetch_object($resql);
			$this->db->free($resql);
			return (float) $obj->total;
		}
		return 0;
	}

	/**
	 *  Return the remaining amount (budget - allocated).
	 *
	 *  @return	float					Remaining amount (can be negative if over-allocated)
	 */
	public function getRemainingAmount()
	{
		return (float) $this->amount_ttc - $this->getAllocatedAmount();
	}

	/**
	 *  Return the completion percentage (allocated / budget * 100).
	 *
	 *  @return	float					Percentage (0-100+, can exceed 100 if over-allocated)
	 */
	public function getCompletionPercent()
	{
		if (empty($this->amount_ttc) || $this->amount_ttc == 0) {
			return 0;
		}
		return round(100 * $this->getAllocatedAmount() / (float) $this->amount_ttc, 2);
	}

	/**
	 *  Check if a given invoice date falls within the axis date range.
	 *
	 *  @param	int		$invoiceDate	Timestamp of the invoice date
	 *  @return	bool					True if the date is within range (or no range defined)
	 */
	public function isDateInRange($invoiceDate)
	{
		if (empty($invoiceDate)) {
			return false;
		}
		// Compare only date part (day precision)
		$invoiceDay = dol_mktime(0, 0, 0, (int) dol_print_date($invoiceDate, '%m'), (int) dol_print_date($invoiceDate, '%d'), (int) dol_print_date($invoiceDate, '%Y'));
		if (!empty($this->date_start)) {
			$startDay = dol_mktime(0, 0, 0, (int) dol_print_date($this->date_start, '%m'), (int) dol_print_date($this->date_start, '%d'), (int) dol_print_date($this->date_start, '%Y'));
			if ($invoiceDay < $startDay) {
				return false;
			}
		}
		if (!empty($this->date_end)) {
			$endDay = dol_mktime(23, 59, 59, (int) dol_print_date($this->date_end, '%m'), (int) dol_print_date($this->date_end, '%d'), (int) dol_print_date($this->date_end, '%Y'));
			if ($invoiceDay > $endDay) {
				return false;
			}
		}
		return true;
	}

	/**
	 *  Return the label of the status
	 *
	 *  @param	int<0,6>	$mode          0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
	 *  @return	string 			       Label of status
	 */
	public function getLabelStatus($mode = 0)
	{
		return $this->LibStatut($this->status, $mode);
	}

	/**
	 *  Return the label of the status
	 *
	 *  @param	int<0,6>	$mode	0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
	 *  @return	string				Label of status
	 */
	public function getLibStatut($mode = 0)
	{
		return $this->LibStatut($this->status, $mode);
	}

	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
	/**
	 *  Return the label of a given status
	 *
	 *  @param	int			$status		Id status
	 *  @param	int<0,6>	$mode		0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
	 *  @return	string					Label of status
	 */
	public function LibStatut($status, $mode = 0)
	{
		// phpcs:enable
		if (is_null($status)) {
			return '';
		}

		$paramsBadge = array('badgeParams' => array('attr' => array(
			'data-status-element' => $this->element,
			'data-status' => (int) $status
		)));

		if (empty($this->labelStatus) || empty($this->labelStatusShort)) {
			global $langs;
			if (!empty($this->fields['status']['arrayofkeyval']) && is_array($this->fields['status']['arrayofkeyval'])) {
				foreach ($this->fields['status']['arrayofkeyval'] as $statuskey => $statuslabel) {
					$this->labelStatus[$statuskey] = $langs->transnoentitiesnoconv($statuslabel);
					$this->labelStatusShort[$statuskey] = $langs->transnoentitiesnoconv($statuslabel);
				}
			}
		}

		$statusType = 'status'.((int) $status);
		if ($status == self::STATUS_DISABLED) {
			$statusType = 'status6';
		} elseif ($status == self::STATUS_ENABLED) {
			$statusType = 'status4';
		}

		return dolGetStatus($this->labelStatus[$status] ?? '', $this->labelStatusShort[$status] ?? '', '', $statusType, $mode, '', $paramsBadge);
	}

	/**
	 *  Return a link to the object card (with optionally the picto)
	 *
	 *  @param	int     $withpicto                  Include picto in link (0=No picto, 1=Include picto into link, 2=Only picto)
	 *  @param	string  $option                     On what the link point to ('nolink', ...)
	 *  @param	int     $notooltip                  1=Disable tooltip
	 *  @param	string  $morecss                    Add more css on link
	 *  @param	int     $save_lastsearch_value      -1=Auto, 0=No save of lastsearch_values when clicking, 1=Save lastsearch_values whenclicking
	 *  @return	string                              String with URL
	 */
	public function getNomUrl($withpicto = 0, $option = '', $notooltip = 0, $morecss = '', $save_lastsearch_value = -1)
	{
		global $conf, $langs;

		if (!empty($conf->dol_no_mouse_hover)) {
			$notooltip = 1;
		}

		$result = '';
		$params = [
			'id' => (string) $this->id,
			'objecttype' => $this->element.($this->module ? '@'.$this->module : ''),
			'option' => $option,
		];
		$classfortooltip = 'classfortooltip';
		$dataparams = '';
		if (getDolGlobalInt('MAIN_ENABLE_AJAX_TOOLTIP')) {
			$classfortooltip = 'classforajaxtooltip';
			$dataparams = ' data-params="'.dol_escape_htmltag(json_encode($params)).'"';
			$label = '';
		} else {
			$label = $langs->trans("BudgetAnalysisAxis").' '.$this->ref;
			if (!empty($this->label)) {
				$label .= ' - '.$this->label;
			}
		}

		$baseurl = dol_buildpath('/budgetanalyse/axis_card.php', 1);
		$query = ['id' => $this->id];
		if ($option !== 'nolink') {
			$add_save_lastsearch_values = ($save_lastsearch_value == 1 ? 1 : 0);
			if ($save_lastsearch_value == -1 && isset($_SERVER["PHP_SELF"]) && preg_match('/list\.php/', $_SERVER["PHP_SELF"])) {
				$add_save_lastsearch_values = 1;
			}
			if ($add_save_lastsearch_values) {
				$query = array_merge($query, ['save_lastsearch_values' => 1]);
			}
		}
		$url = dolBuildUrl($baseurl, $query);

		$linkclose = '';
		if (empty($notooltip)) {
			$linkclose .= ($label ? ' title="'.dolPrintHTMLForAttribute($label).'"' : ' title="tocomplete"');
			$linkclose .= $dataparams.' class="'.$classfortooltip.($morecss ? ' '.$morecss : '').'"';
		} else {
			$linkclose = ($morecss ? ' class="'.$morecss.'"' : '');
		}

		if ($option == 'nolink') {
			$linkstart = '<span';
		} else {
			$linkstart = '<a href="'.$url.'"';
		}
		$linkstart .= $linkclose.'>';
		if ($option == 'nolink') {
			$linkend = '</span>';
		} else {
			$linkend = '</a>';
		}

		$result .= $linkstart;

		if ($withpicto) {
			$result .= img_object(($notooltip ? '' : $label), ($this->picto ? $this->picto : 'generic'), (($withpicto != 2) ? 'class="paddingright"' : ''), 0, 0, $notooltip ? 0 : 1);
		}

		if ($withpicto != 2) {
			$result .= $this->ref;
		}

		$result .= $linkend;

		return $result;
	}

	/**
	 *  Returns the reference to the following non used object depending on the active numbering module.
	 *
	 *  @return	string      		Object free reference
	 */
	public function getNextNumRef()
	{
		global $conf;

		$prefix = 'BA';
		$sql = "SELECT MAX(CAST(SUBSTRING(ref FROM ".(dol_strlen($prefix) + 1).") AS SIGNED)) as maxnum";
		$sql .= " FROM ".$this->db->prefix().$this->table_element;
		$sql .= " WHERE ref LIKE '".$this->db->escape($prefix)."%'";
		$sql .= " AND entity IN (".getEntity($this->element).")";

		$resql = $this->db->query($sql);
		if ($resql) {
			$obj = $this->db->fetch_object($resql);
			$maxnum = (int) $obj->maxnum + 1;
			$this->db->free($resql);
		} else {
			$maxnum = 1;
		}

		return $prefix.str_pad((string) $maxnum, 6, '0', STR_PAD_LEFT);
	}

	/**
	 * Initialize object with example values
	 *
	 * @return	int
	 */
	public function initAsSpecimen()
	{
		$this->ref = $this->getNextNumRef();
		$this->label = 'Example axis';
		$this->amount_ttc = 10000;
		$this->date_start = dol_now() - (30 * 24 * 3600);
		$this->date_end = dol_now() + (365 * 24 * 3600);
		$this->status = self::STATUS_ENABLED;

		return $this->initAsSpecimenCommon();
	}
}
