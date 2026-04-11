<?php
/**********************************************************************
 * Petty Cash Management Module - Balance Inquiry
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
page(_($help_context = "Petty Cash Balance Inquiry"), false, false, "", $js);

//-----------------------------------------------------------------------------------
// Filter Form
//-----------------------------------------------------------------------------------
start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();

date_cells(_("As of Date:"), 'as_of_date', '', true);

// Location filter - based on user access
if ($_SESSION['wa_current_user']->can_access('SA_PETTYCASH_APPROVE')) {
    // Admin can see all locations
    petty_cash_locations_list_cells(_("Branch:"), 'loc_code', null, true, true);
} else {
    // Regular user - show only their locations
    user_petty_cash_locations_list_cells(_("Branch:"), 'loc_code', null, true);
}

submit_cells('Search', _("Search"), '', _("Search"), 'default');

end_row();
end_table();

end_form();

//-----------------------------------------------------------------------------------
// Results
//-----------------------------------------------------------------------------------
if (!isset($_POST['as_of_date'])) {
    $_POST['as_of_date'] = Today();
}

$as_of_date = $_POST['as_of_date'];
$loc_code = get_post('loc_code');

// Get accounts based on filter
if (!empty($loc_code)) {
    $result = get_petty_cash_account_by_location($loc_code);
    $accounts = array();
    if ($result) {
        $accounts[] = $result;
    }
} else {
    // Get all accessible accounts
    if ($_SESSION['wa_current_user']->can_access('SA_PETTYCASH_APPROVE')) {
        $result = get_all_petty_cash_accounts();
        $accounts = array();
        while ($row = db_fetch($result)) {
            $accounts[] = $row;
        }
    } else {
        // Get user's accessible locations
        $result = get_user_petty_cash_locations();
        $accounts = array();
        while ($row = db_fetch($result)) {
            $account = get_petty_cash_account_by_location($row['loc_code']);
            if ($account) {
                $accounts[] = $account;
            }
        }
    }
}

display_heading(_("Petty Cash Balances as of ") . $as_of_date);

start_table(TABLESTYLE, "width='90%'");

$th = array(
    _("Branch"),
    _("Petty Cash Account"),
    _("GL Account"),
    _("Total Issued"),
    _("Total Expenses"),
    _("Current Balance"),
    _("Max Limit"),
    _("Utilization %"),
    ""
);
table_header($th);

$k = 0;
$total_issued = 0;
$total_expenses = 0;
$total_balance = 0;

foreach ($accounts as $account) {
    alt_table_row_color($k);

    $loc_code = $account['loc_code'];

    // Get totals
    $issued = get_total_issued($loc_code, $as_of_date);
    $expenses = get_total_expenses($loc_code, $as_of_date);
    $balance = get_petty_cash_balance($loc_code, $as_of_date);

    label_cell($account['location_name']);
    label_cell($account['pc_name']);
    label_cell($account['pc_gl_account'] . " - " . $account['gl_account_name']);
    amount_cell($issued);
    amount_cell($expenses);

    // Balance with color
    if ($balance < 0) {
        echo "<td align='right'><span class='redfg'><b>" . price_format($balance) . "</b></span></td>";
    } elseif ($balance == 0) {
        echo "<td align='right'><span class='infotext'>" . price_format($balance) . "</span></td>";
    } else {
        echo "<td align='right'><span class='stockmankofg'>" . price_format($balance) . "</span></td>";
    }

    // Max limit
    if ($account['max_limit'] > 0) {
        amount_cell($account['max_limit']);

        // Utilization percentage
        if ($issued > 0) {
            $utilization = ($expenses / $issued) * 100;
            if ($utilization > 90) {
                echo "<td align='right'><span class='redfg'>" . number_format($utilization, 1) . "%</span></td>";
            } elseif ($utilization > 70) {
                echo "<td align='right'><span class='currentfg'>" . number_format($utilization, 1) . "%</span></td>";
            } else {
                echo "<td align='right'><span class='stockmankofg'>" . number_format($utilization, 1) . "%</span></td>";
            }
        } else {
            label_cell("-");
        }
    } else {
        label_cell(_("No Limit"));
        label_cell("-");
    }

    // View details link (popup)
    echo "<td>";
    $detail_url = $path_to_root . "/gl/pettycash/inquiry/pc_balance_detail.php?loc_code=$loc_code&as_of_date=$as_of_date&popup=1";
    echo "<a target='_blank' href='$detail_url' onclick=\"javascript:openWindow(this.href,this.target); return false;\">" . _("Details") . "</a>";
    echo "</td>";

    end_row();

    $total_issued += $issued;
    $total_expenses += $expenses;
    $total_balance += $balance;
}

// Totals row
start_row("class='totalrow'");
label_cell(_("Total"), "colspan='3' style='font-weight:bold'");
amount_cell($total_issued);
amount_cell($total_expenses);
amount_cell($total_balance);
label_cell("");
label_cell("");
label_cell("");
end_row();

end_table(1);

// Recent Issuances
display_heading2(_("Recent Issuances"));

$issuances = get_petty_cash_issuances(
    add_days($as_of_date, -30),
    $as_of_date,
    $loc_code ? $loc_code : ''
);

start_table(TABLESTYLE, "width='90%'");
$th = array(_("Reference"), _("Date"), _("Branch"), _("Amount"), _("From Bank"), _("Issued By"), "");
table_header($th);

$k = 0;
$count = 0;
while ($row = db_fetch($issuances)) {
    if ($count >= 10) break; // Limit to 10 recent

    alt_table_row_color($k);
    label_cell(get_pc_issuance_view_link($row['issuance_id'], $row['reference']));
    label_cell(sql2date($row['issuance_date']));
    label_cell($row['location_name']);
    amount_cell($row['amount']);
    label_cell($row['bank_account_name']);
    label_cell($row['issued_by_name']);

    if ($row['trans_no']) {
        echo "<td>" . get_gl_view_str(ST_JOURNAL, $row['trans_no'], _("View JV")) . "</td>";
    } else {
        label_cell("");
    }

    end_row();
    $count++;
}

end_table(1);

//-----------------------------------------------------------------------------------
// Helper Functions
//-----------------------------------------------------------------------------------
function get_total_issued($loc_code, $date = null)
{
    $pc_account = get_petty_cash_account_by_location($loc_code);
    if (!$pc_account) return 0;

    $sql = "SELECT COALESCE(SUM(CASE WHEN amount > 0 THEN amount ELSE 0 END), 0) as total
            FROM ".TB_PREF."gl_trans
            WHERE account = ".db_escape($pc_account['pc_gl_account']);

    if ($date) {
        $sql .= " AND tran_date <= '".date2sql($date)."'";
    }

    $result = db_query($sql, "Could not get total issued");
    $row = db_fetch($result);
    return $row['total'];
}

function get_total_expenses($loc_code, $date = null)
{
    $pc_account = get_petty_cash_account_by_location($loc_code);
    if (!$pc_account) return 0;

    $sql = "SELECT COALESCE(SUM(CASE WHEN amount < 0 THEN ABS(amount) ELSE 0 END), 0) as total
            FROM ".TB_PREF."gl_trans
            WHERE account = ".db_escape($pc_account['pc_gl_account']);

    if ($date) {
        $sql .= " AND tran_date <= '".date2sql($date)."'";
    }

    $result = db_query($sql, "Could not get total expenses");
    $row = db_fetch($result);
    return $row['total'];
}

end_page();
