<?php
/**********************************************************************
 * Material Request Module - UI Helper Functions
 * Copyright (C) Monterose ERP System
 ***********************************************************************/

include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/purchasing/includes/material_request_class.inc");
include_once($path_to_root . "/purchasing/includes/db/material_request_db.inc");
include_once($path_to_root . "/admin/db/approval_loc_settings_db.inc");

//--------------------------------------------------------------------------------
// Add item to the material request cart
//--------------------------------------------------------------------------------
function add_to_request(&$request, $stock_id, $qty, $remarks = '')
{
    if ($request->find_cart_item($stock_id) !== false) {
        display_error(_("This item is already on this request. You can change the quantity on the existing line."));
        return false;
    }
    
    $item = get_item($stock_id);
    if (!$item) {
        display_error(_("Invalid item selected."));
        return false;
    }
    
    $line_no = count($request->line_items);
    $request->add_to_cart($line_no, $stock_id, $qty, $item['description'], $item['units'], $remarks);
    return true;
}

//--------------------------------------------------------------------------------
// From Location list — all active locations (free selection)
//--------------------------------------------------------------------------------
function request_from_loc_list($name, $selected_id = null)
{
    $sql = "SELECT loc_code, location_name FROM " . TB_PREF . "locations
            WHERE inactive = 0";
    return combo_input($name, $selected_id, $sql, 'loc_code', 'location_name',
        array('where' => array(), 'order' => 'location_name'));
}

function request_from_loc_list_cells($label, $name, $selected_id = null)
{
    if ($label != null)
        echo "<td class='label'>$label</td>\n";
    echo "<td>";
    echo request_from_loc_list($name, $selected_id);
    echo "</td>\n";
}

function request_from_loc_list_row($label, $name, $selected_id = null)
{
    echo "<tr>";
    request_from_loc_list_cells($label, $name, $selected_id);
    echo "</tr>\n";
}

//--------------------------------------------------------------------------------
// To Location list — all active locations (same as From Location)
//--------------------------------------------------------------------------------
// Returns array of [loc_code => location_name] for the current user's role
function _get_role_to_locations()
{
    $role_id = $_SESSION['wa_current_user']->access;
    $sql = "SELECT l.loc_code, l.location_name
            FROM " . TB_PREF . "locations l
            INNER JOIN " . TB_PREF . "approval_loc_setup als ON l.loc_code = als.loc_code
            WHERE l.inactive = 0
              AND als.role_id = " . db_escape($role_id) . "
            ORDER BY l.location_name";
    $result = db_query($sql, "could not get role locations");
    $locations = array();
    while ($row = db_fetch($result))
        $locations[$row['loc_code']] = $row['location_name'];
    return $locations;
}

function request_to_loc_list($name, $selected_id = null)
{
    $locations = _get_role_to_locations();
    $count = count($locations);

    if ($count === 0) {
        // No locations configured — show warning, hidden empty field
        return "<span style='color:#dc3545;font-size:12px;'>" . _("No location assigned to your role. Contact administrator.") . "</span>"
             . "<input type='hidden' name='" . $name . "' value=''>";
    }

    if ($count === 1) {
        // Exactly one location — locked, non-editable
        $loc_code = key($locations);
        $loc_name = current($locations);
        // Auto-select if nothing selected yet
        if ($selected_id === null)
            $selected_id = $loc_code;
        return "<span style='font-weight:bold;'>" . htmlspecialchars($loc_name) . "</span>"
             . "<input type='hidden' name='" . $name . "' value='" . htmlspecialchars($loc_code) . "'>";
    }

    // More than one location — render dropdown
    $role_id = $_SESSION['wa_current_user']->access;
    $sql = "SELECT l.loc_code, l.location_name
            FROM " . TB_PREF . "locations l
            INNER JOIN " . TB_PREF . "approval_loc_setup als ON l.loc_code = als.loc_code
            WHERE l.inactive = 0
              AND als.role_id = " . db_escape($role_id);
    return combo_input($name, $selected_id, $sql, 'loc_code', 'location_name',
        array('where' => array(), 'order' => 'location_name'));
}

function request_to_loc_list_cells($label, $name, $selected_id = null)
{
    if ($label != null)
        echo "<td class='label'>$label</td>\n";
    echo "<td>";
    echo request_to_loc_list($name, $selected_id);
    echo "</td>\n";
}

function request_to_loc_list_row($label, $name, $selected_id = null)
{
    echo "<tr>";
    request_to_loc_list_cells($label, $name, $selected_id);
    echo "</tr>\n";
}

//--------------------------------------------------------------------------------
// Display the request header fields
//--------------------------------------------------------------------------------
function display_request_header(&$request)
{
    global $Refs;

    start_outer_table(TABLESTYLE, "width='70%'");

    table_section(1);

    // Reference
    if ($request->request_id > 0) {
        label_row(_("Reference:"), $request->reference);
        hidden('reference', $request->reference);
    } else {
        $ref = $Refs->get_next(ST_MATERIALREQUEST, null, array('date' => get_post('request_date', Today())));
        ref_row(_("Reference:"), 'reference', '', $ref, false, ST_MATERIALREQUEST);
    }

    request_from_loc_list_row(_("From Location:"), 'from_loc', get_post('from_loc', $request->from_loc));

    request_to_loc_list_row(_("To Location:"), 'to_loc', get_post('to_loc', $request->to_loc));

    table_section(2);

    date_row(_("Request Date:"), 'request_date', '', true);
    date_row(_("Required Date:"), 'required_date', '', false);
    priority_list_row(_("Priority:"), 'priority', get_post('priority', $request->priority));

    end_outer_table(1);
}

//--------------------------------------------------------------------------------
// Priority dropdown
//--------------------------------------------------------------------------------
function priority_list_row($label, $name, $selected = 1)
{
    echo "<tr><td class='label'>$label</td><td>";
    echo "<select name='$name' class='combo'>";
    
    $priorities = array(
        1 => _("Normal"),
        2 => _("Urgent"),
        3 => _("Critical")
    );
    
    foreach ($priorities as $value => $text) {
        $sel = ($value == $selected) ? " selected" : "";
        echo "<option value='$value'$sel>$text</option>";
    }
    
    echo "</select></td></tr>";
}

//--------------------------------------------------------------------------------
// Display the items table
//--------------------------------------------------------------------------------
function display_request_items($title, &$request)
{
    global $path_to_root;
    
    display_heading($title);
    
    div_start('items_table');
    
    start_table(TABLESTYLE, "width='95%'");
    
    $th = array(
        _("Item Code"),
        _("Description"),
        _("Quantity"),
        _("Unit"),
        _("Remarks"),
        '', ''
    );
    table_header($th);
    
    $k = 0;
    $id = find_submit('Edit');
    
    foreach ($request->line_items as $line_no => $line) {
        if ($id != $line_no) {
            alt_table_row_color($k);
            
            // Item Code with link to stock status
            label_cell($line->stock_id);
            label_cell($line->description);
            qty_cell($line->quantity, false, get_qty_dec($line->stock_id));
            label_cell($line->unit);
            label_cell($line->remarks);
            
            edit_button_cell("Edit$line_no", _("Edit"), _('Edit line'));
            delete_button_cell("Delete$line_no", _("Delete"), _('Remove line'));
            
            end_row();
        } else {
            request_edit_item_controls($request, $line_no);
        }
    }
    
    // New item row
    if ($id == -1) {
        request_edit_item_controls($request);
    }
    
    end_table();
    div_end();
}

//--------------------------------------------------------------------------------
// Memo and options below the items table (mirrors transfer_options_controls)
//--------------------------------------------------------------------------------
function request_options_controls(&$request)
{
    echo "<br>";
    start_table();
    textarea_row(_("Memo:"), 'memo', get_post('memo', $request->memo), 50, 3);
    end_table(1);
}

//--------------------------------------------------------------------------------
// Item edit controls (for adding/editing line items)
//--------------------------------------------------------------------------------
function request_edit_item_controls(&$request, $line_no = -1)
{
    global $Ajax;

    start_row();

    $id = find_submit('Edit');

    if ($line_no != -1 && $line_no == $id) {
        // Editing existing line
        $line = $request->line_items[$line_no];
        $_POST['stock_id'] = $line->stock_id;
        $_POST['qty'] = qty_format($line->quantity, $line->stock_id, $dec);
        $_POST['units'] = $line->unit;
        $_POST['line_remarks'] = $line->remarks;
        hidden('stock_id', $_POST['stock_id']);
        label_cell($_POST['stock_id']);
        label_cell($line->description);
        $Ajax->activate('items_table');
    } else {
        // Adding new line — search_box + select = 2 cells (Item Code + Name cols)
        stock_costable_items_list_cells(null, 'stock_id', null, false, true, true);
        if (list_updated('stock_id')) {
            $Ajax->activate('units');
            $Ajax->activate('qty');
        }
        $item_info = get_item_edit_info(get_post('stock_id'));
        doLog($item_info['decimals']);
        $dec = $item_info ? $item_info['decimals'] : user_qty_dec();
        $_POST['qty'] = number_format2(0, $dec);
        $_POST['units'] = $item_info ? $item_info['units'] : '';
    }

    small_qty_cells(null, 'qty', $_POST['qty'], null, null, $dec);

    label_cell($_POST['units'], '', 'units');

    text_cells(null, 'line_remarks', null, 20, 50);

    if ($id != -1) {
        button_cell('UpdateItem', _("Update"), _('Confirm changes'), ICON_UPDATE);
        button_cell('CancelItemChanges', _("Cancel"), _('Cancel changes'), ICON_CANCEL);
        hidden('line_no', $line_no);
        set_focus('qty');
    } else {
        submit_cells('AddItem', _("Add Item"), "colspan=2", _('Add new item to document'), true);
    }

    end_row();
}

//--------------------------------------------------------------------------------
// Display status badge
//--------------------------------------------------------------------------------
function display_status_badge($status)
{
    $label = material_request::get_status_label($status);
    $class = material_request::get_status_class($status);
    
    $colors = array(
        'status-draft' => '#6c757d',
        'status-submitted' => '#007bff',
        'status-pending' => '#ffc107',
        'status-approved' => '#28a745',
        'status-partial' => '#17a2b8',
        'status-completed' => '#28a745',
        'status-rejected' => '#dc3545'
    );
    
    $color = isset($colors[$class]) ? $colors[$class] : '#6c757d';
    
    return "<span style='padding: 3px 8px; border-radius: 3px; color: white; background-color: $color;'>$label</span>";
}

//--------------------------------------------------------------------------------
// Display priority badge
//--------------------------------------------------------------------------------
function display_priority_badge($priority)
{
    $label = material_request::get_priority_label($priority);
    $class = material_request::get_priority_class($priority);
    
    $colors = array(
        'priority-normal' => '#6c757d',
        'priority-urgent' => '#ffc107',
        'priority-critical' => '#dc3545'
    );
    
    $color = isset($colors[$class]) ? $colors[$class] : '#6c757d';
    
    return "<span style='padding: 3px 8px; border-radius: 3px; color: white; background-color: $color;'>$label</span>";
}

//--------------------------------------------------------------------------------
// Copy request data from POST to object
//--------------------------------------------------------------------------------
function copy_from_post(&$request)
{
    $request->from_loc = get_post('from_loc');
    $request->to_loc = get_post('to_loc');
    $request->request_date = get_post('request_date', Today());
    $request->required_date = get_post('required_date');
    $request->priority = get_post('priority', 1);
    $request->memo = get_post('memo');
    $request->reference = get_post('reference');
}

//--------------------------------------------------------------------------------
// Copy request data from object to POST
//--------------------------------------------------------------------------------
function copy_to_post(&$request)
{
    $_POST['from_loc'] = $request->from_loc;
    $_POST['to_loc'] = $request->to_loc;
    $_POST['request_date'] = $request->request_date;
    $_POST['required_date'] = $request->required_date;
    $_POST['priority'] = $request->priority;
    $_POST['memo'] = $request->memo;
    $_POST['reference'] = $request->reference;
}

//--------------------------------------------------------------------------------
// Load request from database into session
//--------------------------------------------------------------------------------
function load_request_from_db($request_id)
{
    $request = new material_request();
    
    $row = get_material_request($request_id);
    if (!$row) {
        return null;
    }
    
    $request->request_id = $row['request_id'];
    $request->reference = $row['reference'];
    $request->from_loc = $row['from_loc'];
    $request->to_loc = $row['to_loc'];
    $request->request_date = sql2date($row['request_date']);
    $request->required_date = $row['required_date'] ? sql2date($row['required_date']) : '';
    $request->priority = $row['priority'];
    $request->status = $row['status'];
    $request->requested_by = $row['requested_by'];
    $request->approved_by = $row['approved_by'];
    $request->approved_date = $row['approved_date'];
    $request->rejected_by = $row['rejected_by'];
    $request->rejected_date = $row['rejected_date'];
    $request->rejection_reason = $row['rejection_reason'];
    $request->memo = $row['memo_'];
    
    // Load line items
    $details = get_material_request_details($request_id);
    $line_no = 0;
    while ($detail = db_fetch($details)) {
        $request->add_to_cart(
            $line_no,
            $detail['stock_id'],
            $detail['quantity_requested'],
            $detail['description'],
            $detail['unit'],
            $detail['remarks']
        );
        $line_no++;
    }
    
    return $request;
}

//--------------------------------------------------------------------------------
// Save request to database
//--------------------------------------------------------------------------------
function save_request_to_db(&$request, $is_new = true)
{
    begin_transaction();
    
    if ($is_new) {
        // Add new request
        $request_id = add_material_request(
            $request->from_loc,
            $request->to_loc,
            $request->request_date,
            $request->required_date,
            $request->priority,
            $request->memo,
            $request->reference
        );
        $request->request_id = $request_id;
    } else {
        // Update existing request
        update_material_request(
            $request->request_id,
            $request->from_loc,
            $request->to_loc,
            $request->request_date,
            $request->required_date,
            $request->priority,
            $request->memo
        );
        
        // Delete existing details
        delete_material_request_details($request->request_id);
    }
    
    // Add line items
    foreach ($request->line_items as $line) {
        add_material_request_detail(
            $request->request_id,
            $line->stock_id,
            $line->description,
            $line->quantity,
            $line->unit,
            $line->remarks
        );
    }
    
    commit_transaction();
    
    return $request->request_id;
}

//--------------------------------------------------------------------------------
// Check if can process the form
//--------------------------------------------------------------------------------
function can_process_request()
{
    global $Refs;
    
    $request = &$_SESSION['material_request'];
    
    // Validate locations
    if (empty(get_post('from_loc'))) {
        display_error(_("Please select a From Location."));
        set_focus('from_loc');
        return false;
    }
    
    if (empty(get_post('to_loc'))) {
        display_error(_("Please select a To Location."));
        set_focus('to_loc');
        return false;
    }
    
    if (get_post('from_loc') == get_post('to_loc')) {
        display_error(_("From Location and To Location must be different."));
        set_focus('to_loc');
        return false;
    }

    // Validate that the selected To Location is allowed for the current user's role
    $role_id = $_SESSION['wa_current_user']->access;
    $allowed = get_approval_locations_with_role($role_id);
    if (!in_array(get_post('to_loc'), $allowed)) {
        display_error(_("You are not authorised to request materials to the selected location. Please contact your administrator."));
        set_focus('to_loc');
        return false;
    }
    
    // Validate items
    if (!$request->has_items()) {
        display_error(_("You must enter at least one item."));
        set_focus('stock_id');
        return false;
    }
    
    // Validate reference for new requests
    if ($request->request_id == 0) {
        if (!is_new_reference(get_post('reference'), ST_MATERIALREQUEST)) {
            display_error(_("The reference number is already in use."));
            set_focus('reference');
            return false;
        }
    }
    
    // Check quantities
    foreach ($request->line_items as $line) {
        if ($line->quantity <= 0) {
            display_error(sprintf(_("Quantity for item %s must be greater than zero."), $line->stock_id));
            return false;
        }
    }
    
    return true;
}
