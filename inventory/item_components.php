<?php
/**********************************************************************
 * Copyright (C) SolutionERP.
 ***********************************************************************/
$page_security = 'SA_ITEM_COMPONENTS';

if (@$_GET['page_level'] == 1)
    $path_to_root = "../..";
else
    $path_to_root = "..";


include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/inventory/includes/db/item_components_db.inc");
include_once($path_to_root . "/inventory/includes/db/barcode_db.inc");
include_once($path_to_root . "/inventory/includes/db/items_units_db.inc");

page(_($help_context = "Item Components"));


check_db_has_stock_items(_("There are no items defined in the system."));


simple_page_mode(true);

if (isset($_GET['stock_id'])) {
    $_POST['stock_id'] = $_GET['stock_id'];
}
if (isset($_GET['Item'])) {
    $_POST['stock_id'] = $_GET['Item'];
}
//----------------------------------------------------------------------------------

if ($Mode == 'ADD_ITEM' || $Mode == 'UPDATE_ITEM') {

    //initialise no input errors assumed initially before we test
    $input_error = 0;
    if (check_component_exists($_POST['stock_id'], $_POST['component_id']) && $selected_id == -1) {
        $input_error = 1;
        display_error(_("This Component already added for this kit."));
        set_focus('component_id');
    }

    if (is_sales_kit_item($_POST['component_id']) && !check_kit_have_components($_POST['component_id'])) {
        $input_error = 1;
        display_error(_("This Component cannot be added as its a kit item and it does not have any component."));
        set_focus('component_id');
    }

    if (is_sales_kit_item($_POST['component_id']) && is_kit_component_of($_POST['component_id'], $_POST['stock_id'])) {
        $input_error = 1;
        display_error(_("Cannot add this component because it would create a circular reference with the kit."));
        set_focus('component_id');
    }
    if (input_num('qty') <= 0) {
        display_error(_("The quantity entered must be numeric and greater than zero."));
        set_focus('qty');
        return 0;
    }

    if ($input_error != 1) {
        begin_transaction();
        $default_units = get_item($_POST['component_id'])['units'];
        $selected_uom = get_post('component_uom', $default_units);
        $entered_qty = input_num('qty');
        
        // Get conversion factor if non-default UOM is selected
        $conversion_factor = 1;
        if ($selected_uom != $default_units) {
            $conversion_factor = get_conversion_factor($_POST['component_id'], $selected_uom);
        }
        
        // Calculate the quantity in default UOM for consumption
        $qty_in_default_uom = $entered_qty * $conversion_factor;
        
        if ($selected_id != -1) {
            //editing an existing price
            update_item_components($selected_id, $_POST['stock_id'], $_POST['component_id'], $qty_in_default_uom, $selected_uom);

            $msg = _("This Component has been updated.");
        } else {
            add_item_components($_POST['stock_id'], $_POST['component_id'], $qty_in_default_uom, $selected_uom);
            $msg = _("New Component has been added.");
        }
        update_sales_kit_cost($_POST['stock_id']);
        commit_transaction();
        display_notification($msg);
        $Mode = 'RESET';
    }
}
////----------------------------------------------------------------------------------

if ($Mode == 'Delete') {

    global $Ajax;
    begin_transaction();
    delete_item_component($selected_id);
    update_sales_kit_cost($_POST['stock_id']);
    commit_transaction();
    display_notification(_('Selected barcode has been deleted'));
    $Ajax->activate('_page_body');
    $Mode = 'RESET';

}

if ($Mode == 'RESET') {
    $selected_id = -1;
    unset($_POST);
}

//----------------------------------------------------------------------------------
if (list_updated('component_id')) {
    $Ajax->activate('qty');
    $Ajax->activate('component_uom');
    
    // Reset UOM to default when component changes
    $component_id = get_post('component_id');
    if ($component_id) {
        $_POST['component_uom'] = get_item($component_id)['units'];
    }
}

//---------------------------------------------------------------------------------------------------
$action = $_SERVER['PHP_SELF'];
if ($page_nested)
    $action .= "?stock_id=" . get_post('stock_id');
start_form(false, false, $action);

if (!isset($_POST['stock_id']))
    $_POST['stock_id'] = get_global_stock_item();


set_global_stock_item($_POST['stock_id']);

$result = get_item_components(get_post('stock_id'));

start_table(TABLESTYLE, "width='40%'");
$th = array(_('Component ID'), _('Description'), _('Qty'),  _('Units'),"", "");

table_header($th);
$k = 0; //row colour counter

while ($myrow = db_fetch($result)) {

    alt_table_row_color($k);
    label_cell($myrow["component_id"]);
    label_cell(get_item($myrow["component_id"])['description']);
    
    // Display quantity in the selected UOM
    $default_units = get_item($myrow["component_id"])['units'];
    $stored_uom = $myrow["units"];
    $stored_qty_in_default = $myrow["qty"];
    
    // Calculate display quantity
    $display_qty = $stored_qty_in_default;
    if ($stored_uom != $default_units) {
        $conversion_factor = get_conversion_factor($myrow["component_id"], $stored_uom);
        if ($conversion_factor > 0) {
            $display_qty = $stored_qty_in_default / $conversion_factor;
        }
    }
    
    qty_cell($display_qty);
    label_cell($stored_uom);
    edit_button_cell("Edit" . $myrow['id'], _("Edit"));
    delete_button_cell("Delete" . $myrow['id'], _("Delete"));
    end_row();
}

end_table(1);

//----------------------------------------------------------------------------------
start_table(TABLESTYLE2);


if ($Mode == 'Edit') {
    //editing an existing item category

    $myrow = get_item_component($selected_id);

    $_POST['component_id'] = $myrow["component_id"];
    $default_units = get_item($myrow["component_id"])['units'];
    $stored_uom = $myrow["units"];
    $stored_qty_in_default = $myrow["qty"];
    
    // Calculate display quantity in selected UOM
    if ($stored_uom != $default_units) {
        $conversion_factor = get_conversion_factor($myrow["component_id"], $stored_uom);
        if ($conversion_factor > 0) {
            $_POST['qty'] = $stored_qty_in_default / $conversion_factor;
        } else {
            $_POST['qty'] = $stored_qty_in_default;
        }
    } else {
        $_POST['qty'] = $stored_qty_in_default;
    }
    $_POST['component_uom'] = $stored_uom;
}
start_row();
label_cell(_("Component :"));
echo "<td>";
stock_component_items_list_cells('', 'component_id', get_post('stock_id'), null, false, true, false, false);
echo "</td>";
end_row();
$dec = get_qty_dec(get_post('component_id'));
if (!isset($_POST['qty']))
    $_POST['qty'] = qty_format(1, get_post('component_id'), $dec);
qty_row(_("Quantity :"), 'qty', null, null, null, $dec);

// Add UOM dropdown
echo "<tr id='component_uom'>";
$component_id = get_post('component_id');
if ($component_id) {
    $default_units = get_item($component_id)['units'];
    
    // Build UOM options array
    $uom_options = array();
    $uom_options[$default_units] = get_unit_descr($default_units) . " (Default)";
    
    // Get additional UOMs from barcode table
    $barcode_uoms = get_barcode_units($component_id);
    while ($uom_row = db_fetch($barcode_uoms)) {
        if ($uom_row['abbr'] != $default_units) {
            $barcode_details = get_barcode_details_by_uom($component_id, $uom_row['abbr']);
            if ($barcode_details) {
                $factor = number_format2($barcode_details['factor'], 4);
                $uom_options[$uom_row['abbr']] = $uom_row['name'] . " (1 = " . $factor . " " . $default_units . ")";
            }
        }
    }
    
    // Set default value if not set
    if (!isset($_POST['component_uom'])) {
        $_POST['component_uom'] = $default_units;
    }
    
    // Only show dropdown if there are additional UOMs
    if (count($uom_options) > 1) {
        label_cell(_("Unit :"));
        echo "<td>";
        echo array_selector('component_uom', $_POST['component_uom'], $uom_options);
        echo "</td>";
    } else {
        label_cell(_("Unit :"));
        label_cell($default_units);
        hidden('component_uom', $default_units);
    }
} else {
    label_cell("");
    label_cell("");
    hidden('component_uom', '');
}
echo "</tr>";

hidden('selected_id', $selected_id);

end_table(1);

submit_add_or_update_center($selected_id == -1, '', 'both');

end_form();

end_page();

