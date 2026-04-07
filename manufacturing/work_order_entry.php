<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_WORKORDERENTRY';
$path_to_root = "..";

include_once($path_to_root . "/includes/approval_class.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");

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
        copy_from_draft($_GET['approvalTrans']);
    }
} elseif (!isset($_SESSION['workorder']))
    $_SESSION['workorder'] = array();

if (!isset($_SESSION['workorder']['boms']) || isset($_GET['NewOrder'])) {
    $_SESSION['workorder'] = array();
    $_SESSION['workorder']['boms'] = array();
}


page(_($help_context = "Work Order Entry"), false, false, "", $js);


check_db_has_manufacturable_items(_("There are no manufacturable items defined in the system."));

check_db_has_locations(("There are no inventory locations defined in the system."));

if (!isset($_SESSION['approval']))
    $_SESSION['approval'] = new Approval($_SESSION['wa_current_user']->access);

//---------------------------------------------------------------------------------------

if (isset($_GET['trans_no'])) {
    $selected_id = $_GET['trans_no'];
} elseif (isset($_POST['selected_id'])) {
    $selected_id = $_POST['selected_id'];
}

//---------------------------------------------------------------------------------------

if (isset($_GET['AddedID'])) {
    $id = $_GET['AddedID'];
    $stype = ST_WORKORDER;

    display_notification_centered(_("The work order been added."));

    display_note(get_trans_view_str($stype, $id, _("View this Work Order")), 0, 1);

    if ($_GET['type'] != WO_ADVANCED) {
        include_once($path_to_root . "/reporting/includes/reporting.inc");

        submenu_print(_("&Print This Work Order"), ST_WORKORDER, $id, 'prtopt');
        submenu_print(_("&Email This Work Order"), ST_WORKORDER, $id, null, 1);
        display_note(get_gl_view_str($stype, $id, _("View the GL Journal Entries for this Work Order")), 1);
        $ar = array('PARAM_0' => $_GET['date'], 'PARAM_1' => $_GET['date'], 'PARAM_2' => $stype, 'PARAM_3' => '',
            'PARAM_4' => (user_def_print_orientation() == 1 ? 1 : 0));
        display_note(print_link(_("Print the GL Journal Entries for this Work Order"), 702, $ar), 1);
        hyperlink_params("$path_to_root/admin/attachments.php", _("Add an Attachment"), "filterType=$stype&trans_no=$id");
    }

    safe_exit();
}

//---------------------------------------------------------------------------------------

if (isset($_GET['UpdatedID'])) {
    $id = $_GET['UpdatedID'];

    display_notification_centered(_("The work order been updated."));
    safe_exit();
}

//---------------------------------------------------------------------------------------

if (isset($_GET['DeletedID'])) {
    $id = $_GET['DeletedID'];

    display_notification_centered(_("Work order has been deleted."));
    safe_exit();
}

//---------------------------------------------------------------------------------------

if (isset($_GET['ClosedID'])) {
    $id = $_GET['ClosedID'];

    display_notification_centered(_("This work order has been closed. There can be no more issues against it.") . " #$id");
    safe_exit();
}

if ((isset($_GET['AddedDraft']) || isset($_GET['UpdatedDraft'])) && isset($_GET['Type'])) {
    $draft = isset($_GET['AddedDraft']) ? $_GET['AddedDraft'] : $_GET['UpdatedDraft'];
    $type = $_GET['Type'];

    display_notification(_('Transaction has been saved to approval list'));

    display_note(viewer_link(_('View this Work Order Draft'), "includes/transaction_view.php?Type=" . $type . "&ID=" . $draft, 'viewlink'), 0, 1);

    display_footer_exit();
}

function copy_to_cart()
{
    $cart = $_SESSION['workorder'];
    $cart['cr_acc'] = get_post('cr_acc');
    $cart['cr_lab_acc'] = get_post('cr_lab_acc');
    $cart['date_'] = $_POST['date_'];
    $cart['RequDate'] = $_POST['RequDate'];
    $cart['wo_ref'] = $_POST['wo_ref'];
    $cart['Costs'] = input_num('Costs');
    $cart['Labour'] = input_num('Labour');
    $cart['quantity'] = input_num('quantity');
    $cart['type'] = $_POST['type'];
    $cart['stock_id'] = $_POST['stock_id'];
    $cart['StockLocation'] = $_POST['StockLocation'];
    $cart['draw_loc_code'] = $_POST['draw_loc_code'];
    $cart['memo_'] = $_POST['memo_'];
    $cart['boms'] = $_SESSION['workorder']['boms'];
    $_SESSION['workorder'] = $cart;
}

function copy_from_draft($trans_id)
{
    global $Refs;

    $trans = get_transaction($trans_id);
    $trans_array = (array)mb_unserialize(html_entity_decode($trans['transaction']));
    $cart = &$_SESSION['workorder'];
    $cart['approve_trans_id'] = $trans_id;

    $cart['cr_acc'] = $trans_array['cr_acc'];
    $cart['cr_lab_acc'] = $trans_array['cr_lab_acc'];
    $cart['date_'] = $trans_array['date_'];
    $cart['RequDate'] = $trans_array['RequDate'];
    $cart['Costs'] = $trans_array['Costs'];
    $cart['wo_ref'] = $Refs->get_next(ST_WORKORDER, null, get_post('date_'));
    $cart['StockLocation'] = $trans_array['StockLocation'];
    $cart['draw_loc_code'] = $trans_array['draw_loc_code'];
    $cart['quantity'] = $trans_array['quantity'];
    $cart['stock_id'] = $trans_array['stock_id'];
    $cart['type'] = $trans_array['type'];
    $cart['Labour'] = $trans_array['Labour'];
    $cart['memo_'] = $trans_array['memo_'];
    $cart['boms'] = $trans_array['boms'];

    $_POST['cr_acc'] = $trans_array['cr_acc'];
    $_POST['cr_lab_acc'] = $trans_array['cr_lab_acc'];
    $_POST['date_'] = $trans_array['date_'];
    $_POST['wo_ref'] = $Refs->get_next(ST_WORKORDER, null, Today());
    $_POST['StockLocation'] = $trans_array['StockLocation'];
    $_POST['draw_loc_code'] = $trans_array['draw_loc_code'];
    $_POST['quantity'] = $trans_array['quantity'];
    $_POST['stock_id'] = $trans_array['stock_id'];
    $_POST['type'] = $trans_array['type'];
    $_POST['Costs'] = price_format($trans_array['Costs']);
    $_POST['Labour'] = price_format($trans_array['Labour']);
    $_POST['memo_'] = $trans_array['memo_'];
    $_SESSION['workorder']['boms'] = $trans_array['boms'];
    $_SESSION['workorder'] = $cart;
    // var_dump($_SESSION['workorder']);
}

//---------------------------------------------------------------------------------------

function safe_exit()
{
    global $path_to_root;

    hyperlink_no_params("", _("Enter a new work order"));
    hyperlink_no_params("search_work_orders.php", _("Select an existing work order"));

    display_footer_exit();
}

//-------------------------------------------------------------------------------------
if (!isset($_POST['date_'])) {
    $_POST['date_'] = new_doc_date();
    if (!is_date_in_fiscalyear($_POST['date_']))
        $_POST['date_'] = end_fiscalyear();
}

function can_process()
{
    global $selected_id, $SysPrefs;

    if (!isset($selected_id)) {
        if (!check_reference($_POST['wo_ref'], ST_WORKORDER)) {
            set_focus('wo_ref');
            return false;
        }
    }

    if (!check_num('quantity', 1)) {
        display_error(_("The quantity entered is invalid or less than zero."));
        set_focus('quantity');
        return false;
    }

    if (!is_date($_POST['date_'])) {
        display_error(_("The date entered is in an invalid format."));
        set_focus('date_');
        return false;
    } elseif (!is_date_in_fiscalyear($_POST['date_'])) {
        display_error(_("The entered date is out of fiscal year or is closed for further data entry."));
        set_focus('date_');
        return false;
    }
    // only check bom and quantites if quick assembly
    if (!($_POST['type'] == WO_ADVANCED)) {
        if (!has_bom($_POST['stock_id']) && $_POST['type'] != WO_SEMI_ASSEMBLY) {
            display_error(_("The selected item to manufacture does not have a bom."));
            set_focus('stock_id');
            return false;
        }

        if (!has_bom($_POST['stock_id']) && $_POST['type'] == WO_SEMI_ASSEMBLY && !count($_SESSION['workorder']['boms'])) {
            display_error(_("The selected item to manufacture does not have a bom."));
            set_focus('stock_id');
            return false;
        }

        if ($_POST['Labour'] == "")
            $_POST['Labour'] = price_format(0);
        if (!check_num('Labour', 0)) {
            display_error(_("The labour cost entered is invalid or less than zero."));
            set_focus('Labour');
            return false;
        }
        if ($_POST['Costs'] == "")
            $_POST['Costs'] = price_format(0);
        if (!check_num('Costs', 0)) {
            display_error(_("The cost entered is invalid or less than zero."));
            set_focus('Costs');
            return false;
        }

        if (!$SysPrefs->allow_negative_stock()) {
            if ($_POST['type'] == WO_ASSEMBLY) {
                // check bom if assembling
                $result = get_bom($_POST['stock_id']);

                while ($bom_item = db_fetch($result)) {

                    if (has_stock_holding($bom_item["ResourceType"])) {

                        $quantity = $bom_item["quantity"] * input_num('quantity');

                        if (check_negative_stock($bom_item["component"], -$quantity, $bom_item["loc_code"], $_POST['date_'])) {
                            display_error(_("The work order cannot be processed because there is an insufficient quantity for component:") .
                                " " . $bom_item["component"] . " - " . $bom_item["description"] . ".  " . _("Location:") . " " . $bom_item["location_name"]);
                            set_focus('quantity');
                            return false;
                        }
                    }
                }
            } elseif ($_POST['type'] == WO_UNASSEMBLY) {
                // if unassembling, check item to unassemble
                if (check_negative_stock($_POST['stock_id'], -input_num('quantity'), $_POST['StockLocation'], $_POST['date_'])) {
                    display_error(_("The selected item cannot be unassembled because there is insufficient stock."));
                    return false;
                }
            }
        }
    } else {
        if (!is_date($_POST['RequDate'])) {
            set_focus('RequDate');
            display_error(_("The date entered is in an invalid format."));
            return false;
        }
        if (isset($selected_id)) {
            if ($_POST['units_issued'] > input_num('quantity')) {
                set_focus('quantity');
                display_error(_("The quantity cannot be changed to be less than the quantity already manufactured for this order."));
                return false;
            }
        }
    }

    return true;
}

//-------------------------------------------------------------------------------------

if (isset($_POST['update_draft_order']) && can_process()) {
    $draft_id = $_SESSION['workorder']['approve_trans_id'];
    copy_to_cart();
    update_transaction($draft_id, $_SESSION['workorder']);
    $user_level = $_SESSION['approval']->getLevel(ST_WORKORDER);
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, $user_level > 0 ? $user_level - 1 : 0, $_POST['memo_'], true);
    add_attachment_to_trans(ST_DRAFT, $draft_id, ST_WORKORDER, $_POST['wo_ref']);
    unset($_SESSION['workorder']);
    meta_forward($_SERVER['PHP_SELF'], "UpdatedDraft=" . $draft_id . "&Type=" . ST_WORKORDER);
}

if (isset($_POST['draft_order']) && can_process()) {
    copy_to_cart();
    save_transaction(ST_WORKORDER, $_SESSION["wa_current_user"]->user, Today(), $_SESSION['workorder']);
    $draft_id = db_insert_id();
    $user_level = $_SESSION['approval']->getLevel(ST_WORKORDER);
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, $user_level > 0 ? $user_level - 1 : 0, $_POST['memo_']);
    add_attachment_to_trans(ST_DRAFT, $draft_id, ST_WORKORDER, $_POST['wo_ref']);
    unset($_SESSION['workorder']);
    meta_forward($_SERVER['PHP_SELF'], "AddedDraft=" . $draft_id . "&Type=" . ST_WORKORDER);
}

if (isset($_POST['ADD_ITEM']) && can_process()) {
    if (!isset($_POST['cr_acc']))
        $_POST['cr_acc'] = "";
    if (!isset($_POST['cr_lab_acc']))
        $_POST['cr_lab_acc'] = "";
    $id = add_work_order($_POST['wo_ref'], $_POST['StockLocation'], input_num('quantity'),
        $_POST['stock_id'], $_POST['type'], $_POST['date_'],
        $_POST['RequDate'], $_POST['memo_'], input_num('Costs'), $_POST['cr_acc'], input_num('Labour'), $_POST['cr_lab_acc'], $_POST['draw_loc_code']);
    add_attachment_to_trans(ST_WORKORDER, $id, ST_WORKORDER, $_POST['wo_ref']);
    unset($_SESSION['workorder']);
    new_doc_date($_POST['date_']);
    meta_forward($_SERVER['PHP_SELF'], "AddedID=$id&type=" . $_POST['type'] . "&date=" . $_POST['date_']);
}

//-------------------------------------------------------------------------------------

if (isset($_POST['UPDATE_ITEM']) && can_process()) {

    update_work_order($selected_id, $_POST['StockLocation'], input_num('quantity'),
        $_POST['stock_id'], $_POST['date_'], $_POST['RequDate'], $_POST['memo_']);
    new_doc_date($_POST['date_']);
    meta_forward($_SERVER['PHP_SELF'], "UpdatedID=$selected_id");
}
if (isset($_POST['AddItem']))
    handle_new_bom_item();

if (isset($_POST['UpdateItem']))
    handle_update_bom_item();

$did = find_submit('Delete');
if ($did != -1)
    handle_delete_bom_item($did);
//--------------------------------------------------------------------------------------
if (isset($_POST['CancelItemChanges'])) {
    global $Ajax;
    unset($_POST['b_qty']);
    $Ajax->activate('bom');

}
function handle_delete_bom_item($line_no)
{
    global $Ajax;
    array_splice($_SESSION['workorder']['boms'], $line_no, 1);
    unset($_POST['b_qty']);
    $Ajax->activate('bom');
}


function handle_update_bom_item()
{
    global $Ajax;
    if (!check_num('b_qty', 0)) {
        display_error(_("The item could not be added/updated because you are attempting to set the quantity ordered to less than 0."));
        set_focus('b_qty');
        return;
    }
    if ($_POST['UpdateItem'] != '') {
        $_SESSION['workorder']['boms'][$_POST['LineNo']]['loc_code'] = get_post('loc_code');
        $_SESSION['workorder']['boms'][$_POST['LineNo']]['workcenter'] = get_post('workcenter');
        $_SESSION['workorder']['boms'][$_POST['LineNo']]['quantity'] = input_num('b_qty');
    }
    unset($_POST['b_qty']);
    $Ajax->activate('bom');
}

function handle_new_bom_item()
{
    global $Ajax;
    if (!check_num('b_qty', 0)) {
        display_error(_("The item could not be added/updated because you are attempting to set the quantity ordered to less than 0."));
        set_focus('b_qty');
        return;
    }
    $in_list = -1;
    foreach ($_SESSION['workorder']['boms'] as $er => $bv) {
        if ($bv['component'] == get_post('b_component')) {
            $in_list = $er;
            break;
        }
    }
    if ($in_list == -1) {
        $line_no = count($_SESSION['workorder']['boms']);
        $comp_details = get_item(get_post('b_component'));
        $_SESSION['workorder']['boms'][$line_no]['component'] = get_post('b_component');
        $_SESSION['workorder']['boms'][$line_no]['description'] = $comp_details["description"];
        $_SESSION['workorder']['boms'][$line_no]['loc_code'] = get_post('loc_code');
        $_SESSION['workorder']['boms'][$line_no]['workcenter'] = get_post('workcenter');
        $_SESSION['workorder']['boms'][$line_no]['quantity'] = input_num('b_qty');
        $_SESSION['workorder']['boms'][$line_no]['units'] = $comp_details["units"];
        $_SESSION['workorder']['boms'][$line_no]['id'] = -1;
    } else {
        $_SESSION['workorder']['boms'][$in_list]['loc_code'] = get_post('loc_code');
        $_SESSION['workorder']['boms'][$in_list]['workcenter'] = get_post('workcenter');
        $_SESSION['workorder']['boms'][$in_list]['quantity'] += input_num('b_qty');
    }

    unset($_POST['_b_component_edit'], $_POST['b_component'], $_POST['b_qty']);
    $Ajax->activate('bom');
}

if (isset($_POST['delete'])) {
    //the link to delete a selected record was clicked instead of the submit button

    $cancel_delete = false;

    // can't delete it there are productions or issues
    if (work_order_has_productions($selected_id) ||
        work_order_has_issues($selected_id) ||
        work_order_has_payments($selected_id)) {
        display_error(_("This work order cannot be deleted because it has already been processed."));
        $cancel_delete = true;
    }

    if ($cancel_delete == false) { //ie not cancelled the delete as a result of above tests

        // delete the actual work order
        delete_work_order($selected_id, $_POST['stock_id'], $_POST['quantity'], $_POST['date_']);
        meta_forward($_SERVER['PHP_SELF'], "DeletedID=$selected_id");
    }
}

//-------------------------------------------------------------------------------------

if (isset($_POST['close'])) {

    // update the closed flag in the work order
    close_work_order($selected_id);
    meta_forward($_SERVER['PHP_SELF'], "ClosedID=$selected_id");
}

//-------------------------------------------------------------------------------------
if (get_post('_type_update')) {
    $Ajax->activate('_page_body');
}
//-------------------------------------------------------------------------------------
function display_semi_assemble_items($selected_parent)
{
    $result = get_bom($selected_parent);
    if (!count($_SESSION['workorder']['boms'])) {
        $key = 0;
        while ($myrow = db_fetch($result)) {
            $_SESSION['workorder']['boms'][$key]['component'] = $myrow["component"];
            $_SESSION['workorder']['boms'][$key]['description'] = $myrow["description"];
            $_SESSION['workorder']['boms'][$key]['loc_code'] = $myrow["loc_code"];
            $_SESSION['workorder']['boms'][$key]['workcenter'] = $myrow["workcentre_added"];
            $_SESSION['workorder']['boms'][$key]['quantity'] = $myrow["quantity"];
            $_SESSION['workorder']['boms'][$key]['units'] = $myrow["units"];
            $_SESSION['workorder']['boms'][$key]['id'] = $myrow["id"];
            $key++;
        }
    }

    div_start('bom');
    start_table(TABLESTYLE, "width='80%'");
    $th = array(_("Code"), _("Description"), _("Location"),
        _("Work Centre"), _("Quantity"), _("Units"), '', '');
    table_header($th);
    $k = 0;
    $id = find_submit('Edit');
    foreach ($_SESSION['workorder']['boms'] as $keyy => $item) {
        if ($id != $keyy) {
            alt_table_row_color($k);
            label_cell($item["component"]);
            label_cell($item["description"]);
            label_cell(get_location_name($item["loc_code"]));
            label_cell(get_work_centre_name($item["workcenter"]));
            qty_cell($item["quantity"], false, get_qty_dec($item["component"]));
            label_cell($item["units"]);
            edit_button_cell("Edit" . $keyy, _("Edit"));
            delete_button_cell("Delete" . $keyy, _("Delete"));
            end_row();
        } else {
            display_editable_semi_assemble_items($_SESSION['workorder']['boms'], $k, $keyy, $selected_parent);
        }

    }
    if ($id == -1)
        display_editable_semi_assemble_items($_SESSION['workorder']['boms'], $k);
    end_table();
    div_end();

}

function display_editable_semi_assemble_items($boms, $rowcounter, $line_no = -1, $parent = null)
{
    global $Ajax;
    alt_table_row_color($rowcounter);
    $id = find_submit('Edit');
    if ($line_no != -1 && $line_no == $id) // edit old line
    {
        $dec = get_qty_dec($boms[$id]['component']);
        $_POST['b_qty'] = number_format2($boms[$id]['quantity'], $dec);
        label_cell($boms[$id]["component"]);
        label_cell($boms[$id]["description"]);
        locations_list_cells(null, 'loc_code', null);
        workcenter_list_cells(null, 'workcenter', null);
        qty_cells(null, 'b_qty');
        label_cell($boms[$id]["units"]);
        $Ajax->activate('bom');
    } else {
        $dec = user_qty_dec();
        stock_component_items_list_cells(null, 'b_component', $parent);
        if (!isset($_POST['loc_code']) && $_POST['draw_loc_code'] != ALL_TEXT)
            $_POST['loc_code'] = $_POST['draw_loc_code'];
        if ($_POST['draw_loc_code'] != ALL_TEXT) {
            label_cell(get_location_name($_POST["draw_loc_code"]));
            hidden('loc_code', $_POST["draw_loc_code"]);
        } else {
            locations_list_cells(null, 'loc_code', null);
        }

        workcenter_list_cells(null, 'workcenter', null);
        if (!isset($_POST['b_qty']))
            $_POST['b_qty'] = qty_format(1, get_post('b_component'), $dec);
        qty_cells(null, 'b_qty');
        label_cell("");
    }

    if ($id != -1) {
        button_cell('UpdateItem', _("Update"),
            _('Confirm changes'), ICON_UPDATE);
        button_cell('CancelItemChanges', _("Cancel"),
            _('Cancel changes'), ICON_CANCEL);
        hidden('LineNo', $line_no);
        set_focus('b_qty');
    } else {
        submit_cells('AddItem', _("Add Item"), "colspan=2 align='center'",
            _('Add new bom to document'), true);
    }

    end_row();
}

start_form(true);

start_table(TABLESTYLE2);

$existing_comments = "";

$dec = 0;
if (isset($selected_id)) {
    $myrow = get_work_order($selected_id, true);

    if ($myrow === false) {
        echo _("The order number sent is not valid.");
        safe_exit();
    }

    // if it's a closed work order can't edit it
    if ($myrow["closed"] == 1) {
        echo "<center>";
        display_error(_("This work order is closed and cannot be edited."));
        safe_exit();
    }

    $_POST['wo_ref'] = $myrow["wo_ref"];
    $_POST['stock_id'] = $myrow["stock_id"];
    //$_POST['quantity'] = qty_format($myrow["units_reqd"], $_POST['stock_id'], $dec);
    $_POST['quantity'] = $myrow["units_reqd"];
    $_POST['StockLocation'] = $myrow["loc_code"];
    $_POST['released'] = $myrow["released"];
    $_POST['closed'] = $myrow["closed"];
    $_POST['type'] = $myrow["type"];
    $_POST['date_'] = sql2date($myrow["date_"]);
    $_POST['RequDate'] = sql2date($myrow["required_by"]);
    $_POST['released_date'] = sql2date($myrow["released_date"]);
    $_POST['units_issued'] = $myrow["units_issued"];
    $_POST['Costs'] = price_format($myrow["additional_costs"]);

    $_POST['memo_'] = get_comments_string(ST_WORKORDER, $selected_id);

    hidden('wo_ref', $_POST['wo_ref']);
    hidden('units_issued', $_POST['units_issued']);
    hidden('released', $_POST['released']);
    hidden('released_date', $_POST['released_date']);
    hidden('selected_id', $selected_id);

    label_row(_("Reference:"), $_POST['wo_ref']);
    label_row(_("Type:"), $wo_types_array[$_POST['type']]);
    hidden('type', $myrow["type"]);
} else {
    $_POST['units_issued'] = $_POST['released'] = 0;

    ref_row(_("Reference:"), 'wo_ref', '', $Refs->get_next(ST_WORKORDER, null, get_post('date_')), false, ST_WORKORDER);

    if (isset($_SESSION['workorder']['approve_trans_id'])) {
        label_row(_("Type:"), $wo_types_array[$_POST['type']]);
        hidden('type', $_POST['type']);
    } else
        wo_types_list_row(_("Type:"), 'type', null);
}

if (get_post('released')) {
    hidden('stock_id', $_POST['stock_id']);
    hidden('StockLocation', $_POST['StockLocation']);
    hidden('type', $_POST['type']);

    label_row(_("Item:"), $myrow["StockItemName"]);
    label_row(_("Destination Location:"), $myrow["location_name"]);
} else {
    stock_manufactured_items_list_row(_("Item:"), 'stock_id', null, false, true);
    locations_list_row(_("Destination Location:"), 'StockLocation', null);
}

if (!isset($_POST['quantity']))
    $_POST['quantity'] = qty_format(1, $_POST['stock_id'], $dec);
else
    $_POST['quantity'] = qty_format($_POST['quantity'], $_POST['stock_id'], $dec);


if (get_post('type') == WO_ADVANCED) {
    qty_row(_("Quantity Required:"), 'quantity', null, null, null, $dec);
    if ($_POST['released'])
        label_row(_("Quantity Manufactured:"), number_format($_POST['units_issued'], get_qty_dec($_POST['stock_id'])));
    date_row(_("Date") . ":", 'date_', '', true);
    hidden('draw_loc_code', '');
    date_row(_("Date Required By") . ":", 'RequDate', '', null, $SysPrefs->default_wo_required_by());
} else {
    qty_row(_("Quantity:"), 'quantity', null, null, null, $dec);
    date_row(_("Date") . ":", 'date_', '', true);
    locations_list_row(_("BOM Location to Draw From:"), 'draw_loc_code', null, _("Default Location"), true);
    if (list_updated('draw_loc_code')) {
        global $Ajax;
        if (isset($_SESSION['workorder']['boms']) && get_post('draw_loc_code') != ALL_TEXT) {
            foreach ($_SESSION['workorder']['boms'] as $line => $bomc) {
                $_SESSION['workorder']['boms'][$line]['loc_code'] = get_post('draw_loc_code');
            }
        }
        $Ajax->activate('bom');
    }
    hidden('RequDate', '');

    if (!isset($_POST['Labour']) || list_updated('stock_id') || list_updated('type')) {
        $bank_act = get_default_bank_account();
        $item = get_item(get_post('stock_id'));
        $_POST['Labour'] = price_format(get_post('type') == WO_ASSEMBLY ? $item['labour_cost'] : 0);
        $_POST['cr_lab_acc'] = $bank_act['account_code'];
        $_POST['Costs'] = price_format(get_post('type') == WO_ASSEMBLY ? $item['overhead_cost'] : 0);
        $_POST['cr_acc'] = $bank_act['account_code'];
        $_SESSION['workorder']['boms'] = array();
        $Ajax->activate('_page_body');
    }

    amount_row($wo_cost_types[WO_LABOUR], 'Labour');
    gl_all_accounts_list_row(_("Credit Labour Account"), 'cr_lab_acc', null);
    amount_row($wo_cost_types[WO_OVERHEAD], 'Costs');
    gl_all_accounts_list_row(_("Credit Overhead Account"), 'cr_acc', null);

}

if (get_post('released'))
    label_row(_("Released On:"), $_POST['released_date']);

end_table(1);

if (get_post('type') == WO_SEMI_ASSEMBLY) {
    display_semi_assemble_items(get_post('stock_id'));
}

start_table(TABLESTYLE2);

textarea_row(_("Memo:"), 'memo_', null, 40, 5);

end_table(1);

start_table(TABLESTYLE2);

file_row(_("Attach File") . ":", 'filename', 'filename');
if (isset($_SESSION['workorder']['approve_trans_id']))
    show_attachments(ST_DRAFT, $_SESSION['workorder']['approve_trans_id']);
else
    if (isset($selected_id)) show_attachments(ST_WORKORDER, $selected_id);

end_table(1);

if (isset($selected_id)) {
    echo "<table align=center><tr>";

    submit_cells('UPDATE_ITEM', _("Update"), '', _('Save changes to work order'), 'default');
    if (get_post('released')) {
        submit_cells('close', _("Close This Work Order"), '', '', true);
    }
    submit_cells('delete', _("Delete This Work Order"), '', '', true);

    echo "</tr></table>";
} else {
    if (approval_required(ST_WORKORDER)) {
        if (isset($_SESSION['workorder']['approve_trans_id']))
            submit_center_first('update_draft_order', _('Update Draft'), _('Check entered data and save document as draft'), 'default');
        else
            submit_center_first('draft_order', _('Save as Draft'), _('Check entered data and save document as draft'), 'default');
        if ($_SESSION['approval']->direct_post === true && !isset($_SESSION['workorder']['approve_trans_id']))
            submit_center_last('ADD_ITEM', _("Add Workorder"), '', 'default');
        else
            echo "</center>";
    } else
        submit_center('ADD_ITEM', _("Add Workorder"), true, '', 'default');
}

if (isset($_SESSION['workorder']['approve_trans_id']))
    show_approval_history($_SESSION['workorder']['approve_trans_id']);

end_form();
end_page();

