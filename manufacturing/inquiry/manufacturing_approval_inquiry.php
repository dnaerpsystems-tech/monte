<?php

$page_security = 'SA_APPROVAL';
$path_to_root  = '../..';

include_once($path_to_root . '/includes/db_pager.inc');
include_once($path_to_root . "/purchasing/includes/po_class.inc");
include_once($path_to_root . "/includes/ui/allocation_cart.inc");
include_once($path_to_root . "/includes/ui/items_cart.inc");
include_once($path_to_root . "/includes/approval_class.inc");

include_once($path_to_root . '/includes/session.inc');
include_once($path_to_root . "/purchasing/includes/purchasing_ui.inc");
add_access_extensions();

include_once($path_to_root . '/includes/ui.inc');
include_once($path_to_root . "/includes/db/approval_db.inc");
include_once($path_to_root . "/includes/approval_trans.inc");

$js = '';
if ($SysPrefs->use_popup_windows)
	$js .= get_js_open_window(900, 500);
if (user_use_date_picker())
	$js .= get_js_date_picker();

if(!isset($_SESSION['approval']))
	$_SESSION['approval'] = new Approval($_SESSION['wa_current_user']->access);
//--------------------------------------------------------------------------

page(_($help_context = 'Approve Manufacturing Transactions'), false, false, '', $js);

start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();

users_list_cells(null, 'user', null, true, true);
// stock_items_list_cells(_("Item:"), 'stock_id', get_post('stock_id'), false, false, check_value('show_inactive'), false, array('fixed_asset' => true));
date_cells(_('From:'), 'FromDate', '', null, 0, -1, 0);
date_cells(_('To:'), 'ToDate');
check_cells(_('Settled:'), 'settled', null, true);

submit_cells('Search', _("Search"), '', '', 'default');

end_row();
end_table(1);

//--------------------------------------------------------------------------

function edit_link($row) {
	global $path_to_root;
    $last_action = get_last_approval_trans_action($row['id']);
    $user_level = $_SESSION['approval']->getLevel($row['trans_type']);

    if(($_SESSION['wa_current_user']->user == $row['user_id']|| $user_level >= $last_action['level']) && $row['inactive'] != 1) {

        if(empty($last_action) || $last_action['level'] == 0 || $user_level >= $last_action['level'] || $last_action['rejected'] == 1) {

            if($row['trans_type'] == ST_WORKORDER)
				return pager_link(_('Edit'), "/manufacturing/work_order_entry.php?approvalTrans=".$row['id']);
			if($row['trans_type'] == ST_MANUISSUE)
				return pager_link(_('Edit'), "/manufacturing/work_order_issue.php?approvalTrans=".$row['id']);
			if($row['trans_type'] == ST_MANURECEIVE)
				return pager_link(_('Edit'), "/manufacturing/work_order_add_finished.php?approvalTrans=".$row['id']);
			if($row['trans_type'] == ST_JOURNAL && $row['is_wo_cost'])
				return pager_link(_('Edit'), "/manufacturing/work_order_costs.php?approvalTrans=".$row['id']);
		}
		else
			return '';
	}

	return '';
}
function check_overdue($row) {
    return false;
}
function creator_id($row) {
    return $row['usr_id'];
}
function creator_name($row) {
    $user = get_user($row['user_id']);
    return $user['real_name'];
}
function get_amount($row) {
	$trans = get_transaction($row['id']);
	$trans_obj = (array)mb_unserialize(html_entity_decode($trans['transaction']));
	$total = 0;

	if(in_array($row['trans_type'], array(ST_SUPPINVOICE, ST_SUPPRECEIVE, ST_SUPPCREDIT))) {

		if(isset($trans_obj['line_items'])) {
			foreach ($trans_obj['line_items'] as $key => $line_item) {
	    		$item = (array)$line_item;
	    		$line_total = ($item['quantity'] * $item['price']);
        		$total += $line_total;
    		}
		}
		elseif(isset($trans_obj['grn_items'])) {
			foreach ($trans_obj['grn_items'] as $key => $line_item) {
	    		$item = (array)$line_item;
	    		$line_total = ($item['this_quantity_inv'] * $item['chg_price']);
        		$total += $line_total;
    		}
		}


	}
	elseif($row['trans_type'] == ST_SUPPAYMENT) {
		$total = $trans_obj['amount'];
	}

    return $total;
}
function trans_type($row) {
	global $systypes_array;

	if($row['trans_type'] == ST_JOURNAL && $row['is_wo_cost'])
		return _('Work Order Additional Costs');
	return $systypes_array[$row['trans_type']];
}
function get_status($row) {

	if($row['inactive'] == 1)
		return _('Settled');
	$last_action = get_last_approval_trans_action($row['id']);

	if(empty($last_action) || ($last_action['level'] == 0))
		return _('Draft').' - '._('Opened');
	elseif($last_action['rejected'] == 1)
		return "<span class='overduefg'>"._('Draft').' - '._('Rejected')."</span>";
	else
		return "<span class='settledfg'>"._('Pending...')."</span>";

	if(db_num_rows($approve_rows) > 0 && $row['inactive'] == 0)
		return _('Pending...');
	elseif(db_num_rows($approve_rows) == 0)
		return _('Draft');
	elseif($row['inactive'] == 1)
		return _('Rejected');
}
function trans_view_link($row) {
	return viewer_link("<b>".$row['id']."</b>", 'includes/transaction_view.php?Type='.$row['trans_type'].'&'.'ID='.$row['id']);
}
function approve_link($row) {

	$last_action = get_last_approval_trans_action($row["id"]);
	$last_approved = get_last_approval_trans_action($row["id"], true);
	$user_level = $_SESSION['approval']->getLevel($row['trans_type']);

	$approval_btns = button('reject_btn'.$row["id"], "", _('Reject'), ICON_REMOVE,'approval').
	button('approve_btn'.$row["id"], "", _('Approve this Transaction')." #".$row['id']." #".$row['id'], ICON_ADD,'approval')."<span btn='".$row['id']."' class='approval_btn' style='cursor:pointer' title='"._('Approve or Reject this Transaction')." #".$row['id']."' approve_title='"._('Approve this Transaction')."' reject_title='"._('Reject this Transaction')."'>&#9989;</span>";
	$del_btn = button('delete_btn'.$row["id"], "", _('Delete This Draft'), ICON_DELETE);

	if(!empty($last_action)) {
		if($last_action['rejected'] == 0) {
			if($last_action['level'] == $user_level - 1)
				return $approval_btns;
			else
				return '';
		}
		elseif($last_action['rejected'] == 1) {
			if($user_level == 1)
				return $approval_btns;
			else
				return '';
		}
	}
	elseif($user_level == 1)
		return $approval_btns;
	else
		return '';
}
function reject_link($row) {

    if($row['inactive'] == 0)
	    return button('reject_btn'.$row["id"], "", _('Reject'), ICON_REMOVE);
	elseif ($row['inactive'] == 1)
		return button('delete_btn'.$row["id"], "", _('Delete Transaction'), ICON_DELETE);
}
function delete_link($row) {

    if ($_SESSION['wa_current_user']->can_access('SA_APPROVAL_DELETE')) {
        return button('delete_btn' . $row["id"], "Delete", _('Delete Transaction'), ICON_DELETE);
    }

}
$rejected_id = find_submit('reject_btn');
if($rejected_id != -1) {
	$this_trans_id = explode('reject_btn', $rejected_id)[0];
	$trans = get_transaction($this_trans_id);
	reject_transaction($this_trans_id, $_SESSION['wa_current_user']->user, $_SESSION['approval']->getLevel($trans['trans_type']), $_POST['approval_comment']);
	$Ajax->activate('_page_body');
}

$deleted_id = find_submit('delete_btn');
if($deleted_id != -1) {
    $this_trans_id = explode('delete_btn', $deleted_id)[0];
	delete_transaction($this_trans_id);
	display_notification(_('Transaction #'.$this_trans_id.' has been deleted'));
	$Ajax->activate('_page_body');
}

$pending_id = find_submit('pending_btn');
if($pending_id != -1) {
    $this_trans_id = explode('pending_btn', $pending_id)[0];
	revert_transaction($this_trans_id);
	$Ajax->activate('_page_body');
}

$approve_id = find_submit('approve_btn');
if ($approve_id != -1) {
	$this_trans_id = explode("approve_btn", $approve_id)[0];
    $trans = get_transaction($this_trans_id);

    if($trans['inactive'] == 0) {
    	$trans_obj = mb_unserialize(html_entity_decode($trans['transaction']));
    	$cur_level = $_SESSION['approval']->getLevel($trans['trans_type']);

    	begin_transaction(); //commit_transaction() will be called inside execute_approval_transaction
    	approve_transaction($this_trans_id, $_SESSION['wa_current_user']->user, $cur_level, $_POST['approval_comment']);

    	if($cur_level == get_final_approval_level($trans['trans_type'])) {
    		if($trans['is_wo_cost'] == 0)
    			execute_approval_transaction($trans_obj, $trans['trans_type'], $this_trans_id);
    		else
    			execute_approval_work_order_cost($trans_obj, $this_trans_id);
    	}
    	else
    		commit_transaction();
    }

    $Ajax->activate('trans_tbl');
}

$sql = get_manufacturing_approval_inquiry_sql(get_post('user'), get_post('FromDate'), get_post('ToDate'), check_value('settled'));

$cols = array (
	_('ID') => array('name'=>'id', 'fun'=>'trans_view_link', 'ord'=>'desc'),
	_('Trans Type') => array('fun'=>'trans_type'),
	_('Created by') => array('fun'=>'creator_id'),
	_('Created Date') => array('name'=>'created_date', 'type'=>'date', 'ord'=>'desc'),
	_('Person Name') => array(''),
	_('Amount') => array('type'=>'amount', 'fun'=>'get_amount'),
	_('Status') => array('fun'=>'get_status'),
	_('Edit') => array('fun'=>'edit_link', 'align'=>'center'),
	array('fun'=>'approve_link', 'align'=>'center'),
    array('fun'=>'delete_link', 'align'=>'center')

    // array('fun'=>'reject_link', 'align'=>'center')
);

$table =& new_db_pager('trans_tbl', $sql, $cols, null, null, 20);
$table->set_marker('check_overdue', _('Marked items are overdue.'));

$table->width = '80%';

display_db_pager($table);
hidden('ref');
approval_comment_box();
// var_dump($_SESSION['approval']);
end_form();
end_page();
