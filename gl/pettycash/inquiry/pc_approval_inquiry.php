<?php
/**********************************************************************
 * Petty Cash Management Module - Approval Inquiry
 * Phase 5: Approval Workflow
 * Copyright (C) Monterose ERP System
 ***********************************************************************/
$page_security = 'SA_PETTYCASH_APPROVE';
$path_to_root = "../../..";
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");
include_once($path_to_root . "/gl/includes/gl_journal.inc");
include_once($path_to_root . "/taxes/tax_calc.inc");
include_once($path_to_root . "/gl/pettycash/includes/db/pettycash_db.inc");
include_once($path_to_root . "/gl/pettycash/includes/pettycash_ui.inc");
include_once($path_to_root . "/includes/db/approval_db.inc");
$js = "";
if (user_use_date_picker())
    $js .= get_js_date_picker();
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);
//-----------------------------------------------------------------------------------
// Check if user has approval permission based on role configuration
//-----------------------------------------------------------------------------------
function user_can_approve_petty_cash()
{
    $approval_level = get_role_approval_level($_SESSION['wa_current_user']->access, ST_PETTYCASH_EXPENSE);
    return ($approval_level !== null);
}
//-----------------------------------------------------------------------------------
// Handle Approve Action
//-----------------------------------------------------------------------------------
if (isset($_POST['Approve']) && isset($_POST['expense_id'])) {
    $expense_id = $_POST['expense_id'];
    $approval_comments = isset($_POST['approval_comments']) ? $_POST['approval_comments'] : '';
    if (!user_can_approve_petty_cash()) {
        display_error(_("You do not have permission to approve Petty Cash Expenses. Only the configured approver role may approve."));
    } else {
        $result = approve_petty_cash_expense_with_gl($expense_id, $approval_comments);
        if ($result['success']) {
            send_expense_approval_notification($expense_id, 'approved');
            display_notification(sprintf(
                _("Expense %s has been approved. Journal Entry #%s created."),
                $result['reference'],
                $result['trans_no']
            ));
        } else {
            display_error($result['error']);
        }
    }
}
//-----------------------------------------------------------------------------------
// Handle Reject Action
//-----------------------------------------------------------------------------------
if (isset($_POST['Reject']) && isset($_POST['expense_id'])) {
    $expense_id = $_POST['expense_id'];
    $reason = isset($_POST['rejection_reason']) ? trim($_POST['rejection_reason']) : '';
    if (!user_can_approve_petty_cash()) {
        display_error(_("You do not have permission to reject Petty Cash Expenses. Only the configured approver role may reject."));
    } elseif (strlen($reason) == 0) {
        display_error(_("You must provide a rejection reason."));
    } else {
        $expense = get_petty_cash_expense($expense_id);
        if (!$expense) {
            display_error(_("Expense not found."));
        } elseif ($expense['status'] != 1) {
            display_error(_("Only submitted expenses can be rejected."));
        } else {
            if (reject_petty_cash_expense($expense_id, $reason)) {
                send_expense_approval_notification($expense_id, 'rejected');
                display_notification(sprintf(_("Expense %s has been rejected."), $expense['reference']));
            } else {
                display_error(_("Failed to reject expense."));
            }
        }
    }
}
//-----------------------------------------------------------------------------------
// Handle Void Action (for already approved expenses)
//-----------------------------------------------------------------------------------
if (isset($_POST['Void']) && isset($_POST['expense_id'])) {
    $expense_id = $_POST['expense_id'];
    $reason = isset($_POST['void_reason']) ? trim($_POST['void_reason']) : '';
    if (!user_can_approve_petty_cash()) {
        display_error(_("You do not have permission to void Petty Cash Expenses. Only the configured approver role may void."));
    } elseif (strlen($reason) == 0) {
        display_error(_("You must provide a void reason."));
    } else {
        $result = void_petty_cash_expense($expense_id, $reason);
        if ($result['success']) {
            $expense = get_petty_cash_expense($expense_id);
            send_expense_approval_notification($expense_id, 'voided');
            display_notification(sprintf(_("Expense %s has been voided."), $expense['reference']));
        } else {
            display_error($result['error']);
        }
    }
}
page(_($help_context = "Petty Cash Approval"), false, false, "", $js);
//-----------------------------------------------------------------------------------
// Detail View for Single Expense Review
//-----------------------------------------------------------------------------------
if (isset($_GET['expense_id'])) {
    $expense_id = $_GET['expense_id'];
    $expense = get_petty_cash_expense($expense_id);
    if (!$expense) {
        display_error(_("Expense not found."));
        end_page();
        exit;
    }
    // Check if user can approve based on role configuration
    $has_approval_permission = user_can_approve_petty_cash();
    // Only show action buttons if user has approval permission and expense is in correct status
    $can_approve = ($expense['status'] == 1 && $has_approval_permission);
    $can_void = ($expense['status'] == 2 && $has_approval_permission);
    display_heading(sprintf(_("Review Expense: %s"), $expense['reference']));
    // Status display
    $status_label = get_petty_cash_expense_status_label($expense['status']);
    $status_class = '';
    switch ($expense['status']) {
        case 0: $status_class = 'filterbox'; break;
        case 1: $status_class = 'warningmsg'; break;
        case 2: $status_class = 'notesmsg'; break;
        case 3: case 4: $status_class = 'errormsg'; break;
    }
    echo "<div class='$status_class' style='text-align:center;padding:5px;margin:10px 0;'>";
    echo "<b>" . _("Status:") . "</b> " . $status_label;
    echo "</div>";
    start_form();
    hidden('expense_id', $expense_id);
    // Expense Header Information
    start_table(TABLESTYLE, "width='80%'");
    start_row();
    label_cells(_("Reference"), $expense['reference'], "class='label'");
    label_cells(_("Date"), sql2date($expense['expense_date']), "class='label'");
    end_row();
    start_row();
    label_cells(_("Branch"), $expense['location_name'], "class='label'");
    label_cells(_("Petty Cash Account"), $expense['pc_name'], "class='label'");
    end_row();
    start_row();
    label_cells(_("Entered By"), $expense['entered_by_name'], "class='label'");
    label_cells(_("Submitted"), $expense['submitted_date'] ? sql2date($expense['submitted_date']) : "-", "class='label'");
    end_row();
    start_row();
    label_cells(_("Net Amount"), price_format($expense['total_amount']), "class='label'");
    label_cells(_("Tax"), price_format($expense['total_tax']), "class='label'");
    end_row();
    $total = $expense['total_amount'] + $expense['total_tax'];
    start_row();
    label_cells(_("Total Amount"), "<b>" . price_format($total) . "</b>", "class='label'");
    $balance = get_petty_cash_balance($expense['loc_code']);
    if ($can_approve && $total > $balance) {
        label_cells(_("Available Balance"), "<span class='redfg'>" . price_format($balance) . " (" . _("INSUFFICIENT") . ")</span>", "class='label'");
    } else {
        label_cells(_("Available Balance"), "<span class='stockmankofg'>" . price_format($balance) . "</span>", "class='label'");
    }
    end_row();
    if (!empty($expense['memo_'])) {
        start_row();
        label_cells(_("Memo"), $expense['memo_'], "class='label'", "colspan='3'");
        end_row();
    }
    // Show approval/rejection info if applicable
    if ($expense['status'] == 2 && $expense['approved_by_name']) {
        start_row();
        label_cells(_("Approved By"), $expense['approved_by_name'], "class='label'");
        label_cells(_("Approved Date"), sql2date($expense['approved_date']), "class='label'");
        end_row();
        if ($expense['trans_no']) {
            start_row();
            label_cells(_("Journal Entry"), get_trans_view_str(ST_JOURNAL, $expense['trans_no']), "class='label'", "colspan='3'");
            end_row();
        }
    }
    if ($expense['status'] == 3 && $expense['rejected_by_name']) {
        start_row();
        label_cells(_("Rejected By"), $expense['rejected_by_name'], "class='label'");
        label_cells(_("Rejected Date"), sql2date($expense['rejected_date']), "class='label'");
        end_row();
        if ($expense['rejection_reason']) {
            start_row();
            label_cells(_("Rejection Reason"), "<span class='redfg'>" . $expense['rejection_reason'] . "</span>", "class='label'", "colspan='3'");
            end_row();
        }
    }
    end_table(1);
    // Expense Items
    display_heading2(_("Expense Items"));
    $details = get_petty_cash_expense_details($expense_id);
    start_table(TABLESTYLE, "width='90%'");
    $th = array(_("#"), _("GL Account"), _("Description"), _("Amount"), _("Tax Type"), _("Tax Amount"), _("Total"), _("Invoice Ref"));
    table_header($th);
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
            label_cell($tax_type['name']);
        } else {
            label_cell("-");
        }
        amount_cell($detail['tax_amount']);
        amount_cell($detail['amount'] + $detail['tax_amount']);
        label_cell($detail['invoice_ref'] ? $detail['invoice_ref'] : "-");
        end_row();
        $index++;
    }
    end_table(1);
    // GL Posting Preview (only for pending approval)
    if ($can_approve) {
        display_heading2(_("GL Posting Preview"));
        $pc_account = get_petty_cash_account_by_location($expense['loc_code']);
        start_table(TABLESTYLE, "width='70%'");
        $th = array(_("Account"), _("Description"), _("Debit"), _("Credit"));
        table_header($th);
        // Re-fetch details for GL preview
        $details = get_petty_cash_expense_details($expense_id);
        while ($detail = db_fetch($details)) {
            // Expense account debit
            start_row();
            label_cell($detail['expense_gl_account'] . " - " . get_gl_account_name($detail['expense_gl_account']));
            label_cell($detail['description']);
            amount_cell($detail['amount']);
            label_cell("");
            end_row();
            // Tax account debit (if applicable)
            if ($detail['tax_amount'] > 0 && $detail['tax_type_id']) {
                $tax_type = get_tax_type($detail['tax_type_id']);
                start_row();
                label_cell($tax_type['purchasing_gl_code'] . " - " . get_gl_account_name($tax_type['purchasing_gl_code']));
                label_cell(_("VAT Input") . " - " . $detail['description']);
                amount_cell($detail['tax_amount']);
                label_cell("");
                end_row();
            }
        }
        // Petty cash credit
        start_row();
        label_cell($pc_account['pc_gl_account'] . " - " . $pc_account['gl_account_name']);
        label_cell(_("Petty Cash Expense"));
        label_cell("");
        amount_cell($total);
        end_row();
        end_table(1);
    }
    // Attachments
    $attachments = get_attached_documents(ST_PETTYCASH_EXPENSE, $expense_id);
    if (db_num_rows($attachments) > 0) {
        display_heading2(_("Attachments"));
        start_table(TABLESTYLE, "width='60%'");
        $th = array(_("Filename"), _("Description"), _("Size"), _("Action"));
        table_header($th);
        $k = 0;
        while ($att = db_fetch($attachments)) {
            alt_table_row_color($k);
            label_cell($att['filename']);
            label_cell($att['description']);
            label_cell(number_format($att['filesize'] / 1024, 1) . " KB");
            label_cell("<a href='" . $path_to_root . "/admin/attachments.php?view=" . $att['id'] . "' target='_blank'>" . _("View") . "</a>");
            end_row();
        }
        end_table(1);
    }
    // Audit History
    display_heading2(_("History"));
    $history = get_petty_cash_history(2, $expense_id);
    start_table(TABLESTYLE, "width='80%'");
    $th = array(_("Date/Time"), _("Action"), _("By"), _("Comments"));
    table_header($th);
    $k = 0;
    while ($h = db_fetch($history)) {
        alt_table_row_color($k);
        label_cell(sql2date($h['action_date']) . " " . date('H:i', strtotime($h['action_date'])));
        label_cell(ucfirst($h['action']));
        label_cell($h['action_by_name']);
        label_cell($h['comments'] ? $h['comments'] : "-");
        end_row();
    }
    end_table(1);
    // Action Buttons
    if ($can_approve) {
        br();
        start_table(TABLESTYLE2);
        textarea_row(_("Approval Comments (optional):"), 'approval_comments', '', 50, 2);
        textarea_row(_("Rejection Reason (required for reject):"), 'rejection_reason', '', 50, 2);
        end_table(1);
        echo "<div style='text-align:center; margin:20px 0;'>";
        submit('Approve', _("Approve & Create GL Entry"), true, _("Approve this expense and create GL journal entry"), 'default');
        echo " &nbsp; ";
        submit('Reject', _("Reject"), true, _("Reject this expense with reason"), '');
        echo " &nbsp; ";
        hyperlink_params($_SERVER['PHP_SELF'], _("Back to List"), "");
        echo "</div>";
    } elseif ($can_void) {
        br();
        start_table(TABLESTYLE2);
        textarea_row(_("Void Reason (required):"), 'void_reason', '', 50, 2);
        end_table(1);
        echo "<div style='text-align:center; margin:20px 0;'>";
        submit('Void', _("Void Expense"), true, _("Void this approved expense and reverse GL entries"), '');
        echo " &nbsp; ";
        hyperlink_params($_SERVER['PHP_SELF'], _("Back to List"), "");
        echo "</div>";
    } else {
        echo "<div style='text-align:center; margin:20px 0;'>";
        hyperlink_params($_SERVER['PHP_SELF'], _("Back to List"), "");
        echo "</div>";
    }
    end_form();
    end_page();
    exit;
}
//-----------------------------------------------------------------------------------
// Main List View
//-----------------------------------------------------------------------------------
start_form();
start_table(TABLESTYLE_NOBORDER);
start_row();
date_cells(_("From:"), 'from_date', '', true);
date_cells(_("To:"), 'to_date', '', true);
petty_cash_locations_list_cells(_("Branch:"), 'loc_code', null, true, true);
// Status filter
echo "<td>" . _("Status:") . "</td><td>";
echo "<select name='status_filter'>";
echo "<option value='-1'" . (get_post('status_filter', '1') == '-1' ? " selected" : "") . ">" . _("All") . "</option>";
echo "<option value='1'" . (get_post('status_filter', '1') == '1' ? " selected" : "") . ">" . _("Pending Approval") . "</option>";
echo "<option value='2'" . (get_post('status_filter') == '2' ? " selected" : "") . ">" . _("Approved") . "</option>";
echo "<option value='3'" . (get_post('status_filter') == '3' ? " selected" : "") . ">" . _("Rejected") . "</option>";
echo "</select></td>";
submit_cells('Search', _("Search"), '', _("Search"), 'default');
end_row();
end_table();
end_form();
// Set defaults
if (!isset($_POST['from_date'])) $_POST['from_date'] = add_days(Today(), -30);
if (!isset($_POST['to_date'])) $_POST['to_date'] = Today();
if (!isset($_POST['status_filter'])) $_POST['status_filter'] = '1';
$from_date = $_POST['from_date'];
$to_date = $_POST['to_date'];
$loc_code = get_post('loc_code');
$status_filter = get_post('status_filter', '1');
// Get expenses based on filters
$expenses = get_petty_cash_expenses($from_date, $to_date, $loc_code, $status_filter == '-1' ? -1 : $status_filter, 0);
// Show pending count
$pending_count = get_pending_petty_cash_approvals_count($loc_code);
if ($pending_count > 0) {
    display_note(sprintf(_("%d expense(s) pending approval"), $pending_count), 0, 0, "class='warningmsg'");
}
$title = $status_filter == '1' ? _("Pending Approvals") : ($status_filter == '2' ? _("Approved Expenses") : ($status_filter == '3' ? _("Rejected Expenses") : _("All Expenses")));
display_heading($title);
start_table(TABLESTYLE, "width='95%'");
$th = array(_("Reference"), _("Date"), _("Branch"), _("Net Amount"), _("Tax"), _("Total"), _("Status"), _("Entered By"), _("Actions"));
table_header($th);
$k = 0;
$count = 0;
while ($row = db_fetch($expenses)) {
    alt_table_row_color($k);
    label_cell(get_pc_expense_view_link($row['expense_id'], $row['reference']));
    label_cell(sql2date($row['expense_date']));
    label_cell($row['location_name']);
    amount_cell($row['total_amount']);
    amount_cell($row['total_tax']);
    amount_cell($row['grand_total']);
    label_cell(get_petty_cash_expense_status_label($row['status']));
    label_cell($row['entered_by_name']);
    // Actions column
    echo "<td>";
    if ($row['status'] == 1) {
        echo "<a href='" . $_SERVER['PHP_SELF'] . "?expense_id=" . $row['expense_id'] . "'>" . _("Review") . "</a>";
    } else {
        // View (popup)
        $view_url = $path_to_root . "/gl/pettycash/view/view_expense.php?expense_id=" . $row['expense_id'] . "&popup=1";
        echo "<a target='_blank' href='" . $view_url . "' onclick=\"javascript:openWindow(this.href,this.target); return false;\">" . _("View") . "</a>";
    }
    echo "</td>";
    end_row();
    $count++;
}
if ($count == 0) {
    start_row();
    label_cell(_("No expenses found matching the criteria."), "colspan='9' style='text-align:center'");
    end_row();
}
end_table(1);
//-----------------------------------------------------------------------------------
// Notification Functions
//-----------------------------------------------------------------------------------
function send_expense_approval_notification($expense_id, $status_type)
{
    global $path_to_root;
    $expense = get_petty_cash_expense($expense_id);
    if (!$expense) return;
    // Get the expense creator's email
    $sql = "SELECT real_name, email FROM ".TB_PREF."users WHERE id = ".db_escape($expense['entered_by']);
    $result = db_query($sql, "Could not get user");
    $user = db_fetch($result);
    if (!$user || empty($user['email'])) return;
    // Send email notification
    $subject = '';
    $message = '';
    switch ($status_type) {
        case 'approved':
            $subject = sprintf(_("Petty Cash Expense %s Approved"), $expense['reference']);
            $message = sprintf(
                _("Your petty cash expense %s has been approved by %s.\n\n" .
                  "Amount: %s\n" .
                  "Date: %s"),
                $expense['reference'],
                $_SESSION['wa_current_user']->name,
                price_format($expense['total_amount'] + $expense['total_tax']),
                sql2date($expense['expense_date'])
            );
            break;
        case 'rejected':
            $subject = sprintf(_("Petty Cash Expense %s Rejected"), $expense['reference']);
            $message = sprintf(
                _("Your petty cash expense %s has been rejected by %s.\n\n" .
                  "Reason: %s\n\n" .
                  "Please review and resubmit if needed."),
                $expense['reference'],
                $_SESSION['wa_current_user']->name,
                $expense['rejection_reason']
            );
            break;
        case 'voided':
            $subject = sprintf(_("Petty Cash Expense %s Voided"), $expense['reference']);
            $message = sprintf(
                _("Your petty cash expense %s has been voided by %s."),
                $expense['reference'],
                $_SESSION['wa_current_user']->name
            );
            break;
    }
    if ($subject && $message) {
        send_mail($user['email'], $subject, $message);
    }
}
end_page();
