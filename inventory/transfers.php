<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_LOCATIONTRANSFER';
$path_to_root = "..";
include_once($path_to_root . "/includes/ui/items_cart.inc");
include_once($path_to_root . "/includes/approval_class.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/inventory/includes/stock_transfers_ui.inc");
include_once($path_to_root . "/inventory/includes/inventory_db.inc");
include_once($path_to_root . '/includes/ui/import_export.inc');
include_once($path_to_root . "/includes/db/approval_db.inc");
include_once($path_to_root . "/admin/db/approval_loc_settings_db.inc");

$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();

if (isset($_GET['NewTransfer'])) {
    if (isset($_GET['FixedAsset'])) {
        $page_security = 'SA_ASSETTRANSFER';
        $_SESSION['page_title'] = _($help_context = "Fixed Assets Location Transfers");
    } else {
        $_SESSION['page_title'] = _($help_context = "Inventory Location Transfers");
    }
}
if(isset($_GET['approvalTrans'])) {
    if(empty(get_transaction($_GET['approvalTrans']))) {
        display_error(_('The selected Draft does not exist'));
        page($_SESSION['page_title'], false, false, '', $js);
        display_footer_exit();
    }
    else {
        $help_context = 'Modifying Draft';
        $_SESSION['page_title'] = sprintf( _("Modifying Stock Transfer Draft # %d"), $_GET['approvalTrans']);
        handle_new_order();
        $trans = get_transaction($_GET['approvalTrans']);
        copy_from_draft($_GET['approvalTrans'], $trans['transaction']);
    }
}

page($_SESSION['page_title'], false, false, "", $js);

//-----------------------------------------------------------------------------------------------

check_db_has_costable_items(_("There are no inventory items defined in the system (Purchased or manufactured items)."));

//-----------------------------------------------------------------------------------------------

if (isset($_GET['AddedID'])) {
    $trans_no = $_GET['AddedID'];
    $trans_type = ST_LOCTRANSFER;

    display_notification_centered(_("Inventory transfer has been processed"));
    display_note(get_trans_view_str($trans_type, $trans_no, _("&View this transfer")));

    $itm = db_fetch(get_stock_transfer_items($_GET['AddedID']));

    if (is_fixed_asset($itm['mb_flag']))
        hyperlink_params($_SERVER['PHP_SELF'], _("Enter &Another Fixed Assets Transfer"), "NewTransfer=1&FixedAsset=1");
    else
        hyperlink_params($_SERVER['PHP_SELF'], _("Enter &Another Inventory Transfer"), "NewTransfer=1");

    display_footer_exit();
}

if(isset($_GET['AddedDraft']) && isset($_GET['Type'])) {
    $draft = $_GET['AddedDraft'];
    $type = $_GET['Type'];

    display_notification(_('Transaction has been saved to approval list'));

    display_note(viewer_link(_('View this Transfer'), "includes/transaction_view.php?Type=".$type."&ID=".$draft, 'viewlink'), 0, 1);

    display_footer_exit();
}
if(isset($_GET['UpdatedDraft']) && isset($_GET['Type'])) {
    $draft = $_GET['UpdatedDraft'];
    $type = $_GET['Type'];
    display_notification(_('The draft has been updated'));

    display_note(viewer_link(_('View this Transfer'), "includes/transaction_view.php?Type=".$type."&ID=".$draft, 'viewlink'), 0, 1);

    display_footer_exit();
}

//--------------------------------------------------------------------------------------------------

function can_process() {
    global $SysPrefs;

    $tr = &$_SESSION['transfer_items'];
    $input_error = 0;
    $locations = get_approval_locations_with_role($_SESSION['wa_current_user']->access);

    if (count($tr->line_items) == 0) {
        display_error(_("You must enter at least one non empty item line."));
        set_focus('stock_id');
        $input_error = 1;
    }
    if (!check_reference($_POST['ref'], ST_LOCTRANSFER)) {
        set_focus('ref');
        $input_error = 1;
    } elseif (!is_date($_POST['AdjDate'])) {
        display_error(_("The entered transfer date is invalid."));
        set_focus('AdjDate');
        $input_error = 1;
    } elseif (!is_date_in_fiscalyear($_POST['AdjDate'])) {
        display_error(_("The entered date is out of fiscal year or is closed for further data entry."));
        set_focus('AdjDate');
        $input_error = 1;
    } elseif (!in_array($_POST['FromStockLocation'], $locations)) {
        display_error(_("You dont have enough permissions to make transfer from selected inventory location."));
        set_focus('FromStockLocation');
        $input_error = 1;
    } elseif (!in_array($_POST['ToStockLocation'], $locations)) {
        display_error(_("You dont have enough permissions to make transfer to selected inventory location."));
        set_focus('ToStockLocation');
        $input_error = 1;
    } elseif ($_POST['FromStockLocation'] == $_POST['ToStockLocation']) {
        display_error(_("The locations to transfer from and to must be different."));
        set_focus('FromStockLocation');
        $input_error = 1;
    } elseif (!$SysPrefs->allow_negative_stock()) {
        $low_stock = $tr->check_qoh($_POST['FromStockLocation'], $_POST['AdjDate'], true);

        if ($low_stock) {
            display_error(_("The transfer cannot be processed because it would cause negative inventory balance in source location for marked items as of document date or later."));
            $input_error = 1;
        }
    }

    if ($input_error == 1) {
        unset($_POST['Process']);
        return false;
    }

    return true;
}

function copy_to_cart() {
    global $Refs;

    $cart = &$_SESSION['transfer_items'];
    $cart->tran_date = $_POST['AdjDate'];
    $cart->memo_ = $_POST['memo_'];
    $cart->from_loc = $_POST['FromStockLocation'];
    $cart->to_loc = $_POST['ToStockLocation'];
    $cart->reference = $Refs->get_next(ST_LOCTRANSFER, null, Today());
}

function copy_from_draft($draft_id, $trans_obj) {
    global $Refs;

    $trans_obj = (array)mb_unserialize(html_entity_decode($trans_obj));
    $cart = &$_SESSION['transfer_items'];
    $cart->approve_trans_id = $draft_id;
    $cart->tran_date = $trans_obj['tran_date'];
    $cart->from_loc = $trans_obj['from_loc'];
    $cart->to_loc = $trans_obj['to_loc'];
    $cart->memo_ = $trans_obj['memo_'];
    $cart->reference = $Refs->get_next(ST_LOCTRANSFER, null, Today());
    $cart->line_items = $trans_obj['line_items'];

    $_POST['FromStockLocation'] = $trans_obj['from_loc'];
    $_POST['ToStockLocation'] = $trans_obj['to_loc'];
    $_POST['memo_'] = $trans_obj['memo_'];
    $_POST['ref'] = $cart->reference;
    $_POST['AdjDate'] = $trans_obj['tran_date'];
}

function line_start_focus() {
  global    $Ajax;

  $Ajax->activate('items_table');
  set_focus('_stock_id_edit');
}
//-----------------------------------------------------------------------------------------------

function handle_new_order()
{
    if (isset($_SESSION['transfer_items']))
    {
        $_SESSION['transfer_items']->clear_items();
        unset ($_SESSION['transfer_items']);
    }

    $_SESSION['transfer_items'] = new items_cart(ST_LOCTRANSFER);
  $_SESSION['transfer_items']->fixed_asset = isset($_GET['FixedAsset']);
    $_POST['AdjDate'] = new_doc_date();
    if (!is_date_in_fiscalyear($_POST['AdjDate']))
        $_POST['AdjDate'] = end_fiscalyear();
    $_SESSION['transfer_items']->tran_date = $_POST['AdjDate'];

    if(!isset($_SESSION['approval']))
        $_SESSION['approval'] = new Approval($_SESSION['wa_current_user']->access);
}

//-----------------------------------------------------------------------------------------------

if(isset($_POST['update_draft_order']) && can_process()) {
    $draft_id = $_SESSION['transfer_items']->approve_trans_id;
    copy_to_cart();
    update_transaction($draft_id, $_SESSION['transfer_items']);
    $user_level = $_SESSION['approval']->getLevel($_SESSION['transfer_items']->trans_type);
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, $user_level>0?$user_level-1:0, $_POST['memo_'],true);
    add_attachment_to_trans(ST_DRAFT, $draft_id, $_SESSION['transfer_items']->trans_type,$_POST['ref']);
    meta_forward($_SERVER['PHP_SELF'], "UpdatedDraft=".$draft_id."&Type=".$_SESSION['transfer_items']->trans_type);
}

if(isset($_POST['draft_order']) && can_process()) {
    copy_to_cart();
    save_transaction($_SESSION['transfer_items']->trans_type, $_SESSION["wa_current_user"]->user, Today(), $_SESSION['transfer_items'], null, null, $_SESSION['transfer_items']->fixed_asset);
    $draft_id = db_insert_id();
    $user_level = $_SESSION['approval']->getLevel($_SESSION['transfer_items']->trans_type);
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, $user_level>0?$user_level-1:0, $_POST['memo_']);
    add_attachment_to_trans(ST_DRAFT, $draft_id, $_SESSION['transfer_items']->trans_type,$_POST['ref']);
    meta_forward($_SERVER['PHP_SELF'], "AddedDraft=".$draft_id."&Type=".$_SESSION['transfer_items']->trans_type);
}

//-------------------------------------------------------------------------------

if (isset($_POST['Process']) && can_process())
{

    $trans_no = add_stock_transfer($_SESSION['transfer_items']->line_items,
        $_POST['FromStockLocation'], $_POST['ToStockLocation'],
        $_POST['AdjDate'], $_POST['ref'], $_POST['memo_']);
    new_doc_date($_POST['AdjDate']);
    add_attachment_to_trans($_SESSION['transfer_items']->trans_type, $trans_no, $_SESSION['transfer_items']->trans_type,$_POST['ref']);

    $_SESSION['transfer_items']->clear_items();
    unset($_SESSION['transfer_items']);

    meta_forward($_SERVER['PHP_SELF'], "AddedID=$trans_no");
} /*end of process credit note */

//-----------------------------------------------------------------------------------------------

function check_item_data()
{
    if (!check_num('qty', 0) || input_num('qty') == 0) {
        display_error(_("The quantity entered must be a positive number."));
        set_focus('qty');
        return false;
    }
    return true;
}

//-----------------------------------------------------------------------------------------------

function handle_update_item()
{
    $id = $_POST['LineNo'];
    if (!isset($_POST['std_cost']))
        $_POST['std_cost'] = $_SESSION['transfer_items']->line_items[$id]->standard_cost;
    $_SESSION['transfer_items']->update_cart_item($id, input_num('qty'), $_POST['std_cost']);
    line_start_focus();
}

//-----------------------------------------------------------------------------------------------

function handle_delete_item($id)
{
    $_SESSION['transfer_items']->remove_from_cart($id);
    line_start_focus();
}

//-----------------------------------------------------------------------------------------------

function handle_new_item()
{
    if (!isset($_POST['std_cost']))
        $_POST['std_cost'] = 0;
    add_to_order($_SESSION['transfer_items'], $_POST['stock_id'], input_num('qty'), $_POST['std_cost']);
    unset($_POST['stock_id']);
    line_start_focus();
}

//-----------------------------------------------------------------------------------------------
$id = find_submit('Delete');
if ($id != -1)
    handle_delete_item($id);

if (isset($_POST['AddItem']) && check_item_data())
    handle_new_item();

if (isset($_POST['UpdateItem']) && check_item_data())
    handle_update_item();

if (isset($_POST['CancelItemChanges'])) {
    line_start_focus();
}
//-----------------------------------------------------------------------------------------------

if (isset($_GET['NewTransfer']) || !isset($_SESSION['transfer_items'])) {
    if (isset($_GET['fixed_asset']))
        check_db_has_disposable_fixed_assets(_("There are no fixed assets defined in the system."));
    else
        check_db_has_costable_items(_("There are no inventory items defined in the system (Purchased or manufactured items)."));

    handle_new_order();
}

//-----------------------------------------------------------------------------------------------
start_form(true);

display_order_header($_SESSION['transfer_items']);

start_table(TABLESTYLE, "width='70%'", 10);
start_row();
echo "<td>";
display_transfer_items(_("Items"), $_SESSION['transfer_items']);
transfer_options_controls();
echo "</td>";
end_row();
end_table(1);

// submit_center_first('Update', _("Update"), '', null);

start_table(TABLESTYLE2);

file_row(_("Attach File") . ":", 'filename', 'filename');
if (isset($_SESSION['transfer_items']->approve_trans_id))
    show_attachments(ST_DRAFT, $_SESSION['transfer_items']->approve_trans_id);

end_table(1);

if(approval_required(ST_LOCTRANSFER)) {
    if(isset($_SESSION['transfer_items']->approve_trans_id))
        submit_center_first('update_draft_order', _('Update Draft'), _('Check entered data and save document as draft'), 'default');
    else
        submit_center_first('draft_order', _('Save as Draft'), _('Check entered data and save document as draft'), 'default');

    if($_SESSION['approval']->direct_post === true && !isset($_SESSION['transfer_items']->approve_trans_id))
        submit_center_last('Process', _("Process Transfer"), '', 'default');
    else
        echo "</center>";
}
else
    submit_center('Process', _("Process Transfer"), true, '',  'default');

if(isset($_SESSION['transfer_items']->approve_trans_id))
    show_approval_history($_SESSION['transfer_items']->approve_trans_id);
// var_dump($_SESSION['approval']);
end_form();
end_page();

