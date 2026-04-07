<?php


include_once($path_to_root . "/gl/includes/db/gl_budget.inc");


function execute_approval_sales_order($trans, $trans_id)
{
    global $Refs, $path_to_root, $messages, $Ajax;

    $_SESSION['Items'] = $trans;
    $_SESSION['Items']->document_date = sql2date(date2sql($_SESSION['Items']->document_date));
    if ($trans->reference != 'auto' && $trans->trans_no == 0 && !is_new_reference($trans->reference, $trans->trans_type)) {
        $ref = $Refs->get_next($trans->trans_type, null, array('date' => $_SESSION['Items']->document_date));
        $_SESSION['Items']->reference = $ref;
        $_SESSION['Items']->document_date = new_doc_date();
    }

    $modified = ($_SESSION['Items']->trans_no != 0);
    $so_type = $_SESSION['Items']->so_type;

    // Excute CRM Sales Order
    if ($_SESSION['Items']->trans_type == ST_SALESORDER && empty($trans->customer_id) && !empty($trans->lead_id)) {

        $lead_row = crm_get_lead($_SESSION['Items']->lead_id);

        $cust = get_customer_by_ref($lead_row['lead_ref']);

        if (empty($cust['debtor_ref'])) {

            add_customer($lead_row['name'], $lead_row['lead_ref'], $lead_row['address'],
                $lead_row['tax_id'], $lead_row['curr_code'], $lead_row['dimension_id'], $lead_row['dimension2_id'],
                $lead_row['credit_status'], $lead_row['payment_terms'], $lead_row['discount'], $lead_row['pymt_discount'],
                $lead_row['credit_limit'], $lead_row['sales_type'], $lead_row['notes']);

            $selected_cust = db_insert_id();

            add_branch($selected_cust, $lead_row['name'], $lead_row['lead_ref'], $lead_row['address'], $lead_row['salesman'], $lead_row['sales_area'], $lead_row['tax_group_id'], '', get_company_pref('default_sales_discount_act'), get_company_pref('debtors_act'), get_company_pref('default_prompt_payment_act'), $lead_row['default_location'], $lead_row['address'], 0, $lead_row['default_ship_via'], $lead_row['notes'], $lead_row['bank_account']);

            $selected_branch = db_insert_id();

            add_crm_person($lead_row['lead_ref'], $lead_row['name'], '', $lead_row['address'], $lead_row['phone'], $lead_row['phone2'], $lead_row['fax'], $lead_row['email'], '', '');

            $pers_id = db_insert_id();
            add_crm_contact('cust_branch', 'general', $selected_branch, $pers_id);

            add_crm_contact('customer', 'general', $selected_cust, $pers_id);

            $cust_error = get_customer_details_to_order($_SESSION['Items'], $selected_cust, $selected_branch);
        }
    }


    $invoice_type = $_SESSION['Items']->invoice_type;
    $ret = $_SESSION['Items']->write(isset($_SESSION['Items']->WriteOffGLCode) ? $_SESSION['Items']->WriteOffGLCode : 1);
    if ($ret == -1) {
        display_error(_("The entered reference is already in use."));
        $ref = $Refs->get_next($_SESSION['Items']->trans_type, null, array('date' => $_SESSION['Items']->document_date));
        if ($ref != $_SESSION['Items']->reference) {
            unset($_POST['ref']);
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
        new_doc_date($_SESSION['Items']->document_date);
        move_trans_attachments_for_type(ST_DRAFT, $trans_id, $trans_no, $trans_type);
        update_trans_status($trans_id);
        commit_transaction();

        $z_errors = $_SESSION['Items']->report($trans_no, $_SESSION['Items']->invoice_type);
        if ($z_errors) {
            display_error($z_errors);
        }
        processing_end();
        if ($modified) {
            if ($trans_type == ST_SALESQUOTE)
                meta_forward($path_to_root . "/sales/sales_order_entry.php", "UpdatedQU=$trans_no");
            else
                meta_forward($path_to_root . "/sales/sales_order_entry.php", "UpdatedID=$trans_no");
        } elseif ($trans_type == ST_SALESORDER)
            meta_forward($path_to_root . "/sales/sales_order_entry.php", "AddedID=$trans_no");
        elseif ($trans_type == ST_SALESQUOTE)
            meta_forward($path_to_root . "/sales/sales_order_entry.php", "AddedQU=$trans_no");
        elseif ($trans_type == ST_SALESINVOICE) {
            meta_forward($path_to_root . "/sales/sales_order_entry.php", "AddedDI=$trans_no&Type=$so_type&errors=$z_errors");
        } elseif ($trans_type == ST_CUSTCREDIT) {
            meta_forward($path_to_root . "/sales/credit_note_entry.php", "AddedID=$trans_no");
        } else
            meta_forward($path_to_root . "/sales/sales_order_entry.php", "AddedDN=$trans_no&Type=$so_type");
    }
}

function execute_approval_customer_payment($trans, $trans_id)
{
    global $SysPrefs, $Refs, $path_to_root;

    if (count($trans->allocs)) {
        $trans_items = get_allocatable_to_cust_transactions($trans->person_id);
        $error = 1;

        while ($myrow = db_fetch($trans_items)) {

            foreach ($trans->allocs as $key => $alloc) {
                if ($alloc->type == $myrow["type"] && $alloc->type_no == $myrow["trans_no"]) {

                    $left_to_alloc = $myrow["Total"] - $myrow["alloc"];
                    $curr_alloc = $alloc->current_allocated;
                    if ($curr_alloc) {
                        if ($curr_alloc - $left_to_alloc > $SysPrefs->allocation_settled_allowance())
                            $error = 1;
                        else
                            $error = 0;
                    }
                }
            }
        }

        if ($error) {
            display_error(_("These allocations cannot be processed because the amount allocated is more than the total amount left to allocate."));
            display_error(_("This transaction must be rejected."));
            exit();
        }
    }

    $_SESSION['alloc'] = $trans;

    $date = sql2date(date2sql($_SESSION['alloc']->date_));
    $ref = $Refs->get_next(ST_CUSTPAYMENT, null, array('customer' => $trans->person_id, 'date' => $date));

    $new_pmt = !$_SESSION['alloc']->trans_no;
    $payment_no = write_customer_payment($trans->trans_no, $trans->person_id, $trans->customer_branch, $trans->to_bank, $date, $ref, $trans->amt, $trans->discount, $trans->memo, 0, $trans->bank_charge, $trans->bank_amt);

    $_SESSION['alloc']->trans_no = $payment_no;
    $_SESSION['alloc']->date_ = $date;
    if (count($trans->allocs))
        $_SESSION['alloc']->write();
    move_trans_attachments_for_type(ST_DRAFT, $trans_id, $payment_no, ST_CUSTPAYMENT);
    update_trans_status($trans_id);

    commit_transaction();

    unset($_SESSION['alloc']);
    meta_forward($path_to_root . "/sales/customer_payments.php", $new_pmt ? "AddedID=$payment_no" : "UpdatedID=$payment_no");
}

function execute_approval_purchasing_order($trans, $trans_id)
{
    global $path_to_root, $Refs;

    $_SESSION['PO'] = $trans;

    $cart = $_SESSION['PO'];
    $cart->orig_order_date = sql2date(date2sql($cart->orig_order_date));
    if (!isset($_POST['supp_vat']))
        $_POST['supp_vat'] = $cart->supp_vat;
    $cart->reference = $Refs->get_next($cart->trans_type, null, array('supplier_id' => $cart->supplier_id, 'date' => $cart->orig_order_date));
    new_doc_date($cart->orig_order_date);
    if ($cart->order_no == 0) { // new po/grn/invoice
        $trans_no = add_direct_supp_trans($cart);
        move_trans_attachments_for_type(ST_DRAFT, $trans_id, $trans_no, $cart->trans_type);
        update_trans_status($trans_id);
        commit_transaction();
        if ($trans_no) {
            unset($_SESSION['PO']);
            if ($cart->trans_type == ST_PURCHORDER)
                meta_forward($path_to_root . "/purchasing/po_entry_items.php", "AddedID=$trans_no");
            elseif ($cart->trans_type == ST_SUPPRECEIVE)
                meta_forward($path_to_root . "/purchasinge/po_entry_items.php", "AddedGRN=$trans_no");
            else
                meta_forward($path_to_root . "/purchasing/po_entry_items.php", "AddedPI=$trans_no");
        }
    } elseif ($cart->trans_type == ST_SUPPRECEIVE) {

        $result = get_po_items($cart->order_no);

        $line_no = 0;
        while ($myrow = db_fetch($result)) {
            $ln_item = $cart->line_items[$line_no];
            // only compare against items that are outstanding
            $qty_outstanding = $ln_item->quantity - $ln_item->qty_received;
            if ($qty_outstanding > 0) {
                if ($ln_item->qty_inv != $myrow["qty_invoiced"] ||
                    $ln_item->stock_id != $myrow["item_code"] ||
                    $ln_item->quantity != $myrow["quantity_ordered"] ||
                    $ln_item->qty_received != $myrow["quantity_received"]) {
                    display_error(_("This order has been changed or invoiced since this delivery was started to be actioned. Processing halted. To enter a delivery against this purchase order, it must be re-selected and re-read again to update the changes made by the other user."));

                    hyperlink_no_params("$path_to_root/purchasing/inquiry/po_search.php",
                        _("Select a different purchase order for receiving goods against"));

                    hyperlink_params("$path_to_root/purchasing/po_receive_items.php",
                        _("Re-Read the updated purchase order for receiving goods against"),
                        "PONumber=" . $_SESSION['PO']->order_no);

                    unset($_SESSION['PO']->line_items);
                    unset($_SESSION['PO']);
                    unset($_POST['ProcessGoodsReceived']);
                    display_footer_exit();
                } else {
                    $grn_no = add_grn($cart);
                    move_trans_attachments_for_type(ST_DRAFT, $trans_id, $grn_no, $cart->trans_type);
                    update_trans_status($trans_id);

                    new_doc_date($cart->orig_order_date);
                    unset($_SESSION['PO']->line_items);
                    unset($_SESSION['PO']);
                    commit_transaction();
                    meta_forward($path_to_root . "/purchasing/po_receive_items.php", "AddedID=$grn_no");
                }
            }
            $line_no++;
        }
    } else { // order modification
        $order_no = update_po($cart);
        move_trans_attachments_for_type(ST_DRAFT, $trans_id, $order_no, $cart->trans_type);
        update_trans_status($trans_id);
        unset($_SESSION['PO']);
        commit_transaction();
        meta_forward($_SERVER['PHP_SELF'], "AddedID=$order_no&Updated=1");
    }
}

function execute_approval_supplier_payment($trans, $trans_id)
{
    global $SysPrefs, $Refs, $path_to_root;

    $trans_items = get_allocatable_to_supp_transactions($trans->person_id);
    $error = 1;

    while ($myrow = db_fetch($trans_items)) {

        foreach ($trans->allocs as $key => $alloc) {
            if ($alloc->type == $myrow["type"] && $alloc->type_no == $myrow["trans_no"]) {

                $left_to_alloc = $myrow["Total"] - $myrow["alloc"];
                $curr_alloc = $alloc->current_allocated;
                if ($curr_alloc) {
                    if ($curr_alloc - $left_to_alloc > $SysPrefs->allocation_settled_allowance())
                        $error = 1;
                    else
                        $error = 0;
                }
            }
        }
    }

    if ($error) {
        display_error(_("These allocations cannot be processed because the amount allocated is more than the total amount left to allocate."));
        display_error(_("This transaction must be rejected."));
        exit();
    }

    $_SESSION['alloc'] = $trans;

    $date = sql2date(date2sql($_SESSION['alloc']->date_));
    $ref = $Refs->get_next(ST_SUPPAYMENT, null, array('supplier' => $trans->person_id, 'date' => $date));

    $new_pmt = !$_SESSION['alloc']->trans_no;
    $payment_id = write_supp_payment(0, $trans->person_id, $trans->from_bank, $date, $ref, $trans->amt, $trans->discount, $trans->memo, $trans->bank_charge, $trans->bank_amt);

    $_SESSION['alloc']->trans_no = $payment_id;
    $_SESSION['alloc']->write();
    move_trans_attachments_for_type(ST_DRAFT, $trans_id, $payment_id, ST_SUPPAYMENT);
    update_trans_status($trans_id);
    commit_transaction();

    unset($_SESSION['alloc']);
    meta_forward($path_to_root . "/purchasing/supplier_payment.php", "AddedID=$payment_id&supplier_id=" . $trans->person_id);
}

function execute_approval_bank_trans($trans, $trans_id)
{
    global $Refs, $path_to_root;

    // begin_transaction();

    $_SESSION['pay_items'] = $trans;
    $new = $_SESSION['pay_items']->order_id == 0;
    $date = sql2date(date2sql($_SESSION['pay_items']->tran_date));
    $ref = $Refs->get_next($trans->trans_type, null, $date);

    add_new_exchange_rate(get_bank_account_currency($trans->bank_account), $date, input_num('_ex_rate'));

    $bank_trans = write_bank_transaction($trans->trans_type, $trans->order_id, $trans->bank_account, $_SESSION['pay_items'], $date, $trans->PayType, $trans->person_id, $trans->PersonDetailID, $ref, $trans->memo_, true, $trans->settled_amount);

    $trans_type = $bank_trans[0];
    $trans_no = $bank_trans[1];
    new_doc_date();

    $_SESSION['pay_items']->clear_items();
    unset($_SESSION['pay_items']);
    move_trans_attachments_for_type(ST_DRAFT, $trans_id, $trans_no, $trans_type);
    update_trans_status($trans_id);
    commit_transaction();

    if ($new)
        meta_forward($path_to_root . "/gl/gl_bank.php", $trans_type == ST_BANKPAYMENT ? "AddedID=$trans_no" : "AddedDep=$trans_no");
    else
        meta_forward($path_to_root . "/gl/gl_bank.php", $trans_type == ST_BANKPAYMENT ? "UpdatedID=$trans_no" : "UpdatedDep=$trans_no");
}

function execute_approval_journal($trans, $trans_id)
{
    global $Refs, $path_to_root;

    $cart = $trans;
    $cart->tran_date = sql2date(date2sql($cart->tran_date));
    $cart->reference = $Refs->get_next(ST_JOURNAL, null, $cart->tran_date);

    $new = $cart->order_id == 0;
    $trans_no = write_journal_entries($cart);

    $cart->clear_items();
    new_doc_date();
    unset($_SESSION['journal_items']);
    move_trans_attachments_for_type(ST_DRAFT, $trans_id, $trans_no, ST_JOURNAL);
    update_trans_status($trans_id);
    commit_transaction();

    if ($new)
        meta_forward($path_to_root . "/gl/gl_journal.php", "AddedID=$trans_no");
    else
        meta_forward($path_to_root . "/gl/gl_journal.php", "UpdatedID=$trans_no");
}

function execute_approval_budget($trans, $trans_id)
{
    global $Refs, $path_to_root;

    $trans->reference = $Refs->get_next(ST_BUDGET, null, Today());
    $new = $trans->trans_no == 0;
    $trans_no = write_budget_entries($trans);

    new_doc_date();
    unset($_SESSION['BudgetTrans']);
    update_trans_status($trans_id);
    commit_transaction();

    if ($new)
        meta_forward($path_to_root . "/gl/gl_budget.php", "BudgetTransAddedID=$trans_no");
    else
        meta_forward($path_to_root . "/gl/gl_budget.php", "BudgetTransUpdatedID=$trans_no");
}

function execute_approval_bank_transfer($trans, $trans_id)
{
    global $Refs, $path_to_root;

    $ref = $Refs->get_next(ST_BANKTRANSFER, null, Today());

    new_doc_date($trans['trans_date']);

    if (empty($trans['target_amount']))
        $trans['target_amount'] = 0;

    $trans_no = add_bank_transfer($trans['from_bank'], $trans['to_bank'], $trans['trans_date'], $trans['amount'], $ref, $trans['memo_'], $trans['dimension_id'], $trans['dimension2_id'], $trans['charge'], $trans['target_amount']);
    unset($_SESSION['transfer']);
    move_trans_attachments_for_type(ST_DRAFT, $trans_id, $trans_no, ST_BANKTRANSFER);
    update_trans_status($trans_id);
    commit_transaction();

    meta_forward($path_to_root . "/gl/bank_transfer.php", "AddedID=$trans_no");
}

function execute_approval_stock_transfer($trans, $trans_id)
{
    global $Refs, $path_to_root;

    $ref = $Refs->get_next(ST_LOCTRANSFER, null, Today());

    $trans_no = add_stock_transfer($trans->line_items, $trans->from_loc, $trans->to_loc, $trans->tran_date, $ref, $trans->memo_);
    new_doc_date($trans->tran_date);
    if (isset($_SESSION['transfer_items'])) {
        $_SESSION['transfer_items']->clear_items();
        unset($_SESSION['transfer_items']);
    }
    move_trans_attachments_for_type(ST_DRAFT, $trans_id, $trans_no, ST_LOCTRANSFER);
    update_trans_status($trans_id);
    commit_transaction();

    meta_forward($path_to_root . "/inventory/transfers.php", "AddedID=$trans_no");
}

function execute_approval_inventory_adjustment($trans, $trans_id)
{
    global $Refs, $path_to_root;

    $ref = $Refs->get_next(ST_INVADJUST, null, Today());

    $trans_no = add_stock_adjustment($trans->line_items, $trans->from_loc, $trans->tran_date, $ref, $trans->memo_);
    new_doc_date($trans->tran_date);
    if (isset($_SESSION['adj_items'])) {
        $_SESSION['adj_items']->clear_items();
        unset($_SESSION['adj_items']);
    }
    move_trans_attachments_for_type(ST_DRAFT, $trans_id, $trans_no, ST_INVADJUST);
    update_trans_status($trans_id);
    commit_transaction();

    meta_forward($path_to_root . "/inventory/adjustments.php", "AddedID=$trans_no");
}

function execute_approval_work_order($trans, $trans_id)
{
    global $Refs, $path_to_root;

    $ref = $Refs->get_next(ST_WORKORDER, null, Today());

    if (empty($trans['cr_acc']))
        $trans['cr_acc'] = "";
    if (empty($trans['cr_lab_acc']))
        $trans['cr_lab_acc'] = "";
    if (isset($trans['boms']))
        $_SESSION['workorder']['boms'] = $trans['boms'];
    $id = add_work_order($ref, $trans['StockLocation'], $trans['quantity'],
        $trans['stock_id'], $trans['type'], $trans['date_'],
        $trans['RequDate'], $trans['memo_'], $trans['Costs'], $trans['cr_acc'], $trans['Labour'], $trans['cr_lab_acc'], ALL_TEXT);

    unset($_SESSION['workorder']);
    move_trans_attachments_for_type(ST_DRAFT, $trans_id, $id, ST_WORKORDER);
    update_trans_status($trans_id);
    commit_transaction();

    new_doc_date($trans['date_']);
    meta_forward($path_to_root . "/manufacturing/work_order_entry.php", "AddedID=$id&type=" . $trans['type'] . "&date=" . $trans['date_']);
}

function execute_approval_work_order_issue($trans, $trans_id)
{
    global $Refs, $path_to_root;

    $wo_id = $_SESSION['issue_items']->order_id;

    $ref = $Refs->get_next(ST_MANUISSUE, null, Today());

    $failed_data = add_work_order_issue($_SESSION['issue_items']->order_id,
        $ref, $trans->IssueType, $_SESSION['issue_items']->line_items,
        $trans->Location, $trans->WorkCentre, $trans->date_, $trans->memo_);

    if ($failed_data != null) {
        display_error(_("The process cannot be completed because there is an insufficient total quantity for a component.") . "<br>"
            . _("Component is :") . $failed_data[0] . "<br>"
            . _("From location :") . $failed_data[1] . "<br>");
    } else {
        unset($_SESSION['issue_items']);
        move_trans_attachments_for_type(ST_DRAFT, $trans_id, $wo_id, ST_MANUISSUE);
        update_trans_status($trans_id);
        commit_transaction();

        meta_forward($path_to_root . "/manufacturing/work_order_issue.php", "AddedID=" . $wo_id);
    }
}

function execute_approval_work_order_produce($trans, $trans_id)
{
    global $Refs, $path_to_root;

    $ref = $Refs->get_next(ST_MANURECEIVE, null, Today());

    $wo_id = $trans['order_id'];

    if ($trans['ProductionType'] == 0)
        $trans['quantity'] = -$trans['quantity'];

    $id = work_order_produce($wo_id, $ref, $trans['quantity'], $trans['date_'], $trans['memo_'], 0);

    unset($_SESSION['workorder_add_finished']);
    move_trans_attachments_for_type(ST_DRAFT, $trans_id, $wo_id, ST_MANURECEIVE);
    update_trans_status($trans_id);
    commit_transaction();

    meta_forward($path_to_root . "/manufacturing/work_order_add_finished.php", "AddedID=$wo_id&&date=" . $trans['date_']);
}

function execute_approval_work_order_cost($trans, $trans_id)
{
    global $Refs, $path_to_root;

    $ref = $Refs->get_next(ST_JOURNAL, null, Today());

    $wo_id = $trans['order_id'];

    add_wo_costs_journal($wo_id, $trans['costs'], $trans['PaymentType'], $trans['cr_acc'], $trans['date_'], $trans['dim1'], $trans['dim2'], $trans['memo'], $ref);

    unset($_SESSION['workorder_add_finished']);
    update_trans_status($trans_id);
    commit_transaction();

    meta_forward($path_to_root . "/modules/approval_import_export/manage/work_order_costs.php", "AddedID=" . $wo_id);
}

function execute_approval_lead($trans, $trans_id)
{
    global $path_to_root;

    crm_add_lead($trans['CustName'], $trans['lead_ref'], $trans['address'], $trans['tax_id'], $trans['curr_code'], $trans['dimension_id'], $trans['dimension2_id'], $trans['credit_status'], $trans['payment_terms'], $trans['discount'] / 100, $trans['pymt_discount'] / 100, $trans['credit_limit'], $trans['sales_type'], $trans['phone'], $trans['phone2'], $trans['fax'], $trans['email'], $trans['bank_account'], $_SESSION['wa_current_user']->username, $trans['source_id'], $trans['status_id'], $trans['product_type_id'], $trans['area_id'], $trans['notes'], $trans['ship_via'], $trans['tax_group_id'], $trans['location'], $trans['salesman'], $trans['area'], sql2date($trans['created_date']), $trans['id_number']);

    $lead_id = db_insert_id();

    update_trans_status($trans_id);
    commit_transaction();

    meta_forward($path_to_root . "/modules/advanced_crm/manage/lead_entry.php", "lead_id=" . $lead_id);
}

function execute_crm_quotation($trans, $trans_id)
{
    global $Refs, $path_to_root, $messages, $Ajax;

    $_SESSION['CrmItems'] = $trans;

    // if ($trans->reference != 'auto' && $trans->trans_no == 0 && !is_new_reference($trans->reference, $trans->trans_type)) {
    //     $ref = $Refs->get_next($trans->trans_type, null, array('date' => Today()));
    //     $_SESSION['CrmItems']->reference = $ref;
    //     $_SESSION['CrmItems']->document_date = new_doc_date();
    // }

    $modified = ($_SESSION['CrmItems']->trans_no != 0);
    $so_type = $_SESSION['CrmItems']->so_type;
    $cust_error = '';
    $cust = '';

    $ret = $_SESSION['CrmItems']->write(1);

    if ($ret == -1) {
        display_error(_("The entered reference is already in use."));
        $ref = $Refs->get_next($_SESSION['CrmItems']->trans_type, null, array('date' => Today()));
        if ($ref != $_SESSION['CrmItems']->reference) {
            unset($_POST['ref']);
            display_error(_("The reference number field has been increased. Please save the document again."));
        }
        set_focus('ref');
    } else {
        if (count($messages)) { // abort on failure or error messages are lost
            $Ajax->activate('_page_body');
            display_footer_exit();
        }
        $trans_no = key($_SESSION['CrmItems']->trans_no);
        $trans_type = $_SESSION['CrmItems']->trans_type;
        new_doc_date($_SESSION['CrmItems']->document_date);

        if (free_discount_active()) {
            if ($modified)
                update_free_discount_trans($trans_no, $trans_type, $_SESSION['CrmItems']->free_discount, $_SESSION['CrmItems']->free_discount_type);
            else
                add_free_discount_transaction($trans_no, $trans_type, $_SESSION['CrmItems']->free_discount, $_SESSION['CrmItems']->free_discount_type);
        }

        processing_end();
        move_trans_attachments_for_type(ST_DRAFT, $trans_id, $trans_no, $trans_type);
        update_trans_status($trans_id);
        commit_transaction();

        if ($modified) {
            if ($trans_type == ST_SALESQUOTE || $trans_type == ST_CRMQUOTE)
                meta_forward($path_to_root . "/modules/advanced_crm/manage/crm_order_entry.php", "UpdatedQU=$trans_no");
            else
                meta_forward($path_to_root . "/modules/advanced_crm/manage/crm_order_entry.php", "UpdatedID=$trans_no");
        } elseif ($trans_type == ST_SALESORDER)
            meta_forward($path_to_root . "/modules/advanced_crm/manage/crm_order_entry.php", "AddedID=$trans_no");
        else
            meta_forward($path_to_root . "/modules/advanced_crm/manage/crm_order_entry.php", "AddedQU=$trans_no");
    }
}

function execute_approval_transaction($trans, $type, $id)
{
    switch ($type) {
        case ST_SALESINVOICE:
        case ST_CUSTDELIVERY:
        case ST_CUSTCREDIT:
        case ST_SALESORDER:
        case ST_SALESQUOTE:
            execute_approval_sales_order($trans, $id);
            break;
        case ST_CUSTPAYMENT:
            execute_approval_customer_payment($trans, $id);
            break;
        case ST_SUPPINVOICE:
        case ST_SUPPRECEIVE:
        case ST_PURCHORDER:
            execute_approval_purchasing_order($trans, $id);
            break;
        case ST_SUPPAYMENT:
            execute_approval_supplier_payment($trans, $id);
            break;
        case ST_BANKPAYMENT:
        case ST_BANKDEPOSIT:
            execute_approval_bank_trans($trans, $id);
            break;
        case ST_BANKTRANSFER:
            execute_approval_bank_transfer($trans, $id);
            break;
        case ST_JOURNAL:
            execute_approval_journal($trans, $id);
            break;
        case ST_LOCTRANSFER:
            execute_approval_stock_transfer($trans, $id);
            break;
        case ST_INVADJUST:
            execute_approval_inventory_adjustment($trans, $id);
            break;
        case ST_WORKORDER:
            execute_approval_work_order($trans, $id);
            break;
        case ST_MANUISSUE:
            execute_approval_work_order_issue($trans, $id);
            break;
        case ST_MANURECEIVE:
            execute_approval_work_order_produce($trans, $id);
            break;
        case ST_BUDGET:
            execute_approval_budget($trans, $id);
            break;
        default:
            break;
    }
}
