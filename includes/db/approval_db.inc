<?php

function get_transaction($id) {
	$sql = "SELECT trans_type, user_id, created_date, transaction, inactive, is_fixed_assets, is_wo_cost FROM ".TB_PREF."approval_trans WHERE id = ".db_escape($id);

	$result = db_query($sql, 'could not get approval data');
	return db_fetch($result);
}

function save_transaction($trans_type, $user, $date, $order, $person_type=null, $person_id=null, $fixed_assets=false, $wo_cost=false) {
	$sql = "INSERT INTO ".TB_PREF."approval_trans (trans_type, user_id, created_date, transaction";

	if(!empty($person_type))
		$sql .= ", person_type_id";
	if(!empty($person_id))
		$sql .= ", person_id";
	if(!empty($fixed_assets))
		$sql .= ", is_fixed_assets";
	if(!empty($wo_cost))
		$sql .= ", is_wo_cost";

	$sql .= ") VALUES (".db_escape($trans_type). "," .db_escape($user). ",'".date2sql($date)."','".serialize($order)."'";

	if(!empty($person_type))
		$sql .= ",".db_escape($person_type);
	if(!empty($person_id))
		$sql .= ",".db_escape($person_id);
	if(!empty($fixed_assets))
		$sql .= ", '1'";
	if(!empty($wo_cost))
		$sql .= ", '1'";

	$sql .= ")";

	db_query($sql, 'could not save approval data');
}

function update_transaction($approval_trans_id, $trans, $person_type=null, $person_id=null) {
	$sql = "UPDATE ".TB_PREF."approval_trans SET transaction = '".serialize($trans)."'";

	if($person_type !== null)
		$sql .= ", person_type_id = ".db_escape($person_type);
	if($person_id !== null)
		$sql .= ", person_id = ".db_escape($person_id);

	$sql .= " WHERE id = ".db_escape($approval_trans_id);
	db_query($sql, 'could not update approval trans record');
}

function approve_transaction($approval_trans_id, $user_id, $level=0, $comments='',$edited=0) {
    if($edited){
        $sql = "INSERT INTO ".TB_PREF."approval_history (approval_trans_id, user_id,level, comments,edited) VALUES (".db_escape($approval_trans_id).",".db_escape($user_id).",".db_escape($level).",".db_escape($comments).",".db_escape($edited).")";

    }else{
        $sql = "INSERT INTO ".TB_PREF."approval_history (approval_trans_id, user_id, level, comments,edited) VALUES (".db_escape($approval_trans_id).",".db_escape($user_id).",".db_escape($level).",".db_escape($comments).",".db_escape($edited).")";
    }
	db_query($sql, 'could not insert approval history');
}

function reject_transaction($approval_trans_id, $user_id, $level=0, $comments='') {
	$sql = "INSERT INTO ".TB_PREF."approval_history (approval_trans_id, user_id, level, comments, rejected) VALUES (".db_escape($approval_trans_id).",".db_escape($user_id).",".db_escape($level).",".db_escape($comments).","."'1'".")";
	db_query($sql, 'could not insert approval history');
}

function delete_transaction($id) {
	$sql = "DELETE FROM ".TB_PREF."approval_trans WHERE id = ".db_escape($id);
	db_query($sql, 'could not delete approval data');
}

function revert_transaction($id) {
	$sql = "UPDATE ".TB_PREF."approval_trans SET inactive = 0 WHERE id = ".db_escape($id);
	db_query($sql, 'could not update approval data');
}

function get_gl_approval_inquiry_sql($person_type = -1, $user=flase, $from=false, $to=false, $settled=false) {
	$sql = "SELECT a.id, a.trans_type, u.user_id usr_id, a.created_date, a.person_type_id, a.inactive, a.user_id FROM ".TB_PREF."approval_trans a 
	LEFT JOIN ".TB_PREF."users u ON a.user_id = u.id 
	WHERE a.trans_type IN (".ST_BANKPAYMENT.",".ST_BANKDEPOSIT.",".ST_BANKTRANSFER.",".ST_JOURNAL.")
		AND a.is_wo_cost = '0'";

    if($user)
        $sql .= " AND u.user_id = ".db_escape($user);
    if($person_type != -1)
        $sql .= " AND a.person_type_id = ".db_escape($person_type);
    if($from)
        $sql .= " AND a.created_date >= '".date2sql($from)."'";
    if($to)
        $sql .= " AND a.created_date <= '".date2sql($to)."'";
    if(!$settled)
        $sql .= " AND !a.inactive";

    $sql .= " ORDER BY a.id DESC";

	return $sql;
}

function get_stock_approval_inquiry_sql($user=flase, $from=false, $to=false, $settled=false) {
	$sql = "SELECT a.id, a.trans_type, u.user_id usr_id, a.created_date, a.person_type_id, a.inactive, a.user_id FROM ".TB_PREF."approval_trans a 
	LEFT JOIN ".TB_PREF."users u ON a.user_id = u.id 
	WHERE a.trans_type IN (".ST_LOCTRANSFER.",".ST_INVADJUST.")";

    if($user)
        $sql .= " AND u.user_id = ".db_escape($user);
    if($from)
        $sql .= " AND a.created_date >= '".date2sql($from)."'";
    if($to)
        $sql .= " AND a.created_date <= '".date2sql($to)."'";
    if(!$settled)
        $sql .= " AND !a.inactive";

    $sql .= " ORDER BY a.id DESC";

	return $sql;
}

function get_fixed_assets_approval_inquiry_sql($user=false, $from=false, $to=false, $settled=false) {
	$sql = "SELECT a.id, a.trans_type, u.user_id usr_id, a.created_date, IF(a.person_type_id = ".PT_SUPPLIER.", supp.supp_ref, IF(a.person_type_id = ".PT_CUSTOMER.", cust.debtor_ref, NULL)), a.inactive, a.user_id FROM ".TB_PREF."approval_trans a 
		LEFT JOIN ".TB_PREF."users u ON a.user_id = u.id 
		LEFT JOIN ".TB_PREF."suppliers supp ON a.person_id = supp.supplier_id 
		LEFT JOIN ".TB_PREF."debtors_master cust ON a.person_id = cust.debtor_no 
		WHERE a.is_fixed_assets = 1";

    if($user)
        $sql .= " AND u.user_id = ".db_escape($user);
    if($from)
        $sql .= " AND a.created_date >= '".date2sql($from)."'";
    if($to)
        $sql .= " AND a.created_date <= '".date2sql($to)."'";
    if(!$settled)
        $sql .= " AND !a.inactive";

    $sql .= " GROUP BY a.id ORDER BY a.id DESC";

	return $sql;
}

function get_manufacturing_approval_inquiry_sql($user=flase, $from=false, $to=false, $settled=false) {
	$sql = "SELECT a.id, a.trans_type, u.user_id usr_id, a.created_date, a.person_type_id, a.inactive, a.user_id, a.is_wo_cost FROM ".TB_PREF."approval_trans a 
		LEFT JOIN ".TB_PREF."users u ON a.user_id = u.id 
		WHERE (a.trans_type IN (".ST_WORKORDER.",".ST_MANUISSUE.",".ST_MANURECEIVE.") OR (a.trans_type = ".ST_JOURNAL." AND a.is_wo_cost = '1'))";

    if($user)
        $sql .= " AND u.user_id = ".db_escape($user);
    if($from)
        $sql .= " AND a.created_date >= '".date2sql($from)."'";
    if($to)
        $sql .= " AND a.created_date <= '".date2sql($to)."'";
    if(!$settled)
        $sql .= " AND !a.inactive";

    $sql .= " GROUP BY a.id ORDER BY a.id DESC";

	return $sql;
}

function allow_direct_transaction() {

    if($_SESSION['wa_current_user']->can_access('SA_DIRECT_ENTRY'))
    	return true;

    return false;
}

function update_trans_status($id, $approved_to_trans_id='') {
	$sql = "UPDATE ".TB_PREF."approval_trans SET inactive = 1 ";

	if(!empty($approved_to_trans))
		$sql .= ", approved_to_trans_id = ".db_escape($approved_to_trans_id);

	$sql .= "WHERE id = ".db_escape($id);
	db_query($sql, 'could not update approval data.');
}

function get_transaction_approval_rule($trans_type) {
	$sql = "SELECT * FROM ".TB_PREF."approval_rules WHERE trans_type = ".db_escape($trans_type)." ORDER BY trans_type, approval_level";

	return db_query($sql, 'could not get approval rule');
}

function approval_required($trans_type) {
	return check_empty_result("SELECT COUNT(*) FROM ".TB_PREF."approval_rules WHERE trans_type = ".db_escape($trans_type));
}

function get_final_approval_level($trans_type) {
	$sql = "SELECT MAX(approval_level) FROM ".TB_PREF."approval_rules WHERE trans_type = ".db_escape($trans_type);
	$result = db_query($sql, 'could not get approval rule record');

	if(db_num_rows($result) == 0)
		return false;
	return db_fetch($result)[0];
}

function get_role_approval_rule($role_id) {
	$sql = "SELECT * FROM ".TB_PREF."approval_rules WHERE role_id = ".db_escape($role_id);

	return db_query($sql, 'could not get role approval rule');
}

function get_role_approval_level($role_id, $trans_type) {
	$sql = "SELECT * FROM ".TB_PREF."approval_rules WHERE trans_type = ".db_escape($trans_type)." AND role_id = ".db_escape($role_id);

	$result = db_query($sql, 'could not get trans type approval rule');

	if(db_num_rows($result) == 0)
		return null;

	return db_fetch($result)['approval_level'];
}

function get_all_approval_rules() {
	$sql = "SELECT * FROM ".TB_PREF."approval_rules ORDER BY trans_type, approval_level";

	return db_query($sql, 'could not get approval rule');
}

function add_transaction_approval_rule($trans_type, $role_id, $level) {
	$sql = "INSERT INTO ".TB_PREF."approval_rules (trans_type, role_id, approval_level) VALUES (".db_escape($trans_type).",".db_escape($role_id).",".db_escape($level).")";
	db_query($sql, 'could not insert approval rule');
}

function delete_transaction_approval_rules($trans_type) {
	$sql = "DELETE FROM ".TB_PREF."approval_rules WHERE trans_type = ".db_escape($trans_type);
	db_query($sql, 'could not delete approval rules for transaction');
}

function get_trans_approval_history($id) {
	$sql = "SELECT h.*, u.user_id as user, u.real_name FROM ".TB_PREF."approval_history h LEFT JOIN ".TB_PREF."users u ON h.user_id = u.id WHERE h.approval_trans_id = ".db_escape($id)." ORDER BY history_id DESC";

	return db_query($sql, 'could not get transaction approval history');
}

function check_trans_approved($approval_trans_id, $user_id) {
	$sql = "SELECT * FROM ".TB_PREF."approval_history WHERE approval_trans_id = ".db_escape($approval_trans_id)." AND user_id = ".db_escape($user_id)." ORDER BY stamp DESC";
	$result = db_query($sql, 'could not get approval history records');

	if(db_num_rows($result) == 0 || db_fetch($result)['rejected'] == 1)
		return false;

	return true;
}

function get_last_approval_trans_action($approval_trans_id, $approved_only=false) {
	$sql = "SELECT * FROM ".TB_PREF."approval_history WHERE approval_trans_id = ".db_escape($approval_trans_id);

	if($approved_only != false)
		$sql .= " AND rejected = 0";

	$sql .= " AND history_id = (SELECT MAX(history_id) FROM ".TB_PREF."approval_history WHERE approval_trans_id = ".db_escape($approval_trans_id);

	if($approved_only != false)
		$sql .= " AND rejected = 0";

	$sql .= ")";
	$result = db_query($sql, 'could not get approval history record');

	if(db_num_rows($result) == 0)
		return null;

	return db_fetch($result);
}


function add_attachment_to_trans($type,$trans_no,$dtype=-1,$description=''){
    if ($trans_no && isset($_FILES['filename']['name']) && $_FILES['filename']['name'] !='') {
        $filename = basename($_FILES['filename']['name']);
        $file_extension = strtoupper(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($file_extension, array('JPG', 'JPEG', 'PNG', 'GIF', 'PDF', 'DOC', 'ODT'))) {
            display_error(_('Only graphics, pdf, doc, and odt files are supported.'));
        } elseif ($_FILES['filename']['error'] > 0) {
            if ($_FILES['filename']['error'] == UPLOAD_ERR_INI_SIZE)
                display_error(_("The file size is over the maximum allowed."));
            else
                display_error(_("Select attachment file."));
        } elseif (strlen($filename) > 60) {
            display_error(_("File name exceeds maximum of 60 chars. Please change filename and try again."));
        } else {
            //$content = base64_encode(file_get_contents($_FILES['filename']['tmp_name']));
            $tmpname = $_FILES['filename']['tmp_name'];

            $dir = company_path() . "/attachments";
            if (!file_exists($dir)) {
                mkdir($dir, 0777);
                $index_file = "<?php\nheader(\"Location: ../index.php\");\n";
                $fp = fopen($dir . "/index.php", "w");
                fwrite($fp, $index_file);
                fclose($fp);
            }

            $filesize = $_FILES['filename']['size'];
            $filetype = $_FILES['filename']['type'];

            $unique_name = random_id();
            move_uploaded_file($tmpname, $dir . "/" . $unique_name);
            $have_attachment = has_attachment($type, $trans_no);
            if($have_attachment){
                delete_attachment($have_attachment);
            }
            add_attachment($type, $trans_no, $description,
                $filename, $unique_name, $filesize, $filetype,$dtype);
        }

    }
}

function show_attachments($type,$trans_no){
    if(has_attachment($type,$trans_no))
        label_row(_("Attached File "),get_attachment_string_draft($type, $trans_no));
}

function mb_unserialize($string) {
    $string2 = preg_replace_callback(
        '!s:(\d+):"(.*?)";!s',
        function($m){
            $len = strlen($m[2]);
            $result = "s:$len:\"{$m[2]}\";";
            return $result;
        },
        $string);
    return unserialize($string2);
}
