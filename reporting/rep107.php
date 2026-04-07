<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ?
    'SA_SALESTRANSVIEW' : 'SA_SALESBULKREP';
// ----------------------------------------------------------------
// $ Revision:	2.0 $
// Creator:	Joe Hunt
// date_:	2005-05-19
// Title:	Print Invoices
// ----------------------------------------------------------------
$path_to_root = "..";


include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");

//----------------------------------------------------------------------------------------------------
function get_invoice_range($from, $to, $currency = false)
{
    global $SysPrefs;

    $ref = ($SysPrefs->print_invoice_no() == 1 ? "trans_no" : "reference");

    $sql = "SELECT trans.trans_no, trans.reference";

//  if($currency !== false)
//		$sql .= ", cust.curr_code";

    $sql .= " FROM " . TB_PREF . "debtor_trans trans 
			LEFT JOIN " . TB_PREF . "voided voided ON trans.type=voided.type AND trans.trans_no=voided.id";

    if ($currency !== false)
        $sql .= " LEFT JOIN " . TB_PREF . "debtors_master cust ON trans.debtor_no=cust.debtor_no";

    $sql .= " WHERE trans.type=" . ST_SALESINVOICE
        . " AND ISNULL(voided.id)"
        . " AND trans.trans_no BETWEEN " . db_escape($from) . " AND " . db_escape($to);

    if ($currency !== false)
        $sql .= " AND cust.curr_code=" . db_escape($currency);

    $sql .= " ORDER BY trans.tran_date, trans.$ref";

    return db_query($sql, "Cant retrieve invoice range");
}

if (!get_company_pref('enable_zatca')) {
    print_invoices();
} else {
    print_invoices_zatca();
}


//----------------------------------------------------------------------------------------------------

function print_invoices()
{
    global $path_to_root, $SysPrefs;

    include_once($path_to_root . "/reporting/includes/pdf_report.inc");

    $from = $_POST['PARAM_0'];
    $to = $_POST['PARAM_1'];
    $currency = $_POST['PARAM_2'];
    $email = $_POST['PARAM_3'];
    $pay_service = $_POST['PARAM_4'];
    $comments = $_POST['PARAM_5'];
    $customer = $_POST['PARAM_6'];
    $orientation = $_POST['PARAM_7'];

    if (!$from || !$to) return;

    $orientation = ($orientation ? 'L' : 'P');
    $dec = user_price_dec();

    $fno = explode("-", $from);
    $tno = explode("-", $to);
    $from = min($fno[0], $tno[0]);
    $to = max($fno[0], $tno[0]);

    //-------------code-Descr-Qty--uom--tax--prc--Disc-Tot--//
    $cols = array(4, 60, 225, 300, 325, 385, 450, 515);

    // $headers in doctext.inc
    $aligns = array('left', 'left', 'right', 'center', 'right', 'right', 'right');

    $params = array('comments' => $comments);

    $cur = get_company_Pref('curr_default');

    if ($email == 0)
        $rep = new FrontReport(_('INVOICE'), "InvoiceBulk", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
        recalculate_cols($cols);

    $range = array();
    if ($currency == ALL_TEXT)
        $range = get_invoice_range($from, $to);
    else
        $range = get_invoice_range($from, $to, $currency);

    while ($row = db_fetch($range)) {
        if (!exists_customer_trans(ST_SALESINVOICE, $row['trans_no']))
            continue;
        $sign = 1;
        $myrow = get_customer_trans($row['trans_no'], ST_SALESINVOICE);

        if ($customer && $myrow['debtor_no'] != $customer) {
            continue;
        }
//			if ($currency != ALL_TEXT && $myrow['curr_code'] != $currency) {
//				continue;
//			}

        $baccount = get_default_bank_account($myrow['curr_code']);
        $params['bankaccount'] = $baccount['id'];

        $branch = get_branch($myrow["branch_code"]);
        $sales_order = get_sales_order_header($myrow["order_"], ST_SALESORDER);
        if ($email == 1) {
            $rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
            $rep->title = _('INVOICE');
            $rep->filename = "Invoice" . $myrow['reference'] . ".pdf";
        }
        $rep->currency = $cur;
        $rep->Font();
        $rep->Info($params, $cols, null, $aligns);

        $contacts = get_branch_contacts($branch['branch_code'], 'invoice', $branch['debtor_no'], true);
        $baccount['payment_service'] = $pay_service;
        $rep->SetCommonData($myrow, $branch, $sales_order, $baccount, ST_SALESINVOICE, $contacts);
        $rep->SetHeaderType('Header2');
        $rep->NewPage();
        // calculate summary start row for later use
        $summary_start_row = $rep->bottomMargin + (15 * $rep->lineHeight);

        $show_this_payment = $rep->formData['prepaid'] == 'partial'; // include payments invoiced here in summary

        if ($rep->formData['prepaid']) {

            $result = get_sales_order_invoices($myrow['order_']);
            $prepayments = array();
            while ($inv = db_fetch($result)) {
                $prepayments[] = $inv;
                if ($inv['trans_no'] == $row['trans_no'])
                    break;
            }

            if (count($prepayments) > ($show_this_payment ? 0 : 1))
                $summary_start_row += (count($prepayments)) * $rep->lineHeight;
            else
                unset($prepayments);
        }

        $result = get_customer_trans_details(ST_SALESINVOICE, $row['trans_no']);
        $SubTotal = 0;
        $mitems = array();
        while ($myrow22 = db_fetch($result)) {
            $mitems[] = $myrow22;
        }
        $mitems = group_by_kit($mitems, true);
        foreach ($mitems as $myrow2) {
            if ($myrow2["quantity"] == 0)
                continue;

            $Net = round2($sign * ((1 - $myrow2["discount_percent"]) * $myrow2["unit_price"] * $myrow2["quantity"]),
                user_price_dec());
            $SubTotal += $Net;
            $DisplayPrice = number_format2($myrow2["unit_price"], $dec);
            $DisplayQty = number_format2($sign * $myrow2["quantity"], get_qty_dec($myrow2['stock_id']));
            $DisplayNet = number_format2($Net, $dec);
            if ($myrow2["discount_percent"] == 0)
                $DisplayDiscount = "";
            else
                $DisplayDiscount = number_format2($myrow2["discount_percent"] * 100, user_percent_dec()) . "%";
            $c = 0;
            $rep->TextCol($c++, $c, $myrow2['stock_id'], -2);
            $oldrow = $rep->row;
            $rep->TextColLines($c++, $c, $myrow2['StockDescription'], -2);
            if (!empty($SysPrefs->prefs['long_description_invoice']) && !empty($myrow2['StockLongDescription'])) {
                $c--;
                $rep->TextColLines($c++, $c, $myrow2['StockLongDescription'], -2);
            }
            $newrow = $rep->row;
            $rep->row = $oldrow;
            if ($Net != 0.0 || !is_service($myrow2['mb_flag']) || !$SysPrefs->no_zero_lines_amount()) {
                $rep->TextCol($c++, $c, $DisplayQty, -2);
                $rep->TextCol($c++, $c, $myrow2['units'], -2);
                $rep->TextCol($c++, $c, $DisplayPrice, -2);
                $rep->TextCol($c++, $c, $DisplayDiscount, -2);
                $rep->TextCol($c++, $c, $DisplayNet, -2);
            }
            $rep->row = $newrow;
            //$rep->NewLine(1);
            if ($rep->row < $summary_start_row)
                $rep->NewPage();
        }

        $memo = get_comments_string(ST_SALESINVOICE, $row['trans_no']);
        if ($memo != "") {
            $rep->NewLine();
            $rep->TextColLines(1, 3, $memo, -2);
        }

        $DisplaySubTot = number_format2($SubTotal, $dec);

        // set to start of summary line:
        $rep->row = $summary_start_row;
        if (isset($prepayments)) {
            // Partial invoices table
            $rep->TextCol(0, 3, _("Prepayments invoiced to this order up to day:"));
            $rep->TextCol(0, 3, str_pad('', 150, '_'));
            $rep->cols[2] -= 20;
            $rep->aligns[2] = 'right';
            $rep->NewLine();
            $c = 0;
            $tot_pym = 0;
            $rep->TextCol(0, 3, str_pad('', 150, '_'));
            $rep->TextCol($c++, $c, _("Date"));
            $rep->TextCol($c++, $c, _("Invoice reference"));
            $rep->TextCol($c++, $c, _("Amount"));

            foreach ($prepayments as $invoice) {
                if ($show_this_payment || ($invoice['reference'] != $myrow['reference'])) {
                    $rep->NewLine();
                    $c = 0;
                    $tot_pym += $invoice['prep_amount'];
                    $rep->TextCol($c++, $c, sql2date($invoice['tran_date']));
                    $rep->TextCol($c++, $c, $invoice['reference']);
                    $rep->TextCol($c++, $c, number_format2($invoice['prep_amount'], $dec));
                }
                if ($invoice['reference'] == $myrow['reference']) break;
            }
            $rep->TextCol(0, 3, str_pad('', 150, '_'));
            $rep->NewLine();
            $rep->TextCol(1, 2, _("Total payments:"));
            $rep->TextCol(2, 3, number_format2($tot_pym, $dec));
        }


        $doctype = ST_SALESINVOICE;
        $rep->row = $summary_start_row;
        $rep->cols[2] += 20;
        $rep->cols[3] += 20;
        $rep->aligns[3] = 'left';

        $rep->TextCol(3, 6, _("Sub-total"), -2);
        $rep->TextCol(6, 7, $DisplaySubTot, -2);
        $rep->NewLine();
        if ($myrow['ov_freight'] != 0.0) {
            $DisplayFreight = number_format2($sign * $myrow["ov_freight"], $dec);
            $rep->TextCol(3, 6, _("Shipping"), -2);
            $rep->TextCol(6, 7, $DisplayFreight, -2);
            $rep->NewLine();
        }
        $tax_items = get_trans_tax_details(ST_SALESINVOICE, $row['trans_no']);
        $first = true;
        while ($tax_item = db_fetch($tax_items)) {
            if ($tax_item['amount'] == 0)
                continue;
            $DisplayTax = number_format2($sign * $tax_item['amount'], $dec);

            if ($SysPrefs->suppress_tax_rates() == 1)
                $tax_type_name = $tax_item['tax_type_name'];
            else
                $tax_type_name = $tax_item['tax_type_name'] . " (" . $tax_item['rate'] . "%) ";

            if ($myrow['tax_included']) {
                if ($SysPrefs->alternative_tax_include_on_docs() == 1) {
                    if ($first) {
                        $rep->TextCol(3, 6, _("Total Tax Excluded"), -2);
                        $rep->TextCol(6, 7, number_format2($sign * $tax_item['net_amount'], $dec), -2);
                        $rep->NewLine();
                    }
                    $rep->TextCol(3, 6, $tax_type_name, -2);
                    $rep->TextCol(6, 7, $DisplayTax, -2);
                    $first = false;
                } else
                    $rep->TextCol(3, 6, _("Included") . " " . $tax_type_name . _("Amount") . ": " . $DisplayTax, -2);
            } else {
                $rep->TextCol(3, 6, $tax_type_name, -2);
                $rep->TextCol(6, 7, $DisplayTax, -2);
            }
            $rep->NewLine();
        }

        $rep->NewLine();
        $DisplayTotal = number_format2($sign * ($myrow["ov_freight"] + $myrow["ov_gst"] +
                $myrow["ov_amount"] + $myrow["ov_freight_tax"]), $dec);
        $rep->Font('bold');
        if (!$myrow['prepaid']) $rep->Font('bold');
        $rep->TextCol(3, 6, $rep->formData['prepaid'] ? _("TOTAL ORDER VAT INCL.") : _("TOTAL INVOICE"), -2);
        $rep->TextCol(6, 7, $DisplayTotal, -2);
        if ($rep->formData['prepaid']) {
            $rep->NewLine();
            $rep->Font('bold');
            $rep->TextCol(3, 6, $rep->formData['prepaid'] == 'final' ? _("THIS INVOICE") : _("TOTAL INVOICE"), -2);
            $rep->TextCol(6, 7, number_format2($myrow['prep_amount'], $dec), -2);
        }
        $words = price_in_words($rep->formData['prepaid'] ? $myrow['prep_amount'] : $myrow['Total']
            , array('type' => ST_SALESINVOICE, 'currency' => $myrow['curr_code']));
        if ($words != "") {
            $rep->NewLine(1);
            $rep->TextCol(1, 7, $myrow['curr_code'] . ": " . $words, -2);
        }
        $rep->Font();
        if ($email == 1) {
            $rep->End($email, sprintf(_("Invoice %s from %s"), $myrow['reference'], get_company_pref('coy_name')));
        }
    }
    if ($email == 0)
        $rep->End();
}


function print_invoices_zatca()
{
    global $path_to_root, $SysPrefs;

    include_once($path_to_root . "/reporting/includes/pdf_report.inc");

    $from = $_POST['PARAM_0'];
    $to = $_POST['PARAM_1'];
    $currency = $_POST['PARAM_2'];
    $email = $_POST['PARAM_3'];
    $pay_service = $_POST['PARAM_4'];
    $comments = $_POST['PARAM_5'];
    $customer = $_POST['PARAM_6'];
    $orientation = $_POST['PARAM_7'];

    if (!$from || !$to) return;

    $orientation = ($orientation ? 'L' : 'P');
    $dec = user_price_dec();

    $fno = explode("-", $from);
    $tno = explode("-", $to);
    $from = min($fno[0], $tno[0]);
    $to = max($fno[0], $tno[0]);

    //-------------code-Descr-Qty--uom--tax--prc--Disc-Tot--//
    $cols = array(20, 160, 220, 270, 330, 380, 440, 520, 600, 610);

    // $headers in doctext.inc
    $aligns = array('center', 'center', 'right', 'center', 'right', 'right', 'right', 'right');

    $params = array('comments' => $comments);

    $cur = get_company_Pref('curr_default');

    if ($email == 0)
        $rep = new FrontReport(_('TAXINVOICE'), "InvoiceBulk", user_pagesize(), 9, $orientation, array('top' => 40, 'right' => 15, 'bottom' => 20, 'left' => 15));
    if ($orientation == 'L')
        recalculate_cols($cols);

    $range = array();
    if ($currency == ALL_TEXT)
        $range = get_invoice_range($from, $to);
    else
        $range = get_invoice_range($from, $to, $currency);

    while ($row = db_fetch($range)) {
        if (!exists_customer_trans(ST_SALESINVOICE, $row['trans_no']))
            continue;
        $sign = 1;
        $myrow = get_customer_trans($row['trans_no'], ST_SALESINVOICE);

        if ($customer && $myrow['debtor_no'] != $customer) {
            continue;
        }
//			if ($currency != ALL_TEXT && $myrow['curr_code'] != $currency) {
//				continue;
//			}

        $baccount = get_default_bank_account($myrow['curr_code']);
        $params['bankaccount'] = $baccount['id'];

        $branch = get_branch($myrow["branch_code"]);
        $sales_order = get_sales_order_header($myrow["order_"], ST_SALESORDER);
        if ($email == 1) {
            $rep = new FrontReport("", "", user_pagesize(), 9, $orientation, array('top' => 30, 'right' => 20, 'bottom' => 20, 'left' => 20));
            $rep->title = _('TAX INVOICE');
            $rep->filename = "TaxInvoice" . $myrow['reference'] . ".pdf";
        }
        $rep->currency = $cur;
        $rep->Font();
        $rep->Info($params, $cols, null, $aligns);

        $contacts = get_branch_contacts($branch['branch_code'], 'invoice', $branch['debtor_no'], true);
        $baccount['payment_service'] = $pay_service;
        $rep->SetCommonData($myrow, $branch, $sales_order, $baccount, ST_SALESINVOICE, $contacts);
        $rep->SetHeaderType('HeaderZatca');
        $rep->NewPage();

        // calculate summary start row for later use
        $summary_start_row = $rep->bottomMargin + (15 * $rep->lineHeight);

        $show_this_payment = $rep->formData['prepaid'] == 'partial'; // include payments invoiced here in summary

        if ($rep->formData['prepaid']) {

            $result = get_sales_order_invoices($myrow['order_']);
            $prepayments = array();
            while ($inv = db_fetch($result)) {
                $prepayments[] = $inv;
                if ($inv['trans_no'] == $row['trans_no'])
                    break;
            }

            if (count($prepayments) > ($show_this_payment ? 0 : 1))
                $summary_start_row += (count($prepayments)) * $rep->lineHeight;
            else
                unset($prepayments);
        }

        $result = get_customer_trans_details(ST_SALESINVOICE, $row['trans_no']);
        $SubTotal = 0;
        $last_page = true;
        $item_row = $rep->row + 42;
        $item_count = 0;
        $mitems = array();
        while ($myrow22 = db_fetch($result)) {
            $mitems[] = $myrow22;
        }
        $current_page = $rep->pageNumber;
        $mitems = group_by_kit($mitems, true);
        $tot_count = count($mitems);
        $item_tax_total = 0;
        foreach ($mitems as $myrow2) {
            if ($myrow2["quantity"] == 0) {
                $tot_count--;
                continue;
            }
            $last_page = true;
            $item_count++;
            $DisplayPrice = number_format2($myrow2["unit_price"], $dec);
            $DisplayQty = number_format2($sign * $myrow2["quantity"], get_qty_dec($myrow2['stock_id']));
            $DisplayUnitTax = number_format2($sign * $myrow2["quantity"] * $myrow2["unit_tax"], $dec);
            $item_tax_total += ($sign * $myrow2["quantity"] * $myrow2["unit_tax"]);
            if ($myrow2["discount_percent"] == 0)
                $DisplayDiscount = number_format2(0, user_percent_dec()) . "%";
            else
                $DisplayDiscount = number_format2($myrow2["discount_percent"] * 100, user_percent_dec()) . "%";
            if ($myrow["tax_included"]) {
                $Net = round2(($sign * ($myrow2["unit_price"] * $myrow2["quantity"] * (1 - $myrow2["discount_percent"])) - ($sign * $myrow2["quantity"] * $myrow2["unit_tax"])),
                    user_price_dec());
                $SubTotal += $Net;

                $DisplayNet = number_format2($Net, $dec);
                $DisplayNetTax = number_format2($Net + ($sign * $myrow2["quantity"] * $myrow2["unit_tax"]), $dec);

            } else {
                $Net = round2($sign * ($myrow2["unit_price"] * $myrow2["quantity"] * (1 - $myrow2["discount_percent"])),
                    user_price_dec());
                $SubTotal += $Net;
                $DisplayNet = number_format2($Net, $dec);
                $DisplayNetTax = number_format2($Net + ($sign * $myrow2["quantity"] * $myrow2["unit_tax"]), $dec);
            }


            $c = 0;
            $oldrow = $rep->row;
            $rep->TextColLines($c++, $c, $myrow2['StockDescription'], -2);
            $newrow = $rep->row;
            $rep->row = $oldrow;
            if ($Net != 0.0 || !is_service($myrow2['mb_flag']) || !$SysPrefs->no_zero_lines_amount()) {
                $rep->TextCol($c++, $c, $DisplayQty, -2);
                $rep->TextCol($c++, $c, $DisplayPrice, -2);
                $rep->TextCol($c++, $c, $DisplayDiscount, -2);
                $rep->TextCol($c++, $c, 15, -2);
                $rep->TextCol($c++, $c, $DisplayUnitTax, -5);
                $rep->TextCol($c++, $c, $DisplayNet, -5);
                $rep->TextCol($c++, $c, $DisplayNetTax, -8);
            }
            $rep->row = $newrow + 5;
            $rep->LineTo($rep->leftMargin, $rep->row, $rep->pageWidth - $rep->rightMargin, $rep->row);
            $trow = $rep->row - 80;
            if ($rep->row < $rep->bottomMargin + (12 * $rep->lineHeight)) {
                $last_page = false;
                if ($rep->row < $rep->bottomMargin + ($rep->lineHeight) && $tot_count != $item_count) {
                    $hcount = count($rep->cols);
                    for ($x = 0; $x < $hcount; $x++) {
                        if ($x == 1)
                            $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $rep->bottomMargin + 4);
                        elseif (($x == 2))
                            $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $rep->bottomMargin + 4);
                        elseif (($x == 3))
                            $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $rep->bottomMargin + 4);
                        elseif (($x == 4))
                            $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $rep->bottomMargin + 4);
                        elseif (($x == 5))
                            $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $rep->bottomMargin + 4);
                        elseif (($x == 6))
                            $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $rep->bottomMargin + 4);
                        elseif (($x == 7))
                            $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $rep->bottomMargin + 4);
                    }
                    $rep->rectangle($rep->leftMargin, $item_row + ($rep->lineHeight * 2), $rep->pageWidth - ($rep->rightMargin + $rep->leftMargin), $item_row - $rep->bottomMargin + 20);
                }
            }
            if ($tot_count == $item_count && !$last_page) {
                $hcount = count($rep->cols);
                for ($x = 0; $x < $hcount; $x++) {
                    if ($x == 1)
                        $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $rep->bottomMargin + 4);
                    elseif (($x == 2))
                        $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $rep->bottomMargin + 4);
                    elseif (($x == 3))
                        $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $rep->bottomMargin + 4);
                    elseif (($x == 4))
                        $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $rep->bottomMargin + 4);
                    elseif (($x == 5))
                        $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $rep->bottomMargin + 4);
                    elseif (($x == 6))
                        $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $rep->bottomMargin + 4);
                    elseif (($x == 7))
                        $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $rep->bottomMargin + 4);
                }
                $rep->rectangle($rep->leftMargin, $item_row + ($rep->lineHeight * 2), $rep->pageWidth - ($rep->rightMargin + $rep->leftMargin), $item_row - $rep->bottomMargin + 20);
                $last_page = true;
                $rep->NewPage();
                $item_row = $rep->row + 42;
            }
            $rep->NewLine();
            if ($current_page != $rep->pageNumber) {
                $current_page = $rep->pageNumber;
                $item_row = $rep->row + 42;
            }
        }

        if ($last_page) {

            $rep->row = $rep->bottomMargin + (12 * $rep->lineHeight);
            $hcount = count($rep->cols);
            $trow = $rep->row;
            for ($x = 0; $x < $hcount; $x++) {
                if ($x == 1)
                    $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $trow - 10);
                elseif (($x == 2))
                    $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $trow - 10);
                elseif (($x == 3))
                    $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $trow - 10);
                elseif (($x == 4))
                    $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $trow - 10);
                elseif (($x == 5))
                    $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $trow - 10);
                elseif (($x == 6))
                    $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $trow - 10);
                elseif (($x == 7))
                    $rep->LineTo($rep->cols[$x], $item_row + ($rep->lineHeight * 2), $rep->cols[$x], $trow - 10);
            }

            $rep->rectangle($rep->leftMargin, $item_row + ($rep->lineHeight * 2), $rep->pageWidth - ($rep->rightMargin + $rep->leftMargin), $item_row + ($rep->lineHeight * 2) - $rep->row + 10);

            $rep->NewLine(2);

            $rep->rectangle($rep->leftMargin, $rep->row, $rep->pageWidth - ($rep->rightMargin + $rep->leftMargin), $rep->row - $rep->bottomMargin + 4);
            $rep->LineTo($rep->cols[1] - 3, $rep->row, $rep->cols[1] - 3, $rep->bottomMargin - 4);
            $rep->LineTo($rep->cols[7], $rep->row, $rep->cols[7], $rep->bottomMargin - 4);
            $rep->NewLine(1.3);
            $summary_row = $rep->row;
            $rep->TextCol(0, 1, _("Invoice Notes / الفاتورة ملاحظات"), -2);
            $memo = get_comments_string(ST_SALESINVOICE, $row['trans_no']);
            if ($memo != "") {
                $rep->NewLine();
                $rep->TextColLines(0, 1, $memo, -2);
            }
            $rep->row = $summary_row;

            $DisplaySubTot = number_format2($SubTotal, $dec);
            $rep->aligns[1] = 'right';
//            $rep->TextCol(1, 7, _("Sub-total / المجموع الفرعي"), -5);
//            $rep->TextCol(7, 8, $DisplaySubTot, -8);
//            $rep->NewLine(1.9);
            $tax_total = 0;
            $tax_items = get_trans_tax_details(ST_SALESINVOICE, $row['trans_no']);
            while ($tax_item = db_fetch($tax_items)) {
                if ($tax_item['amount'] == 0)
                    continue;
                $tax_total += $tax_item['amount'];
            }
            $freight_tax = $tax_total - $item_tax_total;
            $freight_charge = 0;
            if ($myrow['ov_freight'] != 0.0) {
                if ($myrow["tax_included"]) {
                    $freight_charge = $myrow["ov_freight"] - $freight_tax;
                    $DisplayFreight = number_format2($sign * $freight_charge, $dec);
                } else {
                    $freight_charge = $myrow["ov_freight"];
                    $DisplayFreight = number_format2($sign * $myrow["ov_freight"], $dec);
                }

                $rep->TextCol(1, 7, _("Shipping / رسوم الشحن"), -5);
                $rep->TextCol(7, 8, $DisplayFreight, -8);
                $rep->NewLine(1.9);
            }
            $DisplayTaxableAmount = number_format2($SubTotal + $freight_charge, $dec);
            $rep->TextCol(1, 7, _("Invoice Taxable Amount / للضريبة الخاضع المبلغ"), -5);
            $rep->TextCol(7, 8, $DisplayTaxableAmount, -8);
            $rep->NewLine(1.9);

            $DisplayTax = number_format2($sign * $tax_total, $dec);
            $rep->TextCol(1, 7, _("VAT Total Amount / المضافة القيمة ضريبة مبلغ اجمالي"), -5);
            $rep->TextCol(7, 8, $DisplayTax, -8);

            $rep->NewLine(1.9);
            $DisplayTotal = number_format2($sign * ($myrow["ov_freight"] + $myrow["ov_gst"] +
                    $myrow["ov_amount"] + $myrow["ov_freight_tax"]), $dec);
            $rep->Font('b', 'dejavusans');
            $rep->TextCol(1, 7, _("Gross Total (Inclusive of VAT) / (المضافة القيمة ضريبة شامل) الفاتورة قيمة إجمالي"), -5);
            $rep->TextCol(7, 8, $DisplayTotal, -8);
            $rep->Font();
        }

        if ($email == 1) {
            $rep->End($email, sprintf(_("Invoice %s from %s"), $myrow['reference'], get_company_pref('coy_name')));
        }
    }
    if ($email == 0)
        $rep->End();
}

