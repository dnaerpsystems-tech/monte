<?php
/**********************************************************************
 * Material Request Module - Inquiry Page
 * Copyright (C) Monterose ERP System
 ***********************************************************************/

$page_security = 'SA_MATERIALREQUEST_VIEW';
$path_to_root = "../..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/inventory/includes/material_request_ui.inc");
include_once($path_to_root . "/inventory/includes/material_request_notification.inc");

$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();

page(_($help_context = "Material Request Inquiry"), false, false, "", $js);

//-----------------------------------------------------------------------------------------------
// Handle actions
//-----------------------------------------------------------------------------------------------

// Delete draft
if (isset($_GET['delete'])) {
    $request_id = $_GET['delete'];
    $request = get_material_request($request_id);
    
    if ($request && $request['status'] == 0) {
        if (delete_material_request($request_id)) {
            display_notification(_("Material Request has been deleted."));
        } else {
            display_error(_("Could not delete the Material Request."));
        }
    } else {
        display_error(_("Only draft requests can be deleted."));
    }
}

// Approve request
if (isset($_GET['approve'])) {
    if (!user_check_access('SA_MATERIALREQUEST_APPROVE')) {
        display_error(_("You do not have permission to approve requests."));
    } else {
        $request_id = $_GET['approve'];
        if (approve_material_request($request_id)) {
            display_notification(_("Material Request has been approved."));
            // Send notification
            send_material_request_notification($request_id, 'approved');
        } else {
            display_error(_("Could not approve the Material Request."));
        }
    }
}

// Reject request
if (isset($_POST['RejectRequest'])) {
    if (!user_check_access('SA_MATERIALREQUEST_APPROVE')) {
        display_error(_("You do not have permission to reject requests."));
    } else {
        $request_id = $_POST['reject_id'];
        $reason = $_POST['rejection_reason'];
        
        if (empty($reason)) {
            display_error(_("Please provide a rejection reason."));
        } else {
            if (reject_material_request($request_id, $reason)) {
                display_notification(_("Material Request has been rejected."));
                // Send notification
                send_material_request_notification($request_id, 'rejected');
            } else {
                display_error(_("Could not reject the Material Request."));
            }
        }
    }
}

//-----------------------------------------------------------------------------------------------
// Notification helper
//-----------------------------------------------------------------------------------------------
function send_mr_notification_old($request_id, $type)
{
    // TODO: Implement in Phase 4
    return true;
}

//-----------------------------------------------------------------------------------------------
// Filter form
//-----------------------------------------------------------------------------------------------

start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();

date_cells(_("From:"), 'from_date', '', null, -30, 0, 0, "valign=middle");
date_cells(_("To:"), 'to_date', '', null, 0, 0, 0, "valign=middle");

// From Location - All locations
echo "<td>" . _("From Location:") . "</td><td>";
echo "<select name='filter_from_loc' class='combo' onchange='this.form.submit();'>";
echo "<option value=''>" . _("All") . "</option>";
$locations = get_all_locations_for_request();
while ($loc = db_fetch($locations)) {
    $selected = (get_post('filter_from_loc') == $loc['loc_code']) ? " selected" : "";
    echo "<option value='" . $loc['loc_code'] . "'$selected>" . $loc['location_name'] . "</option>";
}
echo "</select></td>";

// To Location - All locations
echo "<td>" . _("To Location:") . "</td><td>";
echo "<select name='filter_to_loc' class='combo' onchange='this.form.submit();'>";
echo "<option value=''>" . _("All") . "</option>";
$locations = get_all_locations_for_request();
while ($loc = db_fetch($locations)) {
    $selected = (get_post('filter_to_loc') == $loc['loc_code']) ? " selected" : "";
    echo "<option value='" . $loc['loc_code'] . "'$selected>" . $loc['location_name'] . "</option>";
}
echo "</select></td>";

end_row();
start_row();

// Status filter
echo "<td>" . _("Status:") . "</td><td>";
echo "<select name='filter_status' class='combo' onchange='this.form.submit();'>";
echo "<option value='-1'>" . _("All") . "</option>";

$statuses = array(
    0 => _("Draft"),
    1 => _("Submitted"),
    2 => _("Pending Approval"),
    3 => _("Approved"),
    4 => _("Partially Fulfilled"),
    5 => _("Completed"),
    6 => _("Rejected")
);

foreach ($statuses as $val => $label) {
    $selected = (get_post('filter_status') == $val && get_post('filter_status') !== '') ? " selected" : "";
    echo "<option value='$val'$selected>$label</option>";
}
echo "</select></td>";

// Reference search
text_cells(_("Reference:"), 'filter_reference', null, 15, 30);

submit_cells('Search', _("Search"), '', _('Search'), 'default');
submit_cells('Reset', _("Reset"), '', _('Clear filters'));

end_row();
end_table();

end_form();

//-----------------------------------------------------------------------------------------------
// Handle reset
//-----------------------------------------------------------------------------------------------
if (isset($_POST['Reset'])) {
    $_POST['from_date'] = begin_month(Today());
    $_POST['to_date'] = end_month(Today());
    $_POST['filter_from_loc'] = '';
    $_POST['filter_to_loc'] = '';
    $_POST['filter_status'] = -1;
    $_POST['filter_reference'] = '';
}

// Set default dates
if (!isset($_POST['from_date'])) {
    $_POST['from_date'] = begin_month(Today());
    $_POST['to_date'] = end_month(Today());
}

//-----------------------------------------------------------------------------------------------
// Results table
//-----------------------------------------------------------------------------------------------

function get_sql_for_material_requests()
{
    $from_date = get_post('from_date');
    $to_date = get_post('to_date');
    $from_loc = get_post('filter_from_loc');
    $to_loc = get_post('filter_to_loc');
    $status = get_post('filter_status', -1);
    $reference = get_post('filter_reference');
    
    $sql = "SELECT mr.request_id, mr.reference, mr.request_date, mr.required_date,
            mr.from_loc, mr.to_loc, mr.priority, mr.status, mr.requested_by,
            lf.location_name as from_loc_name,
            lt.location_name as to_loc_name,
            u.real_name as requested_by_name,
            (SELECT COUNT(*) FROM ".TB_PREF."material_request_details 
             WHERE request_id = mr.request_id) as item_count,
            (SELECT SUM(quantity_requested) FROM ".TB_PREF."material_request_details 
             WHERE request_id = mr.request_id) as total_qty,
            (SELECT SUM(quantity_requested - quantity_transferred - quantity_ordered) 
             FROM ".TB_PREF."material_request_details 
             WHERE request_id = mr.request_id) as qty_remaining
            FROM ".TB_PREF."material_request mr
            LEFT JOIN ".TB_PREF."locations lf ON mr.from_loc = lf.loc_code
            LEFT JOIN ".TB_PREF."locations lt ON mr.to_loc = lt.loc_code
            LEFT JOIN ".TB_PREF."users u ON mr.requested_by = u.id
            WHERE 1=1";
    
    if (!empty($from_date)) {
        $sql .= " AND mr.request_date >= '".date2sql($from_date)."'";
    }
    if (!empty($to_date)) {
        $sql .= " AND mr.request_date <= '".date2sql($to_date)."'";
    }
    if (!empty($from_loc)) {
        $sql .= " AND mr.from_loc = ".db_escape($from_loc);
    }
    if (!empty($to_loc)) {
        $sql .= " AND mr.to_loc = ".db_escape($to_loc);
    }
    if ($status >= 0) {
        $sql .= " AND mr.status = ".db_escape($status);
    }
    if (!empty($reference)) {
        $sql .= " AND mr.reference LIKE ".db_escape('%'.$reference.'%');
    }
    
    return $sql;
}

//-----------------------------------------------------------------------------------------------
// Column formatters
//-----------------------------------------------------------------------------------------------

function ref_link($row)
{
    return "<a href='/inventory/view/view_material_request.php?request_id=" . $row['request_id'] . "'>" 
           . $row['reference'] . "</a>";
}

function status_fmt($row)
{
    return display_status_badge($row['status']);
}

function priority_fmt($row)
{
    return display_priority_badge($row['priority']);
}

function date_fmt($row)
{
    return sql2date($row['request_date']);
}

function required_date_fmt($row)
{
    return $row['required_date'] ? sql2date($row['required_date']) : "-";
}

function qty_fmt($row)
{
    return number_format2($row['total_qty'], 2);
}

function remaining_fmt($row)
{
    $remaining = $row['qty_remaining'];
    if ($remaining > 0) {
        return "<span style='color: orange; font-weight: bold;'>" . number_format2($remaining, 2) . "</span>";
    }
    return "<span style='color: green;'>" . number_format2($remaining, 2) . "</span>";
}

function actions_fmt($row)
{
    global $path_to_root;
    
    $actions = "";
    
    // View
    $actions .= "<a href='$path_to_root/inventory/view/view_material_request.php?request_id=" 
             . $row['request_id'] . "' title='" . _("View") . "'><i class='" . ICON_VIEW . "'></i></a> ";
    
    // Edit (only drafts)
    if ($row['status'] == 0) {
        $actions .= "<a href='$path_to_root/inventory/material_request.php?ModifyRequest=" 
                 . $row['request_id'] . "' title='" . _("Edit") . "'><i class='" . ICON_EDIT . "'></i></a> ";
    }
    
    // Approve/Reject (submitted or pending)
    if (($row['status'] == 1 || $row['status'] == 2) && user_check_access('SA_MATERIALREQUEST_APPROVE')) {
        $actions .= "<a href='" . $_SERVER['PHP_SELF'] . "?approve=" . $row['request_id'] 
                 . "' title='" . _("Approve") . "' onclick='return confirm(\"" . _("Approve this request?") . "\");'>"
                 . "<i class='" . ICON_OK . "' style='color:green;'></i></a> ";
        
        $actions .= "<a href='#' onclick='showRejectDialog(" . $row['request_id'] . ");' title='" . _("Reject") . "'>"
                 . "<i class='" . ICON_CANCEL . "' style='color:red;'></i></a> ";
    }
    
    // Process (approved or partial)
    if (($row['status'] == 3 || $row['status'] == 4) && user_check_access('SA_MATERIALREQUEST_PROCESS')) {
        $actions .= "<a href='$path_to_root/inventory/material_request_process.php?request_id=" 
                 . $row['request_id'] . "' title='" . _("Process") . "'><i class='" . ICON_DOC . "'></i></a> ";
    }
    
    // Delete (only drafts)
    if ($row['status'] == 0 && user_check_access('SA_MATERIALREQUEST_DELETE')) {
        $actions .= "<a href='" . $_SERVER['PHP_SELF'] . "?delete=" . $row['request_id'] 
                 . "' title='" . _("Delete") . "' onclick='return confirm(\"" . _("Delete this draft?") . "\");'>"
                 . "<i class='" . ICON_DELETE . "'></i></a>";
    }
    
    return $actions;
}

//-----------------------------------------------------------------------------------------------
// Display results
//-----------------------------------------------------------------------------------------------

$sql = get_sql_for_material_requests();

$cols = array(
    _("Reference") => array('fun' => 'ref_link', 'ord' => ''),
    _("Date") => array('fun' => 'date_fmt', 'ord' => 'desc'),
    _("Required") => array('fun' => 'required_date_fmt'),
    _("From") => 'from_loc_name',
    _("To") => 'to_loc_name',
    _("Requested By") => 'requested_by_name',
    _("Items") => array('align' => 'right', 'name' => 'item_count'),
    _("Total Qty") => array('fun' => 'qty_fmt', 'align' => 'right'),
    _("Remaining") => array('fun' => 'remaining_fmt', 'align' => 'right'),
    _("Priority") => array('fun' => 'priority_fmt', 'align' => 'center'),
    _("Status") => array('fun' => 'status_fmt', 'align' => 'center'),
    _("Actions") => array('fun' => 'actions_fmt', 'align' => 'center', 'insert' => true)
);

$table =& new_db_pager('material_request_tbl', $sql, $cols);

$table->width = "95%";

display_db_pager($table);

//-----------------------------------------------------------------------------------------------
// Reject dialog (JavaScript)
//-----------------------------------------------------------------------------------------------
?>
<div id="rejectDialog" style="display:none; position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); 
     background:white; padding:20px; border:2px solid #333; border-radius:8px; z-index:1000; min-width:400px;">
    <h3><?php echo _("Reject Material Request"); ?></h3>
    <form method="post" action="<?php echo $_SERVER['PHP_SELF']; ?>">
        <input type="hidden" name="reject_id" id="reject_id" value="">
        <p><?php echo _("Please provide a reason for rejection:"); ?></p>
        <textarea name="rejection_reason" id="rejection_reason" rows="4" style="width:100%;"></textarea>
        <br><br>
        <button type="submit" name="RejectRequest"><?php echo _("Reject"); ?></button>
        <button type="button" onclick="hideRejectDialog();"><?php echo _("Cancel"); ?></button>
    </form>
</div>
<div id="overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; 
     background:rgba(0,0,0,0.5); z-index:999;"></div>

<script>
function showRejectDialog(requestId) {
    document.getElementById('reject_id').value = requestId;
    document.getElementById('rejection_reason').value = '';
    document.getElementById('rejectDialog').style.display = 'block';
    document.getElementById('overlay').style.display = 'block';
}

function hideRejectDialog() {
    document.getElementById('rejectDialog').style.display = 'none';
    document.getElementById('overlay').style.display = 'none';
}
</script>
<?php

//-----------------------------------------------------------------------------------------------
// New request button
//-----------------------------------------------------------------------------------------------
br();
hyperlink_params("$path_to_root/inventory/material_request.php", _("New Material Request"), "NewRequest=1");

end_page();
