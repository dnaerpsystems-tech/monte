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
// Title:	Print Credit Notes
// ----------------------------------------------------------------

$path_to_root = "..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");

//----------------------------------------------------------------------------------------------------
if (!get_company_pref('enable_zatca')) {
    print_credits();
} else {
    print_credits_zatca();
}


//----------------------------------------------------------------------------------------------------

function print_credits()
{
    global $path_to_root, $SysPrefs;

    include_once($path_to_root . "/reporting/includes/pdf_report.inc");

    $from = $_POST['PARAM_0'];
    $to = $_POST['PARAM_1'];
    $currency = $_POST['PARAM_2'];
    $email = $_POST['PARAM_3'];
    $paylink = $_POST['PARAM_4'];
    $comments = $_POST['PARAM_5'];
    $orientation = $_POST['PARAM_6'];

    if (!$from || !$to) return;

    $orientation = ($orientation ? 'L' : 'P');
    $dec = user_price_dec();

    $fno = explode("-", $from);
    $tno = explode("-", $to);
    $from = min($fno[0], $tno[0]);
    $to = max($fno[0], $tno[0]);

    $cols = array(4, 60, 225, 300, 325, 385, 450, 515);

    // $headers in doctext.inc
    $aligns = array('left', 'left', 'right', 'left', 'right', 'right', 'right');

    $params = array('comments' => $comments);

    $cur = get_company_Pref('curr_default');

    if ($email == 0)
        $rep = new FrontReport(_('CREDIT NOTE'), "InvoiceBulk", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
        recalculate_cols($cols);

    for ($i = $from; $i <= $to; $i++) {
        if (!exists_customer_trans(ST_CUSTCREDIT, $i))
            continue;
        $sign = -1;
        $myrow = get_customer_trans($i, ST_CUSTCREDIT);
        if ($currency != ALL_TEXT && $myrow['curr_code'] != $currency) {
            continue;
        }
        $baccount = get_default_bank_account($myrow['curr_code']);
        $params['bankaccount'] = $baccount['id'];

        $branch = get_branch($myrow["branch_code"]);
        $branch['disable_branch'] = $paylink; // helper
        $sales_order = null;
        if ($email == 1) {
            $rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
            $rep->title = _('CREDIT NOTE');
            $rep->filename = "CreditNote" . $myrow['reference'] . ".pdf";
        }
        $rep->currency = $cur;
        $rep->Font();
        $rep->Info($params, $cols, null, $aligns);

        $contacts = get_branch_contacts($branch['branch_code'], 'invoice', $branch['debtor_no'], true);
        $rep->SetCommonData($myrow, $branch, $sales_order, $baccount, ST_CUSTCREDIT, $contacts);
        $rep->SetHeaderType('Header2');
        $rep->NewPage();

        $result = get_customer_trans_details(ST_CUSTCREDIT, $i);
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
            $rep->TextCol(0, 1, $myrow2['stock_id'], -2);
            $oldrow = $rep->row;
            $rep->TextColLines(1, 2, $myrow2['StockDescription'], -2);
            $newrow = $rep->row;
            $rep->row = $oldrow;
            $rep->TextCol(2, 3, $DisplayQty, -2);
            $rep->TextCol(3, 4, $myrow2['units'], -2);
            $rep->TextCol(4, 5, $DisplayPrice, -2);
            $rep->TextCol(5, 6, $DisplayDiscount, -2);
            $rep->TextCol(6, 7, $DisplayNet, -2);
            $rep->row = $newrow;
            if ($rep->row < $rep->bottomMargin + (15 * $rep->lineHeight))
                $rep->NewPage();
        }

        $memo = get_comments_string(ST_CUSTCREDIT, $i);
        if ($memo != "") {
            $rep->NewLine();
            $rep->TextColLines(1, 3, $memo, -2);
        }

        $DisplaySubTot = number_format2($SubTotal, $dec);

        $rep->row = $rep->bottomMargin + (15 * $rep->lineHeight);
        $doctype = ST_CUSTCREDIT;

        $rep->TextCol(3, 6, _("Sub-total"), -2);
        $rep->TextCol(6, 7, $DisplaySubTot, -2);
        $rep->NewLine();
        if ($myrow['ov_freight'] != 0.0) {
            $DisplayFreight = number_format2($sign * $myrow["ov_freight"], $dec);
            $rep->TextCol(3, 6, _("Shipping"), -2);
            $rep->TextCol(6, 7, $DisplayFreight, -2);
            $rep->NewLine();
        }
        $tax_items = get_trans_tax_details(ST_CUSTCREDIT, $i);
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
                    $rep->TextCol(3, 7, _("Included") . " " . $tax_type_name . _("Amount") . ": " . $DisplayTax, -2);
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
        $rep->TextCol(3, 6, _("TOTAL CREDIT"), -2);
        $rep->TextCol(6, 7, $DisplayTotal, -2);
        $words = price_in_words($myrow['Total'], ST_CUSTCREDIT);
        if ($words != "") {
            $rep->NewLine(1);
            $rep->TextCol(1, 7, $myrow['curr_code'] . ": " . $words, -2);
        }
        $rep->Font();
        if ($email == 1) {
            $myrow['dimension_id'] = $paylink; // helper for pmt link
            $rep->End($email);
        }
    }
    if ($email == 0)
        $rep->End();
}

function print_credits_zatca()
{
    global $path_to_root, $SysPrefs;

    include_once($path_to_root . "/reporting/includes/pdf_report.inc");

    $from = $_POST['PARAM_0'];
    $to = $_POST['PARAM_1'];
    $currency = $_POST['PARAM_2'];
    $email = $_POST['PARAM_3'];
    $paylink = $_POST['PARAM_4'];
    $comments = $_POST['PARAM_5'];
    $orientation = $_POST['PARAM_6'];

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
        $rep = new FrontReport(_('CREDIT NOTE'), "InvoiceBulk", user_pagesize(), 9, $orientation, array('top' => 40, 'right' => 15, 'bottom' => 20, 'left' => 15));
    if ($orientation == 'L')
        recalculate_cols($cols);

    $range = array();
    for ($cr = $from; $cr <= $to; $cr++) {
        if (!exists_customer_trans(ST_CUSTCREDIT, $cr))
            continue;
        $sign = 1;
        $myrow = get_customer_trans($cr, ST_CUSTCREDIT);
        if ($currency != ALL_TEXT && $myrow['curr_code'] != $currency) {
            continue;
        }

        $baccount = get_default_bank_account($myrow['curr_code']);
        $params['bankaccount'] = $baccount['id'];

        $branch = get_branch($myrow["branch_code"]);
        $branch['disable_branch'] = $paylink; // helper
        $sales_order = null;
        if ($email == 1) {
            $rep = new FrontReport("", "", user_pagesize(), 9, $orientation, array('top' => 30, 'right' => 20, 'bottom' => 20, 'left' => 20));
            $rep->title = _('CREDIT NOTE');
            $rep->filename = "CreditNote" . $myrow['reference'] . ".pdf";
        }
        $rep->currency = $cur;
        $rep->Font();
        $rep->Info($params, $cols, null, $aligns);

        $contacts = get_branch_contacts($branch['branch_code'], 'invoice', $branch['debtor_no'], true);
        $rep->SetCommonData($myrow, $branch, $sales_order, $baccount, ST_CUSTCREDIT, $contacts);
        $rep->SetHeaderType('HeaderZatca');
        $rep->NewPage();


        $result = get_customer_trans_details(ST_CUSTCREDIT, $cr);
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

            $rep->rectangle($rep->leftMargin, $rep->row, $rep->pageWidth - ($rep->rightMargin + $rep->leftMargin), $rep->row - ($rep->bottomMargin + 30));
            $rep->LineTo($rep->cols[1] - 3, $rep->row, $rep->cols[1] - 3, $rep->bottomMargin + 30);
            $rep->LineTo($rep->cols[7], $rep->row, $rep->cols[7], $rep->bottomMargin + 30);
            $rep->NewLine(1.3);
            $summary_row = $rep->row;
            $rep->TextCol(0, 1, _("Invoice Notes / ملاحظات الفاتورة"), -2);
            $memo = get_comments_string(ST_CUSTCREDIT, $cr);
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
            $tax_items = get_trans_tax_details(ST_CUSTCREDIT, $cr);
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
            $rep->TextCol(1, 7, _("Invoice Taxable Amount / المبلغ الخاضع للضريبة (غير شامل ضريبة القيمة المضافة)"), -5);
            $rep->TextCol(7, 8, $DisplayTaxableAmount, -8);
            $rep->NewLine(1.9);

            $DisplayTax = number_format2($sign * $tax_total, $dec);
            $rep->TextCol(1, 7, _("VAT Total Amount / اجمالى مبلغ ضريبة القيمة المضافة"), -5);
            $rep->TextCol(7, 8, $DisplayTax, -8);

            $rep->NewLine(1.9);
            $DisplayTotal = number_format2($sign * ($myrow["ov_freight"] + $myrow["ov_gst"] +
                    $myrow["ov_amount"] + $myrow["ov_freight_tax"]), $dec);
            $rep->Font('b', 'dejavusans');
            $rep->TextCol(1, 7, _("Gross Total (Inclusive of VAT) / إجمالي قيمة الفاتورة (شامل ضريبة القيمة المضافة)"), -5);
            $rep->TextCol(7, 8, $DisplayTotal, -8);

            $rep->NewLine();

            $rep->rectangle($rep->leftMargin, $rep->row, $rep->pageWidth - ($rep->rightMargin + $rep->leftMargin), 30);
            $rep->NewLine(1);
            $rep->fontSize -= 1;
            $rep->TextCol(0, 8, _("A reference to the original invoice(s) that the credit/ debit note is related to) / الإشارة إلى الفاتورة الصادرة عن التوريد المبدئي الذي يتعلق به الإشعار الدائن أو المدين"), -5);
            $rep->fontSize -= 1;
            $rep->NewLine();
            $srcdetails = get_sales_parent_lines(ST_CUSTCREDIT, $cr);
            $src_docs = array();
            while ($srcline = db_fetch($srcdetails)) {
                $src_docs [] = $srcline['debtor_trans_no'];
            }
            $inv_ref_det = get_customer_trans_version(ST_SALESINVOICE, array_unique($src_docs));
            $rep->TextWrap($rep->leftMargin, $rep->row, $rep->pageWidth - ($rep->rightMargin + $rep->leftMargin), get_reference(ST_SALESINVOICE, array_key_first($inv_ref_det)), "center");
            $rep->Font();
        }

        if ($email == 1) {
            $rep->End($email, sprintf(_("Invoice %s from %s"), $myrow['reference'], get_company_pref('coy_name')));
        }
    }
    if ($email == 0)
        $rep->End();
}
