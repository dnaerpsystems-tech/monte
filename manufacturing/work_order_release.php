<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_MANUFRELEASE';
$path_to_root = "..";
include_once($path_to_root . "/includes/approval_class.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");

include_once($path_to_root . "/manufacturing/includes/manufacturing_db.inc");
include_once($path_to_root . "/manufacturing/includes/manufacturing_ui.inc");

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
        $help_context = _('Modifying Work Order Release Draft');
        $_SESSION['page_title'] = sprintf(_("Modifying Work Order Release Draft # %d"), $_GET['approvalTrans']);
        copy_from_draft($_GET['approvalTrans']);
    }
} elseif (!isset($_SESSION['workorder_release']))
    $_SESSION['workorder_release'] = array();

page(_($help_context = "Work Order Release to Manufacturing"), false, false, "", $js);

if (isset($_GET["trans_no"])) {
    $selected_id = $_GET["trans_no"];
} elseif (isset($_POST["selected_id"])) {
    $selected_id = $_POST["selected_id"];
} else {
    display_note("This page must be called with a work order reference");
    exit;
}

if (!isset($_SESSION['approval']))
    $_SESSION['approval'] = new Approval($_SESSION['wa_current_user']->access);

if ((isset($_GET['AddedDraft']) || isset($_GET['UpdatedDraft'])) && isset($_GET['Type'])) {
    $draft = isset($_GET['AddedDraft']) ? $_GET['AddedDraft'] : $_GET['UpdatedDraft'];
    $type = $_GET['Type'];

    display_notification(_('Transaction has been saved to approval list'));

    display_note(viewer_link(_('View this Work Order Release Draft'), "includes/transaction_view.php?Type=" . $type . "&ID=" . $draft, 'viewlink'), 0, 1);

    display_footer_exit();
}

//------------------------------------------------------------------------------------

function can_process($myrow)
{
    if ($myrow['released']) {
        display_error(_("This work order has already been released."));
        set_focus('released');
        return false;
    }

    // make sure item has components
    // We don't need to stop the user to release it if it's and advanced order.
    // The user know what he is doing.

    if (!has_bom($myrow['stock_id']) && $myrow['type'] != WO_ADVANCED) {
        display_error(_("This Work Order cannot be released. The selected item to manufacture does not have a bom."));
        set_focus('stock_id');
        return false;
    }

    return true;
}

//------------------------------------------------------------------------------------

if (isset($_POST['update_draft_order'])) {
    $draft_id = $_SESSION['workorder_release']['approve_trans_id'];
    copy_to_cart();
    update_transaction($draft_id, $_SESSION['workorder_release']);
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, 0, $_POST['memo_']);
    unset($_SESSION['workorder_release']['approve_trans_id']);
    unset($_SESSION['workorder_release']);
    meta_forward($_SERVER['PHP_SELF'], "UpdatedDraft=" . $draft_id . "&Type=" . ST_WORKORDER);
}

if (isset($_POST['draft_order'])) {
    copy_to_cart();
    save_transaction(ST_WORKORDER, $_SESSION["wa_current_user"]->user, Today(), $_SESSION['workorder_release']);
    $draft_id = db_insert_id();
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, 0, $_POST['memo_']);
    unset($_SESSION['workorder_release']['approve_trans_id']);
    unset($_SESSION['workorder_release']);
    meta_forward($_SERVER['PHP_SELF'], "AddedDraft=" . $draft_id . "&Type=" . ST_WORKORDER);
}

if (isset($_POST['release'])) {
    release_work_order($selected_id, $_POST['released_date'], $_POST['memo_']);

    display_notification(_("The work order has been released to manufacturing."));

    display_note(get_trans_view_str(ST_WORKORDER, $selected_id, _("View this Work Order")));

    hyperlink_no_params("search_work_orders.php", _("Select another &work order"));
    br();

    $Ajax->activate('_page_body');
    end_page();
    exit;
}

//------------------------------------------------------------------------------------

function copy_to_cart()
{
    $cart = $_SESSION['workorder_release'];
    $cart['released_date'] = $_POST['released_date'];
    $cart['memo_'] = $_POST['memo_'];
    $_SESSION['workorder_release'] = $cart;
}

function copy_from_draft($trans_id)
{
    global $Refs;

    $trans = get_transaction($trans_id);
    $trans_array = (array)mb_unserialize(html_entity_decode($trans['transaction']));
    $cart = &$_SESSION['workorder_release'];
    $cart['approve_trans_id'] = $trans_id;

    $cart['released_date'] = $trans_array['released_date'];
    $cart['memo_'] = $trans_array['memo_'];

    $_POST['released_date'] = $trans_array['released_date'];
    $_POST['memo_'] = $trans_array['memo_'];

    $_SESSION['workorder_release'] = $cart;
    // var_dump($_SESSION['workorder_release']);
}

start_form();

$myrow = get_work_order($selected_id);

$_POST['released'] = $myrow["released"];
$_POST['memo_'] = "";

if (can_process($myrow)) {
    start_table(TABLESTYLE2);

    label_row(_("Work Order #:"), $selected_id);
    label_row(_("Work Order Reference:"), $myrow["wo_ref"]);

    date_row(_("Released Date") . ":", 'released_date');

    textarea_row(_("Memo:"), 'memo_', $_POST['memo_'], 40, 5);

    end_table(1);

    submit_center('release', _("Release Work Order"), true, '', 'default');

    hidden('selected_id', $selected_id);
    hidden('stock_id', $myrow['stock_id']);

}
if (isset($_SESSION['workorder_release']['approve_trans_id']))
    show_approval_history($_SESSION['workorder_release']['approve_trans_id']);

end_form();

end_page();

