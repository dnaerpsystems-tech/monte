<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_TAXREP';
// ----------------------------------------------------------------
// $ Revision:	2.0 $
// Creator:	Joe Hunt
// date_:	2005-05-19
// Title:	Tax Report
// ----------------------------------------------------------------
$path_to_root = "..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");

//------------------------------------------------------------------


print_tax_report();

function getTaxTransactions($from, $to)
{
    $fromdate = date2sql($from);
    $todate = date2sql($to);

    $sql = "SELECT tt.name as taxname, taxrec.*, taxrec.amount*ex_rate AS amount,strans.supp_vat,
	            taxrec.net_amount*ex_rate AS net_amount,
				IF(taxrec.trans_type=" . ST_BANKPAYMENT . " OR taxrec.trans_type=" . ST_BANKDEPOSIT . ", 
					IF(gl.person_type_id<>" . PT_MISC . ", gl.memo_, gl.person_id), 
					IF(ISNULL(supp.supp_name), debt.name, supp.supp_name)) as name,
				branch.br_name
		FROM " . TB_PREF . "trans_tax_details taxrec
		LEFT JOIN " . TB_PREF . "tax_types tt
			ON taxrec.tax_type_id=tt.id
		LEFT JOIN " . TB_PREF . "gl_trans gl 
			ON taxrec.trans_type=gl.type AND taxrec.trans_no=gl.type_no AND gl.amount<>0 AND
			gl.amount=taxrec.amount AND
			(tt.purchasing_gl_code=gl.account OR tt.sales_gl_code=gl.account)
		LEFT JOIN " . TB_PREF . "supp_trans strans
			ON taxrec.trans_no=strans.trans_no AND taxrec.trans_type=strans.type
		LEFT JOIN " . TB_PREF . "suppliers as supp ON strans.supplier_id=supp.supplier_id
		LEFT JOIN " . TB_PREF . "debtor_trans dtrans
			ON taxrec.trans_no=dtrans.trans_no AND taxrec.trans_type=dtrans.type
		LEFT JOIN " . TB_PREF . "debtors_master as debt ON dtrans.debtor_no=debt.debtor_no
		LEFT JOIN " . TB_PREF . "cust_branch as branch ON dtrans.branch_code=branch.branch_code
		WHERE (taxrec.amount <> 0 OR taxrec.net_amount <> 0)
			AND !ISNULL(taxrec.reg_type)
			AND taxrec.tran_date >= '$fromdate'
			AND taxrec.tran_date <= '$todate'
		ORDER BY taxrec.trans_type, taxrec.tran_date, taxrec.trans_no, taxrec.ex_rate";

    return db_query($sql, "No transactions were returned");
}

function getTaxTypes()
{
    $sql = "SELECT * FROM " . TB_PREF . "tax_types ORDER BY id";
    return db_query($sql, "No transactions were returned");
}

function getTaxInfo($id)
{
    $sql = "SELECT * FROM " . TB_PREF . "tax_types WHERE id=$id";
    $result = db_query($sql, "No transactions were returned");
    return db_fetch($result);
}

//----------------------------------------------------------------------------------------------------

function print_tax_report()
{
    global $path_to_root, $systypes_array;

    $from = $_POST['PARAM_0'];
    $to = $_POST['PARAM_1'];
    $summaryOnly = $_POST['PARAM_2'];
    $comments = $_POST['PARAM_3'];
    $orientation = $_POST['PARAM_4'];
    $destination = $_POST['PARAM_5'];

    if ($destination)
        include_once($path_to_root . "/reporting/includes/excel_report.inc");
    else
        include_once($path_to_root . "/reporting/includes/pdf_report.inc");

    $orientation = ($orientation ? 'L' : 'P');
    $dec = user_price_dec();

    $rep = new FrontReport(_('Tax Report'), "TaxReport", user_pagesize(), 9, $orientation);

    if ($summaryOnly == 1)
        $summary = _('Summary Only');
    else
        $summary = _('Detailed Report');

    $res = getTaxTypes();

    $taxes[0] = array('in' => 0, 'out' => 0, 'taxin' => 0, 'taxout' => 0, 'tax_adj_out' => 0, 'adj_out' => 0, 'tax_adj_in' => 0, 'adj_in' => 0);
    while ($tax = db_fetch($res))
        $taxes[$tax['id']] = array('in' => 0, 'out' => 0, 'taxin' => 0, 'taxout' => 0, 'tax_adj_out' => 0, 'adj_out' => 0, 'tax_adj_in' => 0, 'adj_in' => 0);

    $params = array(0 => $comments,
        1 => array('text' => _('Period'), 'from' => $from, 'to' => $to),
        2 => array('text' => _('Type'), 'from' => $summary, 'to' => ''));

    $cols = array(0, 65, 110, 170, 230, 300, 400, 440, 480, 485, 520, 540);

    $headers = array(_('Trans Type'), _('Ref'), _('Supp Vat'), _('Date'), _('Name'), _('Branch Name'),
        _('Net'), _('Rate'), _('Tax'), '', _('Name'));
    $aligns = array('left', 'left', 'left', 'left', 'left', 'left', 'right', 'right', 'right', 'right', 'left');
    if ($orientation == 'L')
        recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    if (!$summaryOnly) {
        $rep->NewPage();
    }

    $totalnet = 0.0;
    $totaltax = 0.0;
    $transactions = getTaxTransactions($from, $to);

    while ($trans = db_fetch($transactions)) {
        if (in_array($trans['trans_type'], array(ST_CUSTCREDIT, ST_SUPPINVOICE)) ||
            ($trans['trans_type'] == ST_JOURNAL && $trans['reg_type'] == TR_INPUT)) {
            $trans['net_amount'] *= -1;
            $trans['amount'] *= -1;
        }
        if (!$summaryOnly) {
            $rep->TextCol(0, 1, $systypes_array[$trans['trans_type']]);
            if ($trans['memo'] == '')
                $trans['memo'] = get_reference($trans['trans_type'], $trans['trans_no']);
            $rep->TextCol(1, 2, $trans['memo']);
            $rep->TextCol(2, 3, $trans['supp_vat']);
            $rep->DateCol(3, 4, $trans['tran_date'], true);
            $rep->TextCol(4, 5, $trans['name']);
            $rep->TextCol(5, 6, $trans['br_name']);

            $rep->AmountCol(6, 7, $trans['net_amount'], $dec);
            $rep->AmountCol(7, 8, $trans['rate'], $dec);
            $rep->AmountCol(8, 9, $trans['amount'], $dec);

            $rep->TextCol(10, 11, $trans['taxname']);

            $rep->NewLine();

            if ($rep->row < $rep->bottomMargin + $rep->lineHeight) {
                $rep->Line($rep->row - 2);
                $rep->NewPage();
            }
        }
        $tax_type = $trans['tax_type_id'];
        if ($trans['trans_type'] == ST_JOURNAL && $trans['reg_type'] == TR_INPUT) {
            $taxes[$tax_type]['taxin'] += $trans['amount'];
            $taxes[$tax_type]['in'] += $trans['net_amount'];
        } elseif ($trans['trans_type'] == ST_JOURNAL && $trans['reg_type'] == TR_OUTPUT) {
            $taxes[$tax_type]['taxout'] += $trans['amount'];
            $taxes[$tax_type]['out'] += $trans['net_amount'];
        } elseif (in_array($trans['trans_type'], array(ST_BANKDEPOSIT, ST_SALESINVOICE))) {
            $taxes[$tax_type]['taxout'] += $trans['amount'];
            $taxes[$tax_type]['out'] += $trans['net_amount'];
        } elseif (in_array($trans['trans_type'], array(ST_CUSTCREDIT))) {
            $taxes[$tax_type]['tax_adj_out'] += $trans['amount'];
            $taxes[$tax_type]['adj_out'] += $trans['net_amount'];
        } elseif (in_array($trans['trans_type'], array(ST_SUPPCREDIT))) {
            $taxes[$tax_type]['tax_adj_in'] += $trans['amount'];
            $taxes[$tax_type]['adj_in'] += $trans['net_amount'];

        } elseif ($trans['reg_type'] !== NULL) {
            $taxes[$tax_type]['taxin'] += $trans['amount'];
            $taxes[$tax_type]['in'] += $trans['net_amount'];
        }
        $totalnet += $trans['net_amount'];
        $totaltax += $trans['amount'];
    }

    // Summary
    $cols2 = array(0, 100, 250, 360, 500);
    if ($orientation == 'L')
        recalculate_cols($cols2);

    $headers2 = array(_(''), _(''), _(''), _(''));

    $aligns2 = array('left', 'center', 'center', 'right', 'right');

    $rep->Info($params, $cols2, $headers2, $aligns2);

    $rep->headers = $headers2;
    $rep->aligns = $aligns2;
    $rep->NewPage();

    $taxtotal_output = 0;
    $taxtotal_input = 0;
    $rep->fontSize += 1;

    $rep->Font('bold');
    $rep->TextCol(0, 4, "Output Tax", -2);
    $rep->NewLine();
    $rep->Line($rep->row + 5);
    $rep->NewLine();
    $rep->TextCol(0, 1, _("Item"));
    $rep->TextCol(1, 2, _("Output"));
    $rep->TextCol(2, 3, _("Adjustment (Credit Notes)"));
    $rep->TextCol(3, 4, _("Due Tax"));
    $rep->Font();
    $rep->fontSize -= 1;

    $rep->NewLine();
    $rep->Line($rep->row + 5);
    $rep->NewLine();

    foreach ($taxes as $id => $sum) {
        if ($id) {
            $tx = getTaxInfo($id);
            $rep->TextCol(0, 1, $tx['name'] . " " . number_format2($tx['rate'], $dec) . "%");
            $dueTax = $sum['taxout'];
        } else {
            $rep->TextCol(0, 1, _('Exempt'));
            $dueTax = 0;
        }
        $output = $sum['out'] + $sum['taxout'];
        $adjustment_out = $sum['tax_adj_out'] + $sum['adj_out'];
        $rep->AmountCol(1, 2, $output, $dec);
        $rep->AmountCol(2, 3, abs($adjustment_out), $dec);
        $DueTax = $sum['taxout'] + $sum['tax_adj_out'];
        $rep->AmountCol(3, 4, $DueTax, $dec);

        $taxtotal_output += $DueTax;
        $rep->NewLine();
    }

// Total Output Tax
    $rep->NewLine();
    $rep->Line($rep->row - 5);
    $rep->fontSize += 1;

    $rep->Font('bold');

    $rep->TextCol(0, 2, _("Total:"));
    $rep->AmountCol(3, 4, $taxtotal_output, $dec);
    $rep->NewLine(2);

// Input Tax
    $rep->TextCol(0, 4, "Input Tax", -2);
    $rep->NewLine();
    $rep->Line($rep->row + 5);
    $rep->NewLine();
    $rep->TextCol(0, 1, _("Item"));
    $rep->TextCol(1, 2, _("Input"));
    $rep->TextCol(2, 3, _("Adjustment (Credit Notes)"));
    $rep->TextCol(3, 4, _("Tax Refund"));
    $rep->Font();
    $rep->fontSize -= 1;

    $rep->NewLine(1);
    $rep->Line($rep->row + 5);
    $rep->NewLine(1);

    foreach ($taxes as $id => $sum) {
        if ($id) {
            $tx = getTaxInfo($id);
            $rep->TextCol(0, 1, $tx['name'] . " " . number_format2($tx['rate'], $dec) . "%");

        } else {
            $rep->TextCol(0, 1, _('Exempt'));
        }
        $input = $sum['in'] + $sum['taxin'];
        $rep->AmountCol(1, 2, abs($input), $dec);
        $adjustment_in = $sum['tax_adj_in'] + $sum['adj_in'];
        $rep->AmountCol(2, 3, $adjustment_in, $dec);
        $Taxrefund = $sum['taxin'] + $sum['tax_adj_in'];
        $rep->AmountCol(3, 4, abs($Taxrefund), $dec);
        $taxtotal_input += $Taxrefund;
        $rep->NewLine();
    }
    $rep->fontSize += 1;

    $rep->Font('bold');

    $rep->NewLine();
    $rep->TextCol(0, 2, _("Total:"));
    $rep->AmountCol(3, 4, abs($taxtotal_input), $dec);
    $rep->NewLine(2);
    $rep->Line($rep->row + $rep->lineHeight);
    $net_vat_payable = $taxtotal_output + $taxtotal_input;
        $rep->TextCol(0, 4, "Total VAT Payable for period: ", -2);
    $rep->AmountCol(3, 4, ($net_vat_payable), $dec);
    $rep->NewLine();
    $rep->fontSize -= 1;

    $rep->Font();
    $rep->NewLine();

    $rep->Line($rep->row - 5);
    $rep->NewLine();

    hook_tax_report_done();

    $rep->End();
}

