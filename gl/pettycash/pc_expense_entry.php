<?php
/**********************************************************************
 * Petty Cash Management Module - Expense Entry
 * Copyright (C) Monterose ERP System
 *
 * Branch users enter petty cash expenses
 ***********************************************************************/
$page_security = 'SA_PETTYCASH_EXPENSE';
$path_to_root = "../..";
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/gl/includes/gl_ui.inc");
include_once($path_to_root . "/gl/pettycash/includes/db/pettycash_db.inc");
include_once($path_to_root . "/gl/pettycash/includes/pettycash_ui.inc");
include_once($path_to_root . "/admin/db/attachments_db.inc");
$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();
//-----------------------------------------------------------------------------------
// Handle success messages
//-----------------------------------------------------------------------------------
if (isset($_GET['AddedID'])) {
    $expense_id = $_GET['AddedID'];
    $expense = get_petty_cash_expense($expense_id);
    page(_($help_context = "Petty Cash Expense Entry"), false, false, "", $js);
    display_notification_centered(sprintf(_("Expense entry %s has been saved as draft."),
        $expense['reference']));
    hyperlink_params($_SERVER['PHP_SELF'], _("&Edit this Expense"), "expense_id=$expense_id");
    hyperlink_params($_SERVER['PHP_SELF'], _("Enter &New Expense"), "NewExpense=1");
    display_footer_exit();
}
if (isset($_GET['SubmittedID'])) {
    $expense_id = $_GET['SubmittedID'];
    $expense = get_petty_cash_expense($expense_id);
    page(_($help_context = "Petty Cash Expense Entry"), false, false, "", $js);
    display_notification_centered(sprintf(_("Expense entry %s has been submitted for approval."),
        $expense['reference']));
    $view_url = $path_to_root . "/gl/pettycash/view/view_expense.php?expense_id=$expense_id&popup=1";
    echo "<a target='_blank' href='$view_url' onclick=\"javascript:openWindow(this.href,this.target); return false;\">" . _("&View this Expense") . "</a><br>";
    hyperlink_params($_SERVER['PHP_SELF'], _("Enter &New Expense"), "NewExpense=1");
    display_footer_exit();
}
if (isset($_GET['UpdatedID'])) {
    $expense_id = $_GET['UpdatedID'];
    $expense = get_petty_cash_expense($expense_id);
    page(_($help_context = "Petty Cash Expense Entry"), false, false, "", $js);
    display_notification_centered(sprintf(_("Expense entry %s has been updated."),
        $expense['reference']));
    hyperlink_params($_SERVER['PHP_SELF'], _("Continue &Editing"), "expense_id=$expense_id");
    hyperlink_params($_SERVER['PHP_SELF'], _("Enter &New Expense"), "NewExpense=1");
    display_footer_exit();
}
page(_($help_context = "Petty Cash Expense Entry"), false, false, "", $js);
//-----------------------------------------------------------------------------------
// Initialize expense
//-----------------------------------------------------------------------------------
// Only initialize on fresh page load (NewExpense), not on AJAX refreshes
$is_ajax_request = isset($_POST['_focus']) || isset($_POST['loc_code']) || isset($_POST['AddItem'])
                   || isset($_POST['SaveDraft']) || isset($_POST['Submit']);

if ((isset($_GET['NewExpense']) && !$is_ajax_request) || !isset($_SESSION['pc_expense'])) {
    unset($_SESSION['pc_expense']);
    $_SESSION['pc_expense'] = array(
        'expense_id' => 0,
        'reference' => '',
        'loc_code' => '',
        'expense_date' => new_doc_date(),
        'memo_' => '',
        'items' => array()
    );
}
// Load existing expense for editing
if (isset($_GET['expense_id']) && !isset($_POST['loc_code'])) {
    $expense_id = $_GET['expense_id'];
    $expense = get_petty_cash_expense($expense_id);
    if (!$expense) {
        display_error(_("Expense not found."));
        end_page();
        exit;
    }
    // Check if can edit - only drafts (0) and rejected (3) expenses can be edited
    if ($expense['status'] != 0 && $expense['status'] != 3) {
        display_error(_("Only draft or rejected expenses can be edited."));
        $view_url = $path_to_root . "/gl/pettycash/view/view_expense.php?expense_id=$expense_id&popup=1";
        echo "<a target='_blank' href='$view_url' onclick=\"javascript:openWindow(this.href,this.target); return false;\">" . _("View this Expense") . "</a><br>";
        end_page();
        exit;
    }
    // Check access - only the creator can edit their own expenses
    if ($expense['entered_by'] != $_SESSION['wa_current_user']->user) {
        display_error(_("You don't have permission to edit this expense. Only the creator can edit their own expenses."));
        end_page();
        exit;
    }
    $_SESSION['pc_expense'] = array(
        'expense_id' => $expense_id,
        'reference' => $expense['reference'],
        'loc_code' => $expense['loc_code'],
        'expense_date' => sql2date($expense['expense_date']),
        'memo_' => $expense['memo_'],
        'items' => array()
    );
    // Load items
    $details = get_petty_cash_expense_details($expense_id);
    while ($detail = db_fetch($details)) {
        $_SESSION['pc_expense']['items'][] = array(
            'detail_id' => $detail['detail_id'],
            'expense_gl_account' => $detail['expense_gl_account'],
            'description' => $detail['description'],
            'amount' => $detail['amount'],
            'tax_type_id' => $detail['tax_type_id'],
            'tax_amount' => $detail['tax_amount'],
            'invoice_ref' => $detail['invoice_ref'],
            'invoice_date' => $detail['invoice_date'] ? sql2date($detail['invoice_date']) : '',
            'dimension_id' => $detail['dimension_id'],
            'dimension2_id' => $detail['dimension2_id'],
            'remarks' => $detail['remarks']
        );
    }
}
$expense = &$_SESSION['pc_expense'];

//-----------------------------------------------------------------------------------
// Handle location change (AJAX)
//-----------------------------------------------------------------------------------
if (isset($_POST['loc_code'])) {
    // Always update session and activate balance refresh on any loc_code post
    if ($_POST['loc_code'] != $expense['loc_code']) {
        $expense['loc_code'] = $_POST['loc_code'];
    }
    $Ajax->activate('pc_balance_value');
}

//-----------------------------------------------------------------------------------
// Handle item actions
//-----------------------------------------------------------------------------------
// Add item
if (isset($_POST['AddItem'])) {
    if (strlen($_POST['expense_gl_account']) == 0) {
        display_error(_("You must select an expense GL account."));
        set_focus('expense_gl_account');
    } elseif (strlen($_POST['description']) == 0) {
        display_error(_("You must enter a description."));
        set_focus('description');
    } elseif (!check_num('amount', 0.01)) {
        display_error(_("Amount must be a positive number."));
        set_focus('amount');
    } else {
        $tax_amount = 0;
        if (!empty($_POST['tax_type_id'])) {
            $tax_type = get_tax_type($_POST['tax_type_id']);
            $tax_amount = round(input_num('amount') * ($tax_type['rate'] / 100), user_price_dec());
        }
        $expense['items'][] = array(
            'detail_id' => 0,
            'expense_gl_account' => $_POST['expense_gl_account'],
            'description' => $_POST['description'],
            'amount' => input_num('amount'),
            'tax_type_id' => $_POST['tax_type_id'],
            'tax_amount' => $tax_amount,
            'invoice_ref' => $_POST['invoice_ref'],
            'invoice_date' => $_POST['invoice_date'],
            'dimension_id' => get_post('dimension_id', 0),
            'dimension2_id' => get_post('dimension2_id', 0),
            'remarks' => $_POST['line_remarks']
        );
        // Clear form
        $_POST['expense_gl_account'] = '';
        $_POST['description'] = '';
        $_POST['amount'] = '';
        $_POST['tax_type_id'] = '';
        $_POST['invoice_ref'] = '';
        $_POST['invoice_date'] = '';
        $_POST['line_remarks'] = '';
    }
}
// Delete item
$delete_item = find_submit('Delete');
if ($delete_item != -1) {
    unset($expense['items'][$delete_item]);
    $expense['items'] = array_values($expense['items']); // Re-index
}
//-----------------------------------------------------------------------------------
// Save functions
//-----------------------------------------------------------------------------------
function can_save()
{
    global $expense;
    if (strlen($expense['loc_code']) == 0) {
        display_error(_("You must select a branch."));
        set_focus('loc_code');
        return false;
    }
    if (!is_date($expense['expense_date'])) {
        display_error(_("The expense date is invalid."));
        set_focus('expense_date');
        return false;
    }
    if (count($expense['items']) == 0) {
        display_error(_("You must add at least one expense item."));
        return false;
    }
    return true;
}
// Save as draft
if (isset($_POST['SaveDraft']) && can_save()) {
    $expense['loc_code'] = $_POST['loc_code'];
    $expense['expense_date'] = $_POST['expense_date'];
    $expense['memo_'] = $_POST['memo_'];
    begin_transaction();
    if ($expense['expense_id'] > 0) {
        // Update existing
        update_petty_cash_expense($expense['expense_id'], $expense['expense_date'], $expense['memo_']);
        // Delete existing items
        $sql = "DELETE FROM ".TB_PREF."petty_cash_expense_details
                WHERE expense_id = ".db_escape($expense['expense_id']);
        db_query($sql, "Could not delete expense details");
        $expense_id = $expense['expense_id'];
    } else {
        // Create new
        $expense_id = add_petty_cash_expense($expense['loc_code'], $expense['expense_date'], $expense['memo_'], $_POST['reference']);
    }
    // Add items
    foreach ($expense['items'] as $item) {
        add_petty_cash_expense_detail(
            $expense_id,
            $item['expense_gl_account'],
            $item['description'],
            $item['amount'],
            $item['tax_type_id'] ? $item['tax_type_id'] : null,
            $item['tax_amount'],
            $item['invoice_ref'],
            $item['invoice_date'] ? $item['invoice_date'] : null,
            $item['dimension_id'],
            $item['dimension2_id'],
            $item['remarks']
        );
    }
    // Handle file attachment
    $expense_data = get_petty_cash_expense($expense_id);
    add_attachment_to_trans(ST_PETTYCASH_EXPENSE, $expense_id, ST_PETTYCASH_EXPENSE, $expense_data['reference']);
    commit_transaction();
    unset($_SESSION['pc_expense']);
    if ($expense['expense_id'] > 0) {
        meta_forward($_SERVER['PHP_SELF'], "UpdatedID=$expense_id");
    } else {
        meta_forward($_SERVER['PHP_SELF'], "AddedID=$expense_id");
    }
}
// Submit for approval
if (isset($_POST['Submit']) && can_save()) {
    $expense['loc_code'] = $_POST['loc_code'];
    $expense['expense_date'] = $_POST['expense_date'];
    $expense['memo_'] = $_POST['memo_'];
    // Check balance
    $total = 0;
    foreach ($expense['items'] as $item) {
        $total += $item['amount'] + $item['tax_amount'];
    }
    $balance = get_petty_cash_balance($expense['loc_code']);
    if ($total > $balance) {
        display_error(sprintf(_("Total expense amount (%s) exceeds available petty cash balance (%s)."),
            price_format($total), price_format($balance)));
    } else {
        begin_transaction();
        if ($expense['expense_id'] > 0) {
            update_petty_cash_expense($expense['expense_id'], $expense['expense_date'], $expense['memo_']);
            $sql = "DELETE FROM ".TB_PREF."petty_cash_expense_details
                    WHERE expense_id = ".db_escape($expense['expense_id']);
            db_query($sql, "Could not delete expense details");
            $expense_id = $expense['expense_id'];
        } else {
            $expense_id = add_petty_cash_expense($expense['loc_code'], $expense['expense_date'], $expense['memo_'], $_POST['reference']);
        }
        foreach ($expense['items'] as $item) {
            add_petty_cash_expense_detail(
                $expense_id,
                $item['expense_gl_account'],
                $item['description'],
                $item['amount'],
                $item['tax_type_id'] ? $item['tax_type_id'] : null,
                $item['tax_amount'],
                $item['invoice_ref'],
                $item['invoice_date'] ? $item['invoice_date'] : null,
                $item['dimension_id'],
                $item['dimension2_id'],
                $item['remarks']
            );
        }
        // Submit - change status
        submit_petty_cash_expense($expense_id);
        // Send notification
        send_expense_submission_notification($expense_id);
        // Handle file attachment
        $expense_data = get_petty_cash_expense($expense_id);
        add_attachment_to_trans(ST_PETTYCASH_EXPENSE, $expense_id, ST_PETTYCASH_EXPENSE, $expense_data['reference']);
        commit_transaction();
        unset($_SESSION['pc_expense']);
        meta_forward($_SERVER['PHP_SELF'], "SubmittedID=$expense_id");
    }
}
//-----------------------------------------------------------------------------------
// Display Form
//-----------------------------------------------------------------------------------
start_form(true); // Enable multipart/form-data for file uploads
start_outer_table(TABLESTYLE2);
table_section(1);
if ($expense['expense_id'] > 0) {
    label_row(_("Reference:"), $expense['reference']);
    hidden('expense_id', $expense['expense_id']);
} else {
    ref_row(_("Reference:"), 'reference', '', $Refs->get_next(ST_PETTYCASH_EXPENSE, null, get_post('expense_date')), false, ST_PETTYCASH_EXPENSE, array('date' => get_post('expense_date')));
}
date_row(_("Expense Date:"), 'expense_date', '', true);
// Branch selection
echo "<tr><td class='label'>" . _("Branch:") . "</td><td>";
if ($expense['expense_id'] > 0) {
    // Editing - show locked
    $pc_account = get_petty_cash_account_by_location($expense['loc_code']);
    echo $pc_account['location_name'] . " - " . $pc_account['pc_name'];
    hidden('loc_code', $expense['loc_code']);
} else {
    // New - show user's locations
    echo user_petty_cash_locations_list('loc_code', $expense['loc_code'], true);
}
echo "</td></tr>";
// Show balance if location selected - wrap in span for AJAX update
// Use $_POST value directly if available (for AJAX refresh), otherwise fall back to session
$current_loc_code = get_post('loc_code', $expense['loc_code']);
start_row();
label_cell(_("Available Balance:"));
echo "<td><span id='pc_balance_value'>";
if (!empty($current_loc_code)) {
    echo display_petty_cash_balance($current_loc_code);
} else {
    echo "<span class='infotext'>" . _("Select a branch") . "</span>";
}
echo "</span></td>";
end_row();
table_section(2);
textarea_row(_("Memo:"), 'memo_', $expense['memo_'], 40, 3);
file_row(_("Attach File:"), 'filename', 'filename');
if ($expense['expense_id'] > 0) {
    show_attachments(ST_PETTYCASH_EXPENSE, $expense['expense_id']);
}
end_outer_table(1);
//-----------------------------------------------------------------------------------
// Items List
//-----------------------------------------------------------------------------------
display_heading(_("Expense Items"));
start_table(TABLESTYLE, "width='95%'");
$th = array(_("#"), _("GL Account"), _("Description"), _("Amount"), _("Tax"), _("Tax Amount"),
            _("Total"), _("Invoice Ref"), _("Invoice Date"), "");
table_header($th);
$total_amount = 0;
$total_tax = 0;
$k = 0;
foreach ($expense['items'] as $index => $item) {
    alt_table_row_color($k);
    label_cell($index + 1);
    label_cell($item['expense_gl_account'] . " - " . get_gl_account_name($item['expense_gl_account']));
    label_cell($item['description']);
    amount_cell($item['amount']);
    if ($item['tax_type_id']) {
        $tax_type = get_tax_type($item['tax_type_id']);
        label_cell($tax_type['name'] . " " . $tax_type['rate'] . "%");
    } else {
        label_cell("-");
    }
    amount_cell($item['tax_amount']);
    amount_cell($item['amount'] + $item['tax_amount']);
    label_cell($item['invoice_ref']);
    label_cell($item['invoice_date']);
    delete_button_cell("Delete$index", _("Remove"));
    end_row();
    $total_amount += $item['amount'];
    $total_tax += $item['tax_amount'];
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
//-----------------------------------------------------------------------------------
// Add Item Form
//-----------------------------------------------------------------------------------
display_heading2(_("Add Expense Item"));
start_table(TABLESTYLE2);
gl_all_accounts_list_row(_("Expense GL Account:"), 'expense_gl_account', null, false, false,
                          _("Select Account"), true);
text_row(_("Description:"), 'description', null, 50, 200);
amount_row(_("Amount (Net):"), 'amount');
pc_tax_types_list_row(_("Tax Type:"), 'tax_type_id', null, true, false);
text_row(_("Invoice/Receipt Ref:"), 'invoice_ref', null, 30, 60);
date_row(_("Invoice Date:"), 'invoice_date', '', false);
text_row(_("Line Remarks:"), 'line_remarks', null, 50, 255);
end_table(1);
submit_center('AddItem', _("Add Item"), true, '', 'default');
br();
//-----------------------------------------------------------------------------------
// Action buttons
//-----------------------------------------------------------------------------------
start_table(TABLESTYLE2);
start_row();
if (count($expense['items']) > 0) {
    submit_cells('SaveDraft', _("Save as Draft"), '', _("Save expense as draft for later"), '');
    submit_cells('Submit', _("Submit for Approval"), '', _("Submit expense for approval"), 'default');
}
end_row();
end_table();
end_form();
//-----------------------------------------------------------------------------------
// Helper functions
//-----------------------------------------------------------------------------------
function send_expense_submission_notification($expense_id)
{
    global $path_to_root;
    $expense = get_petty_cash_expense($expense_id);
    if (!$expense) return;
    // Get users with approval permission
    $sql = "SELECT DISTINCT u.id, u.user_id, u.real_name, u.email
            FROM ".TB_PREF."users u
            JOIN ".TB_PREF."security_roles r ON u.role_id = r.id
            WHERE r.role LIKE '%SA_PETTYCASH_APPROVE%'
              AND u.inactive = 0
              AND u.email IS NOT NULL
              AND u.email != ''";
    $result = db_query($sql, "Could not get approvers");
    while ($user = db_fetch($result)) {
        $subject = sprintf(_("Petty Cash Expense %s Submitted for Approval"), $expense['reference']);
        $message = sprintf(
            _("A new petty cash expense has been submitted for your approval:\n\n" .
              "Reference: %s\n" .
              "Branch: %s\n" .
              "Amount: %s\n" .
              "Submitted By: %s\n\n" .
              "Please review and approve or reject this expense."),
            $expense['reference'],
            $expense['location_name'],
            price_format($expense['total_amount'] + $expense['total_tax']),
            $expense['entered_by_name']
        );
        send_mail($user['email'], $subject, $message);
    }
}
end_page();
