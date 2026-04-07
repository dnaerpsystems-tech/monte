<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
//---------------------------------------------------------------------------
//
//	Entry/Modify Sales Invoice against single delivery
//	Entry/Modify Batch Sales Invoice against batch of deliveries
//
$page_security = 'SA_SALES_DEBIT';
$path_to_root = "..";


include_once($path_to_root . "/sales/includes/cart_class.inc");
include_once($path_to_root . "/includes/approval_class.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");
include_once($path_to_root . "/sales/includes/sales_ui.inc");
include_once($path_to_root . "/sales/includes/ui/sales_order_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");
include_once($path_to_root . "/taxes/tax_calc.inc");
include_once($path_to_root . "/admin/db/shipping_db.inc");
include_once($path_to_root . "/sales/includes/db/sales_types_db.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");
include_once($path_to_root . '/includes/ui/import_export.inc');
include_once($path_to_root . "/includes/db/approval_db.inc");

$js = "";
if ($SysPrefs->use_popup_windows) {
    $js .= get_js_open_window(900, 500);
}
if (user_use_date_picker()) {
    $js .= get_js_date_picker();
}

if (isset($_GET['InvoiceNumber'])) {
    $_SESSION['page_title'] = _($help_context = "Issue an Debit Note for Invoice");
} elseif (isset($_GET['approvalTrans'])) {
    $help_context = 'Modifying Draft';
    $_SESSION['page_title'] = sprintf(_("Modifying Draft # %d"), $_GET['approvalTrans']);
}

page($_SESSION['page_title'], false, false, "", $js);

//-----------------------------------------------------------------------------
if (!isset($_SESSION['approval']))
    $_SESSION['approval'] = new Approval($_SESSION['wa_current_user']->access);

if (isset($_GET['approvalTrans'])) {
    $trans = get_transaction($_GET['approvalTrans']);

    if ($trans['inactive'] == 1) {
        display_note(_('The selected transaction has been settled.'));
        display_footer_exit();
    }
}

check_edit_conflicts(get_post('cart_id'));

$zatca_errors = zatca_company_check();
if (get_company_pref('enable_zatca') && count($zatca_errors) > 0) {
    display_error(_("You have enabled zatca invoicing. Fix the following errors"));
    foreach ($zatca_errors as $error) {
        display_error($error);
    }
    display_footer_exit();
}

if (isset($_GET['AddedDI'])) {

    $invoice = $_GET['AddedDI'];
    $errors = $_GET['errors'];
    if ($errors) {
        display_error(_("Not Reported/Cleared to Zatca"));
        display_error($errors);
    }

    display_notification_centered(sprintf(_("Invoice # %d has been entered."), $invoice));

    submenu_view(_("&View This Invoice"), ST_SALESINVOICE, $invoice);

    submenu_print(_("&Print Sales Invoice"), ST_SALESINVOICE, $invoice . "-" . ST_SALESINVOICE, 'prtopt');
    submenu_print(_("&Email Sales Invoice"), ST_SALESINVOICE, $invoice . "-" . ST_SALESINVOICE, null, 1);
    set_focus('prtopt');

    $row = db_fetch(get_allocatable_from_cust_transactions(null, $invoice, ST_SALESINVOICE));
    if ($row !== false)
        submenu_print(_("Print &Receipt"), $row['type'], $row['trans_no'] . "-" . $row['type'], 'prtopt');

    display_note(get_gl_view_str(ST_SALESINVOICE, $invoice, _("View the GL &Journal Entries for this Invoice")), 0, 1);

    if ((isset($_GET['Type']) && $_GET['Type'] == 1))
        submenu_option(_("Enter a &New Template Invoice"),
            "/sales/inquiry/sales_orders_view.php?InvoiceTemplates=Yes");
    else
        submenu_option(_("Enter a &New Direct Invoice"),
            "/sales/sales_order_entry.php?NewInvoice=0");

    if ($row === false)
        submenu_option(_("Entry &customer payment for this invoice"), "/sales/customer_payments.php?SInvoice=" . $invoice);

    submenu_option(_("Add an Attachment"), "/admin/attachments.php?filterType=" . ST_SALESINVOICE . "&trans_no=$invoice");

    display_footer_exit();

} elseif (isset($_GET['AddedDraft']) && isset($_GET['Type'])) {
    $draft = $_GET['AddedDraft'];
    $type = $_GET['Type'];
    $link = _('View this Invoice');
    if ($type == ST_CUSTDELIVERY)
        $link = _('View this Delivery');

    display_notification(_('Transaction has been saved to approval list'));

    display_note(viewer_link($link, "includes/transaction_view.php?Type=" . $type . "&ID=" . $draft, 'viewlink'), 0, 1);

    display_footer_exit();
} elseif (isset($_GET['UpdatedDraft']) && isset($_GET['Type'])) {
    $draft = $_GET['UpdatedDraft'];
    $type = $_GET['Type'];
    display_notification(_('The draft has been updated'));

    display_note(viewer_link(_('View this Invoice'), "includes/transaction_view.php?Type=" . $type . "&ID=" . $draft, 'viewlink'), 0, 1);

    display_footer_exit();
}

function copy_to_cart()
{
    $cart = &$_SESSION['Items'];

    $cart->reference = $_POST['ref'];

    $cart->Comments = $_POST['Comments'];

    $cart->document_date = $_POST['OrderDate'];

    $newpayment = false;

    if (isset($_POST['payment']) && ($cart->payment != $_POST['payment'])) {
        $cart->payment = $_POST['payment'];
        $cart->payment_terms = get_payment_terms($_POST['payment']);
        $newpayment = true;
    }
    if ($cart->payment_terms['cash_sale']) {
        if ($newpayment) {
            $cart->due_date = $cart->document_date;
            $cart->phone = $cart->cust_ref = $cart->delivery_address = '';
            $cart->ship_via = 0;
            $cart->deliver_to = '';
            $cart->prep_amount = 0;
        }
    } else {
        $cart->due_date = $_POST['delivery_date'];
        $cart->cust_ref = $_POST['cust_ref'];
        $cart->deliver_to = $_POST['deliver_to'];
        $cart->delivery_address = $_POST['delivery_address'];
        $cart->phone = $_POST['phone'];
        $cart->ship_via = $_POST['ship_via'];
        if (!$cart->trans_no || ($cart->trans_type == ST_SALESORDER && !$cart->is_started()))
            $cart->prep_amount = input_num('prep_amount', 0);
    }
    $cart->Location = $_POST['Location'];
    $cart->freight_cost = input_num('freight_cost');
    if (isset($_POST['email']))
        $cart->email = $_POST['email'];
    else
        $cart->email = '';
    $cart->customer_id = $_POST['customer_id'];
    $cart->Branch = $_POST['branch_id'];
    $cart->sales_type = $_POST['sales_type'];


    $cart->dimension_id = $_POST['dimension_id'];
    $cart->dimension2_id = $_POST['dimension2_id'];
    $cart->invoice_type = $_POST['invoice_type'];

    $cart->ex_rate = input_num('_ex_rate', null);
}

//-----------------------------------------------------------------------------

function copy_from_cart()
{
    $cart = &$_SESSION['Items'];
    $_POST['ref'] = $cart->reference;
    $_POST['Comments'] = $cart->Comments;

    $_POST['OrderDate'] = $cart->document_date;
    $_POST['delivery_date'] = $cart->due_date;
    $_POST['cust_ref'] = $cart->cust_ref;
    $_POST['freight_cost'] = price_format($cart->freight_cost);

    $_POST['deliver_to'] = $cart->deliver_to;
    $_POST['delivery_address'] = $cart->delivery_address;
    $_POST['phone'] = $cart->phone;
    $_POST['Location'] = $cart->Location;
    $_POST['ship_via'] = $cart->ship_via;

    $_POST['customer_id'] = $cart->customer_id;

    $_POST['branch_id'] = $cart->Branch;
    $_POST['sales_type'] = $cart->sales_type;
    $_POST['prep_amount'] = price_format($cart->prep_amount);
    // POS
    $_POST['payment'] = $cart->payment;

    $_POST['dimension_id'] = $cart->dimension_id;
    $_POST['dimension2_id'] = $cart->dimension2_id;
    $_POST['invoice_type'] = $cart->invoice_type;

    $_POST['cart_id'] = $cart->cart_id;
    $_POST['_ex_rate'] = $cart->ex_rate;
}

function copy_trans_to_cart($trans_id, $trans_obj)
{
    $trans_obj = (array)mb_unserialize(html_entity_decode($trans_obj));
    $cart = &$_SESSION['Items'];
    $cart->approve_trans_id = $trans_id;
    $cart->reference = $trans_obj['reference'];
    $cart->Comments = $trans_obj['Comments'];
    $cart->document_date = $trans_obj['document_date'];
    $newpayment = false;

    if (isset($trans_obj['payment']) && ($cart->payment != $trans_obj['payment'])) {
        $cart->payment = $trans_obj['payment'];
        $cart->payment_terms = get_payment_terms($trans_obj['payment']);
        $newpayment = true;
    }
    if ($cart->payment_terms['cash_sale']) {
        if ($newpayment) {
            $cart->due_date = $cart->document_date;
            $cart->phone = $cart->cust_ref = $cart->delivery_address = '';
            $cart->ship_via = 0;
            $cart->deliver_to = '';
            $cart->prep_amount = 0;
        }
    } else {
        $cart->due_date = $trans_obj['due_date'];
        $cart->cust_ref = $trans_obj['cust_ref'];
        $cart->deliver_to = $trans_obj['deliver_to'];
        $cart->delivery_address = $trans_obj['delivery_address'];
        $cart->phone = $trans_obj['phone'];
        $cart->ship_via = $trans_obj['ship_via'];
        if (!$cart->trans_no || ($cart->trans_type == ST_SALESORDER && !$cart->is_started()))
            $cart->prep_amount = input_num('prep_amount', 0);
    }
    $cart->Location = $trans_obj['Location'];
    $cart->freight_cost = input_num('freight_cost');
    if (isset($trans_obj['email']))
        $cart->email = $trans_obj['email'];
    else
        $cart->email = '';
    $cart->customer_id = $trans_obj['customer_id'];
    $cart->customer_name = $trans_obj['customer_name'];
    $cart->Branch = $trans_obj['Branch'];
    $cart->sales_type = $trans_obj['sales_type'];
    $cart->sales_type_name = $trans_obj['sales_type_name'];


    $cart->dimension_id = $trans_obj['dimension_id'];
    $cart->dimension2_id = $trans_obj['dimension2_id'];
    $cart->invoice_type = $trans_obj['invoice_type'];
    $cart->is_debit_note = $trans_obj['is_debit_note'];

    $cart->ex_rate = input_num('_ex_rate', null);

    $cart->line_items = $trans_obj['line_items'];
    copy_from_cart();
}

//-----------------------------------------------------------------------------

if (isset($_GET['approvalTrans'])) {
    $trans = get_transaction($_GET['approvalTrans']);
    $trans_obj = (array)mb_unserialize(html_entity_decode($trans['transaction']));
    $src_inv = array_key_first($trans_obj['src_docs']);
    processing_start();
    $_SESSION['Items'] = new Cart(ST_CUSTDELIVERY, array($src_inv), true);
    copy_from_cart();
    copy_trans_to_cart($_GET['approvalTrans'], $trans['transaction']);
} elseif ((isset($_GET['InvoiceNumber']) && ($_GET['InvoiceNumber'] > 0))) {
global $Refs;
    processing_start();

    $src = array($_GET['InvoiceNumber']);
    /*read in all the selected deliveries into the Items cart  */
    $in = new Cart(ST_SALESINVOICE, $src);
    $in->trans_no = 0;
    $in->order_no = 0;
    $in->src_docs = array();
    $in->is_debit_note = $_GET['InvoiceNumber'];
    $in->invoice_id =$_GET['InvoiceNumber'];
    $in->reference_invoice_date = $in->document_date;
    $in->line_items = array();
    $in->reference = $Refs->get_next(ST_SALESINVOICE, null, array('date' => Today(), 'customer' => $in->customer_id));
    $_SESSION['Items'] = $in;
    $cust = get_customer($_SESSION['Items']->customer_id);
    $_SESSION['Items']->invoice_type = $cust['default_invoice_type'];
    copy_from_cart();

} elseif (!processing_active()) {
    /* This page can only be called with a delivery for invoicing or invoice no for edit */
    display_error(_("This page can only be opened after invoice selection. Please select invoice to debiting first."));

    hyperlink_no_params("$path_to_root/sales/inquiry/sales_invoices_view.php", _("Select Invoice to Debit"));

    end_page();
    exit;
}

function line_start_focus()
{
    global $Ajax;

    $Ajax->activate('items_table');
    set_focus('_stock_id_edit');
}

//--------------------------------------------------------------------------------
function can_process()
{

    global $Refs, $SysPrefs;

    copy_to_cart();

    if (!get_post('customer_id')) {
        display_error(_("There is no customer selected."));
        set_focus('customer_id');
        return false;
    }

    if (!get_post('branch_id')) {
        display_error(_("This customer has no branch defined."));
        set_focus('branch_id');
        return false;
    }

    if (!is_date($_POST['OrderDate'])) {
        display_error(_("The entered date is invalid."));
        set_focus('OrderDate');
        return false;
    }
    if ($_SESSION['Items']->trans_type != ST_SALESORDER && $_SESSION['Items']->trans_type != ST_SALESQUOTE && !is_date_in_fiscalyear($_POST['OrderDate'])) {
        display_error(_("The entered date is out of fiscal year or is closed for further data entry."));
        set_focus('OrderDate');
        return false;
    }
    if (count($_SESSION['Items']->line_items) == 0) {
        display_error(_("You must enter at least one non empty item line."));
        set_focus('AddItem');
        return false;
    }
    if (!$SysPrefs->allow_negative_stock() && ($low_stock = $_SESSION['Items']->check_qoh())) {
        display_error(_("This document cannot be processed because there is insufficient quantity for items marked."));
        return false;
    }
    if ($_SESSION['Items']->payment_terms['cash_sale'] == 0) {
        if (!$_SESSION['Items']->is_started() && ($_SESSION['Items']->payment_terms['days_before_due'] == -1) && ((input_num('prep_amount') <= 0) ||
                input_num('prep_amount') > $_SESSION['Items']->get_trans_total())) {
            display_error(_("Pre-payment required have to be positive and less than total amount."));
            set_focus('prep_amount');
            return false;
        }
        if (strlen($_POST['deliver_to']) <= 1) {
            display_error(_("You must enter the person or company to whom delivery should be made to."));
            set_focus('deliver_to');
            return false;
        }

        if ($_SESSION['Items']->trans_type != ST_SALESQUOTE && strlen($_POST['delivery_address']) <= 1) {
            display_error(_("You should enter the street address in the box provided. Orders cannot be accepted without a valid street address."));
            set_focus('delivery_address');
            return false;
        }

        if ($_POST['freight_cost'] == "")
            $_POST['freight_cost'] = price_format(0);

        if (!check_num('freight_cost', 0)) {
            display_error(_("The shipping cost entered is expected to be numeric."));
            set_focus('freight_cost');
            return false;
        }
        if (!is_date($_POST['delivery_date'])) {
            if ($_SESSION['Items']->trans_type == ST_SALESQUOTE)
                display_error(_("The Valid date is invalid."));
            else
                display_error(_("The delivery date is invalid."));
            set_focus('delivery_date');
            return false;
        }
        if (date1_greater_date2($_POST['OrderDate'], $_POST['delivery_date'])) {
            if ($_SESSION['Items']->trans_type == ST_SALESQUOTE)
                display_error(_("The requested valid date is before the date of the quotation."));
            else
                display_error(_("The requested delivery date is before the date of the order."));
            set_focus('delivery_date');
            return false;
        }
    } else {
        if (!db_has_cash_accounts()) {
            display_error(_("You need to define a cash account for your Sales Point."));
            return false;
        }
    }
    if (!$Refs->is_valid($_POST['ref'], $_SESSION['Items']->trans_type)) {
        display_error(_("You must enter a reference."));
        set_focus('ref');
        return false;
    }
    if (!db_has_currency_rates($_SESSION['Items']->customer_currency, $_POST['OrderDate']))
        return false;

    if ($_SESSION['Items']->get_items_total() < 0) {
        display_error("Invoice total amount cannot be less than zero.");
        return false;
    }
    if ($_SESSION['Items']->trans_type != ST_SALESQUOTE && $_SESSION['Items']->trans_type != ST_SALESORDER && get_company_pref('mandatory_dime_1') == 1 && empty($_POST['dimension_id'])) {
        display_error("You have to select a Dimension 1");
        set_focus('dimension_id');
        return false;
    }
    if ($_SESSION['Items']->trans_type != ST_SALESQUOTE && $_SESSION['Items']->trans_type != ST_SALESORDER && get_company_pref('mandatory_dime_2') == 1 && empty($_POST['dimension2_id'])) {
        display_error("You have to select a Dimension 2");
        set_focus('dimension2_id');
        return false;
    }
    $zatca_cust_errors = zatca_customer_check($_POST['customer_id'], $_POST['branch_id']);
    if (get_company_pref('enable_zatca') && count($zatca_cust_errors) > 0) {
        display_error(_("You have enabled zatca invoicing. Fix the following errors"));
        foreach ($zatca_cust_errors as $error) {
            display_error($error);
        }
        return false;
    }
    $taxes = $_SESSION['Items']->get_taxes();
    $t_count = 0;
    $tax_errors = array();
    foreach ($taxes as $tax_key => $tax) {
        if ($tax_key == 'exempt' || $tax['Value'] == 0)
            continue;
        $t_count++;

        if ($t_count > 1)
            $tax_errors[] = _("This invoice have more than one tax.");
        if ($tax['rate'] != 15)
            $tax_errors[] = _("This invoice tax rate must be 15%.");
    }
    if (get_company_pref('enable_zatca') && count($tax_errors) > 0) {
        foreach ($tax_errors as $error) {
            display_error($error);
        }
        return false;
    }
    if ($_SESSION['Items']->payment_terms['cash_sale'] &&
        ($_SESSION['Items']->trans_type == ST_CUSTDELIVERY || $_SESSION['Items']->trans_type == ST_SALESINVOICE))
        $_SESSION['Items']->due_date = $_SESSION['Items']->document_date;
    return true;

}

//-----------------------------------------------------------------------------

if (isset($_POST['update'])) {
    copy_to_cart();
    $Ajax->activate('_page_body');
}
if (isset($_POST['_OrderDate_changed'])) {
    $_POST['due_date'] = get_invoice_duedate($_SESSION['Items']->payment, $_POST['OrderDate']);
    $Ajax->activate('due_date');
}

function check_item_data()
{
    global $SysPrefs;

    $is_inventory_item = is_inventory_item(get_post('stock_id'));
    if (!get_post('stock_id_text', true)) {
        display_error(_("Item description cannot be empty."));
        set_focus('stock_id_edit');
        return false;
    } elseif (!check_num('qty', 0) || !check_num('Disc', 0, 100)) {
        display_error(_("The item could not be updated because you are attempting to set the quantity ordered to less than 0, or the discount percent to more than 100."));
        set_focus('qty');
        return false;
    } elseif (!check_num('price', 0) && (!$SysPrefs->allow_negative_prices() || $is_inventory_item)) {
        display_error(_("Price for inventory item must be entered and can not be less than 0"));
        set_focus('price');
        return false;
    } elseif (isset($_POST['LineNo']) && isset($_SESSION['Items']->line_items[$_POST['LineNo']])
        && !check_num('qty', $_SESSION['Items']->line_items[$_POST['LineNo']]->qty_done)) {

        set_focus('qty');
        display_error(_("You attempting to make the quantity ordered a quantity less than has already been delivered. The quantity delivered cannot be modified retrospectively."));
        return false;
    }

    $cost_home = get_unit_cost(get_post('stock_id')); // Added 2011-03-27 Joe Hunt
    $cost = $cost_home / get_exchange_rate_from_home_currency($_SESSION['Items']->customer_currency, $_SESSION['Items']->document_date);
    if (input_num('price') < $cost) {
        $dec = user_price_dec();
        $curr = $_SESSION['Items']->customer_currency;
        $price = number_format2(input_num('price'), $dec);
        if ($cost_home == $cost)
            $std_cost = number_format2($cost_home, $dec);
        else {
            $price = $curr . " " . $price;
            $std_cost = $curr . " " . number_format2($cost, $dec);
        }
        display_warning(sprintf(_("Price %s is below Standard Cost %s"), $price, $std_cost));
    }
    return true;
}

//--------------------------------------------------------------------------------

function handle_update_item()
{
    if ($_POST['UpdateItem'] != '' && check_item_data()) {
        $_SESSION['Items']->update_cart_item($_POST['LineNo'],
            input_num('qty'), input_num('price'),
            input_num('Disc') / 100, $_POST['item_description']);
    }
    page_modified();
    line_start_focus();
}

//--------------------------------------------------------------------------------

function handle_delete_item($line_no)
{
    if ($_SESSION['Items']->some_already_delivered($line_no) == 0) {
        $_SESSION['Items']->remove_from_cart($line_no);
    } else {
        display_error(_("This item cannot be deleted because some of it has already been delivered."));
    }
    line_start_focus();
}

//--------------------------------------------------------------------------------

function handle_new_item()
{

    if (!check_item_data()) {
        return;
    }
    add_to_order($_SESSION['Items'], get_post('stock_id'), input_num('qty'),
        input_num('price'), input_num('Disc') / 100, get_post('stock_id_text'));

    unset($_POST['_stock_id_edit'], $_POST['stock_id']);
    page_modified();
    line_start_focus();
}

//--------------------------------------------------------------------------------

function handle_cancel_order()
{
    global $path_to_root, $Ajax;
    display_notification(_("Direct invoice entry has been cancelled as requested."), 1);
    submenu_option(_("Enter a New Sales Invoice"), "/sales/sales_order_entry.php?NewInvoice=1");
    processing_end();
    display_footer_exit();
}
if (isset($_POST['CancelOrder']))
    handle_cancel_order();

$id = find_submit('Delete');
if ($id != -1)
    handle_delete_item($id);

if (isset($_POST['UpdateItem']))
    handle_update_item();

if (isset($_POST['AddItem']))
    handle_new_item();

if (isset($_POST['CancelItemChanges'])) {
    line_start_focus();
}

if (isset($_POST['ProcessOrder']) && can_process()) {
    global $Ajax, $messages, $Refs;
    $modified = ($_SESSION['Items']->trans_no != 0);
    $so_type = $_SESSION['Items']->so_type;
    if (!allow_direct_transaction() && approval_required($_SESSION['Items']->trans_type)) {
        save_transaction($_SESSION['Items']->trans_type, $_SESSION["wa_current_user"]->user, Today(), $_SESSION['Items'], PT_CUSTOMER, $_POST['customer_id'], $_SESSION['Items']->fixed_asset);
        $draft_id = db_insert_id();
        $user_level = $_SESSION['approval']->getLevel($_SESSION['Items']->trans_type);
        approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, max($user_level, 0), $_POST['Comments']);
        add_attachment_to_trans(ST_DRAFT, $draft_id, $_SESSION['Items']->trans_type, get_customer_name($_POST['customer_id']));
        $Ajax->activate('_page_body');
    } else {
        $debit_invoice = $_SESSION['Items']->is_debit_note;
        $invoice_id = $_SESSION['Items']->invoice_id;
        $reference_invoice_date = $_SESSION['Items']->reference_invoice_date;
        $ret = $_SESSION['Items']->write(1);
        if ($ret == -1) {
            display_error(_("The entered reference is already in use."));
            $ref = $Refs->get_next($_SESSION['Items']->trans_type, null, array('date' => Today()));
            if ($ref != $_SESSION['Items']->reference) {
                unset($_POST['ref']); // force refresh reference
                display_error(_("The reference number field has been increased. Please save the document again."));
            }
            set_focus('ref');
        } else {
            if (count($messages)) { // abort on failure or error messages are lost
                $Ajax->activate('_page_body');
                display_footer_exit();
            }
            $trans_no = key($_SESSION['Items']->trans_no);
            $trans_type = $_SESSION['Items']->trans_type;
            $_SESSION['Items']->is_debit_note = $debit_invoice;
            $_SESSION['Items']->invoice_id = $invoice_id;
            $_SESSION['Items']->reference_invoice_date = $reference_invoice_date;
            update_invoice_as_debit_note($trans_no,$debit_invoice);
            add_attachment_to_trans($trans_type, $trans_no, $trans_type, get_customer_name($_POST['customer_id']));
            new_doc_date($_SESSION['Items']->document_date);
            $z_errors = $_SESSION['Items']->report($trans_no,$_POST['invoice_type']);
            processing_end();
            meta_forward($_SERVER['PHP_SELF'], "AddedDI=$trans_no&Type=$so_type&errors=$z_errors");
        }
    }
}

//-----------------------------------------------------------------------------

if (isset($_POST['update_draft_order']) && check_data()) {
    copy_to_cart();
    $draft_id = $_SESSION['Items']->approve_trans_id;
    update_transaction($draft_id, $_SESSION['Items']);
    $user_level = $_SESSION['approval']->getLevel($_SESSION['Items']->trans_type);
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, $user_level > 0 ? $user_level - 1 : 0, $_POST['Comments'], true);
    add_attachment_to_trans(ST_DRAFT, $draft_id, $_SESSION['Items']->trans_type, get_customer_name($_SESSION['Items']->customer_id));
    meta_forward($_SERVER['PHP_SELF'], "UpdatedDraft=" . $draft_id . "&Type=" . $_SESSION['Items']->trans_type);
}

if (isset($_POST['draft_order']) && check_data()) {
    copy_to_cart();
    save_transaction($_SESSION['Items']->trans_type, $_SESSION["wa_current_user"]->user, Today(), $_SESSION['Items'], PT_CUSTOMER, $_SESSION['Items']->customer_id, $_SESSION['Items']->fixed_asset);
    $draft_id = db_insert_id();
    $user_level = $_SESSION['approval']->getLevel($_SESSION['Items']->trans_type);
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, $user_level > 0 ? $user_level - 1 : 0, $_POST['Comments']);
    add_attachment_to_trans(ST_DRAFT, $draft_id, $_SESSION['Items']->trans_type, get_customer_name($_SESSION['Items']->customer_id));
    meta_forward($_SERVER['PHP_SELF'], "AddedDraft=" . $draft_id . "&Type=" . $_SESSION['Items']->trans_type);
}


start_form(true);
hidden('cart_id');

start_table(TABLESTYLE2, "width='80%'", 5);

start_row();
$colspan = 1;
$dim = get_company_pref('use_dimension');
if ($dim > 0 && !get_company_pref('enable_zatca'))
    $colspan = 3;
label_cells(_("Customer"), $_SESSION['Items']->customer_name, "class='tableheader2'");
label_cells(_("Branch"), get_branch_name($_SESSION['Items']->Branch), "class='tableheader2'");
hidden('customer_id', $_SESSION['Items']->customer_id);
hidden('branch_id', $_SESSION['Items']->Branch);
hidden('prep_amount', 0);

if (($_SESSION['Items']->pos['credit_sale'] || $_SESSION['Items']->pos['cash_sale'])) {
    $paymcat = !$_SESSION['Items']->pos['cash_sale'] ? PM_CREDIT :
        (!$_SESSION['Items']->pos['credit_sale'] ? PM_CASH : PM_ANY);
    label_cells(_("Payment terms:"), sale_payment_list('payment', $paymcat),
        "class='tableheader2'", "colspan=$colspan");
} else
    label_cells(_('Payment:'), $_SESSION['Items']->payment_terms['terms'], "class='tableheader2'", "colspan=$colspan");
if (!isset($_POST['invoice_type']))
    $_POST['invoice_type'] = get_customer_invoice_type($_SESSION['Items']->customer_id);
if (get_company_pref('enable_zatca')) {
    zatca_invoice_type_list_cells(_("Mode:"), 'invoice_type', null);
} else
    hidden('invoice_type', $_POST['invoice_type']);
end_row();
start_row();

ref_cells(_("Reference"), 'ref', '', null, "class='tableheader2'", false, ST_SALESINVOICE,
    array('customer' => $_SESSION['Items']->customer_id,
        'branch' => $_SESSION['Items']->Branch,
        'date' => get_post('OrderDate')));

label_cells(_("Sales Type"), $_SESSION['Items']->sales_type_name, "class='tableheader2'");
hidden('sales_type', $_SESSION['Items']->sales_type);

label_cells(_("Currency"), $_SESSION['Items']->customer_currency, "class='tableheader2'");
if ($dim > 0) {
    label_cell(_("Dimension") . ":", "class='tableheader2'");
    $_POST['dimension_id'] = $_SESSION['Items']->dimension_id;
    dimensions_list_cells(null, 'dimension_id', null, true, ' ', false, 1, false);
} else
    hidden('dimension_id', 0);

end_row();
start_row();

if (!isset($_POST['OrderDate']) || !is_date($_POST['OrderDate'])) {
    $_POST['OrderDate'] = new_doc_date();
    if (!is_date_in_fiscalyear($_POST['OrderDate'])) {
        $_POST['OrderDate'] = end_fiscalyear();
    }
}

date_cells(_("Date"), 'OrderDate', '', $_SESSION['Items']->trans_no == 0,
    0, 0, 0, "class='tableheader2'", true, true);

if (!isset($_POST['due_date']) || !is_date($_POST['due_date'])) {
    $_POST['due_date'] = get_invoice_duedate($_SESSION['Items']->payment, $_POST['OrderDate']);
}

date_cells(_("Due Date"), 'due_date', '', null, 0, 0, 0, "class='tableheader2'", false, true);
label_cell(_("Debiting Invoice"),"class='tableheader2'");
label_cell(get_trans_view_str(ST_SALESINVOICE,$_SESSION['Items']->is_debit_note));
if ($dim > 1) {
    label_cell(_("Dimension") . " 2:", "class='tableheader2'");
    $_POST['dimension2_id'] = $_SESSION['Items']->dimension2_id;
    dimensions_list_cells(null, 'dimension2_id', null, true, ' ', false, 2, false);
} else
    hidden('dimension2_id', 0);
end_row();
end_table();

$row = get_customer_to_order($_SESSION['Items']->customer_id);
if ($row['dissallow_invoices'] == 1) {
    display_error(_("The selected customer account is currently on hold. Please contact the credit control personnel to discuss."));
    end_form();
    end_page();
    exit();
}
$orderitems = _("Sales Invoice Items");
start_table(TABLESTYLE, "width='80%'", 10);
echo "<tr><td>";
display_order_summary($orderitems, $_SESSION['Items'], true);
echo "</td></tr>";
echo "<tr><td>";
display_delivery_details($_SESSION['Items']);
echo "</td></tr>";
end_table(1);

start_table(TABLESTYLE2);

file_row(_("Attach File") . ":", 'filename', 'filename');
if (isset($_SESSION['Items']->approve_trans_id))
    show_attachments(ST_DRAFT, $_SESSION['Items']->approve_trans_id);
else
    show_attachments($_SESSION['Items']->trans_type, $_SESSION['Items']->trans_no);

end_table(1);


if ($_SESSION['Items']->trans_no == 0) {

    $idate = _("Invoice Date:");
    $cancelorder = _("Cancel Invoice");
    $porder = _("Place Invoice");
    $draftorder = _('Save as Draft');

    if (approval_required($_SESSION['Items']->trans_type)) {
        if (isset($_SESSION['Items']->approve_trans_id))
            submit_center_first('update_draft_order', _('Update Draft'), _('Check entered data and save document as draft'), 'default');
        else
            submit_center_first('draft_order', _('Save as Draft'), _('Check entered data and save document as draft'), 'default');
        if ($_SESSION['approval']->direct_post === true && !isset($_SESSION['Items']->approve_trans_id))
            submit('ProcessOrder', $porder, true, _('Check entered data and save document'), 'default');
    } else
        submit_center_first('ProcessOrder', $porder, _('Check entered data and save document'), 'default');

    submit_center_last('CancelOrder', $cancelorder,
        _('Cancels document entry or removes sales order when editing an old document'));
    submit_js_confirm('CancelOrder', _('You are about to void this Document.\nDo you want to continue?'));
}



if (isset($_SESSION['Items']->approve_trans_id))
    show_approval_history($_SESSION['Items']->approve_trans_id);

// var_dump($_SESSION['Items']);
end_form();

end_page();
