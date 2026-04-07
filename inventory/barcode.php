<?php
/**********************************************************************
 * Copyright (C) SolutionERP.
 ***********************************************************************/
$page_security = 'SA_ITEM_BARCODE';

if (@$_GET['page_level'] == 1)
    $path_to_root = "../..";
else
    $path_to_root = "..";


include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/inventory/includes/db/barcode_db.inc");

page(_($help_context = "Barcode"));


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
    if (strlen($_POST['barcode']) == 0) {
        $input_error = 1;
        display_error(_("The barcode cannot be empty."));
        set_focus('barcode');
    }

    if (strlen(db_escape($_POST['barcode'])) > (20 + 2)) {
        $input_error = 1;
        display_error(_("The barcode is too long."));
        set_focus('barcode');
    }

    if (check_stock_barcode_exists($_POST['stock_id'],$_POST['barcode']) && $selected_id == -1) {
        $input_error = 1;
        display_error(_("The barcode is already taken."));
        set_focus('barcode');
    }



    if (strlen($_POST['barcode_type']) == 0) {
        $input_error = 1;
        display_error(_("The barcode type cannot be empty."));
        set_focus('barcode_type');
    }

    if(check_stock_uom_is_basic($_POST['stock_id'],$_POST['units']) && input_num('factor') != 1){
        $input_error = 1;
        display_error(_("This Unit of Measurement is basic, so conversion factor must be 1 ."));
        set_focus('units');
    }

    if(!check_stock_uom_is_basic($_POST['stock_id'],$_POST['units']) && check_stock_uom_exists($_POST['stock_id'],$_POST['units']) && $selected_id == -1){
        $input_error = 1;
        display_error(_("This Unit of Measurement already assigned to another barcode."));
        set_focus('units');
    }

    if (!check_num('factor', 0)) {
        $input_error = 1;
        display_error(_("Calculation factor must be valid positive number."));
        set_focus('factor');
    }

    if ($input_error != 1) {
        // Calculate the actual factor based on conversion direction
        $entered_factor = input_num('factor');
        $actual_factor = $entered_factor;
        $conv_direction = isset($_POST['conv_direction']) ? $_POST['conv_direction'] : 'conv_to_base';
        
        // If user selected "Base → Conversion" mode, invert the entered value to get actual factor
        // Example: User enters "20 PCS per Bag", we store 1/20 = 0.05
        if ($conv_direction == 'base_to_conv') {
            $actual_factor = 1 / $entered_factor;
        }

        if ($selected_id != -1) {
            //editing an existing barcode
            update_barcode($selected_id, $_POST['barcode'],
                $_POST['barcode_type'],$_POST['units'],$actual_factor,$_POST['stock_id'],$conv_direction);

            $msg = _("This Barcode has been updated.");
        } else {
            add_barcode($_POST['barcode'], $_POST['barcode_type'], $_POST['units'],$_POST['stock_id'],$actual_factor,$conv_direction);
            $msg = _("The new Barcode has been added.");
        }
        display_notification($msg);
        $Mode = 'RESET';
    }
}
////----------------------------------------------------------------------------------
function check_barcode_usage($stock_id,$units, $dispmsg = true)
{
    $msg = barcode_in_foreign_codes($stock_id,$units);

    if ($msg != '') {
        if ($dispmsg) display_error($msg);
        return false;
    }
    return true;
}

if ($Mode == 'Delete') {

    // PREVENT DELETES IF DEPENDENT RECORDS IN 'stock_master'
    $myrow = get_stock_barcode($selected_id);
    if (check_barcode_usage($myrow['stock_id'],$myrow["units"])) {
        global $Ajax;
        delete_barcode($selected_id);
        display_notification(_('Selected barcode has been deleted'));
        $Ajax->activate('_page_body');
        $Mode = 'RESET';
    }



}

if ($Mode == 'RESET') {
    $selected_id = -1;
    unset($_POST);
}

//----------------------------------------------------------------------------------



//---------------------------------------------------------------------------------------------------
$action = $_SERVER['PHP_SELF'];
if ($page_nested)
    $action .= "?stock_id=" . get_post('stock_id');
start_form(false, false, $action);

if (!isset($_POST['stock_id']))
    $_POST['stock_id'] = get_global_stock_item();


set_global_stock_item($_POST['stock_id']);

$result = get_barcodes($stock_id);

start_table(TABLESTYLE, "width='40%'");
$th = array(_('Barcode'), _('Barcode Type'), _('Units'), _('Conversion Factor'), "", "");

table_header($th);
$k = 0; //row colour counter

while ($myrow = db_fetch($result)) {

    alt_table_row_color($k);

    label_cell($myrow["barcode"]);
    label_cell($myrow["barcode_type"]);
    label_cell($myrow["name"] );
    
    // Display factor based on conversion direction
    $stored_factor = $myrow["factor"];
    $conv_dir = isset($myrow["conv_direction"]) ? $myrow["conv_direction"] : 'conv_to_base';
    
    // Calculate display value
    if ($conv_dir == 'base_to_conv' && $stored_factor != 0) {
        // Show inverted value: if stored 0.05, show 20
        $display_factor = number_format2(1 / $stored_factor, 4);
    } else {
        // Show direct value: if stored 50, show 50
        $display_factor = number_format2($stored_factor, 4);
    }
    
    label_cell($display_factor);
    edit_button_cell("Edit" . $myrow['id'], _("Edit"));
    delete_button_cell("Delete" . $myrow['id'], _("Delete"));
    end_row();
}

end_table(1);

//----------------------------------------------------------------------------------
start_table(TABLESTYLE2);


    if ($Mode == 'Edit') {
        //editing an existing barcode

        $myrow = get_stock_barcode($selected_id);

        $_POST['barcode'] = $myrow["barcode"];
        $_POST['barcode_type'] = $myrow["barcode_type"];
        $_POST['units'] = $myrow["units"];
        $stock_id= $_POST['stock_id'] = $myrow['stock_id'];
        
        // Get stored factor and conversion direction
        $stored_factor = $myrow["factor"];
        $stored_conv_direction = isset($myrow["conv_direction"]) ? $myrow["conv_direction"] : null;
        
        // If conv_direction not in DB (old records), auto-detect based on factor
        if ($stored_conv_direction === null) {
            $stored_conv_direction = ($stored_factor < 1) ? 'base_to_conv' : 'conv_to_base';
        }
        
        // Set the direction (use stored value unless user toggled)
        if (!isset($_POST['conv_direction'])) {
            $_POST['conv_direction'] = $stored_conv_direction;
        }
        
        // Calculate display value based on direction
        if ($_POST['conv_direction'] == 'base_to_conv') {
            // Show inverted value (e.g., if stored factor is 0.05, show 20)
            $_POST['factor'] = number_format2(1 / $stored_factor, 4);
        } else {
            // Show direct value
            $_POST['factor'] = number_format2($stored_factor, 4);
        }
        
        label_row(_("Barcode:"),$_POST['barcode']);
        label_row(_("Barcode Type:"),$_POST['barcode_type']);
        label_row(_("Units of Measure:"),$_POST['units']);
        hidden('barcode',$_POST['barcode']);
        hidden('barcode_type',$_POST['barcode_type']);
        hidden('units',$_POST['units']);
    }else{
        $_POST['factor'] = number_format2(1, 4);
        $_POST['barcode_type'] = 'EAN';
        text_row(_("Barcode :"), 'barcode', null, 20, 20);
        text_row(_("Barcode Type:"), 'barcode_type', null, 40, 40);
        stock_units_list_row(_('Units of Measure:'), 'units', null);
    }
    hidden('selected_id',$selected_id);

// Get base unit for current stock item
$base_unit = '';
if (isset($_POST['stock_id']) && $_POST['stock_id']) {
    $item_info = get_item($_POST['stock_id']);
    $base_unit = $item_info['units'];
}

// Conversion direction toggle
echo "<tr><td class='label' style='vertical-align: top; padding-top: 10px;'>" . _("Conversion Direction:") . "</td>";
echo "<td style='padding: 10px 0;'>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #0d6efd;'>";
echo "<label style='display: block; margin-bottom: 12px; cursor: pointer; font-weight: 500;'>";
echo "<input type='radio' name='conv_direction' value='conv_to_base' " . 
     (!isset($_POST['conv_direction']) || $_POST['conv_direction'] == 'conv_to_base' ? "checked" : "") . 
     " onchange='updateConversionLabel()' style='margin-right: 8px;'> ";
echo "<span style='color: #0d6efd;'>1 <span class='conv_unit_name' style='font-weight: 600;'>Conversion Unit</span> = <span style='font-size: 1.1em;'>?</span> <span class='base_unit_name' style='font-weight: 600;'>" . $base_unit . "</span></span>";
echo "<br><span style='margin-left: 28px; font-size: 0.9em; color: #6c757d;'>Example: 1 Carton = 30 PCS</span>";
echo "</label>";
echo "<label style='display: block; cursor: pointer; font-weight: 500;'>";
echo "<input type='radio' name='conv_direction' value='base_to_conv' " . 
     (isset($_POST['conv_direction']) && $_POST['conv_direction'] == 'base_to_conv' ? "checked" : "") . 
     " onchange='updateConversionLabel()' style='margin-right: 8px;'> ";
echo "<span style='color: #198754;'>1 <span class='base_unit_name' style='font-weight: 600;'>" . $base_unit . "</span> = <span style='font-size: 1.1em;'>?</span> <span class='conv_unit_name' style='font-weight: 600;'>Conversion Unit</span></span>";
echo "<br><span style='margin-left: 28px; font-size: 0.9em; color: #6c757d;'>Example: 1 Bag = 20 PCS</span>";
echo "</label>";
echo "</div>";
echo "</td></tr>";

amount_row(_("Conversion Factor") . ':', 'factor', null, null, null, 4);

end_table(1);

submit_add_or_update_center($selected_id == -1, '', 'both');

end_form();

// JavaScript to update labels dynamically
echo "<script>
function updateConversionLabel() {
    var baseUnit = '" . addslashes($base_unit) . "';
    var convUnit = document.querySelector('select[name=units]') ? 
                   document.querySelector('select[name=units] option:checked').text : 'Conversion Unit';
    
    // Update all occurrences of unit names
    var baseUnitSpans = document.querySelectorAll('.base_unit_name');
    var convUnitSpans = document.querySelectorAll('.conv_unit_name');
    
    baseUnitSpans.forEach(function(span) {
        span.textContent = baseUnit;
    });
    
    convUnitSpans.forEach(function(span) {
        span.textContent = convUnit;
    });
}

// Update on page load
document.addEventListener('DOMContentLoaded', function() {
    updateConversionLabel();
    
    // Update when unit changes
    var unitsSelect = document.querySelector('select[name=units]');
    if (unitsSelect) {
        unitsSelect.addEventListener('change', updateConversionLabel);
    }
});
</script>";

end_page();

