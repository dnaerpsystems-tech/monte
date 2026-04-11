<?php
/**********************************************************************
 * Petty Cash Management Module - Issuance vs Utilization Report
 * Report 904: Petty Cash Issuance vs Utilization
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

print_issuance_utilization_report();

function get_issuance_utilization_data($from_date, $to_date, $loc_code = '')
{
    $from_sql = date2sql($from_date);
    $to_sql = date2sql($to_date);

    $sql = "SELECT
                l.loc_code,
                l.location_name,
                pca.pc_name,
                COALESCE(ob.opening_balance, 0) as opening_balance,
                COALESCE(iss.total_issued, 0) as total_issued,
                COALESCE(iss.issuance_count, 0) as issuance_count,
                COALESCE(exp.total_utilized, 0) as total_utilized,
                COALESCE(exp.expense_count, 0) as expense_count,
                COALESCE(ob.opening_balance, 0) + COALESCE(iss.total_issued, 0) - COALESCE(exp.total_utilized, 0) as closing_balance
            FROM ".TB_PREF."locations l
            JOIN ".TB_PREF."petty_cash_accounts pca ON l.loc_code = pca.loc_code
            LEFT JOIN (
                SELECT pca2.loc_code, SUM(gt.amount) as opening_balance
                FROM ".TB_PREF."petty_cash_accounts pca2
                JOIN ".TB_PREF."gl_trans gt ON gt.account = pca2.pc_gl_account
                WHERE gt.tran_date < '$from_sql'
                GROUP BY pca2.loc_code
            ) ob ON l.loc_code = ob.loc_code
            LEFT JOIN (
                SELECT loc_code, SUM(amount) as total_issued, COUNT(*) as issuance_count
                FROM ".TB_PREF."petty_cash_issuance
                WHERE issuance_date >= '$from_sql' AND issuance_date <= '$to_sql'
                GROUP BY loc_code
            ) iss ON l.loc_code = iss.loc_code
            LEFT JOIN (
                SELECT loc_code, SUM(total_amount + total_tax) as total_utilized, COUNT(*) as expense_count
                FROM ".TB_PREF."petty_cash_expense
                WHERE status = 2
                AND expense_date >= '$from_sql' AND expense_date <= '$to_sql'
                GROUP BY loc_code
            ) exp ON l.loc_code = exp.loc_code
            WHERE l.inactive = 0 AND pca.inactive = 0";

    if (!empty($loc_code)) {
        $sql .= " AND l.loc_code = ".db_escape($loc_code);
    }

    $sql .= " ORDER BY l.location_name";

    return db_query($sql, "Could not get issuance utilization data");
}

//----------------------------------------------------------------------------------------------------

function print_issuance_utilization_report()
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

    $cols = array(0, 100, 170, 240, 310, 380, 450, 520);
    $headers = array(_('Branch'), _('Opening'), _('Issued'), _('Utilized'), _('Closing'), _('Util %'), '');
    $aligns = array('left', 'right', 'right', 'right', 'right', 'right', 'left');

    $rep = new FrontReport(_('Petty Cash Issuance vs Utilization'), "IssuanceUtilizationReport", user_pagesize(), 9, $orientation);

    if ($orientation == 'L')
        recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

    $result = get_issuance_utilization_data($from_date, $to_date, $loc_code);

    $total_opening = 0;
    $total_issued = 0;
    $total_utilized = 0;
    $total_closing = 0;

    while ($row = db_fetch($result)) {
        $rep->TextCol(0, 1, $row['location_name']);
        $rep->AmountCol(1, 2, $row['opening_balance'], $dec);
        $rep->AmountCol(2, 3, $row['total_issued'], $dec);
        $rep->AmountCol(3, 4, $row['total_utilized'], $dec);
        $rep->AmountCol(4, 5, $row['closing_balance'], $dec);

        // Calculate utilization percentage
        $available = $row['opening_balance'] + $row['total_issued'];
        if ($available > 0) {
            $util_pct = ($row['total_utilized'] / $available) * 100;
            $rep->TextCol(5, 6, number_format($util_pct, 1) . '%');
        } else {
            $rep->TextCol(5, 6, '-');
        }
        $rep->NewLine();

        // Additional detail line
        $rep->TextCol(0, 1, '');
        $rep->TextCol(1, 3, sprintf(_('(%d issuances)'), $row['issuance_count']));
        $rep->TextCol(3, 5, sprintf(_('(%d expenses)'), $row['expense_count']));
        $rep->NewLine();

        $total_opening += $row['opening_balance'];
        $total_issued += $row['total_issued'];
        $total_utilized += $row['total_utilized'];
        $total_closing += $row['closing_balance'];
    }

    $rep->Line($rep->row - 2);
    $rep->NewLine();
    $rep->Font('bold');
    $rep->TextCol(0, 1, _('Total'));
    $rep->AmountCol(1, 2, $total_opening, $dec);
    $rep->AmountCol(2, 3, $total_issued, $dec);
    $rep->AmountCol(3, 4, $total_utilized, $dec);
    $rep->AmountCol(4, 5, $total_closing, $dec);

    $total_available = $total_opening + $total_issued;
    if ($total_available > 0) {
        $total_util_pct = ($total_utilized / $total_available) * 100;
        $rep->TextCol(5, 6, number_format($total_util_pct, 1) . '%');
    } else {
        $rep->TextCol(5, 6, '-');
    }

    $rep->Font();
    $rep->Line($rep->row - 4);

    $rep->End();
}
