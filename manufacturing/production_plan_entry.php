<?php
/**********************************************************************
 * Copyright (C) SolutionERP.
 ***********************************************************************/
$page_security = 'SA_PRODUCTION_PLAN';
$path_to_root = "..";

include_once($path_to_root . "/includes/ui/items_cart.inc");
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/ui/ui_input.inc");
include_once($path_to_root . "/inventory/includes/inventory_db.inc");
include_once($path_to_root . "/manufacturing/includes/manufacturing_ui.inc");
include_once($path_to_root . "/manufacturing/includes/db/production_plan_db.inc");

$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();

if (isset($_GET['NewProduction'])) {
    $_SESSION['page_title'] = _($help_context = "Production Plan");
} else if (isset($_GET['ModifyProduction'])) {
    $_SESSION['page_title'] = _($help_context = "Modify Production Plan");
}
page($_SESSION['page_title'], false, false, "", $js);

//-----------------------------------------------------------------------------------------------

if (isset($_GET['ModifyProduction'])) {
    $_POST['ModifyProduction'] = $_GET['ModifyProduction'];

}
//-----------------------------------------------------------------------------------------------

if (isset($_GET['AddedID'])) {
    include_once($path_to_root . "/reporting/includes/reporting.inc");
    $trans_no = $_GET['AddedID'];
    $trans_type = ST_PRODUCTION_PLAN;
    display_notification_centered(_("Production Plan has been processed"));
    display_note(viewer_link(_("&View this Production Plan"), 'manufacturing/view/view_production_plan.php?trans_no=' . $trans_no));
    br();
    submenu_print(_("&Print This Production Plan"), ST_PRODUCTION_PLAN, $trans_no, 'prtopt');
    hyperlink_params($_SERVER['PHP_SELF'], _("Enter &Another Production Plan"), "NewProduction=1");
    display_footer_exit();
} else if (isset($_GET['UpdatedID'])) {
    $trans_no = $_GET['UpdatedID'];
    $trans_type = ST_PRODUCTION_PLAN;

    display_notification_centered(_("Production Plan has been updated"));
    display_note(viewer_link(_("&View this Production plan"), 'manufacturing/view/view_production_plan.php?trans_no=' . $trans_no));

    hyperlink_params($_SERVER['PHP_SELF'], _("Enter &Another Production Plan"), "NewProduction=1");

    display_footer_exit();
} else if (isset($_GET['DeleteID'])) {
    $trans_no = $_GET['DeleteID'];
    $trans_type = ST_PRODUCTION_PLAN;
    display_notification_centered(_("Production Plan has been deleted"));
    hyperlink_params($_SERVER['PHP_SELF'], _("Enter &Another Production Plan"), "NewProduction=1");
    display_footer_exit();
}
//--------------------------------------------------------------------------------------------------

function line_start_focus()
{
    global $Ajax;

    $Ajax->activate('items_table');
    $_POST['sales_order_id'] = '';
    set_focus('_stock_id_edit');
}

//-----------------------------------------------------------------------------------------------
function handle_existing_order($trans_no)
{
    if (isset($_SESSION['production_items'])) {
        $_SESSION['production_items']->clear_items();
        unset ($_SESSION['production_items']);
    }
    $pr = get_production_plan_header($trans_no);
    $_POST['AdjDate'] = sql2date($pr['tran_date']);
    $_POST['ref'] = $pr['reference'];
    $_POST['StockLocation'] = $pr['loc'];
    $_POST['memo_'] = $pr['memo_'];
    $_POST['type'] = $pr['type'];
    $_SESSION['production_items'] = new items_cart(ST_PRODUCTION_PLAN, $trans_no);
    $_SESSION['production_items']->fixed_asset = isset($_GET['FixedAsset']);
    $pr_items = get_production_plan_items($trans_no);
    while ($items = db_fetch($pr_items)) {
        add_to_pro_order($_SESSION['production_items'], $items['stock_id'], $items['qty'], 0, $items['sales_order_id'], $items['memo_']);
    }

}

function handle_new_order()
{
    if (isset($_SESSION['production_items'])) {
        $_SESSION['production_items']->clear_items();
        unset ($_SESSION['production_items']);
    }

    $_SESSION['production_items'] = new items_cart(ST_PRODUCTION_PLAN);
    $_SESSION['production_items']->fixed_asset = isset($_GET['FixedAsset']);
    $_POST['AdjDate'] = new_doc_date();
    if (!is_date_in_fiscalyear($_POST['AdjDate']))
        $_POST['AdjDate'] = end_fiscalyear();
    $_SESSION['production_items']->tran_date = $_POST['AdjDate'];
}

//-----------------------------------------------------------------------------------------------

if (isset($_POST['Process'])) {
//    $_SESSION['production_items'] = new pr_items_cart(ST_PRODUCTION_PLAN);
    $pr = &$_SESSION['production_items'];
    $input_error = 0;

    if (!$pr->order_id && !check_reference($_POST['ref'], ST_PRODUCTION_PLAN)) {
        set_focus('ref');
        $input_error = 1;
    } elseif (!is_date($_POST['AdjDate'])) {
        display_error(_("The entered date is invalid."));
        set_focus('AdjDate');
        $input_error = 1;
    } elseif (!is_date_in_fiscalyear($_POST['AdjDate'])) {
        display_error(_("The entered date is out of fiscal year or is closed for further data entry."));
        set_focus('AdjDate');
        $input_error = 1;
    } elseif (!count($pr->line_items)) {
        display_error(_("There are no items in production plan."));
        $input_error = 1;
    }


    if ($input_error == 1)

        unset($_POST['Process']);
}

//-------------------------------------------------------------------------------

if (isset($_POST['Process'])) {
    if ($_SESSION['production_items']->order_id > 0) {

        $trans_no = update_production_plan($_SESSION['production_items']->order_id, $_SESSION['production_items']->line_items,
            $_POST['StockLocation'],
            $_POST['AdjDate'], $_POST['RequDate'], $_POST['type'], $_POST['ref'], $_POST['memo_']);
        new_doc_date($_POST['AdjDate']);
        $_SESSION['production_items']->clear_items();
        unset($_SESSION['production_items']);
        meta_forward($_SERVER['PHP_SELF'], "UpdatedID=$trans_no");

    } else {
        $trans_no = add_production_plan($_SESSION['production_items']->line_items,
            $_POST['StockLocation'],
            $_POST['AdjDate'], $_POST['RequDate'], $_POST['type'], $_POST['ref'], $_POST['memo_']);
        new_doc_date($_POST['AdjDate']);
        $_SESSION['production_items']->clear_items();

        unset($_SESSION['production_items']);
        meta_forward($_SERVER['PHP_SELF'], "AddedID=$trans_no");

    }

}
if (isset($_POST['DeletePlan'])) {
    $trans_no = $_SESSION['production_items']->order_id;
    delete_production_details($_SESSION['production_items']->order_id);
    unset($_SESSION['production_items']);
    meta_forward($_SERVER['PHP_SELF'], "DeleteID=$trans_no");
}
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
        $_POST['std_cost'] = $_SESSION['production_items']->line_items[$id]->standard_cost;
    $_SESSION['production_items']->update_cart_item($id, input_num('qty'), $_POST['std_cost'], $_POST['LineMemo']);
    line_start_focus();
}

//-----------------------------------------------------------------------------------------------
function handle_delete_item($id)
{

    $_SESSION['production_items']->remove_from_cart($id);
    line_start_focus();
}

//-----------------------------------------------------------------------------------------------
function handle_add_sales_orders()
{
    $items = get_sales_order_details($_POST['sales_order_id'], ST_SALESORDER);
    $memo = get_sales_order_header($_POST['sales_order_id'], ST_SALESORDER);

    foreach ($items as $line_items) {
        if (is_manufactured($line_items['mb_flag']))
            add_to_pro_order($_SESSION['production_items'], $line_items['stk_code'], $line_items['quantity'], $line_items['unit_price'],
                $_POST['sales_order_id'], $memo['name'] . PHP_EOL . $memo['reference'] . PHP_EOL . $line_items['description'] . PHP_EOL . $memo['comments'], $line_items['id']);
    }
    line_start_focus();
}


function handle_new_item()
{
    if(check_item_data()){
        if (!isset($_POST['std_cost']))
            $_POST['std_cost'] = 0;
        add_to_pro_order($_SESSION['production_items'], $_POST['stock_id'], input_num('qty'), $_POST['std_cost'], 0, $_POST['LineMemo']);
        line_start_focus();
    }

}

//-----------------------------------------------------------------------------------------------
$id = find_submit('Delete');
if ($id != -1)
    handle_delete_item($id);

if ((isset($_POST['AddItem'])))
    handle_new_item();

if (isset($_POST['UpdateItem']))
    handle_update_item();

if (isset($_POST['CancelItemChanges'])) {
    line_start_focus();
}
if (list_updated('sales_order_id') && input_num('sales_order_id') > 0) {
    handle_add_sales_orders();
}
//-----------------------------------------------------------------------------------------------


if (isset($_GET['NewProduction'])) {
    check_db_has_manufacturable_items(_("There are no manufactured items defined in the system."));
    handle_new_order();
} else if (isset($_GET['ModifyProduction'])) {
    handle_existing_order($_GET['ModifyProduction']);
}

//-----------------------------------------------------------------------------------------------
start_form();

pr_display_order_header($_SESSION['production_items']);

start_table(TABLESTYLE, "width='70%'", 10);
start_row();
echo "<td>";
display_production_items(_("Items"), $_SESSION['production_items']);
production_options_controls();
echo "</td>";
end_row();
end_table(1);
if ($_SESSION['production_items']->order_id == 0) {
    submit_center_first('Process', _("Process Production Plan"), '', 'default');
} else {
    submit_center_first('Process', _("Update Production Plan"), '', 'default');
    submit_center_last('DeletePlan', _("Delete Production Plan"), '', 'default');
}

end_form();
end_page();
