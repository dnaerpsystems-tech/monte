<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_INVENTORYRECONCILATION';
$path_to_root = "..";
include_once($path_to_root . "/includes/ui/items_cart.inc");

include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
add_access_extensions();
include_once($path_to_root . "/fixed_assets/includes/fixed_assets_db.inc");
include_once($path_to_root . "/inventory/includes/inventory_reconcilation_merge_ui.inc");
include_once($path_to_root . "/inventory/includes/inventory_db.inc");
include_once($path_to_root . "/inventory/includes/inventory_db.inc");
include_once($path_to_root . "/inventory/includes/db/inventory_reconcilation_db.inc");
include_once($path_to_root . "/includes/db/approval_db.inc");
$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();
add_js_ufile($path_to_root . '/inventory/js/jquery_check.js');
add_js_ufile($path_to_root . '/inventory/js/inventory_reconcilation.js');
$_SESSION['page_title'] = _($help_context = "Inventory Reconcilation Merge");
page(@$_SESSION['page_title'], false, false, "", $js);

//-----------------------------------------------------------------------------------------------

//---------------------------------------------------
$id = find_submit('_select');
if ($id != -1)
    handle_select_record($id);


function sum_associatve($arrays)
{
    $sum = array();
    foreach ($arrays as $array) {
        foreach ($array as $key => $value) {
            if (isset($sum[$key])) {
                $sum[$key]->quantity += $value->quantity;
            } else {
                $sum[$key] = $value;
            }
        }
    }
    return $sum;
}

if (isset($_POST['merge'])) {

    $to_merge_draft = get_ir_transaction($_POST['draft_id']);

    $toa_merge_items = mb_unserialize($to_merge_draft['transaction'])->line_items;
    $to_merge_items = [];
    foreach ($toa_merge_items as $key => $mitems) {
        $to_merge_items[$mitems->stock_id] = $mitems;
    }
    $sel_count = 0;
    $mids = array();
    $sel_array = [];
    $to_items = [];
    $from_items = [];
    foreach ($_SESSION['selected_items'] as $mid => $f) {
        $mids[] = $mid;
        foreach ($f as $fs) {
            if (isset($sel_array[$fs->stock_id])) {
                $sel_array[$fs->stock_id]->quantity += $fs->quantity;
            } else {
                $sel_array[$fs->stock_id] = $fs;
            }
        }
    }

    $to_merge_count = count($to_merge_items);

    if ($to_merge_count > $sel_count) {
        $to_items = $to_merge_items;
        $from_items = $sel_array;
    } else {
        $to_items = $sel_array;
        $from_items = $to_merge_items;
    }
    $er = sum_associatve(array($to_items, $from_items));

    $_SESSION['selected_items'] = [];
    $to_merge_draft1 = get_ir_transaction($_POST['draft_id']);
    $to_merge_items1 = mb_unserialize($to_merge_draft1['transaction']);
    $to_merge_items1->line_items = $er;
    update_ir_transaction($_POST['draft_id'], $to_merge_items1);
    foreach ($mids as $dfs) {
        delete_ir_transaction($dfs);
    }
    global $Ajax;
    $_SESSION['selected_items'] = [];
    display_notification_centered(_("Drafts merged successfully"));
    $Ajax->activate('_page_body');

}

if (isset($_POST['update_draft_order']) && can_process()) {
    $draft_id = $_SESSION['adj_items']->approve_trans_id;
    update_ir_transaction($draft_id, $_SESSION['adj_items']);
    approve_ir_transaction($draft_id, $_SESSION["wa_current_user"]->user, 0, $_POST['CreditText']);
    meta_forward($_SERVER['PHP_SELF'], "UpdatedDraft=" . $draft_id . "&Type=" . $_SESSION['Items']->trans_type);
}


//-----------------------------------------------------------------------------------------------


if (isset($_GET["New"])) {
    $_SESSION['selected_items'] = [];
}

//-----------------------------------------------------------------------------------------------

function handle_select_record($id)
{

    $selected_draft = get_ir_transaction($id);
    $transvalues = mb_unserialize($selected_draft['transaction']);
    if ($_POST['select' . $id])
        $_SESSION['selected_items'][$id] = $transvalues->line_items;
    else
        unset($_SESSION['selected_items'][$id]);


}

//-----------------------------------------------------------------------------------------------

if (list_updated('draft_id')) {
    global $Ajax;
    $_SESSION['selected_items'] = [];
    $Ajax->activate('_page_body');
}


start_form();

$items_title = _("Select drafts to Merge");
$button_title = _("Process Reconciliation");

display_reconcile_order_header_merge($_SESSION['adj_items']);

if ($_POST['draft_id'] > 0) {
    start_outer_table(TABLESTYLE_NOBORDER, "width=35%", 10);

    display_reconcile_items_merge($items_title, $_SESSION['adj_items']);
//reconcile_options_controls();

    end_outer_table(1, false);

    submit_center_first('merge', _('Merge'), _('Merge the selected record to the draft'));
}


end_form();
end_page();

