<?php
/**********************************************************************
 * Material Request Module - Entry Form
 * Copyright (C) Monterose ERP System
 ***********************************************************************/

$page_security = 'SA_MATERIALREQUEST';
$path_to_root = "..";

include_once($path_to_root . "/purchasing/includes/material_request_class.inc");
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/ui/items_cart.inc");
include_once($path_to_root . "/inventory/includes/inventory_db.inc");
include_once($path_to_root . "/purchasing/includes/material_request_ui.inc");
include_once($path_to_root . "/purchasing/includes/material_request_notification.inc");
include_once($path_to_root . "/includes/db/approval_db.inc");

$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();

//-----------------------------------------------------------------------------------------------
// Handle URL parameters
//-----------------------------------------------------------------------------------------------

if (isset($_GET['NewRequest'])) {
    $_SESSION['page_title'] = _($help_context = "Material Request Entry");
    handle_new_request();
}

if (isset($_GET['ModifyRequest'])) {
    $_SESSION['page_title'] = sprintf(_("Modify Material Request #%d"), $_GET['ModifyRequest']);
    handle_edit_request($_GET['ModifyRequest']);
}

page($_SESSION['page_title'], false, false, "", $js);

//-----------------------------------------------------------------------------------------------
// Check prerequisites
//-----------------------------------------------------------------------------------------------

check_db_has_costable_items(_("There are no inventory items defined in the system."));

//-----------------------------------------------------------------------------------------------
// Success messages after redirect
//-----------------------------------------------------------------------------------------------

if (isset($_GET['AddedID'])) {
    $request_id = $_GET['AddedID'];
    display_notification_centered(_("Material Request has been saved as draft."));
    
    display_note(get_material_request_view_str($request_id, _("&View this request")));
    
    hyperlink_params($_SERVER['PHP_SELF'], _("Enter &Another Material Request"), "NewRequest=1");
    
    display_footer_exit();
}

if (isset($_GET['SubmittedID'])) {
    $request_id = $_GET['SubmittedID'];
    display_notification_centered(_("Material Request has been submitted for approval."));

    display_note(get_material_request_view_str($request_id, _("&View this request")));

    hyperlink_params($_SERVER['PHP_SELF'], _("Enter &Another Material Request"), "NewRequest=1");

    display_footer_exit();
}

if (isset($_GET['ApprovedID'])) {
    $request_id = $_GET['ApprovedID'];
    display_notification_centered(_("Material Request has been submitted and approved."));

    display_note(get_material_request_view_str($request_id, _("&View this request")));

    hyperlink_params($_SERVER['PHP_SELF'], _("Enter &Another Material Request"), "NewRequest=1");

    display_footer_exit();
}

if (isset($_GET['UpdatedID'])) {
    $request_id = $_GET['UpdatedID'];
    display_notification_centered(_("Material Request has been updated."));
    
    display_note(get_material_request_view_str($request_id, _("&View this request")));
    
    hyperlink_params($_SERVER['PHP_SELF'], _("Enter &Another Material Request"), "NewRequest=1");
    
    display_footer_exit();
}

//-----------------------------------------------------------------------------------------------
// Helper function for view link
//-----------------------------------------------------------------------------------------------

function get_material_request_view_str($request_id, $label)
{
    return viewer_link($label, "purchasing/view/view_material_request.php?request_id=" . $request_id, 'viewlink');
}

//-----------------------------------------------------------------------------------------------
// Initialize new request
//-----------------------------------------------------------------------------------------------

function handle_new_request()
{
    if (isset($_SESSION['material_request']))
        unset($_SESSION['material_request']);
    
    $_SESSION['material_request'] = new material_request();
    $_POST['request_date'] = Today();
}

//-----------------------------------------------------------------------------------------------
// Load existing request for editing
//-----------------------------------------------------------------------------------------------

function handle_edit_request($request_id)
{
    if (isset($_SESSION['material_request']))
        unset($_SESSION['material_request']);
    
    $_SESSION['material_request'] = load_request_from_db($request_id);
    
    if (!$_SESSION['material_request']) {
        display_error(_("Material Request not found."));
        display_footer_exit();
    }
    
    // Check if editable
    if (!$_SESSION['material_request']->can_edit()) {
        display_error(_("This Material Request cannot be edited. Only draft requests can be modified."));
        display_footer_exit();
    }
    
    copy_to_post($_SESSION['material_request']);
}

//-----------------------------------------------------------------------------------------------
// Process form actions
//-----------------------------------------------------------------------------------------------

$request = &$_SESSION['material_request'];

// Add item
if (isset($_POST['AddItem']) || isset($_POST['UpdateItem'])) {
    $input_error = 0;
    
    if (strlen(get_post('stock_id')) == 0) {
        display_error(_("Please select an item."));
        set_focus('stock_id');
        $input_error = 1;
    }
    
    $qty = input_num('qty', 0);
    if ($qty <= 0) {
        display_error(_("Quantity must be greater than zero."));
        set_focus('qty');
        $input_error = 1;
    }
    
    if ($input_error == 0) {
        $stock_id = get_post('stock_id');
        $remarks = get_post('line_remarks');
        
        if (isset($_POST['UpdateItem'])) {
            $line_no = get_post('line_no');
            $request->update_cart_item($line_no, $qty, $remarks);
        } else {
            add_to_request($request, $stock_id, $qty, $remarks);
        }
        
        line_item_reset();
    }
}

// Cancel item edit
if (isset($_POST['CancelItemChanges'])) {
    line_item_reset();
}

// Delete item
$delete = find_submit('Delete');
if ($delete !== false) {
    $request->remove_from_cart($delete);
    line_item_reset();
}

// Edit item
$edit = find_submit('Edit');
if ($edit !== false) {
    global $Ajax;
    $_POST['line_no'] = $edit;
}

// Save as Draft
if (isset($_POST['SaveDraft'])) {
    copy_from_post($request);

    if (can_process_request()) {
        $is_new = ($request->request_id == 0);
        $request_id = save_request_to_db($request, $is_new);
        add_attachment_to_trans(ST_MATERIALREQUEST, $request_id, ST_MATERIALREQUEST, $request->reference);

        unset($_SESSION['material_request']);
        meta_forward($_SERVER['PHP_SELF'], "AddedID=" . $request_id);
    }
}

// Submit for Approval
if (isset($_POST['SubmitRequest'])) {
    copy_from_post($request);

    if (can_process_request()) {
        $is_new = ($request->request_id == 0);
        $request_id = save_request_to_db($request, $is_new);
        add_attachment_to_trans(ST_MATERIALREQUEST, $request_id, ST_MATERIALREQUEST, $request->reference);

        if (approval_required(ST_MATERIALREQUEST)) {
            submit_material_request($request_id);
            send_material_request_notification($request_id, 'submitted');
            unset($_SESSION['material_request']);
            meta_forward($_SERVER['PHP_SELF'], "SubmittedID=" . $request_id);
        } else {
            submit_material_request($request_id);
            approve_material_request($request_id, _("Auto-approved: no approval rules configured."));
            send_material_request_notification($request_id, 'approved');
            unset($_SESSION['material_request']);
            meta_forward($_SERVER['PHP_SELF'], "ApprovedID=" . $request_id);
        }
    }
}

// Update existing
if (isset($_POST['UpdateRequest'])) {
    copy_from_post($request);

    if (can_process_request()) {
        save_request_to_db($request, false);
        add_attachment_to_trans(ST_MATERIALREQUEST, $request->request_id, ST_MATERIALREQUEST, $request->reference);

        unset($_SESSION['material_request']);
        meta_forward($_SERVER['PHP_SELF'], "UpdatedID=" . $request->request_id);
    }
}

//-----------------------------------------------------------------------------------------------
// Reset line item fields
//-----------------------------------------------------------------------------------------------

function line_item_reset()
{
    global $Ajax;
    $Ajax->activate('items_table');
    set_focus('_stock_id_edit');
    unset($_POST['line_remarks']);
}

//-----------------------------------------------------------------------------------------------
// Send notification email
//-----------------------------------------------------------------------------------------------

function send_material_request_notification_email($request_id, $type)
{
    global $path_to_root;
    
    // TODO: Implement email notification using class.smtp
    // This will be enhanced in Phase 4
    
    return true;
}

//-----------------------------------------------------------------------------------------------
// Display the form
//-----------------------------------------------------------------------------------------------

start_form(true);

display_request_header($request);

start_table(TABLESTYLE, "width='70%'", 10);
start_row();
echo "<td>";
display_request_items(_("Request Items"), $request);
request_options_controls($request);
echo "</td>";
end_row();
end_table(1);

start_table(TABLESTYLE2);

// Show status for existing requests
if ($request->request_id > 0) {
    label_row(_("Status:"), display_status_badge($request->status));
}

file_row(_("Attach File:"), 'filename', 'filename');

if ($request->request_id > 0)
    show_attachments(ST_MATERIALREQUEST, $request->request_id);

end_table(1);

// Action buttons
$needs_approval = approval_required(ST_MATERIALREQUEST);

if ($request->request_id == 0) {
    // New request
    if ($needs_approval) {
        submit_center_first('SaveDraft', _("Save as Draft"), true, '', 'default');
        submit_center_last('SubmitRequest', _("Submit for Approval"), true, '', true);
    } else {
        submit_center('SubmitRequest', _("Submit Request"), true, '', true);
    }
} else {
    // Editing existing draft
    if ($request->can_edit()) {
        if ($needs_approval) {
            submit_center_first('UpdateRequest', _("Update Draft"), true, '', 'default');
            submit_center_last('SubmitRequest', _("Submit for Approval"), true, '', true);
        } else {
            submit_center_first('UpdateRequest', _("Update Draft"), true, '', 'default');
            submit_center_last('SubmitRequest', _("Submit Request"), true, '', true);
        }
    }
}

end_form();

end_page();
