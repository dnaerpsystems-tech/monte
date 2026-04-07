<?php

$page_security = 'SA_INVENTORY_RECONCILIATION_VIEW';
$path_to_root  = '../..';
include_once($path_to_root.'/includes/ui/items_cart.inc');
include_once($path_to_root.'/includes/db_pager.inc');
include_once($path_to_root.'/includes/session.inc');
include_once($path_to_root.'/includes/ui.inc');

include_once($path_to_root . "/inventory/includes/db/inventory_reconcilation_db.inc");
include_once($path_to_root . "/inventory/includes/inventory_reconcilation_ui.inc");

$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(900, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();

page(_($help_context = 'Inventory Reconciliation Drafts'), false, false, "", $js);

//------------------------------------------------------------------------------------------------

function draft_link($row) {
    return pager_link("<b>".$row['draft_id']."</b>", "/inventory/inventory_reconciliation.php?draft_id=".$row['draft_id']);
}

function loc_name($row) {
    $res = get_item_location($row['loc_code']);

    return $res['location_name'];
}

function get_user_id($row) {
    $user = get_user($row['user_id']);

    return $user['user_id'];
}

function get_status($row) {
    return $row['approved_to_trans_id'] == 0 ? _('Not Processed') : _('Processed');
}

function process_button($row) {

    if($row['approved_to_trans_id'] == 0 && $_SESSION['wa_current_user']->can_access('SA_DIRECTRECONCILATION'))
        return button('process_'.$row['draft_id'], 'Approve', '', ICON_SUBMIT);

    return '';
}

function delete_button($row) {

    if($row['approved_to_trans_id'] == 0)
        return button('delete_'.$row['draft_id'], 'Delete', '', ICON_DELETE);

    return '';
}

start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();

users_list_cells(_('Select User:'), 'user', null, true, _('All Users'));
locations_list_cells(_('Location:'), 'loc_code', null, _('All Locations'), true);
date_cells(_("From:"), 'from_date', '', null, -user_transaction_days());
date_cells(_("To:"), 'to_date', '', null);

check_cells(_("Processed:"), 'show_processed');

submit_cells('RefreshInquiry', _("Search"),'',_('Refresh Inquiry'), 'default');
end_row();
end_table();

//------------------------------------------------------------------------------------------------

if (get_post('RefreshInquiry') || list_updated('user') || list_updated('loc_code'))
    $Ajax->activate('_page_body');

$delete_id = find_submit('delete_');

if ($delete_id != -1) {
    delete_ir_transaction($delete_id);
 display_notification(_('The selected draft has been deleted').' #'.$delete_id);
            $Ajax->activate('_page_body');
}

$approve_id = find_submit('process_');

if ($approve_id != -1) {
    global $Refs;
    $this_trans_id = explode("process_", $approve_id)[0];
    $trans = get_ir_transaction($this_trans_id);

    if($trans['inactive'] == 0) {
        $trans_obj = unserialize($trans['transaction']);

        begin_transaction();

        if (isset($_SESSION['adj_items'])) {
            $_SESSION['adj_items']->clear_items();
            unset ($_SESSION['adj_items']);
        }

        $_SESSION['adj_items'] = new items_cart(ST_INVRECONCILE);
        $_SESSION['adj_items']->fixed_asset = $trans_obj->fixed_asset;

        if (!is_date_in_fiscalyear($trans_obj->tran_date))
            $_SESSION['adj_items']->tran_date = end_fiscalyear();
        else
            $_SESSION['adj_items']->tran_date = $trans_obj->tran_date;

        $_SESSION['adj_items']->line_items = $trans_obj->line_items;

        $ref = $Refs->get_next(ST_INVRECONCILE, null, array('location'=>$trans['loc_code'], 'date'=>$_SESSION['adj_items']->tran_date));

        $trans_no = add_stock_reconcile($_SESSION['adj_items']->line_items, $trans['loc_code'], $_SESSION['adj_items']->tran_date, $ref, '');
        $_SESSION['adj_items']->clear_items();
        unset($_SESSION['adj_items']);

        approve_ir_transaction($this_trans_id, $trans_no);

        commit_transaction();

        // var_dump($_SESSION['adj_items']);
        if($trans_no) {
            display_notification(_('The selected transaction has been processed').' #'.$trans_no);
            $Ajax->activate('_page_body');
        }
    }

    // $Ajax->activate('trans_tbl');
}

$sql = get_reconcilation_sql(get_post('from_date'), get_post('to_date'), get_post('loc_code'), get_post('user'), check_value('show_processed'));

$cols = array(
    _("Draft #") => array('fun'=>'draft_link', 'align'=>'center'),
    _("Date") => array('type'=>'date'),
    _("Created By") => array('fun'=>'get_user_id'),
    _("Location") => array('fun'=>'loc_name'),
    _('Status') => array('fun'=>'get_status', 'align'=>'center'),
    _('Process') => array('fun'=>'process_button', 'align'=>'center'),
_('Delete') => array('fun'=>'delete_button', 'align'=>'center')
);

$table =& new_db_pager('trans_tbl', $sql, $cols);
// $table->set_marker('check_overdue', _("Marked items are overdue."));

$table->width = "85%";

display_db_pager($table);

end_form();
end_page();
