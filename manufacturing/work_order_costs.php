<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_WORKORDERCOST';
$path_to_root = "..";
include_once($path_to_root . "/includes/approval_class.inc");
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/inventory.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/gl/includes/db/gl_db_bank_trans.inc");

include_once($path_to_root . "/manufacturing/includes/manufacturing_db.inc");
include_once($path_to_root . "/manufacturing/includes/manufacturing_ui.inc");

include_once($path_to_root . "/includes/db/approval_db.inc");

$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(900, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();

if (isset($_GET['approvalTrans'])) {
    if (empty(get_transaction($_GET['approvalTrans']))) {
        display_error(_('The selected Draft does not exist'));
        page($_SESSION['page_title'], false, false, '', $js);
        display_footer_exit();
    } else {
        $help_context = _('Modifying Work Order Draft');
        $_SESSION['page_title'] = sprintf(_("Modifying Work Order Draft # %d"), $_GET['approvalTrans']);
        $trans = get_transaction($_GET['approvalTrans']);
        $trans_obj = mb_unserialize(html_entity_decode($trans['transaction']));
        $order_id = $trans_obj['order_id'];
        $_POST['selected_id'] = $order_id;
        copy_from_draft($_GET['approvalTrans']);
    }
} elseif (!isset($_SESSION['workorder_add_cost']))
    $_SESSION['workorder_add_cost'] = array();

page(_($help_context = "Work Order Additional Costs"), false, false, "", $js);

if (isset($_GET['trans_no']) && $_GET['trans_no'] != "") {
    $_POST['selected_id'] = $_GET['trans_no'];
}

if (!isset($_SESSION['approval']))
    $_SESSION['approval'] = new Approval($_SESSION['wa_current_user']->access);

//--------------------------------------------------------------------------------------------------

if (isset($_GET['AddedID'])) {
    $id = $_GET['AddedID'];
    $stype = ST_WORKORDER;

    display_notification(_("The additional cost has been entered."));

    display_note(get_trans_view_str($stype, $id, _("View this Work Order")));

    display_note(get_gl_view_str($stype, $id, _("View the GL Journal Entries for this Work Order")), 1);

    hyperlink_params("work_order_costs.php", _("Enter another additional cost."), "trans_no=$id");

    hyperlink_no_params("search_work_orders.php", _("Select another &Work Order to Process"));
    br();

    end_page();
    exit;
}

if ((isset($_GET['AddedDraft']) || isset($_GET['UpdatedDraft'])) && isset($_GET['Type'])) {
    $draft = isset($_GET['AddedDraft']) ? $_GET['AddedDraft'] : $_GET['UpdatedDraft'];
    $type = $_GET['Type'];

    display_notification(_('Transaction has been saved to approval list'));

    display_note(viewer_link(_('View this Work Order Additional Costs Draft'), "includes/transaction_view.php?Type=" . $type . "&ID=" . $draft, 'viewlink'), 0, 1);

    display_footer_exit();
}

//--------------------------------------------------------------------------------------------------

$wo_details = get_work_order($_POST['selected_id'], true);

if ($wo_details === false) {
    display_error(_("The order number sent is not valid."));
    exit;
}

//--------------------------------------------------------------------------------------------------

function copy_to_cart()
{
    $cart = $_SESSION['workorder_add_cost'];
    $cart['date_'] = get_post('date_');
    $cart['PaymentType'] = get_post('PaymentType');
    $cart['ref'] = $_POST['ref'];
    $cart['cr_acc'] = $_POST['cr_acc'];
    $cart['costs'] = input_num('costs');
    $cart['dim1'] = $_POST['dim1'];
    $cart['dim2'] = $_POST['dim2'];
    $cart['memo'] = $_POST['memo'];
    $cart['order_id'] = $_POST['selected_id'];
    $_SESSION['workorder_add_cost'] = $cart;
}

function copy_from_draft($trans_id)
{
    global $Refs;

    $trans = get_transaction($trans_id);
    $trans_array = (array)mb_unserialize(html_entity_decode($trans['transaction']));
    $cart = &$_SESSION['workorder_add_cost'];
    $cart['approve_trans_id'] = $trans_id;

    $cart['order_id'] = $trans_array['order_id'];
    $cart['date_'] = $trans_array['date_'];
    $cart['costs'] = $trans_array['costs'];
    $cart['PaymentType'] = $trans_array['PaymentType'];
    $cart['ref'] = $Refs->get_next(ST_JOURNAL, null, get_post('date_'));
    $cart['cr_acc'] = $trans_array['cr_acc'];
    $cart['dim1'] = $trans_array['dim1'];
    $cart['dim2'] = $trans_array['dim2'];
    $cart['memo'] = $trans_array['memo'];

    $_POST['date_'] = $trans_array['date_'];
    $_POST['PaymentType'] = $trans_array['PaymentType'];
    $_POST['ref'] = $Refs->get_next(ST_JOURNAL, null, Today());
    $_POST['cr_acc'] = $trans_array['cr_acc'];
    $_POST['dim1'] = $trans_array['dim1'];
    $_POST['dim2'] = $trans_array['dim2'];
    $_POST['costs'] = price_format($trans_array['costs']);
    $_POST['memo'] = $trans_array['memo'];

    $_SESSION['workorder_add_cost'] = $cart;
    // var_dump($_SESSION['workorder_add_cost']);
}

function can_process($wo_details)
{
    if (input_num('costs') <= 0) {
        display_error(_("The amount entered is not a valid number or less then zero."));
        set_focus('costs');
        return false;
    }

    if (!is_date($_POST['date_'])) {
        display_error(_("The entered date is invalid."));
        set_focus('date_');
        return false;
    } elseif (!is_date_in_fiscalyear($_POST['date_'])) {
        display_error(_("The entered date is out of fiscal year or is closed for further data entry."));
        set_focus('date_');
        return false;
    }
    if (date_diff2(sql2date($wo_details["released_date"]), $_POST['date_'], "d") > 0) {
        display_error(_("The additional cost date cannot be before the release date of the work order."));
        set_focus('date_');
        return false;
    }

    return true;
}

//--------------------------------------------------------------------------------------------------

if (isset($_POST['update_draft_order']) && can_process($wo_details)) {
    $draft_id = $_SESSION['workorder_add_cost']['approve_trans_id'];
    copy_to_cart();
    update_transaction($draft_id, $_SESSION['workorder_add_cost']);
    $user_level = $_SESSION['approval']->getLevel(ST_JOURNAL);
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, $user_level > 0 ? $user_level - 1 : 0, $_POST['memo'], true);
    unset($_SESSION['workorder_add_cost']['approve_trans_id']);
    unset($_SESSION['workorder_add_cost']);
    meta_forward($_SERVER['PHP_SELF'], "UpdatedDraft=" . $draft_id . "&Type=" . ST_JOURNAL);
}

if (isset($_POST['draft_order']) && can_process($wo_details)) {
    copy_to_cart();
    save_transaction(ST_JOURNAL, $_SESSION["wa_current_user"]->user, Today(), $_SESSION['workorder_add_cost'], null, null, false, 1);
    $draft_id = db_insert_id();
    $user_level = $_SESSION['approval']->getLevel(ST_JOURNAL);
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, $user_level > 0 ? $user_level - 1 : 0, $_POST['memo']);
    unset($_SESSION['workorder_add_cost']['approve_trans_id']);
    unset($_SESSION['workorder_add_cost']);
    meta_forward($_SERVER['PHP_SELF'], "AddedDraft=" . $draft_id . "&Type=" . ST_JOURNAL);
}

if (isset($_POST['process']) && can_process($wo_details) == true) {
    $date = $_POST['date_'];
    $memo = $_POST['memo'];
    $ref = $_POST['ref'];

    add_wo_costs_journal($_POST['selected_id'], input_num('costs'), $_POST['PaymentType'],
        $_POST['cr_acc'], $date, $_POST['dim1'], $_POST['dim2'], $memo, $ref);

    meta_forward($_SERVER['PHP_SELF'], "AddedID=" . $_POST['selected_id']);
}

//-------------------------------------------------------------------------------------

display_wo_details($_POST['selected_id']);

//-------------------------------------------------------------------------------------

if (!isset($_POST['ref']))
    $_POST['ref'] = $Refs->get_next(ST_JOURNAL, null, Today());

start_form();

hidden('selected_id', $_POST['selected_id']);
//hidden('WOReqQuantity', $_POST['WOReqQuantity']);

start_table(TABLESTYLE2);

br();


date_row(_("Date:"), 'date_');
ref_row(_("Reference:"), 'ref', '');

yesno_list_row(_("Type:"), 'PaymentType', null, $wo_cost_types[WO_OVERHEAD], $wo_cost_types[WO_LABOUR], true);
if (list_updated('PaymentType'))
    $Ajax->activate('costs');

$item = get_item($wo_details['stock_id']);
$r = get_default_bank_account(get_company_pref('curr_default'));
$_POST['cr_acc'] = $r['account_code'];

if (empty($_GET['approvalTrans']) && !isset($_POST['costs']))
    $_POST['costs'] = price_format(get_post('PaymentType') == WO_OVERHEAD ? $item['overhead_cost'] : $item['labour_cost']);

amount_row(_("Additional Costs:"), 'costs');
gl_all_accounts_list_row(_("Credit Account"), 'cr_acc', null);
textarea_row(_("Memo:"), 'memo', null, 40, 5);
end_table(1);
hidden('dim1', $item["dimension_id"]);
hidden('dim2', $item["dimension2_id"]);

if (approval_required(ST_JOURNAL)) {
    if (isset($_SESSION['workorder_add_cost']['approve_trans_id']))
        submit_center_first('update_draft_order', _('Update Draft'), _('Check entered data and save document as draft'), 'default');
    else
        submit_center_first('draft_order', _('Save as Draft'), _('Check entered data and save document as draft'), 'default');
    if ($_SESSION['approval']->direct_post === true && !isset($_SESSION['workorder_add_cost']['approve_trans_id']))
        submit_center_last('process', _("Process Additional Cost"), '', 'default');
    else
        echo "</center>";
} else
    submit_center('process', _("Process Additional Cost"), true, '', true);

if (isset($_SESSION['workorder_add_cost']['approve_trans_id']))
    show_approval_history($_SESSION['workorder_add_cost']['approve_trans_id']);

end_form();

end_page();

