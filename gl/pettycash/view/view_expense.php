<?php
/**********************************************************************
 * Petty Cash Management Module - View Expense
 * Copyright (C) Monterose ERP System
 ***********************************************************************/
$page_security = 'SA_PETTYCASH_VIEW';
$path_to_root = "../../..";
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/gl/pettycash/includes/db/pettycash_db.inc");
include_once($path_to_root . "/gl/pettycash/includes/pettycash_ui.inc");

$is_popup = isset($_GET['popup']) && $_GET['popup'] == 1;
page(_($help_context = "View Petty Cash Expense"), false, false, "", "", $is_popup);
if (!isset($_GET['expense_id'])) {
    display_error(_("No expense ID specified."));
    end_page();
    exit;
}
$expense_id = $_GET['expense_id'];
$expense = get_petty_cash_expense($expense_id);
if (!$expense) {
    display_error(_("Expense not found."));
    end_page();
    exit;
}
display_heading(sprintf(_("Petty Cash Expense: %s"), $expense['reference']));
// Status display
echo "<div style='text-align:center; margin:10px 0;'>";
echo "<span style='font-size:1.2em;'>" . _("Status: ") . display_expense_status($expense['status']) . "</span>";
echo "</div>";
start_table(TABLESTYLE, "width='80%'");
// Header information
start_row();
label_cells(_("Reference"), $expense['reference'], "class='label'");
label_cells(_("Expense Date"), sql2date($expense['expense_date']), "class='label'");
end_row();
start_row();
label_cells(_("Branch"), $expense['location_name'], "class='label'");
label_cells(_("Petty Cash Account"), $expense['pc_name'], "class='label'");
end_row();
start_row();
label_cells(_("Entered By"), $expense['entered_by_name'], "class='label'");
label_cells(_("Created"), sql2date($expense['created_at']), "class='label'");
end_row();
if ($expense['status'] == 1) { // Submitted
    start_row();
    label_cells(_("Submitted"), $expense['submitted_date'] ? sql2date($expense['submitted_date']) : "-",
                "class='label'", "colspan='3'");
    end_row();
}
if ($expense['status'] == 2) { // Approved
    start_row();
    label_cells(_("Approved By"), $expense['approved_by_name'], "class='label'");
    label_cells(_("Approved Date"), $expense['approved_date'] ? sql2date($expense['approved_date']) : "-",
                "class='label'");
    end_row();
}
if ($expense['status'] == 3) { // Rejected
    start_row();
    label_cells(_("Rejected By"), $expense['rejected_by_name'], "class='label'");
    label_cells(_("Rejected Date"), $expense['rejected_date'] ? sql2date($expense['rejected_date']) : "-",
                "class='label'");
    end_row();
    if (!empty($expense['rejection_reason'])) {
        start_row();
        label_cells(_("Rejection Reason"),
                    "<span class='redfg'>" . $expense['rejection_reason'] . "</span>",
                    "class='label'", "colspan='3'");
        end_row();
    }
}
if (!empty($expense['memo_'])) {
    start_row();
    label_cells(_("Memo"), $expense['memo_'], "class='label'", "colspan='3'");
    end_row();
}
end_table(1);
// Expense Items
display_heading2(_("Expense Items"));
$details = get_petty_cash_expense_details($expense_id);
start_table(TABLESTYLE, "width='90%'");
$th = array(_("#"), _("GL Account"), _("Description"), _("Amount"), _("Tax Type"),
            _("Tax Amount"), _("Total"), _("Invoice Ref"), _("Invoice Date"), _("Remarks"));
table_header($th);
$total_amount = 0;
$total_tax = 0;
$k = 0;
$index = 1;
while ($detail = db_fetch($details)) {
    alt_table_row_color($k);
    label_cell($index);
    label_cell($detail['expense_gl_account'] . " - " . get_gl_account_name($detail['expense_gl_account']));
    label_cell($detail['description']);
    amount_cell($detail['amount']);
    if ($detail['tax_type_id']) {
        $tax_type = get_tax_type($detail['tax_type_id']);
        label_cell($tax_type['name'] . " " . $tax_type['rate'] . "%");
    } else {
        label_cell("-");
    }
    amount_cell($detail['tax_amount']);
    amount_cell($detail['amount'] + $detail['tax_amount']);
    label_cell($detail['invoice_ref']);
    label_cell($detail['invoice_date'] ? sql2date($detail['invoice_date']) : "-");
    label_cell($detail['remarks']);
    end_row();
    $total_amount += $detail['amount'];
    $total_tax += $detail['tax_amount'];
    $index++;
}
// Totals row
start_row("class='totalrow'");
label_cell(_("Total"), "colspan='3' style='font-weight:bold'");
amount_cell($total_amount);
label_cell("");
amount_cell($total_tax);
amount_cell($total_amount + $total_tax);
label_cell("");
label_cell("");
label_cell("");
end_row();
end_table(1);
// Show linked journal entry if approved
if ($expense['status'] == 2 && $expense['trans_no']) {
    display_heading2(_("Journal Entry"));
    display_note(get_gl_view_str(ST_JOURNAL, $expense['trans_no'], _("View Journal Entry #") . $expense['trans_no']));
}
// Attachments
display_heading2(_("Attachments"));
$attachments = get_attached_documents(ST_PETTYCASH_EXPENSE, $expense_id);
if (db_num_rows($attachments) > 0) {
    start_table(TABLESTYLE, "width='60%'");
    $th = array(_("Filename"), _("Description"), _("Uploaded"), _("Size"), "");
    table_header($th);
    while ($att = db_fetch($attachments)) {
        start_row();
        label_cell($att['filename']);
        label_cell($att['description']);
        label_cell(sql2date($att['tran_date']));
        label_cell(number_format($att['filesize'] / 1024, 1) . " KB");
        label_cell("<a href='" . $path_to_root . "/admin/attachments.php?dl=" . $att['id'] . "'>" . _("Download") . "</a>");
        end_row();
    }
    end_table(1);
} else {
    display_note(_("No attachments."));
}
// History
display_heading2(_("History"));
$history = get_petty_cash_history(2, $expense_id);
start_table(TABLESTYLE, "width='80%'");
$th = array(_("Date/Time"), _("Action"), _("User"), _("Comments"));
table_header($th);
while ($row = db_fetch($history)) {
    start_row();
    label_cell($row['action_date']);
    label_cell($row['action']);
    label_cell($row['action_by_name']);
    label_cell($row['comments']);
    end_row();
}
end_table(1);
// Action links (hide in popup mode)
if (!$is_popup) {
    br();
    // Edit button (only for draft and owner)
    if ($expense['status'] == 0) {
        if ($expense['entered_by'] == $_SESSION['wa_current_user']->user) {
            hyperlink_params($path_to_root . "/gl/pettycash/pc_expense_entry.php",
                _("Edit Expense"), "expense_id=$expense_id");
            echo " | ";
        }
    }
    hyperlink_params($path_to_root . "/gl/pettycash/inquiry/pc_expense_inquiry.php",
        _("Back to Expense Inquiry"), "");
}
end_page($is_popup);
