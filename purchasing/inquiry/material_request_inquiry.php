<?php
/**********************************************************************
 * Material Request Module - Inquiry Page
 * Copyright (C) Monterose ERP System
 ***********************************************************************/

$page_security = 'SA_MATERIALREQUEST_VIEW';
$path_to_root = "../..";

include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/purchasing/includes/material_request_ui.inc");
include_once($path_to_root . "/purchasing/includes/material_request_notification.inc");
include_once($path_to_root . "/includes/db/approval_db.inc");

$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();

page(_($help_context = "Material Request Inquiry"), false, false, "", $js);

//-----------------------------------------------------------------------------------------------
// Action handlers (POST-based via find_submit — no GET actions)
//-----------------------------------------------------------------------------------------------

$delete_id = find_submit('mr_delete_');
if ($delete_id != -1) {
    $req = get_material_request($delete_id);
    if ($req && $req['status'] == 0) {
        delete_material_request($delete_id)
            ? display_notification(_("Material Request has been deleted."))
            : display_error(_("Could not delete the Material Request."));
    } else {
        display_error(_("Only draft requests can be deleted."));
    }
    $Ajax->activate('_page_body');
}

if (isset($_GET['ApproveRequest'])) {
    $approve_id = intval($_GET['approve_id']);
    $comments   = $_GET['approve_comments'] ?? '';
    if (get_role_approval_level($_SESSION['wa_current_user']->access, ST_MATERIALREQUEST) === null) {
        display_error(_("You do not have permission to approve Material Requests. Only the configured approver role may approve."));
    } elseif (approve_material_request($approve_id, $comments)) {
        send_material_request_notification($approve_id, 'approved');
        display_notification(_("Material Request has been approved."));
    } else {
        display_error(_("Could not approve the Material Request."));
    }
    $Ajax->activate('_page_body');
}

if (isset($_GET['RejectRequest'])) {
    if (get_role_approval_level($_SESSION['wa_current_user']->access, ST_MATERIALREQUEST) === null) {
        display_error(_("You do not have permission to reject Material Requests. Only the configured approver role may reject."));
    } else {
        $request_id = intval($_GET['reject_id']);
        $reason     = $_GET['rejection_reason'] ?? '';
        if (empty($reason)) {
            display_error(_("Please provide a rejection reason."));
        } elseif (reject_material_request($request_id, $reason)) {
            send_material_request_notification($request_id, 'rejected');
            display_notification(_("Material Request has been rejected."));
        } else {
            display_error(_("Could not reject the Material Request."));
        }
    }
    $Ajax->activate('_page_body');
}

$resubmit_id = find_submit('mr_resubmit_');
if ($resubmit_id != -1) {
    $req = get_material_request($resubmit_id);
    if ($req && $req['status'] == 6) {
        if (resubmit_material_request($resubmit_id)) {
            send_material_request_notification($resubmit_id, 'submitted');
            display_notification(_("Material Request has been resubmitted for approval."));
        } else {
            display_error(_("Could not resubmit the Material Request."));
        }
    } else {
        display_error(_("Only rejected requests can be resubmitted."));
    }
    $Ajax->activate('_page_body');
}

//-----------------------------------------------------------------------------------------------
// Status dropdown using combo_input
//-----------------------------------------------------------------------------------------------

function mr_status_list_cells($label, $name, $selected = null)
{
    if ($label != null)
        echo "<td class='label'>$label</td>\n";
    echo "<td>";
    $sql = "SELECT 0 as id, 'Draft' as name
            UNION SELECT 1, 'Submitted'
            UNION SELECT 2, 'Pending Approval'
            UNION SELECT 3, 'Approved'
            UNION SELECT 4, 'Partially Fulfilled'
            UNION SELECT 5, 'Completed'
            UNION SELECT 6, 'Rejected'";
    echo combo_input($name, $selected, $sql, 'id', 'name', array(
        'spec_option' => _('All'),
        'spec_id'     => -1,
        'select_submit' => true,
        'async'       => false,
        'order'       => false
    ));
    echo "</td>\n";
}

//-----------------------------------------------------------------------------------------------
// Filter form
//-----------------------------------------------------------------------------------------------

// Set default dates on first load
if (!isset($_POST['from_date'])) {
    $_POST['from_date'] = begin_month(Today());
    $_POST['to_date']   = end_month(Today());
}

if (isset($_POST['Reset'])) {
    $_POST['from_date']       = begin_month(Today());
    $_POST['to_date']         = end_month(Today());
    $_POST['filter_from_loc'] = '';
    $_POST['filter_to_loc']   = '';
    $_POST['filter_status']   = -1;
    $_POST['filter_reference']= '';
}

start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();
date_cells(_("From:"), 'from_date', '', null, -30, 0, 0, "valign=middle");
date_cells(_("To:"), 'to_date', '', null, 0, 0, 0, "valign=middle");
locations_list_cells(_("From Location:"), 'filter_from_loc', get_post('filter_from_loc'), true, true);
locations_list_cells(_("To Location:"), 'filter_to_loc', get_post('filter_to_loc'), true, true);
end_row();
start_row();
mr_status_list_cells(_("Status:"), 'filter_status', get_post('filter_status', -1));
text_cells(_("Reference:"), 'filter_reference', get_post('filter_reference'), 15, 30);
submit_cells('Search', _("Search"), '', _('Search'), 'default');
submit_cells('Reset',  _("Reset"),  '', _('Clear filters'));
end_row();
end_table();

if (get_post('Search') || list_updated('filter_from_loc') || list_updated('filter_to_loc') || list_updated('filter_status'))
    $Ajax->activate('_page_body');

//-----------------------------------------------------------------------------------------------
// SQL
//-----------------------------------------------------------------------------------------------

function get_sql_for_material_requests()
{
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

    $from_date = get_post('from_date');
    $to_date   = get_post('to_date');
    $from_loc  = get_post('filter_from_loc');
    $to_loc    = get_post('filter_to_loc');
    $status    = get_post('filter_status', -1);
    $reference = get_post('filter_reference');

    if (!empty($from_date))
        $sql .= " AND mr.request_date >= '".date2sql($from_date)."'";
    if (!empty($to_date))
        $sql .= " AND mr.request_date <= '".date2sql($to_date)."'";
    if (!empty($from_loc))
        $sql .= " AND mr.from_loc = ".db_escape($from_loc);
    if (!empty($to_loc))
        $sql .= " AND mr.to_loc = ".db_escape($to_loc);
    if ($status >= 0)
        $sql .= " AND mr.status = ".db_escape($status);
    if (!empty($reference))
        $sql .= " AND mr.reference LIKE ".db_escape('%'.$reference.'%');

    $sql .= " ORDER BY mr.reference DESC";

    return $sql;
}

//-----------------------------------------------------------------------------------------------
// Column formatters
//-----------------------------------------------------------------------------------------------

function ref_link($row)
{
    return viewer_link($row['reference'],
        "purchasing/view/view_material_request.php?request_id=" . $row['request_id']);
}

function date_fmt($row)        { return sql2date($row['request_date']); }
function required_date_fmt($row) { return $row['required_date'] ? sql2date($row['required_date']) : "-"; }
function from_loc_fmt($row)    { return $row['from_loc_name']; }
function to_loc_fmt($row)      { return $row['to_loc_name']; }
function requestedby_fmt($row) { return $row['requested_by_name']; }
function items_fmt($row)       { return $row['item_count']; }

function qty_fmt($row)
{
    return number_format2($row['total_qty'], 2);
}

function remaining_fmt($row)
{
    $r = $row['qty_remaining'];
    $color = $r > 0 ? 'orange' : 'green';
    return "<span style='color:$color; font-weight:bold;'>" . number_format2($r, 2) . "</span>";
}

function priority_fmt($row) { return display_priority_badge($row['priority']); }
function status_fmt($row)   { return display_status_badge($row['status']); }

function action_view_fmt($row)
{
    return viewer_link("<i class='" . ICON_VIEW . "'></i>",
        "purchasing/view/view_material_request.php?request_id=" . $row['request_id']);
}

function action_edit_fmt($row)
{
    global $path_to_root;
    if ($row['status'] == 0)
        return "<a href='$path_to_root/purchasing/material_request.php?ModifyRequest="
             . $row['request_id'] . "' title='" . _("Edit") . "'><i class='" . ICON_EDIT . "'></i></a>";
    return "";
}

function action_approve_fmt($row)
{
    if (($row['status'] == 1 || $row['status'] == 2)
        && get_role_approval_level($_SESSION['wa_current_user']->access, ST_MATERIALREQUEST) !== null)
        return "<span style='cursor:pointer;' onclick='showApproveDialog(" . $row['request_id'] . ")'>"
             . "<i class='" . ICON_OK . "' style='color:green;font-size:16px;'></i></span>";
    return "";
}

function action_reject_fmt($row)
{
    if (($row['status'] == 1 || $row['status'] == 2)
        && get_role_approval_level($_SESSION['wa_current_user']->access, ST_MATERIALREQUEST) !== null)
        return "<span style='cursor:pointer;' onclick='showRejectDialog(" . $row['request_id'] . ")'>"
             . "<i class='" . ICON_CANCEL . "' style='color:red;font-size:16px;'></i></span>";
    return "";
}

function action_process_fmt($row)
{
    global $path_to_root;
    if (($row['status'] == 3 || $row['status'] == 4) && user_check_access('SA_MATERIALREQUEST_PROCESS'))
        return "<a href='$path_to_root/purchasing/material_request_process.php?request_id="
             . $row['request_id'] . "' title='" . _("Process") . "'><i class='" . ICON_DOC . "'></i></a>";
    return "";
}

function action_resubmit_fmt($row)
{
    if ($row['status'] == 6)
        return button('mr_resubmit_' . $row['request_id'], _("Resubmit"), _("Resubmit for approval"), ICON_SUBMIT);
    return "";
}

function action_delete_fmt($row)
{
    if ($row['status'] == 0 && user_check_access('SA_MATERIALREQUEST_DELETE'))
        return button('mr_delete_' . $row['request_id'], _("Delete"), _("Delete this draft"), ICON_DELETE);
    return "";
}

//-----------------------------------------------------------------------------------------------
// Pager
//-----------------------------------------------------------------------------------------------

$cols = array(
    _("Reference")   => array('fun' => 'ref_link',          'name' => 'reference', 'ord' => 'desc'),
    _("Date")        => array('fun' => 'date_fmt',           'name' => 'request_date', 'ord' => ''),
    _("Required")    => array('fun' => 'required_date_fmt'),
    _("From")        => array('fun' => 'from_loc_fmt'),
    _("To")          => array('fun' => 'to_loc_fmt'),
    _("Requested By")=> array('fun' => 'requestedby_fmt'),
    _("Items")       => array('fun' => 'items_fmt',          'align' => 'right'),
    _("Total Qty")   => array('fun' => 'qty_fmt',            'align' => 'right'),
    _("Remaining")   => array('fun' => 'remaining_fmt',      'align' => 'right'),
    _("Priority")    => array('fun' => 'priority_fmt',       'align' => 'center'),
    _("Status")      => array('fun' => 'status_fmt',         'align' => 'center'),
    _("View")        => array('fun' => 'action_view_fmt',    'align' => 'center', 'insert' => true),
    _("Edit")        => array('fun' => 'action_edit_fmt',    'align' => 'center', 'insert' => true),
    _("Approve")     => array('fun' => 'action_approve_fmt', 'align' => 'center', 'insert' => true),
    _("Reject")      => array('fun' => 'action_reject_fmt',  'align' => 'center', 'insert' => true),
    _("Process")     => array('fun' => 'action_process_fmt',   'align' => 'center', 'insert' => true),
    _("Resubmit")    => array('fun' => 'action_resubmit_fmt', 'align' => 'center', 'insert' => true),
    _("Delete")      => array('fun' => 'action_delete_fmt',   'align' => 'center', 'insert' => true),
);

$table =& new_db_pager('material_request_tbl', get_sql_for_material_requests(), $cols);
$table->width = "95%";
display_db_pager($table);

end_form();

br();
hyperlink_params("$path_to_root/purchasing/material_request.php", _("New Material Request"), "NewRequest=1");

// Dialogs must be output BEFORE end_page() so they exist inside <body>
?>

<!-- ===== Overlay ===== -->
<div id="mr-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9998;" onclick="mrCloseAll()"></div>

<!-- ===== Approve Card ===== -->
<div id="mr-approve-card" style="display:none;position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);background:#fff;border-radius:10px;box-shadow:0 8px 32px rgba(0,0,0,.22);z-index:9999;width:420px;max-width:96vw;overflow:hidden;">
  <div style="background:#28a745;padding:16px 20px;display:flex;align-items:center;justify-content:space-between;">
    <span style="color:#fff;font-size:16px;font-weight:bold;">&#10003; <?php echo _("Approve Material Request"); ?></span>
    <span onclick="mrCloseAll()" style="color:#fff;cursor:pointer;font-size:20px;line-height:1;">&times;</span>
  </div>
  <div style="padding:20px;">
    <label style="display:block;margin-bottom:6px;font-weight:bold;font-size:13px;"><?php echo _("Comments (optional):"); ?></label>
    <textarea id="mr-approve-comments" rows="3" style="width:100%;box-sizing:border-box;border:1px solid #ccc;border-radius:4px;padding:8px;font-size:13px;resize:vertical;"></textarea>
    <div style="margin-top:16px;display:flex;gap:8px;justify-content:flex-end;">
      <span onclick="mrCloseAll()" style="padding:7px 18px;border:1px solid #ccc;border-radius:4px;background:#f5f5f5;cursor:pointer;font-size:13px;user-select:none;"><?php echo _("Cancel"); ?></span>
      <span id="mr-approve-btn" onclick="mrSubmitApprove()" style="padding:7px 18px;border-radius:4px;background:#28a745;color:#fff;cursor:pointer;font-size:13px;font-weight:bold;user-select:none;"><?php echo _("Approve"); ?></span>
    </div>
  </div>
</div>

<!-- ===== Reject Card ===== -->
<div id="mr-reject-card" style="display:none;position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);background:#fff;border-radius:10px;box-shadow:0 8px 32px rgba(0,0,0,.22);z-index:9999;width:420px;max-width:96vw;overflow:hidden;">
  <div style="background:#dc3545;padding:16px 20px;display:flex;align-items:center;justify-content:space-between;">
    <span style="color:#fff;font-size:16px;font-weight:bold;">&#10007; <?php echo _("Reject Material Request"); ?></span>
    <span onclick="mrCloseAll()" style="color:#fff;cursor:pointer;font-size:20px;line-height:1;">&times;</span>
  </div>
  <div style="padding:20px;">
    <label style="display:block;margin-bottom:6px;font-weight:bold;font-size:13px;"><?php echo _("Reason for rejection:"); ?> <span style="color:#dc3545;">*</span></label>
    <textarea id="mr-reject-reason" rows="4" style="width:100%;box-sizing:border-box;border:1px solid #ccc;border-radius:4px;padding:8px;font-size:13px;resize:vertical;" placeholder="<?php echo _("Required"); ?>"></textarea>
    <div id="mr-reject-err" style="display:none;color:#dc3545;font-size:12px;margin-top:4px;"><?php echo _("Please provide a rejection reason."); ?></div>
    <div style="margin-top:16px;display:flex;gap:8px;justify-content:flex-end;">
      <span onclick="mrCloseAll()" style="padding:7px 18px;border:1px solid #ccc;border-radius:4px;background:#f5f5f5;cursor:pointer;font-size:13px;user-select:none;"><?php echo _("Cancel"); ?></span>
      <span id="mr-reject-btn" onclick="mrSubmitReject()" style="padding:7px 18px;border-radius:4px;background:#dc3545;color:#fff;cursor:pointer;font-size:13px;font-weight:bold;user-select:none;"><?php echo _("Reject"); ?></span>
    </div>
  </div>
</div>

<?php
$mr_js = "
var _mrApproveId = 0, _mrRejectId = 0;

function mrSetBusy(el, label) {
    el.textContent = label;
    el.style.pointerEvents = 'none';
    el.style.opacity = '0.65';
}
function mrSetReady(el, label) {
    el.textContent = label;
    el.style.pointerEvents = '';
    el.style.opacity = '';
}

function showApproveDialog(id) {
    _mrApproveId = id;
    document.getElementById('mr-approve-comments').value = '';
    mrSetReady(document.getElementById('mr-approve-btn'), '" . _("Approve") . "');
    document.getElementById('mr-overlay').style.display = 'block';
    document.getElementById('mr-approve-card').style.display = 'block';
    document.getElementById('mr-reject-card').style.display = 'none';
    setTimeout(function(){ document.getElementById('mr-approve-comments').focus(); }, 50);
}

function showRejectDialog(id) {
    _mrRejectId = id;
    document.getElementById('mr-reject-reason').value = '';
    document.getElementById('mr-reject-err').style.display = 'none';
    mrSetReady(document.getElementById('mr-reject-btn'), '" . _("Reject") . "');
    document.getElementById('mr-overlay').style.display = 'block';
    document.getElementById('mr-reject-card').style.display = 'block';
    document.getElementById('mr-approve-card').style.display = 'none';
    setTimeout(function(){ document.getElementById('mr-reject-reason').focus(); }, 50);
}

function mrCloseAll() {
    document.getElementById('mr-overlay').style.display = 'none';
    document.getElementById('mr-approve-card').style.display = 'none';
    document.getElementById('mr-reject-card').style.display = 'none';
}

function mrSubmitApprove() {
    mrSetBusy(document.getElementById('mr-approve-btn'), '" . _("Processing...") . "');
    var comments = encodeURIComponent(document.getElementById('mr-approve-comments').value);
    window.location.href = location.pathname + '?ApproveRequest=1&approve_id=' + _mrApproveId + '&approve_comments=' + comments;
}

function mrSubmitReject() {
    var reason = document.getElementById('mr-reject-reason').value.trim();
    if (!reason) {
        document.getElementById('mr-reject-err').style.display = 'block';
        document.getElementById('mr-reject-reason').focus();
        return;
    }
    document.getElementById('mr-reject-err').style.display = 'none';
    mrSetBusy(document.getElementById('mr-reject-btn'), '" . _("Processing...") . "');
    window.location.href = location.pathname + '?RejectRequest=1&reject_id=' + _mrRejectId + '&rejection_reason=' + encodeURIComponent(reason);
}
";

if (in_ajax()) {
    $Ajax->addScript(true, $mr_js);
} else {
    add_js_source($mr_js);
}

end_page();
