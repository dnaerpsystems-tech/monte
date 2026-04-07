<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_SALES_DEBIT';
$path_to_root = "../..";
include($path_to_root . "/includes/db_pager.inc");
include($path_to_root . "/includes/session.inc");

include($path_to_root . "/sales/includes/sales_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(900, 600);
if (user_use_date_picker())
    $js .= get_js_date_picker();
page(_($help_context = "Search All Invoices"), false, false, "", $js);

if (isset($_GET['selected_customer'])) {
    $_POST['customer_id'] = $_GET['selected_customer'];
} elseif (isset($_POST['selected_customer'])) {
    $_POST['customer_id'] = $_POST['selected_customer'];
}



//-----------------------------------------------------------------------------------

start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();
ref_cells(_("#:"), 'InvoiceNumber', '', null, '', true);
date_cells(_("from:"), 'InvoiceAfterDate', '', null, -user_transaction_days());
date_cells(_("to:"), 'InvoiceToDate', '', null, 1);
end_row();

end_table();
start_table(TABLESTYLE_NOBORDER);
start_row();

customer_list_cells(_("Select a customer: "), 'customer_id', null, true, true);

submit_cells('SearchOrders', _("Search"), '', _('Select documents'), 'default');


end_row();

end_table(1);
//---------------------------------------------------------------------------------------------

function trans_view($trans, $trans_no)
{
    return get_customer_trans_view_str(ST_SALESINVOICE, $trans['trans_no']);
}


function debit_link($row)
{
    return  pager_link(_('Create Debit Note'), "/sales/customer_debit_note.php?InvoiceNumber="
        . $row['trans_no'], ICON_DOC);
}

function invoice_type($row)
{
    if ($row['type'] == ST_SALESINVOICE || $row['type'] == ST_CUSTCREDIT) {
        return $row['invoice_type'] == 1 ? _("Standard") : _("Simplified");
    }
    return '';
}

function check_overdue($row)
{
    return date1_greater_date2(Today(), sql2date($row["due_date"]));
}

//------------------------------------------------------------------------------------------------
$sql = get_sql_for_sales_invoices_view(get_post('InvoiceAfterDate'), get_post('InvoiceToDate'), get_post('customer_id'),
     get_post('InvoiceNumber'));

$cols = array(
    _("Invoice #") => array('fun' => 'trans_view', 'align' => 'right'),
    _("Customer"),
    'branch_code' => 'skip',
    _("Branch") => array('ord' => ''),
    _("Reference"),
    _("Invoice Date") => array('type' => 'date', 'ord' => ''),
    _("Due By") => 'date',
    _("Invoice Total") => array('type' => 'amount', 'ord' => ''),
    _("Currency") => array('align' => 'center'),
    _("Invoice Type") => array('fun' => 'invoice_type'),
    array('insert' => true, 'fun' => 'debit_link'),
);

$table =& new_db_pager('invoices_tbl', $sql, $cols);
$table->set_marker('check_overdue', _("Marked items are overdue."));

//$table->width = "92%";

display_db_pager($table);

end_form();
end_page();

