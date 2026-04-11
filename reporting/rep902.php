<?php
/**********************************************************************
 * Petty Cash Management Module - Expense Category Report
 * Report 902: Expense by GL Account Category
 * Copyright (C) Monterose ERP System
 ***********************************************************************/
$page_security = 'SA_PETTYCASH_REPORT';
$path_to_root = "..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");
include_once($path_to_root . "/gl/pettycash/includes/db/pettycash_db.inc");

//----------------------------------------------------------------------------------------------------

print_expense_category_report();

function get_expense_by_category($from_date, $to_date, $loc_code = '')
{
    $from_sql = date2sql($from_date);
    $to_sql = date2sql($to_date);

    $sql = "SELECT
                d.expense_gl_account,
                ca.account_name,
                e.loc_code,
                l.location_name,
                SUM(d.amount) as net_amount,
                SUM(d.tax_amount) as tax_amount,
                SUM(d.amount + d.tax_amount) as total_amount,
                COUNT(DISTINCT e.expense_id) as expense_count
            FROM ".TB_PREF."petty_cash_expense_details d
            JOIN ".TB_PREF."petty_cash_expense e ON d.expense_id = e.expense_id
            LEFT JOIN ".TB_PREF."chart_master ca ON d.expense_gl_account = ca.account_code
            LEFT JOIN ".TB_PREF."locations l ON e.loc_code = l.loc_code
            WHERE e.status = 2
            AND e.expense_date >= '$from_sql'
            AND e.expense_date <= '$to_sql'";

    if (!empty($loc_code)) {
        $sql .= " AND e.loc_code = ".db_escape($loc_code);
    }

    $sql .= " GROUP BY d.expense_gl_account, ca.account_name, e.loc_code, l.location_name
              ORDER BY ca.account_name, l.location_name";

    return db_query($sql, "Could not get expense category data");
}

//----------------------------------------------------------------------------------------------------

function print_expense_category_report()
{
    global $path_to_root;

    $from_date = $_POST['PARAM_0'];
    $to_date = $_POST['PARAM_1'];
    $loc_code = $_POST['PARAM_2'];
    $comments = $_POST['PARAM_3'];
    $orientation = $_POST['PARAM_4'];
    $destination = $_POST['PARAM_5'];

    if ($destination)
        include_once($path_to_root . "/reporting/includes/excel_report.inc");
    else
        include_once($path_to_root . "/reporting/includes/pdf_report.inc");

    $orientation = ($orientation ? 'L' : 'P');
    $dec = user_price_dec();

    $params = array(0 => $comments,
                    1 => array('text' => _('Period'), 'from' => $from_date, 'to' => $to_date),
                    2 => array('text' => _('Branch'), 'from' => ($loc_code ? $loc_code : _('All')), 'to' => ''));

    $cols = array(0, 100, 200, 280, 350, 420, 490, 520);
    $headers = array(_('GL Account'), _('Branch'), _('Net Amount'), _('Tax'), _('Total'), _('Count'), '');
    $aligns = array('left', 'left', 'right', 'right', 'right', 'center', 'left');

    $rep = new FrontReport(_('Petty Cash Expense by Category'), "ExpenseCategoryReport", user_pagesize(), 9, $orientation);

    if ($orientation == 'L')
        recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

    $result = get_expense_by_category($from_date, $to_date, $loc_code);

    $current_account = '';
    $account_net = 0;
    $account_tax = 0;
    $account_total = 0;
    $account_count = 0;

    $grand_net = 0;
    $grand_tax = 0;
    $grand_total = 0;
    $grand_count = 0;

    while ($row = db_fetch($result)) {
        // Print subtotal when account changes
        if ($current_account != '' && $current_account != $row['expense_gl_account']) {
            $rep->Line($rep->row - 2);
            $rep->Font('bold');
            $rep->TextCol(0, 2, _('Subtotal'));
            $rep->AmountCol(2, 3, $account_net, $dec);
            $rep->AmountCol(3, 4, $account_tax, $dec);
            $rep->AmountCol(4, 5, $account_total, $dec);
            $rep->TextCol(5, 6, $account_count);
            $rep->Font();
            $rep->NewLine(2);

            $account_net = 0;
            $account_tax = 0;
            $account_total = 0;
            $account_count = 0;
        }

        // Print account header if new account
        if ($current_account != $row['expense_gl_account']) {
            $rep->Font('bold');
            $rep->TextCol(0, 6, $row['expense_gl_account'] . " - " . $row['account_name']);
            $rep->Font();
            $rep->NewLine();
            $current_account = $row['expense_gl_account'];
        }

        $rep->TextCol(0, 1, '');
        $rep->TextCol(1, 2, $row['location_name']);
        $rep->AmountCol(2, 3, $row['net_amount'], $dec);
        $rep->AmountCol(3, 4, $row['tax_amount'], $dec);
        $rep->AmountCol(4, 5, $row['total_amount'], $dec);
        $rep->TextCol(5, 6, $row['expense_count']);
        $rep->NewLine();

        $account_net += $row['net_amount'];
        $account_tax += $row['tax_amount'];
        $account_total += $row['total_amount'];
        $account_count += $row['expense_count'];

        $grand_net += $row['net_amount'];
        $grand_tax += $row['tax_amount'];
        $grand_total += $row['total_amount'];
        $grand_count += $row['expense_count'];
    }

    // Print last account subtotal
    if ($current_account != '') {
        $rep->Line($rep->row - 2);
        $rep->Font('bold');
        $rep->TextCol(0, 2, _('Subtotal'));
        $rep->AmountCol(2, 3, $account_net, $dec);
        $rep->AmountCol(3, 4, $account_tax, $dec);
        $rep->AmountCol(4, 5, $account_total, $dec);
        $rep->TextCol(5, 6, $account_count);
        $rep->Font();
        $rep->NewLine(2);
    }

    // Grand Total
    $rep->Line($rep->row - 2);
    $rep->NewLine();
    $rep->Font('bold');
    $rep->TextCol(0, 2, _('Grand Total'));
    $rep->AmountCol(2, 3, $grand_net, $dec);
    $rep->AmountCol(3, 4, $grand_tax, $dec);
    $rep->AmountCol(4, 5, $grand_total, $dec);
    $rep->TextCol(5, 6, $grand_count);
    $rep->Font();
    $rep->Line($rep->row - 4);

    $rep->End();
}
