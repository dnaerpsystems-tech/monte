<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_INVENTORYADJUSTMENT';
$path_to_root = "..";
include_once($path_to_root . "/includes/ui/items_cart.inc");
include_once($path_to_root . "/includes/approval_class.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/fixed_assets/includes/fixed_assets_db.inc");
include_once($path_to_root . "/inventory/includes/item_adjustments_ui.inc");
include_once($path_to_root . "/inventory/includes/inventory_db.inc");
include_once($path_to_root . "/includes/db/approval_db.inc");
include_once($path_to_root . "/admin/db/approval_loc_settings_db.inc");

$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();
if (isset($_GET['NewAdjustment'])) {
    if (isset($_GET['FixedAsset'])) {
        $page_security = 'SA_ASSETDISPOSAL';
        $_SESSION['page_title'] = _($help_context = "Fixed Assets Disposal");
    } else {
        $_SESSION['page_title'] = _($help_context = "Item Adjustments Note");
    }
}
if (isset($_GET['approvalTrans'])) {
    if (empty(get_transaction($_GET['approvalTrans']))) {
        display_error(_('The selected Draft does not exist'));
        page($_SESSION['page_title'], false, false, '', $js);
        display_footer_exit();
    } else {
        $help_context = 'Modifying Draft';
        $_SESSION['page_title'] = sprintf(_("Modifying Stock Adjustments Draft # %d"), $_GET['approvalTrans']);
        handle_new_order();
        $trans = get_transaction($_GET['approvalTrans']);
        copy_from_draft($_GET['approvalTrans'], $trans['transaction']);
    }
}
page($_SESSION['page_title'], false, false, "", $js);

//-----------------------------------------------------------------------------------------------

if (isset($_GET['AddedID'])) {
    $trans_no = $_GET['AddedID'];
    $trans_type = ST_INVADJUST;

    $result = get_stock_adjustment_items($trans_no);
    $row = db_fetch($result);

    if (is_fixed_asset($row['mb_flag'])) {
        display_notification_centered(_("Fixed Assets disposal has been processed"));
        display_note(get_trans_view_str($trans_type, $trans_no, _("&View this disposal")));

        display_note(get_gl_view_str($trans_type, $trans_no, _("View the GL &Postings for this Disposal")), 1, 0);
        hyperlink_params($_SERVER['PHP_SELF'], _("Enter &Another Disposal"), "NewAdjustment=1&FixedAsset=1");
    } else {
        display_notification_centered(_("Items adjustment has been processed"));
        display_note(get_trans_view_str($trans_type, $trans_no, _("&View this adjustment")));

        display_note(get_gl_view_str($trans_type, $trans_no, _("View the GL &Postings for this Adjustment")), 1, 0);

        hyperlink_params($_SERVER['PHP_SELF'], _("Enter &Another Adjustment"), "NewAdjustment=1");
    }

    hyperlink_params("$path_to_root/admin/attachments.php", _("Add an Attachment"), "filterType=$trans_type&trans_no=$trans_no");

    display_footer_exit();
}
if (isset($_GET['AddedDraft']) && isset($_GET['Type'])) {
    $draft = $_GET['AddedDraft'];
    $type = $_GET['Type'];

    display_notification(_('Transaction has been saved to approval list'));

    display_note(viewer_link(_('View this Adjustment'), "includes/transaction_view.php?Type=" . $type . "&ID=" . $draft, 'viewlink'), 0, 1);

    display_footer_exit();
}
if (isset($_GET['UpdatedDraft']) && isset($_GET['Type'])) {
    $draft = $_GET['UpdatedDraft'];
    $type = $_GET['Type'];
    display_notification(_('The draft has been updated'));

    display_note(viewer_link(_('View this Adjustment'), "includes/transaction_view.php?Type=" . $type . "&ID=" . $draft, 'viewlink'), 0, 1);

    display_footer_exit();
}
//--------------------------------------------------------------------------------------------------

function copy_to_cart()
{
    global $Refs;

    $cart = &$_SESSION['adj_items'];
    $cart->tran_date = $_POST['AdjDate'];
    $cart->memo_ = $_POST['memo_'];
    $cart->from_loc = $_POST['StockLocation'];
    $cart->reference = $Refs->get_next(ST_INVADJUST, null, Today());
}

function copy_from_draft($draft_id, $trans_obj)
{
    global $Refs;

    $trans_obj = (array)mb_unserialize(html_entity_decode($trans_obj));
    $cart = &$_SESSION['adj_items'];
    $cart->approve_trans_id = $draft_id;
    $cart->tran_date = $trans_obj['tran_date'];
    $cart->from_loc = $trans_obj['from_loc'];
    $cart->memo_ = $trans_obj['memo_'];
    $cart->reference = $Refs->get_next(ST_INVADJUST, null, Today());
    $cart->line_items = $trans_obj['line_items'];

    $_POST['StockLocation'] = $trans_obj['from_loc'];
    $_POST['memo_'] = $trans_obj['memo_'];
    $_POST['ref'] = $cart->reference;
    $_POST['AdjDate'] = $trans_obj['tran_date'];
}

function line_start_focus()
{
    global $Ajax;

    $Ajax->activate('items_table');
    set_focus('_stock_id_edit');
}

//-----------------------------------------------------------------------------------------------

function handle_new_order()
{
    if (isset($_SESSION['adj_items'])) {
        $_SESSION['adj_items']->clear_items();
        unset ($_SESSION['adj_items']);
    }

    $_SESSION['adj_items'] = new items_cart(ST_INVADJUST);
    $_SESSION['adj_items']->fixed_asset = isset($_GET['FixedAsset']);
    $_POST['AdjDate'] = new_doc_date();
    if (!is_date_in_fiscalyear($_POST['AdjDate']))
        $_POST['AdjDate'] = end_fiscalyear();
    $_SESSION['adj_items']->tran_date = $_POST['AdjDate'];

    if (!isset($_SESSION['approval']))
        $_SESSION['approval'] = new Approval($_SESSION['wa_current_user']->access);
}

//-----------------------------------------------------------------------------------------------

function can_process()
{
    global $SysPrefs;

    $adj = &$_SESSION['adj_items'];
    $locations = get_approval_locations_with_role($_SESSION['wa_current_user']->access);

    if (count($adj->line_items) == 0) {
        display_error(_("You must enter at least one non empty item line."));
        set_focus('stock_id');
        return false;
    }

    if (!in_array($_POST['StockLocation'], $locations)) {
        display_error(_("You dont have enough permissions to make adjustments in selected inventory location."));
        set_focus('StockLocation');
        return false;
    }

    if (!check_reference($_POST['ref'], ST_INVADJUST)) {
        set_focus('ref');
        return false;
    }

    if (!is_date($_POST['AdjDate'])) {
        display_error(_("The entered date for the adjustment is invalid."));
        set_focus('AdjDate');
        return false;
    } elseif (!is_date_in_fiscalyear($_POST['AdjDate'])) {
        display_error(_("The entered date is out of fiscal year or is closed for further data entry."));
        set_focus('AdjDate');
        return false;
    } elseif (!$SysPrefs->allow_negative_stock()) {
        $low_stock = $adj->check_qoh($_POST['StockLocation'], $_POST['AdjDate']);

        if ($low_stock) {
            display_error(_("The adjustment cannot be processed because it would cause negative inventory balance for marked items as of document date or later."));
            unset($_POST['Process']);
            return false;
        }
    }
    return true;
}

//-------------------------------------------------------------------------------

if (isset($_POST['update_draft_order']) && can_process()) {
    $draft_id = $_SESSION['adj_items']->approve_trans_id;
    copy_to_cart();
    update_transaction($draft_id, $_SESSION['adj_items']);
    $user_level = $_SESSION['approval']->getLevel($_SESSION['adj_items']->trans_type);
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, $user_level > 0 ? $user_level - 1 : 0, $_POST['memo_']);
    add_attachment_to_trans(ST_DRAFT, $draft_id, $_SESSION['adj_items']->trans_type,$_POST['ref']);
    meta_forward($_SERVER['PHP_SELF'], "UpdatedDraft=" . $draft_id . "&Type=" . $_SESSION['adj_items']->trans_type);
}

if (isset($_POST['draft_order']) && can_process()) {
    copy_to_cart();
    save_transaction($_SESSION['adj_items']->trans_type, $_SESSION["wa_current_user"]->user, Today(), $_SESSION['adj_items'], null, null, $_SESSION['adj_items']->fixed_asset);
    $draft_id = db_insert_id();
    $user_level = $_SESSION['approval']->getLevel($_SESSION['adj_items']->trans_type);
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, $user_level > 0 ? $user_level - 1 : 0, $_POST['memo_']);
    add_attachment_to_trans(ST_DRAFT, $draft_id, $_SESSION['adj_items']->trans_type,$_POST['ref']);
    meta_forward($_SERVER['PHP_SELF'], "AddedDraft=" . $draft_id . "&Type=" . $_SESSION['adj_items']->trans_type);
}

if (isset($_POST['Process']) && can_process()) {

    $fixed_asset = $_SESSION['adj_items']->fixed_asset;

    $trans_no = add_stock_adjustment($_SESSION['adj_items']->line_items,
        $_POST['StockLocation'], $_POST['AdjDate'], $_POST['ref'], $_POST['memo_']);
    add_attachment_to_trans($_SESSION['adj_items']->trans_type, $trans_no, $_SESSION['adj_items']->trans_type,$_POST['ref']);
    new_doc_date($_POST['AdjDate']);
    $_SESSION['adj_items']->clear_items();
    unset($_SESSION['adj_items']);

    if ($fixed_asset)
        meta_forward($_SERVER['PHP_SELF'], "AddedID=$trans_no&FixedAsset=1");
    else
        meta_forward($_SERVER['PHP_SELF'], "AddedID=$trans_no");

} /*end of process credit note */

//-----------------------------------------------------------------------------------------------

function check_item_data()
{
    if (input_num('qty') == 0) {
        display_error(_("The quantity entered is invalid."));
        set_focus('qty');
        return false;
    }

    if (!check_num('std_cost', 0)) {
        display_error(_("The entered standard cost is negative or invalid."));
        set_focus('std_cost');
        return false;
    }

    return true;
}

//-----------------------------------------------------------------------------------------------

function handle_update_item()
{
    $id = $_POST['LineNo'];
    $_SESSION['adj_items']->update_cart_item($id, input_num('qty'),
        input_num('std_cost'));
    line_start_focus();
}

//-----------------------------------------------------------------------------------------------

function handle_delete_item($id)
{
    $_SESSION['adj_items']->remove_from_cart($id);
    line_start_focus();
}

//-----------------------------------------------------------------------------------------------

function handle_new_item()
{
    add_to_order($_SESSION['adj_items'], $_POST['stock_id'],
        input_num('qty'), input_num('std_cost'));
    line_start_focus();
}

//-----------------------------------------------------------------------------------------------
$id = find_submit('Delete');
if ($id != -1)
    handle_delete_item($id);

if (isset($_POST['AddItem']) && check_item_data()) {
    handle_new_item();
    unset($_POST['selected_id']);
}
if (isset($_POST['UpdateItem']) && check_item_data()) {
    handle_update_item();
    unset($_POST['selected_id']);
}
if (isset($_POST['CancelItemChanges'])) {
    unset($_POST['selected_id']);
    line_start_focus();
}
//-----------------------------------------------------------------------------------------------

if (isset($_GET['NewAdjustment']) || !isset($_SESSION['adj_items'])) {

    if (isset($_GET['FixedAsset']))
        check_db_has_disposable_fixed_assets(_("There are no fixed assets defined in the system."));
    else
        check_db_has_costable_items(_("There are no inventory items defined in the system which can be adjusted (Purchased or Manufactured)."));

    handle_new_order();
}

//-----------------------------------------------------------------------------------------------
start_form(true);

if ($_SESSION['adj_items']->fixed_asset) {
    $items_title = _("Disposal Items");
    $button_title = _("Process Disposal");
} else {
    $items_title = _("Adjustment Items");
    $button_title = _("Process Adjustment");
}

display_order_header($_SESSION['adj_items']);

start_outer_table(TABLESTYLE, "width='70%'", 10);

display_adjustment_items($items_title, $_SESSION['adj_items']);
adjustment_options_controls();

end_outer_table(1, false);

start_table(TABLESTYLE2);

file_row(_("Attach File") . ":", 'filename', 'filename');
if (isset($_SESSION['adj_items']->approve_trans_id))
    show_attachments(ST_DRAFT, $_SESSION['adj_items']->approve_trans_id);

end_table(1);

if (approval_required(ST_INVADJUST)) {
    if (isset($_SESSION['adj_items']->approve_trans_id))
        submit_center_first('update_draft_order', _('Update Draft'), _('Check entered data and save document as draft'), 'default');
    else
        submit_center_first('draft_order', _('Save as Draft'), _('Check entered data and save document as draft'), 'default');
    if ($_SESSION['approval']->direct_post === true)
        submit_center_last('Process', $button_title, '', 'default');
    else
        echo "</center>";
} else
    submit_center('Process', $button_title, true, '', 'default');

if (isset($_SESSION['adj_items']->approve_trans_id))
    show_approval_history($_SESSION['adj_items']->approve_trans_id);
// var_dump($_SESSION['adj_items']);
end_form();
end_page();

