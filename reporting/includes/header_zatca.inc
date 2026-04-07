<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/

/**
 * Document blueprint use following parameters set in doctext.inc:
 *
 * $Addr1,    $Addr2 - address info
 * $Payment_Terms - payment terms line
 * $Footer - footer texts
 * $this->company - company info
 * $this->title - report title
 * $this->formData - some other info
 ***/

require $path_to_root . '/zatca/vendor/autoload.php';

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

if (!function_exists('tlvEncode')) {

function tlvEncode($tag, $value)
{
    $length = strlen($value);
    return chr($tag) . chr($length) . $value;
}

}

if (!function_exists('get_customer_cr_no')) {
function get_customer_cr_no($debtor_ref)
{
    $sql = "SELECT IFNULL(cr_no,'') FROM " . TB_PREF . "debtors_master WHERE debtor_ref=" . db_escape($debtor_ref);
    $res = db_query($sql);
    if (db_num_rows($res)) {
        return db_fetch($res)[0];
    } else {
        return "";
    }

}


}


if (!function_exists('get_sales_fetch_child_documents')) {
    function get_sales_fetch_child_documents($trans_type, $trans_no)
{
    // FIXME - credit notes retrieved here should be those linked to invoices containing
    // at least one line from the related invoice

    if (!count_array($trans_no)) {
        return false;
    }

    // Get child documents (e.g., credit notes)
    $childs = get_sales_child_numbers($trans_type, $trans_no, false);
    if (!count_array($childs)) {
        return false;
    }

    // Build SQL query to get related child documents
    $sql = "SELECT * FROM " . TB_PREF . "debtor_trans
            WHERE type=" . get_child_type($trans_type) . " 
            AND trans_no IN(" . implode(',', array_values($childs)) . ")";

    // Execute the query
    $result = db_query($sql, "The related credit notes could not be retrieved");

    // Fetch and return the result as an array
    if (db_num_rows($result)) {
        return db_fetch($result);
    }
    return null;
}


}


$this->row = $this->pageHeight - $this->topMargin - 5;

$upper = $this->row - 2 * $this->lineHeight;
$lower = $this->bottomMargin + 8 * $this->lineHeight;
$iline1 = $upper - 7.5 * $this->lineHeight;
$iline2 = $iline1 - 8 * $this->lineHeight;
$iline3 = $iline2 - 1.5 * $this->lineHeight;
$iline4 = $iline3 - 1.5 * $this->lineHeight;
$iline5 = $iline4 - 3 * $this->lineHeight;
$iline6 = $iline5 - 1.5 * $this->lineHeight;
$iline7 = $lower;
$right = $this->pageWidth - $this->rightMargin;
$width = ($right - $this->leftMargin) / 5;
$icol = $this->pageWidth / 2;
$ccol = $this->cols[0] + 4;
$c2col = $ccol + 60;
$ccol2 = $icol / 2;
$mcol = $icol + 8;
$mcol2 = $this->pageWidth - $ccol2;
$cols = count($this->cols);


if ($this->pageNumber == 1) {
    $this->setRTL(true);
    // Company Logo
    $logo = company_path() . "/images/" . $this->company['coy_logo'];
    if ($this->company['coy_logo'] != '' && file_exists($logo)) {
        $this->NewLine();
        $this->AddImage($logo, $ccol, $this->row, 0, 40);
    }

    $this->NewLine();
    $this->fontSize += 8;
    $this->SetFont('aealarabiya', 'B');
    if ($this->formData['type'] == ST_CUSTCREDIT)
        $this->Text($this->leftMargin, 'إشعار دائن /  Note Credit', $right, 0, 0, 'center');
    else
        $this->Text($this->leftMargin, 'فاتورة ضريبية /  Invoice Tax', $right, 0, 0, 'center');
    $this->Font('aealarabiya');
    $this->fontSize -= 8;

    $this->NewLine(2);

    $this->rectangle($icol - 104, $this->row, $icol - $this->leftMargin + 104, 20, "F", null, array(222, 231, 236));
    $this->SetDrawColor(180, 200, 236);
    $this->LineTo($icol + 86, $this->row, $icol + 86, $this->row - 20);
    $this->LineTo($icol + 196, $this->row, $icol + 196, $this->row - 20);
    $this->LineTo($icol - 9, $this->row, $icol - 9, $this->row - 20);
    $this->NewLine(1.2);

    if ($this->formData['type'] == ST_CUSTCREDIT) {
        $this->Text($icol - 100, _("الرقم التسلسلي"), $icol - 8);
        $this->Text($icol - 5, $this->formData['document_number'], $icol + 86);
        $this->setRTL(false);
        $this->Text($this->leftMargin + 2, "Credit Note Number", $this->leftMargin + 94);
        $this->Text($this->leftMargin + 99, $this->formData['document_number'], $this->leftMargin + 180);
    } else {
        $this->Text($icol - 100, _("الرقم التسلسلي"), $icol - 8);
        $this->Text($icol - 5, $this->formData['document_number'], $icol + 86);
        $this->setRTL(false);
        $this->Text($this->leftMargin + 4, "Invoice Number", $this->leftMargin + 94);
        $this->Text($this->leftMargin + 99, $this->formData['document_number'], $this->leftMargin + 180);
    }


    $this->NewLine();
    if ($this->formData['type'] == ST_CUSTCREDIT) {
        $this->setRTL(true);
        $this->rectangle($icol - 104, $this->row, $icol - $this->leftMargin + 104, 20, "F", null, array(222, 231, 236));
        $this->SetDrawColor(180, 200, 236);
        $this->LineTo($icol + 86, $this->row, $icol + 86, $this->row - 20);
        $this->LineTo($icol + 196, $this->row, $icol + 196, $this->row - 20);
        $this->LineTo($icol - 9, $this->row, $icol - 9, $this->row - 20);
        $this->NewLine(1.2);
        $this->Text($icol - 100, _("نوع الإشعار"), $icol - 8);
        $this->Text($icol - 5, "إشعار دائن", $icol + 86);
        $this->setRTL(false);
        $this->Text($this->leftMargin + 4, "Type of Note", $this->leftMargin + 94);
        $this->Text($this->leftMargin + 99, _("CREDIT NOTE"), $this->leftMargin + 180);
        $this->row -= 7;

    }
    $this->setRTL(true);
    $this->rectangle($icol - 104, $this->row, $icol - $this->leftMargin + 104, 20, "F", null, array(222, 231, 236));
    $this->SetDrawColor(180, 200, 236);
    $this->LineTo($icol + 86, $this->row, $icol + 86, $this->row - 20);
    $this->LineTo($icol + 196, $this->row, $icol + 196, $this->row - 20);
    $this->LineTo($icol - 9, $this->row, $icol - 9, $this->row - 20);
    $this->NewLine(1.2);
    if ($this->formData['type'] == ST_CUSTCREDIT) {
        $this->Text($icol - 100, _("تاريخ اصدار الفاتورة"), $icol - 8);
        $this->Text($icol - 5, sql2date($this->formData['document_date']), $icol + 86);
        $this->setRTL(false);
        $this->Text($this->leftMargin + 4, "Issue Date", $this->leftMargin + 94);
        $this->Text($this->leftMargin + 99, sql2date($this->formData['document_date']), $this->leftMargin + 180);
    } else {
        $this->Text($icol - 100, _("تاريخ اصدار الفاتورة"), $icol - 8);
        $this->Text($icol - 5, sql2date($this->formData['document_date']), $icol + 86);
        $this->setRTL(false);
        $this->Text($this->leftMargin + 4, "Invoice Issue Date", $this->leftMargin + 94);
        $this->Text($this->leftMargin + 99, sql2date($this->formData['document_date']), $this->leftMargin + 180);
    }

    $this->row -= 7;
    $this->setRTL(true);
    $this->rectangle($icol - 104, $this->row, $icol - $this->leftMargin + 104, 20, "F", null, array(222, 231, 236));
    $this->SetDrawColor(180, 200, 236);
    $this->LineTo($icol + 86, $this->row, $icol + 86, $this->row - 20);
    $this->LineTo($icol + 196, $this->row, $icol + 196, $this->row - 20);
    $this->LineTo($icol - 9, $this->row, $icol - 9, $this->row - 20);
    $this->NewLine(1.2);
    // $delivery =get_sales_fetch_child_documents(ST_SALESORDER, $this->formData['order_']);

    $this->Text($icol - 100, _("تاريخ التوريد"), $icol - 8);
    $this->Text($icol - 5, sql2date($this->formData['document_date']), $icol + 86);
    $this->setRTL(false);
    $this->Text($this->leftMargin + 4, "Date of Supply", $this->leftMargin + 94);
    $this->Text($this->leftMargin + 99, sql2date($this->formData['document_date']), $this->leftMargin + 180);
    $this->row -= 7;

    if ($this->formData['type'] != ST_CUSTCREDIT) {
        $this->setRTL(true);
        $this->rectangle($icol - 104, $this->row, $icol - $this->leftMargin + 104, 20, "F", null, array(222, 231, 236));
        $this->SetDrawColor(180, 200, 236);
        $this->LineTo($icol + 86, $this->row, $icol + 86, $this->row - 20);
        $this->LineTo($icol + 196, $this->row, $icol + 196, $this->row - 20);
        $this->LineTo($icol - 9, $this->row, $icol - 9, $this->row - 20);
        $this->NewLine(1.2);
        $this->Text($icol - 100, _("تاريخ الاستحقاق"), $icol - 8);
        $this->Text($icol - 5, sql2date($this->formData['due_date']), $icol + 86);
        $this->setRTL(false);
        $this->Text($this->leftMargin + 4, "Due Date", $this->leftMargin + 94);
        $this->Text($this->leftMargin + 99, sql2date($this->formData['due_date']), $this->leftMargin + 180);
        $this->row -= 7;

    }
    $this->setRTL(true);
    $this->rectangle($icol - 104, $this->row, $icol - $this->leftMargin + 104, 20, "F", null, array(222, 231, 236));
    $this->SetDrawColor(180, 200, 236);
    $this->LineTo($icol + 196, $this->row, $icol + 196, $this->row - 20);
    $this->LineTo($icol - 9, $this->row, $icol - 9, $this->row - 20);
    $this->NewLine(1.2);

    $row = get_payment_terms($this->formData['payment_terms']);
    $terms = $row['terms'];
    $this->Text($icol - 100, _("شروط الدفع"), $icol - 8);
    $this->Text($icol - 5, $terms, $icol + 200, 0, 0, 'center');
    $this->setRTL(false);
    $this->Text($this->leftMargin + 4, "Payment Terms", $this->leftMargin + 94);
    if (get_company_pref('zatca_phase') == 1 && !empty($this->formData['invoice_hash'])) {
        $qr_string = $this->formData['invoice_hash'];
        $options = new QROptions([
            'outputType' => 'png',
            'eccLevel' => QRCode::ECC_L,
        ]);

        $qrCode = (new QRCode($options))->render($qr_string);
        $data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $qrCode));
        if (!file_exists(company_path() . '/qr_images')) {
            mkdir(company_path() . '/qr_images', 0777, true);
        }

        array_map('unlink', array_filter((array)glob(company_path() . '/qr_images/*')));
        file_put_contents(company_path() . '/qr_images/' . $this->formData['trans_no'] . '.png', $data);

        $qrlogo = company_path() . '/qr_images/' . $this->formData['trans_no'] . '.png';
        if (file_exists($qrlogo)) {
            $this->AddImage($qrlogo, $icol + 150, $this->row - 10, 0, 120);
        }
    } elseif (get_company_pref('zatca_phase') == 0) {
        $tax_items = get_trans_tax_details(ST_SALESINVOICE, $this->formData['trans_no']);
        $ttax = 0;
        while ($tax_item = db_fetch($tax_items)) {
            $ttax += $tax_item['amount'];
        }
        $tlvData =
            tlvEncode(1, $this->company['coy_name']) .
            tlvEncode(2, $this->company['gst_no']) .
            tlvEncode(3, $this->formData['created_at']) .
            tlvEncode(4, $this->formData['Total']) .
            tlvEncode(5, $ttax);

        $base64QR = base64_encode($tlvData);
        $options = new QROptions([
            'eccLevel' => QRCode::ECC_L,
            'outputType' => QRCode::OUTPUT_IMAGE_PNG,
            'imageBase64' => true,
            'scale' => 5
        ]);

        $qrCode = (new QRCode($options))->render($base64QR);
        $data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $qrCode));
        if (!file_exists(company_path() . '/qr_images')) {
            mkdir(company_path() . '/qr_images', 0777, true);
        }

        array_map('unlink', array_filter((array)glob(company_path() . '/qr_images/*')));
        file_put_contents(company_path() . '/qr_images/' . $this->formData['trans_no'] . '.png', $data);

        $qrlogo = company_path() . '/qr_images/' . $this->formData['trans_no'] . '.png';
        if (file_exists($qrlogo)) {
            $this->AddImage($qrlogo, $icol + 150, $this->row - 10, 0, 120);
        }

    }


    $ctr = $this->pageWidth / 2;

    $data_column_width = (($right - $this->leftMargin) / 2) - 140;
    $this->NewLine(2);
    $buyer_row = $this->row;
    // Combined Address Section with separate rows for Name, Address, and VAT Number

    $this->setRTL(false);
    $this->rectangle($this->leftMargin, $this->row, $right - $this->leftMargin, 25, "F", null, array(222, 231, 236));
    $this->LineTo($ctr, $this->row, $ctr, $this->row - 25);
    $this->setRTL(false);
    $this->row -= 15;
    $this->fontSize += 1;
    $this->Text($this->leftMargin + 4, "Seller", 100);
    $this->Text($ctr + 4, "Buyer", 100);
    $this->setRTL(true);
    $this->Text($this->leftMargin + 4, "هوية العميل", 100);
    $this->Text($ctr + 4, "هوية المورد", 100);
    $this->fontSize -= 1;

    $this->row -= 22;

// Name Row
    $this->setRTL(false);
    $this->Text($this->leftMargin + 4, "Name", 120);
    $this->Text($ctr + 4, "Name", 120);
    $this->setRTL(true);
    $this->Text($this->leftMargin + 4, "الاسم", 120);
    $this->Text($ctr + 4, "الاسم", 120);
    $this->setRTL(false);
    $old_row = $this->row;
    $this->TextWrapLines($this->leftMargin + 70, $data_column_width, get_company_pref('coy_name'), 'center');
    $this->row = $old_row;
    $this->TextWrapLines($ctr + 70, $data_column_width, $Addr1['name'], 'center');
    $this->LineTo($this->leftMargin, $this->row + 5, $right, $this->row + 5);
    $this->row -= 8;

// Address Row (each part on a new line)
    $seller_address = implode("\n", array_filter([
        get_company_pref('building_number'),
        get_company_pref('street_name'),
        get_company_pref('district'),
        get_company_pref('city_name'),
        get_company_pref('country_code'),
        get_company_pref('postal_code')
    ]));

    $buyer_address = implode("\n", array_filter([
        $Addr1['building_number'],
        $Addr1['street_name'],
        $Addr1['district'],
        $Addr1['city_name'],
        $Addr1['country_code'],
        $Addr1['postal_code']
    ]));

    $this->setRTL(false);
    $this->Text($this->leftMargin + 4, "Address", 120);
    $this->Text($ctr + 4, "Address", 120);
    $this->setRTL(true);
    $this->Text($this->leftMargin + 4, "العنوان", 120);
    $this->Text($ctr + 4, "العنوان", 120);
    $this->setRTL(false);
    $old_row = $this->row;
    $this->TextWrapLines($this->leftMargin + 70, $data_column_width, $seller_address, 'center');
    $mrow = $this->row;
    $this->row = $old_row;
    $this->TextWrapLines($ctr + 70, $data_column_width, $buyer_address, 'center');
    $mrow1 = $this->row;
    $this->row = min($mrow, $mrow1);
    $this->LineTo($this->leftMargin, $this->row + 5, $right, $this->row + 5);
    $this->row -= 8;

// VAT Number Row
    $this->setRTL(false);
    $this->Text($this->leftMargin + 4, "VAT Number", 120);
    $this->Text($ctr + 4, "VAT Number", 120);
    $this->setRTL(true);
    $this->Text($this->leftMargin + 4, "الرقم الضريبي", 120);
    $this->Text($ctr + 4, "الرقم الضريبي", 120);
    $this->setRTL(false);
    $this->TextWrap($this->leftMargin + 70, $this->row, $data_column_width, get_company_pref('gst_no'), 'center');
    $this->TextWrap($ctr + 70, $this->row, $data_column_width, $this->formData['tax_id'], 'center');

    $this->NewLine();
    $this->LineTo($this->leftMargin, $this->row + 5, $right, $this->row + 5);
    $this->row -= 8;

    $this->setRTL(false);
    $this->Text($this->leftMargin + 4, "CR Number", 120);
    $this->Text($ctr + 4, "CR Number", 120);
    $this->setRTL(true);
    $this->Text($this->leftMargin + 4, "سجل تجاري", 120);
    $this->Text($ctr + 4, "سجل تجاري", 120);
    $this->setRTL(false);
    $this->TextWrap($this->leftMargin + 70, $this->row, $data_column_width, get_company_pref('coy_no'), 'center');
    $this->TextWrap($ctr + 70, $this->row, $data_column_width, get_customer_cr_no($this->formData['debtor_ref']), 'center');

    $this->NewLine();
    $this->LineTo($this->leftMargin, $this->row + 5, $right, $this->row + 5);


    $this->LineTo($this->leftMargin, $buyer_row, $right, $buyer_row);
    $this->LineTo($this->leftMargin, $buyer_row - 25, $right, $buyer_row - 25);
    $this->LineTo($this->leftMargin, $this->row + 5, $right, $this->row + 5);
    $this->LineTo($this->leftMargin, $this->row + 5, $this->leftMargin, $buyer_row);
    $this->LineTo($right, $this->row + 5, $right, $buyer_row);
    $this->LineTo($ctr, $this->row + 5, $ctr, $buyer_row);

    $this->LineTo($this->leftMargin + 70, $this->row + 5, $this->leftMargin + 70, $buyer_row - 25);
    $this->LineTo($ctr + 70, $this->row + 5, $ctr + 70, $buyer_row - 25);
    $this->setRTL(true);
    $this->LineTo($this->leftMargin + 70, $this->row + 5, $this->leftMargin + 70, $buyer_row - 25);
    $this->LineTo($ctr + 70, $this->row + 5, $ctr + 70, $buyer_row - 25);
    $this->NewLine();
    $this->Font();
}
$this->FontSizePt = 9;
$this->setRTL(false);
$this->rectangle($this->leftMargin, $this->row, $right - $this->leftMargin, 15, "F", null, array(222, 231, 236));
$this->row -= 9;
$this->Text($this->leftMargin + 5, "Line Items", $right);
$this->setRTL(true);
$this->Text($this->leftMargin + 5, "معلومات وبيانات السلعة أو الخدمة", $right);
$this->setRTL(false);
$this->row -= 6;
$this->LineTo($this->leftMargin, $this->row, $right, $this->row);
$this->rectangle($this->leftMargin, $this->row, $right - $this->leftMargin, 50, "F", null, array(222, 231, 255));
$this->NewLine();
$this->Font('bold');
$this->setRTL(true);
$this->headers = array("وصف السلعة أو الخدمة", 'الكمية', 'سعر الوحدة', 'تخفيض', 'معدل ضريبة القيمة', 'مبلغ ضريبة القيمة', 'جمالي المبلغ غير شامل ضريبة', 'إجمالي المبلغ شامل ضريبة القيمة');
$this->setRTL(false);
$this->headers2 = array(_("Product or Service Description"), _("Quantity"), _("Unit Price"), _("Discount"), _("Vat Rate"), _("Vat Amount"), _("Subtotal Exclusive of Vat"), _("Subtotal Inclusive of Vat"));

$this->aligns = array('center', 'center', 'center', 'center', 'center', 'center', 'center', 'center');
$this->cols = array(20, 160, 205, 265, 315, 365, 425, 505, 585, 595);
$count = count($this->headers);

$old_rows = [];
for ($i = 0; $i < $count; $i++) {
    $old_row = $this->row;
    $this->TextColLines($i, $i + 1, $this->headers[$i], -2);
    $old_rows[] = $this->row;
    $this->row = $old_row;
}
$this->row = min($old_rows);

for ($i = 0; $i < $count; $i++) {
    $old_row = $this->row;
    $this->TextColLines($i, $i + 1, $this->headers2[$i], -2);
    $this->row = $old_row;
}
$this->aligns = array('left', 'center', 'right', 'center', 'center', 'right', 'right', 'right', 'right');

$this->Font();
$this->NewLine(2.5);
$temp = $this->row;
