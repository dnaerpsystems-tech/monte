<?php
/**********************************************************************
 * Petty Cash Management Module - Expense Inquiry
 * Copyright (C) Monterose ERP System
 ***********************************************************************/
$page_security = 'SA_PETTYCASH_VIEW';
$path_to_root = "../../..";
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/gl/pettycash/includes/db/pettycash_db.inc");
include_once($path_to_root . "/gl/pettycash/includes/pettycash_ui.inc");
$js = "";
if (user_use_date_picker())
    $js .= get_js_date_picker();
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);
page(_($help_context = "Petty Cash Expense Inquiry"), false, false, "", $js);
//-----------------------------------------------------------------------------------
// Filter Form
//-----------------------------------------------------------------------------------
start_form();
start_table(TABLESTYLE_NOBORDER);
start_row();
date_cells(_("From:"), 'from_date', '', true);
date_cells(_("To:"), 'to_date', '', true);
// Location filter - based on user access
if ($_SESSION['wa_current_user']->can_access('SA_PETTYCASH_APPROVE')) {
    petty_cash_locations_list_cells(_("Branch:"), 'loc_code', null, true, true);
} else {
    user_petty_cash_locations_list_cells(_("Branch:"), 'loc_code', null, true);
}
expense_status_list_cells(_("Status:"), 'status', null, true, true);
submit_cells('Search', _("Search"), '', _("Search"), 'default');
end_row();
end_table();
end_form();
//-----------------------------------------------------------------------------------
// Set defaults
//-----------------------------------------------------------------------------------
if (!isset($_POST['from_date'])) {
    $_POST['from_date'] = add_days(Today(), -30);
}
if (!isset($_POST['to_date'])) {
    $_POST['to_date'] = Today();
}
$from_date = $_POST['from_date'];
$to_date = $_POST['to_date'];
$loc_code = get_post('loc_code');
$status = get_post('status', -1);
// For regular users, only show their own expenses
$entered_by = 0;
if (!$_SESSION['wa_current_user']->can_access('SA_PETTYCASH_APPROVE')) {
    $entered_by = $_SESSION['wa_current_user']->user;
}
//-----------------------------------------------------------------------------------
// Results
//-----------------------------------------------------------------------------------
display_heading(_("Petty Cash Expenses"));
$expenses = get_petty_cash_expenses($from_date, $to_date, $loc_code, $status, $entered_by);
start_table(TABLESTYLE, "width='95%'");
$th = array(_("Reference"), _("Date"), _("Branch"), _("Amount"), _("Tax"), _("Total"),
            _("Status"), _("Entered By"), _("Actions"));
table_header($th);
$k = 0;
$total_amount = 0;
$total_tax = 0;
while ($row = db_fetch($expenses)) {
    alt_table_row_color($k);
    // Reference - link to view
    label_cell(get_pc_expense_view_link($row['expense_id'], $row['reference']));
    label_cell(sql2date($row['expense_date']));
    label_cell($row['location_name']);
    amount_cell($row['total_amount']);
    amount_cell($row['total_tax']);
    amount_cell($row['grand_total']);
    // Status with color
    echo "<td>" . display_expense_status($row['status']) . "</td>";
    label_cell($row['entered_by_name']);
    // Actions
    echo "<td>";
    // View (popup)
    $view_url = $path_to_root . "/gl/pettycash/view/view_expense.php?expense_id=" . $row['expense_id'] . "&popup=1";
    echo "<a target='_blank' href='" . $view_url . "' onclick=\"javascript:openWindow(this.href,this.target); return false;\">" . _("View") . "</a>";
    // Edit (only draft and owner)
    if ($row['status'] == 0) {
        if ($row['entered_by'] == $_SESSION['wa_current_user']->user) {
            echo " | <a href='" . $path_to_root . "/gl/pettycash/pc_expense_entry.php?expense_id=" . $row['expense_id'] . "'>" . _("Edit") . "</a>";
        }
    }
    // Approve/Reject (only submitted and has permission)
    if ($row['status'] == 1 && $_SESSION['wa_current_user']->can_access('SA_PETTYCASH_APPROVE')) {
        echo " | <a href='" . $path_to_root . "/gl/pettycash/inquiry/pc_approval_inquiry.php?expense_id=" . $row['expense_id'] . "'>" . _("Review") . "</a>";
    }
    // View GL (only approved)
    if ($row['status'] == 2 && $row['trans_no']) {
        echo " | " . get_gl_view_str(ST_JOURNAL, $row['trans_no'], _("GL"));
    }
    echo "</td>";
    end_row();
    $total_amount += $row['total_amount'];
    $total_tax += $row['total_tax'];
}
// Totals row
start_row("class='totalrow'");
label_cell(_("Total"), "colspan='3' style='font-weight:bold'");
amount_cell($total_amount);
amount_cell($total_tax);
amount_cell($total_amount + $total_tax);
label_cell("");
label_cell("");
label_cell("");
end_row();
end_table(1);
// Add new expense button
if ($_SESSION['wa_current_user']->can_access('SA_PETTYCASH_EXPENSE')) {
    hyperlink_params($path_to_root . "/gl/pettycash/pc_expense_entry.php",
        _("Enter New Expense"), "NewExpense=1");
}
end_page();
