<?php
/**********************************************************************
 * Petty Cash Management Module - Branch Balance Report
 * Report 901: Branch Petty Cash Balance Report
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

print_petty_cash_balance_report();

function get_petty_cash_balance_data($to_date, $loc_code = '')
{
    $to_sql = date2sql($to_date);

    $sql = "SELECT
                l.loc_code,
                l.location_name,
                pca.pc_name,
                pca.pc_gl_account,
                ca.account_name as gl_account_name,
                COALESCE(iss.total_issued, 0) as total_issued,
                COALESCE(exp.total_expensed, 0) as total_expensed,
                COALESCE(bal.current_balance, 0) as current_balance
            FROM ".TB_PREF."locations l
            JOIN ".TB_PREF."petty_cash_accounts pca ON l.loc_code = pca.loc_code
            LEFT JOIN ".TB_PREF."chart_master ca ON pca.pc_gl_account = ca.account_code
            LEFT JOIN (
                SELECT loc_code, SUM(amount) as total_issued
                FROM ".TB_PREF."petty_cash_issuance
                WHERE issuance_date <= '$to_sql'
                GROUP BY loc_code
            ) iss ON l.loc_code = iss.loc_code
            LEFT JOIN (
                SELECT loc_code, SUM(total_amount + total_tax) as total_expensed
                FROM ".TB_PREF."petty_cash_expense
                WHERE status = 2 AND expense_date <= '$to_sql'
                GROUP BY loc_code
            ) exp ON l.loc_code = exp.loc_code
            LEFT JOIN (
                SELECT pca2.loc_code, SUM(gt.amount) as current_balance
                FROM ".TB_PREF."petty_cash_accounts pca2
                JOIN ".TB_PREF."gl_trans gt ON gt.account = pca2.pc_gl_account
                WHERE gt.tran_date <= '$to_sql'
                GROUP BY pca2.loc_code
            ) bal ON l.loc_code = bal.loc_code
            WHERE l.inactive = 0 AND pca.inactive = 0";

    if (!empty($loc_code)) {
        $sql .= " AND l.loc_code = ".db_escape($loc_code);
    }

    $sql .= " ORDER BY l.location_name";

    return db_query($sql, "Could not get petty cash balance data");
}

//----------------------------------------------------------------------------------------------------

function print_petty_cash_balance_report()
{
    global $path_to_root;

    $to_date = $_POST['PARAM_0'];
    $loc_code = $_POST['PARAM_1'];
    $comments = $_POST['PARAM_2'];
    $orientation = $_POST['PARAM_3'];
    $destination = $_POST['PARAM_4'];

    if ($destination)
        include_once($path_to_root . "/reporting/includes/excel_report.inc");
    else
        include_once($path_to_root . "/reporting/includes/pdf_report.inc");

    $orientation = ($orientation ? 'L' : 'P');
    $dec = user_price_dec();

    $params = array(0 => $comments,
                    1 => array('text' => _('As of Date'), 'from' => $to_date, 'to' => ''),
                    2 => array('text' => _('Branch'), 'from' => ($loc_code ? $loc_code : _('All')), 'to' => ''));

    $cols = array(0, 80, 200, 280, 360, 440, 520);
    $headers = array(_('Branch'), _('Petty Cash Account'), _('GL Account'), _('Total Issued'), _('Total Expensed'), _('Current Balance'));
    $aligns = array('left', 'left', 'left', 'right', 'right', 'right');

    $rep = new FrontReport(_('Branch Petty Cash Balance Report'), "PettyCashBalanceReport", user_pagesize(), 9, $orientation);

    if ($orientation == 'L')
        recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

    $result = get_petty_cash_balance_data($to_date, $loc_code);

    $total_issued = 0;
    $total_expensed = 0;
    $total_balance = 0;

    while ($row = db_fetch($result)) {
        $rep->TextCol(0, 1, $row['location_name']);
        $rep->TextCol(1, 2, $row['pc_name']);
        $rep->TextCol(2, 3, $row['pc_gl_account'] . " - " . $row['gl_account_name']);
        $rep->AmountCol(3, 4, $row['total_issued'], $dec);
        $rep->AmountCol(4, 5, $row['total_expensed'], $dec);
        $rep->AmountCol(5, 6, $row['current_balance'], $dec);
        $rep->NewLine();

        $total_issued += $row['total_issued'];
        $total_expensed += $row['total_expensed'];
        $total_balance += $row['current_balance'];
    }

    $rep->Line($rep->row - 2);
    $rep->NewLine();
    $rep->Font('bold');
    $rep->TextCol(0, 3, _('Total'));
    $rep->AmountCol(3, 4, $total_issued, $dec);
    $rep->AmountCol(4, 5, $total_expensed, $dec);
    $rep->AmountCol(5, 6, $total_balance, $dec);
    $rep->Font();
    $rep->Line($rep->row - 4);

    $rep->End();
}
