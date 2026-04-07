<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_SALES_ZATCA_TRANS_VIEW';
$path_to_root = "../..";

include_once($path_to_root . "/sales/includes/cart_class.inc");
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/sales/includes/sales_ui.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(900, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();
page(_($help_context = "Zatca Transactions"), isset($_GET['customer_id']), false, "", $js);

//------------------------------------------------------------------------------------------------

function systype_name($dummy, $type)
{
    global $systypes_array;

    return $systypes_array[$type];
}


function trans_view($trans)
{
    return get_trans_view_str($trans["type"], $trans["trans_no"]);
}


function gl_view($row)
{
    return get_gl_view_str($row["type"], $row["trans_no"]);
}

function fmt_amount($row)
{
    $value =
        $row['type'] == ST_CUSTCREDIT || $row['type'] == ST_CUSTPAYMENT || $row['type'] == ST_BANKDEPOSIT ? -$row["TotalAmount"] : $row["TotalAmount"];
    return price_format($value);
}


function invoice_type($row)
{
    if ($row['type'] == ST_SALESINVOICE || $row['type'] == ST_CUSTCREDIT) {
        return $row['invoice_type'] == 1 ? _("Standard") : _("Simplified");
    }
    return '';
}


function invoice_status($row)
{
    if ($row['type'] == ST_SALESINVOICE || $row['type'] == ST_CUSTCREDIT) {
        if ($row['invoice_hash']) {
            return $row['invoice_type'] == 1 ? _("CLEARED") : _("REPORTED");
        } else {
            return _("PENDING");
        }
    }
    return '';
}

function edit_link($row)
{
    global $page_nested;

    $str = '';
    if ($page_nested)
        return '';
    if (get_company_pref('enable_zatca') && get_company_pref('zatca_phase') == 1 && ($row['type'] == ST_CUSTCREDIT || $row['type'] == ST_SALESINVOICE)) {
        return '';
    } else {
        return $row['type'] == ST_CUSTCREDIT && $row['order_'] ? '' :    // allow  only free hand credit notes edition
            trans_editor_link($row['type'], $row['trans_no']);
    }

}


function zatca_report($row)
{
    if (get_company_pref('enable_zatca') && get_company_pref('zatca_phase') == 1 && ($row['type'] == ST_CUSTCREDIT || $row['type'] == ST_SALESINVOICE)) {
        if (!$row['invoice_hash']) {
            if ($row['invoice_type'] == 1) {
                return button('Report_' . $row['type'] . "_" . $row['trans_no'], _("Clear Transaction with Zatca"), _("Clear Transaction with Zatca"), ICON_REPORT, 'default');
            } else {
                return button('Report_' . $row['type'] . "_" . $row['trans_no'], _("Report Transaction to Zatca"), _("Report Transaction to Zatca"), ICON_REPORT, 'default');
            }
        }
    }
    return '';
}

$report_info = find_submit('Report', false);
if ($report_info != ALL_TEXT) {
    if (preg_match('/^_(\d+)_(\d+)$/', $report_info, $matches)) {
        $trans_type = $matches[1];
        $trans_no = $matches[2];
        $cart = new Cart($trans_type, $trans_no);
        $z_errors = $cart->report($trans_no, $cart->invoice_type);
        if ($z_errors) {
            display_error($z_errors);
        }
    }
}


function prt_link($row)
{
    if ($row['type'] == ST_CUSTPAYMENT || $row['type'] == ST_BANKDEPOSIT)
        return print_document_link($row['trans_no'] . "-" . $row['type'], _("Print Receipt"), true, ST_CUSTPAYMENT, ICON_PRINT);
    elseif ($row['type'] == ST_BANKPAYMENT) // bank payment printout not defined yet.
        return '';
    else {
        if (get_company_pref('enable_zatca') && get_company_pref('zatca_phase') == 1 && ($row['type'] == ST_CUSTCREDIT || $row['type'] == ST_SALESINVOICE)) {
            if (!$row['invoice_hash'] && $row['invoice_type'] == 1) {
                return '';
            } else {
                return print_document_link($row['trans_no'] . "-" . $row['type'], _("Print"), true, $row['type'], ICON_PRINT);
            }
        } else {
            return print_document_link($row['trans_no'] . "-" . $row['type'], _("Print"), true, $row['type'], ICON_PRINT);
        }

    }
}


//------------------------------------------------------------------------------------------------

function display_customer_summary($customer_record)
{
    $past1 = get_company_pref('past_due_days');
    $past2 = 2 * $past1;
    if ($customer_record["dissallow_invoices"] != 0) {
        echo "<center><font color=red size=4><b>" . _("CUSTOMER ACCOUNT IS ON HOLD") . "</font></b></center>";
    }

    $nowdue = "1-" . $past1 . " " . _('Days');
    $pastdue1 = $past1 + 1 . "-" . $past2 . " " . _('Days');
    $pastdue2 = _('Over') . " customer_zatca_inquiry.php" . $past2 . " " . _('Days');

    start_table(TABLESTYLE, "width='80%'");
    $th = array(_("Currency"), _("Terms"), _("Current"), $nowdue,
        $pastdue1, $pastdue2, _("Total Balance"));
    table_header($th);

    start_row();
    label_cell($customer_record["curr_code"]);
    label_cell($customer_record["terms"]);
    amount_cell($customer_record["Balance"] - $customer_record["Due"]);
    amount_cell($customer_record["Due"] - $customer_record["Overdue1"]);
    amount_cell($customer_record["Overdue1"] - $customer_record["Overdue2"]);
    amount_cell($customer_record["Overdue2"]);
    amount_cell($customer_record["Balance"]);
    end_row();

    end_table();
}

if (isset($_GET['customer_id'])) {
    $_POST['customer_id'] = $_GET['customer_id'];
}

//------------------------------------------------------------------------------------------------

start_form();

if (!isset($_POST['customer_id']))
    $_POST['customer_id'] = get_global_customer();

start_table(TABLESTYLE_NOBORDER);
start_row();

customer_list_cells(_("Select a customer: "), 'customer_id', null, true, true, false, true);

zatca_trans_type_list_cells(null, 'filterType', null, true, true);

zatca_invoice_type_list_cells(null, 'invoice_type', null, _("All"),true);

zatca_status_list_cells(null,'z_status',_("All"),true);

date_cells(_("From:"), 'TransAfterDate', '', null, -1);
date_cells(_("To:"), 'TransToDate', '', null);

check_cells(_("Zero values"), 'show_voided');

submit_cells('RefreshInquiry', _("Search"), '', _('Refresh Inquiry'), 'default');
end_row();
end_table(1);

start_table(TABLESTYLE_NOBORDER);
start_row();
submit_center('ReportBatch', _("Batch Report To Zatca"), true, _('Batch Report To Zatca'), 'default process');
end_row();
end_table();


set_global_customer($_POST['customer_id']);

//------------------------------------------------------------------------------------------------

div_start('totals_tbl');
if ($_POST['customer_id'] != "" && $_POST['customer_id'] != ALL_TEXT) {
    $customer_record = get_customer_details(get_post('customer_id'), get_post('TransToDate'));
    display_customer_summary($customer_record);
    echo "<br>";
}
div_end();

if (get_post('RefreshInquiry') || list_updated('filterType')) {
    $Ajax->activate('_page_body');
}

if (get_post('ReportBatch')) {
    $trans = get_unreported_transactions(get_post('TransAfterDate'), get_post('TransToDate'),
        get_post('customer_id'), get_post('filterType'), check_value('show_voided'), get_post('invoice_type'));
    $z_errors = array();
    while ($tran = db_fetch($trans)) {
        $cart = new Cart($tran['type'], $tran['trans_no']);
        $z_errors[] = $cart->report($tran['trans_no'], $cart->invoice_type);
    }
    if (count($z_errors)) {
        foreach ($z_errors as $err) {
            display_error($err);
        }
    }
    $Ajax->activate('_page_body');
}


//------------------------------------------------------------------------------------------------
$sql = get_sql_for_customer_zatca_trans_inquiry(get_post('TransAfterDate'), get_post('TransToDate'),
    get_post('customer_id'), get_post('filterType'), check_value('show_voided'), get_post('invoice_type'), get_post('z_status'));

//------------------------------------------------------------------------------------------------
//db_query("set @bal:=0");

$cols = array(
    _("Type") => array('fun' => 'systype_name', 'ord' => ''),
    _("#") => array('fun' => 'trans_view', 'ord' => '', 'align' => 'right'),
    _("Reference"),
    _("Date") => array('name' => 'tran_date', 'type' => 'date', 'ord' => 'desc'),
    _("Customer") => array('ord' => ''),
    _("Branch") => array('ord' => ''),
    _("Currency") => array('align' => 'center'),
    _("Amount") => array('align' => 'right', 'fun' => 'fmt_amount'),
);

if (get_company_pref('enable_zatca') && get_company_pref('zatca_phase') == 1) {
    $cols [_("Invoice Type")] = array('fun' => 'invoice_type', 'align' => 'center');
    $cols [_("Status")] = array('fun' => 'invoice_status', 'align' => 'center');
    $cols [] = array('insert' => true, 'fun' => 'zatca_report');
}

$cols [] = array('insert' => true, 'fun' => 'gl_view');
$cols [] = array('insert' => true, 'fun' => 'prt_link');

if ($_POST['customer_id'] != ALL_TEXT) {
    $cols[_("Customer")] = 'skip';
    $cols[_("Currency")] = 'skip';
}
if ($_POST['filterType'] != '2')
    $cols[_("Balance")] = 'skip';

$table =& new_db_pager('trans_tbl', $sql, $cols);

$table->width = "85%";

display_db_pager($table);

end_form();
end_page();
