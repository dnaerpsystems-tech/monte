<?php

class Approval {

	public $levels = array();
	public $direct_post = false;

	public function __construct($role_id) {
		global $security_areas;

		$this->setLevel($role_id);
		$user_areas = get_security_role($role_id);
    	$this->direct_post = in_array($security_areas['SA_DIRECT_ENTRY'][0], $user_areas['areas']) ? true : false;
	}

	public function setLevel($role_id) {
		$role_rules = get_role_approval_rule($role_id);
		while($row = db_fetch($role_rules)) {
			$this->levels[$row['trans_type']] = $row['approval_level'];
		}
	}

	public function getLevel($trans_type) {
		if(array_key_exists($trans_type, $this->levels))
			return $this->levels[$trans_type];
		return 0;
	}
}
