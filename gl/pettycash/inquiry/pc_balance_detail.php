<?php
/**********************************************************************
 * Petty Cash Management Module - Balance Detail Inquiry
 * Copyright (C) Monterose ERP System
 ***********************************************************************/
$page_security = 'SA_PETTYCASH_VIEW';
$path_to_root = "../../..";
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");
include_once($path_to_root . "/gl/pettycash/includes/db/pettycash_db.inc");
include_once($path_to_root . "/gl/pettycash/includes/pettycash_ui.inc");

$is_popup = isset($_GET['popup']) && $_GET['popup'] == 1;

$js = "";
if (user_use_date_picker())
    $js .= get_js_date_picker();

if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);

page(_($help_context = "Petty Cash Balance Detail"), false, false, "", $js, $is_popup);

//-----------------------------------------------------------------------------------
// Get Parameters
//-----------------------------------------------------------------------------------
$loc_code = get_post('loc_code', @$_GET['loc_code']);
$as_of_date = get_post('as_of_date', @$_GET['as_of_date']);

if (empty($as_of_date)) {
    $as_of_date = Today();
}

// Validate location access
$pc_account = get_petty_cash_account_by_location($loc_code);
if (!$pc_account) {
    display_error(_("Invalid location or no petty cash account configured."));
    end_page($is_popup);
    exit;
}

//-----------------------------------------------------------------------------------
// Filter Form (hide in popup mode)
//-----------------------------------------------------------------------------------
if (!$is_popup) {
    start_form();
    start_table(TABLESTYLE_NOBORDER);
    start_row();
    date_cells(_("From Date:"), 'from_date', '', true);
    date_cells(_("To Date:"), 'as_of_date', '', true);
    hidden('loc_code', $loc_code);
    submit_cells('Search', _("Search"), '', _("Search"), 'default');
    end_row();
    end_table();
    end_form();
}

if (!isset($_POST['from_date'])) {
    $_POST['from_date'] = add_days($as_of_date, -30);
}
if (!isset($_POST['as_of_date'])) {
    $_POST['as_of_date'] = $as_of_date;
}
$from_date = $_POST['from_date'];
$to_date = $_POST['as_of_date'];

//-----------------------------------------------------------------------------------
// Account Summary
//-----------------------------------------------------------------------------------
display_heading(sprintf(_("Petty Cash Detail: %s - %s"), $pc_account['location_name'], $pc_account['pc_name']));
echo "<br>";

start_table(TABLESTYLE2, "width='50%'");
label_row(_("Branch/Location:"), $pc_account['location_name']);
label_row(_("Petty Cash Account:"), $pc_account['pc_name']);
label_row(_("GL Account:"), $pc_account['pc_gl_account'] . " - " . $pc_account['gl_account_name']);

// Calculate balances
$opening_balance = get_petty_cash_balance($loc_code, add_days($from_date, -1));
$current_balance = get_petty_cash_balance($loc_code, $to_date);

label_row(_("Opening Balance:"), price_format($opening_balance));
label_row(_("Closing Balance:"), "<b>" . price_format($current_balance) . "</b>");

if ($pc_account['max_limit'] > 0) {
    label_row(_("Maximum Limit:"), price_format($pc_account['max_limit']));
    $available = $pc_account['max_limit'] - $current_balance;
    label_row(_("Available:"), price_format($available));
}
end_table(1);

//-----------------------------------------------------------------------------------
// Transaction Details
//-----------------------------------------------------------------------------------
display_heading2(sprintf(_("Transactions from %s to %s"), $from_date, $to_date));

// Get GL transactions for this petty cash account
$sql = "SELECT gt.*,
        CASE
            WHEN gt.type = " . ST_JOURNAL . " THEN 'Journal'
            WHEN gt.type = " . ST_BANKPAYMENT . " THEN 'Payment'
            WHEN gt.type = " . ST_BANKDEPOSIT . " THEN 'Deposit'
            ELSE 'Other'
        END as trans_type_name
        FROM " . TB_PREF . "gl_trans gt
        WHERE gt.account = " . db_escape($pc_account['pc_gl_account']) . "
        AND gt.tran_date >= '" . date2sql($from_date) . "'
        AND gt.tran_date <= '" . date2sql($to_date) . "'
        ORDER BY gt.tran_date, gt.counter";

$result = db_query($sql, "Could not get GL transactions");

start_table(TABLESTYLE, "width='95%'");
$th = array(
    _("Date"),
    _("Type"),
    _("Trans #"),
    _("Memo"),
    _("Debit"),
    _("Credit"),
    _("Balance"),
    ""
);
table_header($th);

$k = 0;
$running_balance = $opening_balance;
$total_debit = 0;
$total_credit = 0;

// Opening balance row
start_row("class='inquirybg'");
label_cell(add_days($from_date, -1));
label_cell(_("Opening Balance"), "colspan='3'");
label_cell("");
label_cell("");
amount_cell($opening_balance);
label_cell("");
end_row();

while ($row = db_fetch($result)) {
    alt_table_row_color($k);

    label_cell(sql2date($row['tran_date']));
    label_cell($row['trans_type_name']);

    // Link to transaction
    $trans_link = get_gl_view_str($row['type'], $row['type_no'], $row['type_no']);
    echo "<td>$trans_link</td>";

    label_cell($row['memo_']);

    // Debit/Credit
    if ($row['amount'] > 0) {
        amount_cell($row['amount']);
        label_cell("");
        $total_debit += $row['amount'];
    } else {
        label_cell("");
        amount_cell(abs($row['amount']));
        $total_credit += abs($row['amount']);
    }

    $running_balance += $row['amount'];
    amount_cell($running_balance);

    // View journal
    echo "<td>";
    echo get_gl_view_str($row['type'], $row['type_no'], _("View"));
    echo "</td>";

    end_row();
}

// Totals row
start_row("class='totalrow'");
label_cell(_("Totals"), "colspan='4' style='font-weight:bold'");
amount_cell($total_debit);
amount_cell($total_credit);
amount_cell($current_balance);
label_cell("");
end_row();

end_table(1);

//-----------------------------------------------------------------------------------
// Issuances Detail
//-----------------------------------------------------------------------------------
display_heading2(_("Issuances"));

$issuances = get_petty_cash_issuances($from_date, $to_date, $loc_code);

start_table(TABLESTYLE, "width='95%'");
$th = array(
    _("Reference"),
    _("Date"),
    _("Amount"),
    _("From Bank Account"),
    _("Issued By"),
    _("Journal #"),
    _("Memo")
);
table_header($th);

$k = 0;
$total_issuances = 0;
while ($row = db_fetch($issuances)) {
    alt_table_row_color($k);

    label_cell(get_pc_issuance_view_link($row['issuance_id'], $row['reference']));
    label_cell(sql2date($row['issuance_date']));
    amount_cell($row['amount']);
    label_cell($row['bank_account_name']);
    label_cell($row['issued_by_name']);

    if ($row['trans_no']) {
        echo "<td>" . get_gl_view_str(ST_JOURNAL, $row['trans_no'], $row['trans_no']) . "</td>";
    } else {
        label_cell("-");
    }

    label_cell($row['memo_']);
    end_row();

    $total_issuances += $row['amount'];
}

// Total row
start_row("class='totalrow'");
label_cell(_("Total Issuances"), "style='font-weight:bold'");
label_cell("");
amount_cell($total_issuances);
label_cell("", "colspan='4'");
end_row();

end_table(1);

//-----------------------------------------------------------------------------------
// Expenses Detail
//-----------------------------------------------------------------------------------
display_heading2(_("Expenses"));

$expenses = get_petty_cash_expenses($from_date, $to_date, $loc_code, 2); // Status 2 = Approved/Posted

start_table(TABLESTYLE, "width='95%'");
$th = array(
    _("Reference"),
    _("Date"),
    _("Total Amount"),
    _("Tax"),
    _("Net Amount"),
    _("Entered By"),
    _("Status"),
    _("Memo")
);
table_header($th);

$k = 0;
$total_expenses = 0;
$total_tax = 0;
while ($row = db_fetch($expenses)) {
    alt_table_row_color($k);

    label_cell(get_pc_expense_view_link($row['expense_id'], $row['reference']));
    label_cell(sql2date($row['expense_date']));
    amount_cell($row['total_amount'] + $row['total_tax']);
    amount_cell($row['total_tax']);
    amount_cell($row['total_amount']);
    label_cell($row['entered_by_name']);
    echo "<td>" . display_expense_status($row['status']) . "</td>";
    label_cell($row['memo_']);
    end_row();

    $total_expenses += $row['total_amount'];
    $total_tax += $row['total_tax'];
}

// Total row
start_row("class='totalrow'");
label_cell(_("Total Expenses"), "style='font-weight:bold'");
label_cell("");
amount_cell($total_expenses + $total_tax);
amount_cell($total_tax);
amount_cell($total_expenses);
label_cell("", "colspan='3'");
end_row();

end_table(1);

//-----------------------------------------------------------------------------------
// Back Link (hide in popup mode)
//-----------------------------------------------------------------------------------
if (!$is_popup) {
    echo "<br>";
    echo "<center>";
    echo "<a href='" . $path_to_root . "/gl/pettycash/inquiry/pc_balance_inquiry.php'>" . _("Back to Balance Inquiry") . "</a>";
    echo "</center>";
}

end_page($is_popup);
