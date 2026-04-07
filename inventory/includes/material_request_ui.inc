<?php
/**********************************************************************
 * Material Request Module - UI Helper Functions
 * Copyright (C) Monterose ERP System
 ***********************************************************************/

include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/inventory/includes/material_request_class.inc");
include_once($path_to_root . "/inventory/includes/db/material_request_db.inc");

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
// Display the request header fields
//--------------------------------------------------------------------------------
function display_request_header(&$request)
{
    global $Refs;
    
    start_outer_table(TABLESTYLE, "width='80%'");
    
    table_section(1);
    
    // Reference (auto-generated, read-only for new requests)
    if ($request->request_id > 0) {
        label_row(_("Reference:"), $request->reference);
        hidden('reference', $request->reference);
    } else {
        $ref = $Refs->get_next(ST_MATERIALREQUEST, null, array('date' => get_post('request_date', Today())));
        ref_row(_("Reference:"), 'reference', '', $ref, false, ST_MATERIALREQUEST);
    }
    
    // From Location - FREE dropdown with ALL locations
    echo "<tr><td class='label'>" . _("From Location:") . "</td><td>";
    echo "<select name='from_loc' class='combo'>";
    
    $locations = get_all_locations_for_request();
    $selected_from = get_post('from_loc', $request->from_loc);
    
    while ($loc = db_fetch($locations)) {
        $selected = ($loc['loc_code'] == $selected_from) ? " selected" : "";
        echo "<option value='" . htmlspecialchars($loc['loc_code']) . "'$selected>" 
             . htmlspecialchars($loc['location_name']) . "</option>";
    }
    echo "</select></td></tr>";
    
    // To Location - Based on user's approval_loc_setup access
    $user_locations = get_user_locations_for_request();
    $loc_count = db_num_rows($user_locations);
    
    if ($loc_count == 0) {
        label_row(_("To Location:"), "<span class='redfg'>" . _("No locations assigned to your role") . "</span>");
        hidden('to_loc', '');
    } elseif ($loc_count == 1) {
        // Single location - locked
        $loc = db_fetch($user_locations);
        label_row(_("To Location:"), $loc['location_name']);
        hidden('to_loc', $loc['loc_code']);
    } else {
        // Multiple locations - dropdown
        echo "<tr><td class='label'>" . _("To Location:") . "</td><td>";
        echo "<select name='to_loc' class='combo'>";
        
        $selected_to = get_post('to_loc', $request->to_loc);
        
        // Reset the result set
        $user_locations = get_user_locations_for_request();
        while ($loc = db_fetch($user_locations)) {
            $selected = ($loc['loc_code'] == $selected_to) ? " selected" : "";
            echo "<option value='" . htmlspecialchars($loc['loc_code']) . "'$selected>" 
                 . htmlspecialchars($loc['location_name']) . "</option>";
        }
        echo "</select></td></tr>";
    }
    
    table_section(2);
    
    // Request Date
    date_row(_("Request Date:"), 'request_date', '', true);
    
    // Required Date
    date_row(_("Required Date:"), 'required_date', '', false);
    
    // Priority
    priority_list_row(_("Priority:"), 'priority', get_post('priority', $request->priority));
    
    table_section(3);
    
    // Memo
    textarea_row(_("Memo:"), 'memo', get_post('memo', $request->memo), 35, 3);
    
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
    
    start_table(TABLESTYLE, "width='80%'");
    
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
        $_POST['line_remarks'] = $line->remarks;
        hidden('stock_id', $_POST['stock_id']);
        label_cell($_POST['stock_id']);
        label_cell($line->description);
    } else {
        // Adding new line
        stock_costable_items_list_cells(null, 'stock_id', null, false, false, false);
        
        if (list_updated('stock_id')) {
            $Ajax->activate('items_table');
        }
        
        $item_info = get_item(get_post('stock_id'));
        if ($item_info) {
            label_cell($item_info['description']);
        } else {
            label_cell('');
        }
    }
    
    // Quantity input
    $dec = get_qty_dec(get_post('stock_id'));
    qty_cells(null, 'qty', null, null, null, $dec);
    
    // Unit (read-only)
    $item_info = get_item(get_post('stock_id'));
    label_cell($item_info ? $item_info['units'] : '');
    
    // Remarks
    text_cells(null, 'line_remarks', null, 20, 50);
    
    if ($id != -1) {
        button_cell('UpdateItem', _("Update"), _('Confirm changes'), ICON_UPDATE);
        button_cell('CancelItemChanges', _("Cancel"), _('Cancel changes'), ICON_CANCEL);
        hidden('line_no', $line_no);
    } else {
        submit_add_or_update_center($id == -1, '', 'both');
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
