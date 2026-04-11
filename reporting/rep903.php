<?php
/**********************************************************************
 * Petty Cash Management Module - Tax Report
 * Report 903: Petty Cash VAT/Tax Report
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

print_petty_cash_tax_report();

function get_petty_cash_tax_data($from_date, $to_date, $loc_code = '', $summary_only = false)
{
    $from_sql = date2sql($from_date);
    $to_sql = date2sql($to_date);

    if ($summary_only) {
        $sql = "SELECT
                    tt.id as tax_type_id,
                    tt.name as tax_name,
                    tt.rate as tax_rate,
                    SUM(d.amount) as net_amount,
                    SUM(d.tax_amount) as tax_amount,
                    COUNT(DISTINCT e.expense_id) as expense_count
                FROM ".TB_PREF."petty_cash_expense_details d
                JOIN ".TB_PREF."petty_cash_expense e ON d.expense_id = e.expense_id
                LEFT JOIN ".TB_PREF."tax_types tt ON d.tax_type_id = tt.id
                WHERE e.status = 2
                AND e.expense_date >= '$from_sql'
                AND e.expense_date <= '$to_sql'
                AND d.tax_type_id IS NOT NULL
                AND d.tax_amount > 0";

        if (!empty($loc_code)) {
            $sql .= " AND e.loc_code = ".db_escape($loc_code);
        }

        $sql .= " GROUP BY tt.id, tt.name, tt.rate
                  ORDER BY tt.name";
    } else {
        $sql = "SELECT
                    e.reference,
                    e.expense_date,
                    l.location_name,
                    d.description,
                    d.invoice_ref,
                    d.amount as net_amount,
                    tt.name as tax_name,
                    tt.rate as tax_rate,
                    d.tax_amount
                FROM ".TB_PREF."petty_cash_expense_details d
                JOIN ".TB_PREF."petty_cash_expense e ON d.expense_id = e.expense_id
                LEFT JOIN ".TB_PREF."locations l ON e.loc_code = l.loc_code
                LEFT JOIN ".TB_PREF."tax_types tt ON d.tax_type_id = tt.id
                WHERE e.status = 2
                AND e.expense_date >= '$from_sql'
                AND e.expense_date <= '$to_sql'
                AND d.tax_type_id IS NOT NULL
                AND d.tax_amount > 0";

        if (!empty($loc_code)) {
            $sql .= " AND e.loc_code = ".db_escape($loc_code);
        }

        $sql .= " ORDER BY e.expense_date, e.reference";
    }

    return db_query($sql, "Could not get petty cash tax data");
}

//----------------------------------------------------------------------------------------------------

function print_petty_cash_tax_report()
{
    global $path_to_root;

    $from_date = $_POST['PARAM_0'];
    $to_date = $_POST['PARAM_1'];
    $loc_code = $_POST['PARAM_2'];
    $summary_only = $_POST['PARAM_3'];
    $comments = $_POST['PARAM_4'];
    $orientation = $_POST['PARAM_5'];
    $destination = $_POST['PARAM_6'];

    if ($destination)
        include_once($path_to_root . "/reporting/includes/excel_report.inc");
    else
        include_once($path_to_root . "/reporting/includes/pdf_report.inc");

    $orientation = ($orientation ? 'L' : 'P');
    $dec = user_price_dec();

    $params = array(0 => $comments,
                    1 => array('text' => _('Period'), 'from' => $from_date, 'to' => $to_date),
                    2 => array('text' => _('Branch'), 'from' => ($loc_code ? $loc_code : _('All')), 'to' => ''),
                    3 => array('text' => _('Type'), 'from' => ($summary_only ? _('Summary') : _('Detailed')), 'to' => ''));

    if ($summary_only) {
        $cols = array(0, 150, 250, 350, 450, 520);
        $headers = array(_('Tax Type'), _('Rate %'), _('Net Amount'), _('Tax Amount'), _('Count'));
        $aligns = array('left', 'right', 'right', 'right', 'center');
    } else {
        $cols = array(0, 60, 100, 160, 260, 340, 400, 460, 520);
        $headers = array(_('Ref'), _('Date'), _('Branch'), _('Description'), _('Invoice'), _('Net'), _('Tax Type'), _('Tax Amt'));
        $aligns = array('left', 'left', 'left', 'left', 'left', 'right', 'left', 'right');
    }

    $rep = new FrontReport(_('Petty Cash Tax Report'), "PettyCashTaxReport", user_pagesize(), 9, $orientation);

    if ($orientation == 'L')
        recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

    $result = get_petty_cash_tax_data($from_date, $to_date, $loc_code, $summary_only);

    $total_net = 0;
    $total_tax = 0;

    if ($summary_only) {
        while ($row = db_fetch($result)) {
            $rep->TextCol(0, 1, $row['tax_name']);
            $rep->TextCol(1, 2, number_format($row['tax_rate'], 2) . '%');
            $rep->AmountCol(2, 3, $row['net_amount'], $dec);
            $rep->AmountCol(3, 4, $row['tax_amount'], $dec);
            $rep->TextCol(4, 5, $row['expense_count']);
            $rep->NewLine();

            $total_net += $row['net_amount'];
            $total_tax += $row['tax_amount'];
        }
    } else {
        while ($row = db_fetch($result)) {
            $rep->TextCol(0, 1, $row['reference']);
            $rep->TextCol(1, 2, sql2date($row['expense_date']));
            $rep->TextCol(2, 3, $row['location_name']);
            $rep->TextCol(3, 4, $row['description']);
            $rep->TextCol(4, 5, $row['invoice_ref']);
            $rep->AmountCol(5, 6, $row['net_amount'], $dec);
            $rep->TextCol(6, 7, $row['tax_name']);
            $rep->AmountCol(7, 8, $row['tax_amount'], $dec);
            $rep->NewLine();

            $total_net += $row['net_amount'];
            $total_tax += $row['tax_amount'];
        }
    }

    $rep->Line($rep->row - 2);
    $rep->NewLine();
    $rep->Font('bold');

    if ($summary_only) {
        $rep->TextCol(0, 2, _('Total'));
        $rep->AmountCol(2, 3, $total_net, $dec);
        $rep->AmountCol(3, 4, $total_tax, $dec);
    } else {
        $rep->TextCol(0, 5, _('Total'));
        $rep->AmountCol(5, 6, $total_net, $dec);
        $rep->TextCol(6, 7, '');
        $rep->AmountCol(7, 8, $total_tax, $dec);
    }

    $rep->Font();
    $rep->Line($rep->row - 4);

    $rep->End();
}
