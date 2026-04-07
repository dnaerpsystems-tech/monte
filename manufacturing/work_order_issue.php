<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_MANUFISSUE';
$path_to_root = "..";

include_once($path_to_root . "/includes/approval_class.inc");
include_once($path_to_root . "/includes/ui/items_cart.inc");

include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/manufacturing/includes/manufacturing_db.inc");
include_once($path_to_root . "/manufacturing/includes/manufacturing_ui.inc");
include_once($path_to_root . "/manufacturing/includes/work_order_issue_ui.inc");

include_once($path_to_root . "/includes/db/approval_db.inc");

$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();

if (isset($_GET['approvalTrans'])) {
    if (empty(get_transaction($_GET['approvalTrans']))) {
        display_error(_('The selected Draft does not exist'));
        page($_SESSION['page_title'], false, false, '', $js);
        display_footer_exit();
    } else {
        $help_context = 'Modifying Work Order Issue Draft';
        $_SESSION['page_title'] = sprintf(_("Modifying Work Order Issue Draft # %d"), $_GET['approvalTrans']);
        $trans = get_transaction($_GET['approvalTrans']);
        $trans_obj = mb_unserialize(html_entity_decode($trans['transaction']));
        $order_id = $trans_obj->order_id;
        $_GET['trans_no'] = $order_id;
        // var_dump($trans_obj);
        handle_new_order();
    }
}

page(_($help_context = "Issue Items to Work Order"), false, false, "", $js);

//-----------------------------------------------------------------------------------------------

if (isset($_GET['AddedID'])) {
    $id = $_GET['AddedID'];
    display_notification(_("The work order issue has been entered."));

    display_note(get_trans_view_str(ST_WORKORDER, $id, _("View this Work Order")));

    display_note(get_gl_view_str(ST_WORKORDER, $id, _("View the GL Journal Entries for this Work Order")), 1);

    hyperlink_no_params("search_work_orders.php", _("Select another &Work Order to Process"));

    display_footer_exit();
}

if (isset($_GET['AddedDraft']) && isset($_GET['Type'])) {
    $draft = $_GET['AddedDraft'];
    $type = $_GET['Type'];

    display_notification(_('Transaction has been saved to approval list'));

    display_note(viewer_link(_('View this Work Order Issue'), "includes/transaction_view.php?Type=" . $type . "&ID=" . $draft, 'viewlink'), 0, 1);

    display_footer_exit();
}
if (isset($_GET['UpdatedDraft']) && isset($_GET['Type'])) {
    $draft = $_GET['UpdatedDraft'];
    $type = $_GET['Type'];
    display_notification(_('The draft has been updated'));

    display_note(viewer_link(_('View this Work Order Issue'), "includes/transaction_view.php?Type=" . $type . "&ID=" . $draft, 'viewlink'), 0, 1);

    display_footer_exit();
}
//--------------------------------------------------------------------------------------------------

function line_start_focus()
{
    global $Ajax;

    $Ajax->activate('items_table');
    set_focus('_stock_id_edit');
}

//--------------------------------------------------------------------------------------------------

function handle_new_order()
{
    if (isset($_SESSION['issue_items'])) {
        $_SESSION['issue_items']->clear_items();
        unset ($_SESSION['issue_items']);
    }

    $_SESSION['issue_items'] = new items_cart(ST_MANUISSUE);
    $_SESSION['issue_items']->order_id = $_GET['trans_no'];

    if (!isset($_SESSION['approval']))
        $_SESSION['approval'] = new Approval($_SESSION['wa_current_user']->access);
}

function copy_to_cart()
{
    global $Refs;

    $cart = &$_SESSION['issue_items'];
    $cart->date_ = $_POST['date_'];
    $cart->memo_ = $_POST['memo_'];
    $cart->Location = $_POST['Location'];
    $cart->IssueType = $_POST['IssueType'];
    $cart->WorkCentre = $_POST['WorkCentre'];
    $cart->reference = $Refs->get_next(ST_MANUISSUE, null, Today());
}

function copy_from_draft($draft_id, $trans_obj)
{
    global $Refs, $Ajax;

    $_SESSION['issue_items']->approve_trans_id = $draft_id;

    $_SESSION['issue_items']->date_ = $trans_obj->date_;
    $_SESSION['issue_items']->Location = $trans_obj->Location;
    $_SESSION['issue_items']->IssueType = $trans_obj->IssueType;
    $_SESSION['issue_items']->WorkCentre = $trans_obj->WorkCentre;
    $_SESSION['issue_items']->memo_ = $trans_obj->memo_;
    $_SESSION['issue_items']->reference = $Refs->get_next(ST_MANUISSUE, null, Today());
    $_SESSION['issue_items']->line_items = $trans_obj->line_items;

    $_POST['Location'] = $trans_obj->Location;
    $_POST['IssueType'] = $trans_obj->IssueType;
    $_POST['memo_'] = $trans_obj->memo_;
    $_POST['ref'] = $Refs->get_next(ST_MANUISSUE, null, Today());
    $_POST['date_'] = $trans_obj->date_;
    $_POST['WorkCentre'] = $trans_obj->WorkCentre;
    // $Ajax->activate('_page_body');
}

//-----------------------------------------------------------------------------------------------
function can_process()
{
    if (!is_date($_POST['date_'])) {
        display_error(_("The entered date for the issue is invalid."));
        set_focus('date_');
        return false;
    } elseif (!is_date_in_fiscalyear($_POST['date_'])) {
        display_error(_("The entered date is out of fiscal year or is closed for further data entry."));
        set_focus('date_');
        return false;
    }
    if (!check_reference($_POST['ref'], ST_MANUISSUE)) {
        set_focus('ref');
        return false;
    }

    $failed_item = $_SESSION['issue_items']->check_qoh($_POST['Location'], $_POST['date_'], !$_POST['IssueType']);
    if ($failed_item) {
        display_error(_("The issue cannot be processed because it would cause negative inventory balance for marked items as of document date or later."));
        return false;
    }

    return true;
}

if (isset($_POST['update_draft_order']) && can_process()) {
    $draft_id = $_SESSION['issue_items']->approve_trans_id;
    copy_to_cart();
    update_transaction($draft_id, $_SESSION['issue_items']);
    $user_level = $_SESSION['approval']->getLevel($_SESSION['issue_items']->trans_type);
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, $user_level > 0 ? $user_level - 1 : 0, $_POST['memo_'], true);
    meta_forward($_SERVER['PHP_SELF'], "UpdatedDraft=" . $draft_id . "&Type=" . $_SESSION['issue_items']->trans_type);
}

if (isset($_POST['draft_order']) && can_process()) {
    copy_to_cart();
    save_transaction($_SESSION['issue_items']->trans_type, $_SESSION["wa_current_user"]->user, Today(), $_SESSION['issue_items'], null, null, $_SESSION['issue_items']->fixed_asset);
    $draft_id = db_insert_id();
    $user_level = $_SESSION['approval']->getLevel($_SESSION['issue_items']->trans_type);
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, $user_level > 0 ? $user_level - 1 : 0, $_POST['memo_']);
    meta_forward($_SERVER['PHP_SELF'], "AddedDraft=" . $draft_id . "&Type=" . $_SESSION['issue_items']->trans_type);
}

if (isset($_POST['Process']) && can_process()) {

    // if failed, returns a stockID
    $failed_data = add_work_order_issue($_SESSION['issue_items']->order_id,
        $_POST['ref'], $_POST['IssueType'], $_SESSION['issue_items']->line_items,
        $_POST['Location'], $_POST['WorkCentre'], $_POST['date_'], $_POST['memo_']);

    if ($failed_data != null) {
        display_error(_("The process cannot be completed because there is an insufficient total quantity for a component.") . "<br>"
            . _("Component is :") . $failed_data[0] . "<br>"
            . _("From location :") . $failed_data[1] . "<br>");
    } else {
        meta_forward($_SERVER['PHP_SELF'], "AddedID=" . $_SESSION['issue_items']->order_id);
    }

} /*end of process credit note */

//-----------------------------------------------------------------------------------------------

function check_item_data()
{
    if (input_num('qty') == 0 || !check_num('qty', 0)) {
        display_error(_("The quantity entered is negative or invalid."));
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
    if ($_POST['UpdateItem'] != "" && check_item_data()) {
        $id = $_POST['LineNo'];
        $_SESSION['issue_items']->update_cart_item($id, input_num('qty'), input_num('std_cost'));
    }
    line_start_focus();
}

//-----------------------------------------------------------------------------------------------

function handle_delete_item($id)
{
    $_SESSION['issue_items']->remove_from_cart($id);
    line_start_focus();
}

//-----------------------------------------------------------------------------------------------

function handle_new_item()
{
    if (!check_item_data())
        return;

    add_to_issue($_SESSION['issue_items'], $_POST['stock_id'], input_num('qty'),
        input_num('std_cost'));
    line_start_focus();
}

//-----------------------------------------------------------------------------------------------
$id = find_submit('Delete');
if ($id != -1)
    handle_delete_item($id);

if (isset($_POST['AddItem']))
    handle_new_item();

if (isset($_POST['UpdateItem']))
    handle_update_item();

if (isset($_POST['CancelItemChanges'])) {
    line_start_focus();
}

//-----------------------------------------------------------------------------------------------

if (isset($_GET['trans_no'])) {
    handle_new_order();
}

if (isset($_GET['approvalTrans']))
    copy_from_draft($_GET['approvalTrans'], $trans_obj);

//-----------------------------------------------------------------------------------------------

display_wo_details($_SESSION['issue_items']->order_id);
echo "<br>";

start_form();

start_table(TABLESTYLE, "width='90%'", 10);
echo "<tr><td>";
display_issue_items(_("Items to Issue"), $_SESSION['issue_items']);
issue_options_controls();
echo "</td></tr>";

end_table(1);

if (approval_required(ST_MANUISSUE)) {
    if (isset($_SESSION['issue_items']->approve_trans_id))
        submit_center_first('update_draft_order', _('Update Draft'), _('Check entered data and save document as draft'), 'default');
    else
        submit_center_first('draft_order', _('Save as Draft'), _('Check entered data and save document as draft'), 'default');

    if ($_SESSION['approval']->direct_post === true && !isset($_SESSION['issue_items']->approve_trans_id))
        submit_center_last('Process', _("Process Issue"), '', 'default');
    else
        echo "</center>";
} else
    submit_center('Process', _("Process Issue"), true, '', 'default');

if (isset($_SESSION['issue_items']->approve_trans_id))
    show_approval_history($_SESSION['issue_items']->approve_trans_id);

end_form();

end_page();
