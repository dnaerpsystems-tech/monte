<?php
/**********************************************************************
 * Material Request Module - View Page
 * Copyright (C) Monterose ERP System
 ***********************************************************************/

$page_security = 'SA_MATERIALREQUEST_VIEW';
$path_to_root = "../..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/db/approval_db.inc");
include_once($path_to_root . "/purchasing/includes/material_request_ui.inc");

page(_($help_context = "View Material Request"), true);

if (!isset($_GET['request_id'])) {
    display_error(_("No request specified."));
    display_footer_exit();
}

$request_id = $_GET['request_id'];
$request = get_material_request($request_id);

if (!$request) {
    display_error(_("Material Request not found."));
    display_footer_exit();
}

//-----------------------------------------------------------------------------------------------
// Display header information
//-----------------------------------------------------------------------------------------------

start_table(TABLESTYLE, "width='80%'");

$th = array(_("Reference"), _("Status"), _("Priority"), _("Requested By"), _("Request Date"));
table_header($th);

start_row();
label_cell($request['reference']);
label_cell(display_status_badge($request['status']));
label_cell(display_priority_badge($request['priority']));
label_cell($request['requested_by_name']);
label_cell(sql2date($request['request_date']));
end_row();

end_table(1);

//-----------------------------------------------------------------------------------------------
// Location information
//-----------------------------------------------------------------------------------------------

start_table(TABLESTYLE, "width='80%'");

$th = array(_("From Location"), _("To Location"), _("Required Date"));
table_header($th);

start_row();
label_cell($request['from_loc_name'] . " (" . $request['from_loc'] . ")");
label_cell($request['to_loc_name'] . " (" . $request['to_loc'] . ")");
label_cell($request['required_date'] ? sql2date($request['required_date']) : "-");
end_row();

end_table(1);

//-----------------------------------------------------------------------------------------------
// Approval/Rejection info if applicable
//-----------------------------------------------------------------------------------------------

if ($request['status'] == 3 || $request['status'] == 4 || $request['status'] == 5) {
    // Approved
    start_table(TABLESTYLE, "width='80%'");
    $th = array(_("Approved By"), _("Approved Date"));
    table_header($th);
    start_row();
    label_cell($request['approved_by_name'] ? $request['approved_by_name'] : "-");
    label_cell($request['approved_date'] ? sql2date(substr($request['approved_date'], 0, 10)) : "-");
    end_row();
    end_table(1);
}

if ($request['status'] == 6) {
    // Rejected
    start_table(TABLESTYLE, "width='80%'");
    $th = array(_("Rejected By"), _("Rejected Date"), _("Rejection Reason"));
    table_header($th);
    start_row();
    label_cell($request['rejected_by_name'] ? $request['rejected_by_name'] : "-");
    label_cell($request['rejected_date'] ? sql2date(substr($request['rejected_date'], 0, 10)) : "-");
    label_cell($request['rejection_reason'] ? $request['rejection_reason'] : "-");
    end_row();
    end_table(1);
}

//-----------------------------------------------------------------------------------------------
// Memo
//-----------------------------------------------------------------------------------------------

if (!empty($request['memo_'])) {
    display_heading(_("Memo"));
    start_table(TABLESTYLE, "width='80%'");
    label_row(_("Memo:"), nl2br(htmlspecialchars($request['memo_'])));
    end_table(1);
}

if (has_attachment(ST_MATERIALREQUEST, $request['request_id'])) {
    start_table(TABLESTYLE2);
    show_attachments(ST_MATERIALREQUEST, $request['request_id']);
    end_table(1);
}

//-----------------------------------------------------------------------------------------------
// Line items
//-----------------------------------------------------------------------------------------------

display_heading(_("Requested Items"));

start_table(TABLESTYLE, "width='80%'");

$th = array(
    _("Item Code"), 
    _("Description"), 
    _("Qty Requested"), 
    _("Qty Transferred"),
    _("Qty Ordered"),
    _("Qty Remaining"),
    _("Unit"), 
    _("Remarks")
);
table_header($th);

$details = get_material_request_details($request_id);
$total_requested = 0;
$total_transferred = 0;
$total_ordered = 0;
$total_remaining = 0;

while ($detail = db_fetch($details)) {
    $remaining = $detail['quantity_requested'] - $detail['quantity_transferred'] - $detail['quantity_ordered'];
    
    start_row();
    label_cell($detail['stock_id']);
    label_cell($detail['description']);
    qty_cell($detail['quantity_requested'], false, get_qty_dec($detail['stock_id']));
    qty_cell($detail['quantity_transferred'], false, get_qty_dec($detail['stock_id']));
    qty_cell($detail['quantity_ordered'], false, get_qty_dec($detail['stock_id']));
    
    if ($remaining > 0) {
        label_cell("<span style='color: orange; font-weight: bold;'>" . number_format2($remaining, get_qty_dec($detail['stock_id'])) . "</span>", "align='right'");
    } else {
        label_cell("<span style='color: green;'>" . number_format2($remaining, get_qty_dec($detail['stock_id'])) . "</span>", "align='right'");
    }
    
    label_cell($detail['unit']);
    label_cell($detail['remarks']);
    end_row();
    
    $total_requested += $detail['quantity_requested'];
    $total_transferred += $detail['quantity_transferred'];
    $total_ordered += $detail['quantity_ordered'];
    $total_remaining += $remaining;
}

// Totals row
start_row("class='inquirybg'");
label_cell("<b>" . _("TOTAL") . "</b>", "colspan=2");
label_cell("<b>" . number_format2($total_requested, 2) . "</b>", "align='right'");
label_cell("<b>" . number_format2($total_transferred, 2) . "</b>", "align='right'");
label_cell("<b>" . number_format2($total_ordered, 2) . "</b>", "align='right'");
label_cell("<b>" . number_format2($total_remaining, 2) . "</b>", "align='right'");
label_cell("");
label_cell("");
end_row();

end_table(1);

//-----------------------------------------------------------------------------------------------
// Processing history
//-----------------------------------------------------------------------------------------------

$processing = get_material_request_processing($request_id);
if (db_num_rows($processing) > 0) {
    display_heading(_("Processing History"));
    
    start_table(TABLESTYLE, "width='80%'");
    
    $th = array(
        _("Date"), 
        _("Type"), 
        _("Reference"), 
        _("Item"),
        _("Quantity"),
        _("From/Supplier"),
        _("Processed By")
    );
    table_header($th);
    
    while ($proc = db_fetch($processing)) {
        start_row();
        label_cell(sql2date(substr($proc['processed_date'], 0, 10)));
        
        if ($proc['trans_type'] == ST_LOCTRANSFER) {
            label_cell(_("Transfer"));
            label_cell(get_trans_view_str(ST_LOCTRANSFER, $proc['trans_no']));
            label_cell($proc['stock_id'] . " - " . $proc['description']);
            qty_cell($proc['quantity'], false, 2);
            label_cell($proc['from_loc_name']);
        } else {
            label_cell(_("Purchase Order"));
            label_cell(get_trans_view_str(ST_PURCHORDER, $proc['trans_no']));
            label_cell($proc['stock_id'] . " - " . $proc['description']);
            qty_cell($proc['quantity'], false, 2);
            label_cell($proc['supplier_name']);
        }
        
        label_cell($proc['processed_by_name']);
        end_row();
    }
    
    end_table(1);
}

//-----------------------------------------------------------------------------------------------
// History/Audit trail
//-----------------------------------------------------------------------------------------------

$history = get_material_request_history($request_id);
if (db_num_rows($history) > 0) {
    display_heading(_("Request History"));
    
    start_table(TABLESTYLE, "width='80%'");
    
    $th = array(_("Date"), _("Action"), _("By"), _("Comments"));
    table_header($th);
    
    while ($hist = db_fetch($history)) {
        start_row();
        label_cell(sql2date(substr($hist['action_date'], 0, 10)));
        label_cell(ucfirst($hist['action']));
        label_cell($hist['action_by_name']);
        label_cell($hist['comments']);
        end_row();
    }
    
    end_table(1);
}

//-----------------------------------------------------------------------------------------------
// Action buttons
//-----------------------------------------------------------------------------------------------

br();
start_table(TABLESTYLE2);

// Edit button (only for drafts)
if ($request['status'] == 0) {
    hyperlink_params("$path_to_root/purchasing/material_request.php", _("Edit Request"), "ModifyRequest=" . $request_id);
}

// Print button
// hyperlink_params("$path_to_root/reporting/rep801.php", _("Print"), "PARAM_0=" . $request_id);

end_table();

end_page(true);
