<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$path_to_root = "..";
include_once($path_to_root . "/includes/ui/items_cart.inc");
include_once($path_to_root . "/includes/approval_class.inc");
include_once($path_to_root . "/includes/session.inc");
$page_security = isset($_GET['NewPayment']) ||
@($_SESSION['pay_items']->trans_type == ST_BANKPAYMENT)
    ? 'SA_PAYMENT' : 'SA_DEPOSIT';

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/gl/includes/ui/gl_bank_ui.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");
include_once($path_to_root . "/gl/includes/gl_ui.inc");
include_once($path_to_root . "/admin/db/attachments_db.inc");

include_once($path_to_root . "/includes/db/approval_db.inc");

$js = '';
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();

if (isset($_GET['NewPayment'])) {
    $_SESSION['page_title'] = _($help_context = "Bank Account Payment Entry");
    create_cart(ST_BANKPAYMENT, 0);
} else if (isset($_GET['NewDeposit'])) {
    $_SESSION['page_title'] = _($help_context = "Bank Account Deposit Entry");
    create_cart(ST_BANKDEPOSIT, 0);
} else if (isset($_GET['ModifyPayment'])) {
    $_SESSION['page_title'] = _($help_context = "Modify Bank Account Entry") . " #" . $_GET['trans_no'];
    create_cart(ST_BANKPAYMENT, $_GET['trans_no']);
} else if (isset($_GET['ModifyDeposit'])) {
    $_SESSION['page_title'] = _($help_context = "Modify Bank Deposit Entry") . " #" . $_GET['trans_no'];
    create_cart(ST_BANKDEPOSIT, $_GET['trans_no']);
}

if (isset($_GET['approvalTrans'])) {
    if (empty(get_transaction($_GET['approvalTrans']))) {
        display_error(_('The selected Draft does not exist'));
        page($_SESSION['page_title'], false, false, '', $js);
        display_footer_exit();
    } else {
        $trans = get_transaction($_GET['approvalTrans']);
        $help_context = 'Modifying Draft';
        $_SESSION['page_title'] = sprintf(_("Modifying Draft # %d"), $_GET['approvalTrans']);

        create_cart($trans['trans_type'], 0);
        copy_trans_to_cart($_GET['approvalTrans'], $trans['transaction']);
    }
    // var_dump((array)mb_unserialize($trans['transaction']));
}

page(@$_SESSION['page_title'], false, false, '', $js);

if (isset($_GET['approvalTrans']) && $trans['inactive'] == 1) {
    display_note(_('The selected transaction has been settled.'));
    display_footer_exit();
}

//-----------------------------------------------------------------------------------------------
check_db_has_bank_accounts(_("There are no bank accounts defined in the system."));

if (isset($_GET['ModifyDeposit']) || isset($_GET['ModifyPayment']))
    check_is_editable($_SESSION['pay_items']->trans_type, $_SESSION['pay_items']->order_id);

//----------------------------------------------------------------------------------------
if (list_updated('PersonDetailID')) {
    $br = get_branch(get_post('PersonDetailID'));
    $_POST['person_id'] = $br['debtor_no'];
    $Ajax->activate('person_id');
}

//--------------------------------------------------------------------------------------------------
function line_start_focus()
{
    global $Ajax;

    unset($_POST['amount']);
    unset($_POST['dimension_id']);
    unset($_POST['dimension2_id']);
    unset($_POST['LineMemo']);
    $Ajax->activate('items_table');
    $Ajax->activate('footer');
    set_focus('_code_id_edit');
}

//-----------------------------------------------------------------------------------------------

if (isset($_GET['AddedID'])) {
    $trans_no = $_GET['AddedID'];
    $trans_type = ST_BANKPAYMENT;

    display_notification_centered(sprintf(_("Payment %d has been entered"), $trans_no));

    display_note(get_gl_view_str($trans_type, $trans_no, _("&View the GL Postings for this Payment")));

    hyperlink_params($_SERVER['PHP_SELF'], _("Enter Another &Payment"), "NewPayment=yes");

    hyperlink_params($_SERVER['PHP_SELF'], _("Enter A &Deposit"), "NewDeposit=yes");

    hyperlink_params("$path_to_root/admin/attachments.php", _("Add an Attachment"), "filterType=$trans_type&trans_no=$trans_no");

    display_footer_exit();
}

if (isset($_GET['UpdatedID'])) {
    $trans_no = $_GET['UpdatedID'];
    $trans_type = ST_BANKPAYMENT;

    display_notification_centered(sprintf(_("Payment %d has been modified"), $trans_no));

    display_note(get_gl_view_str($trans_type, $trans_no, _("&View the GL Postings for this Payment")));

    hyperlink_params($_SERVER['PHP_SELF'], _("Enter Another &Payment"), "NewPayment=yes");

    hyperlink_params($_SERVER['PHP_SELF'], _("Enter A &Deposit"), "NewDeposit=yes");

    display_footer_exit();
}

if (isset($_GET['AddedDep'])) {
    $trans_no = $_GET['AddedDep'];
    $trans_type = ST_BANKDEPOSIT;

    display_notification_centered(sprintf(_("Deposit %d has been entered"), $trans_no));

    display_note(get_gl_view_str($trans_type, $trans_no, _("View the GL Postings for this Deposit")));

    hyperlink_params($_SERVER['PHP_SELF'], _("Enter Another Deposit"), "NewDeposit=yes");

    hyperlink_params($_SERVER['PHP_SELF'], _("Enter A Payment"), "NewPayment=yes");

    display_footer_exit();
}
if (isset($_GET['UpdatedDep'])) {
    $trans_no = $_GET['UpdatedDep'];
    $trans_type = ST_BANKDEPOSIT;

    display_notification_centered(sprintf(_("Deposit %d has been modified"), $trans_no));

    display_note(get_gl_view_str($trans_type, $trans_no, _("&View the GL Postings for this Deposit")));

    hyperlink_params($_SERVER['PHP_SELF'], _("Enter Another &Deposit"), "NewDeposit=yes");

    hyperlink_params($_SERVER['PHP_SELF'], _("Enter A &Payment"), "NewPayment=yes");

    display_footer_exit();
}

if (isset($_GET['AddedDraft']) && isset($_GET['Type'])) {
    $draft = $_GET['AddedDraft'];
    $type = $_GET['Type'];
    $link = _('View this Payment');
    if ($type == ST_BANKDEPOSIT)
        $link = _('View this Deposit');

    display_notification(_('Transaction has been saved to approval list'));

    display_note(viewer_link($link, "includes/transaction_view.php?Type=" . $type . "&ID=" . $draft, 'viewlink'), 0, 1);

    display_footer_exit();
}
if (isset($_GET['UpdatedDraft']) && isset($_GET['Type'])) {
    $draft = $_GET['UpdatedDraft'];
    $type = $_GET['Type'];
    $link = _('View this Payment');
    if ($type == ST_BANKDEPOSIT)
        $link = _('View this Deposit');
    display_notification(_('The draft has been updated'));

    display_note(viewer_link($link, "includes/transaction_view.php?Type=" . $type . "&ID=" . $draft, 'viewlink'), 0, 1);

    display_footer_exit();
}

//--------------------------------------------------------------------------------------------------

function copy_trans_to_cart($trans_id, $trans_obj)
{
    $trans_obj = (array)mb_unserialize(html_entity_decode($trans_obj));
    $cart = &$_SESSION['pay_items'];
    $cart->approve_trans_id = $trans_id;

    $cart->gl_items = $trans_obj['gl_items'];
    $cart->bank_account = $trans_obj['bank_account'];
    $cart->PayType = $trans_obj['PayType'];
    $cart->person_id = $trans_obj['person_id'];
    $cart->PersonDetailID = $trans_obj['PersonDetailID'];
    $cart->memo_ = $trans_obj['memo_'];
    $cart->settled_amount = $trans_obj['settled_amount'];

    $_POST['bank_account'] = $trans_obj['bank_account'];
    $_POST['PayType'] = $trans_obj['PayType'];
    $_POST['person_id'] = $trans_obj['person_id'];
    $_POST['PersonDetailID'] = $trans_obj['PersonDetailID'];
    $_POST['settled_amount'] = $trans_obj['settled_amount'];
    $_POST['memo_'] = $trans_obj['memo_'];
}

function copy_to_cart()
{

    $cart = &$_SESSION['pay_items'];
    $cart->PayType = $_POST['PayType'];
    $cart->person_id = $_POST['person_id'];
    $cart->PersonDetailID = get_post('PersonDetailID', null);
    $cart->bank_account = $_POST['bank_account'];
    $cart->settled_amount = input_num('settled_amount', null);
    $cart->memo_ = $_POST['memo_'];
}

function create_cart($type, $trans_no)
{
    global $Refs;

    if (isset($_SESSION['pay_items'])) {
        unset ($_SESSION['pay_items']);
    }

    $cart = new items_cart($type);
    $cart->order_id = $trans_no;

    if ($trans_no) {

        $bank_trans = db_fetch(get_bank_trans($type, $trans_no));
        $_POST['bank_account'] = $bank_trans["bank_act"];
        $_POST['PayType'] = $bank_trans["person_type_id"];
        $cart->reference = $bank_trans["ref"];

        if ($bank_trans["person_type_id"] == PT_CUSTOMER) {
            $trans = get_customer_trans($trans_no, $type);
            $_POST['person_id'] = $trans["debtor_no"];
            $_POST['PersonDetailID'] = $trans["branch_code"];
        } elseif ($bank_trans["person_type_id"] == PT_SUPPLIER) {
            $trans = get_supp_trans($trans_no, $type);
            $_POST['person_id'] = $trans["supplier_id"];
        } elseif ($bank_trans["person_type_id"] == PT_MISC)
            $_POST['person_id'] = $bank_trans["person_id"];
        elseif ($bank_trans["person_type_id"] == PT_QUICKENTRY)
            $_POST['person_id'] = $bank_trans["person_id"];
        else
            $_POST['person_id'] = $bank_trans["person_id"];

        $cart->memo_ = get_comments_string($type, $trans_no);
        $cart->tran_date = sql2date($bank_trans['trans_date']);

        $cart->original_amount = $bank_trans['amount'];
        $result = get_gl_trans($type, $trans_no);
        if ($result) {
            while ($row = db_fetch($result)) {
                if (is_bank_account($row['account'])) {
                    // date exchange rate is currenly not stored in bank transaction,
                    // so we have to restore it from original gl amounts
                    $ex_rate = $bank_trans['amount'] / $row['amount'];
                } else {
                    $cart->add_gl_item($row['account'], $row['dimension_id'],
                        $row['dimension2_id'], $row['amount'], $row['memo_']);
                }
            }
        }

        // apply exchange rate
        foreach ($cart->gl_items as $line_no => $line)
            $cart->gl_items[$line_no]->amount *= $ex_rate;

    } else {
        $cart->reference = $Refs->get_next($cart->trans_type, null, $cart->tran_date);
        $cart->tran_date = new_doc_date();
        if (!is_date_in_fiscalyear($cart->tran_date))
            $cart->tran_date = end_fiscalyear();
    }

    $_POST['memo_'] = $cart->memo_;
    $_POST['ref'] = $cart->reference;
    $_POST['date_'] = $cart->tran_date;

    $_SESSION['pay_items'] = &$cart;

    if (!isset($_SESSION['approval']))
        $_SESSION['approval'] = new Approval($_SESSION['wa_current_user']->access);
}

//-----------------------------------------------------------------------------------------------

function check_trans()
{
    global $Refs, $systypes_array;

    $input_error = 0;

    if ($_SESSION['pay_items']->count_gl_items() < 1) {
        display_error(_("You must enter at least one payment line."));
        set_focus('code_id');
        $input_error = 1;
    }

    if ($_SESSION['pay_items']->gl_items_total() == 0.0) {
        display_error(_("The total bank amount cannot be 0."));
        set_focus('code_id');
        $input_error = 1;
    }

    $limit = get_bank_account_limit($_POST['bank_account'], $_POST['date_']);

    $amnt_chg = -$_SESSION['pay_items']->gl_items_total() - $_SESSION['pay_items']->original_amount;

    if ($limit !== null && floatcmp($limit, -$amnt_chg) < 0) {
        display_error(sprintf(_("The total bank amount exceeds allowed limit (%s)."), price_format($limit - $_SESSION['pay_items']->original_amount)));
        set_focus('code_id');
        $input_error = 1;
    }
    if ($trans = check_bank_account_history($amnt_chg, $_POST['bank_account'], $_POST['date_'])) {

        if (isset($trans['trans_no'])) {
            display_error(sprintf(_("The bank transaction would result in exceed of authorized overdraft limit for transaction: %s #%s on %s."),
                $systypes_array[$trans['type']], $trans['trans_no'], sql2date($trans['trans_date'])));
            set_focus('amount');
            $input_error = 1;
        }
    }
    if (!check_reference($_POST['ref'], $_SESSION['pay_items']->trans_type, $_SESSION['pay_items']->order_id)) {
        set_focus('ref');
        $input_error = 1;
    }
    if (!is_date($_POST['date_'])) {
        display_error(_("The entered date for the payment is invalid."));
        set_focus('date_');
        $input_error = 1;
    } elseif (!is_date_in_fiscalyear($_POST['date_'])) {
        display_error(_("The entered date is out of fiscal year or is closed for further data entry."));
        set_focus('date_');
        $input_error = 1;
    }

    if (get_post('PayType') == PT_CUSTOMER && (!get_post('person_id') || !get_post('PersonDetailID'))) {
        display_error(_("You have to select customer and customer branch."));
        set_focus('person_id');
        $input_error = 1;
    } elseif (get_post('PayType') == PT_SUPPLIER && (!get_post('person_id'))) {
        display_error(_("You have to select supplier."));
        set_focus('person_id');
        $input_error = 1;
    }
    if (!db_has_currency_rates(get_bank_account_currency($_POST['bank_account']), $_POST['date_'], true))
        $input_error = 1;

    if (isset($_POST['settled_amount']) && in_array(get_post('PayType'), array(PT_SUPPLIER, PT_CUSTOMER)) && (input_num('settled_amount') <= 0)) {
        display_error(_("Settled amount have to be positive number."));
        set_focus('person_id');
        $input_error = 1;
    }

    return $input_error;
}

if (isset($_POST['update_draft_order']) && !check_trans()) {
    $draft_id = $_SESSION['pay_items']->approve_trans_id;
    copy_to_cart();
    update_transaction($draft_id, $_SESSION['pay_items']);
    $user_level = $_SESSION['approval']->getLevel($_SESSION['pay_items']->trans_type);
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, $user_level > 0 ? $user_level - 1 : 0, $_POST['memo_'], true);
    add_attachment_to_trans(ST_DRAFT, $draft_id, $_SESSION['pay_items']->trans_type,$_POST['ref']);

    meta_forward($_SERVER['PHP_SELF'], "UpdatedDraft=" . $draft_id . "&Type=" . $_SESSION['pay_items']->trans_type);
}

if (isset($_POST['draft_order']) && !check_trans()) {
    copy_to_cart();
    save_transaction($_SESSION['pay_items']->trans_type, $_SESSION["wa_current_user"]->user, Today(), $_SESSION['pay_items'], $_POST['PayType'], $_POST['person_id']);
    $draft_id = db_insert_id();
    $user_level = $_SESSION['approval']->getLevel($_SESSION['pay_items']->trans_type);
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, $user_level > 0 ? $user_level - 1 : 0, $_POST['memo_']);
    add_attachment_to_trans(ST_DRAFT, $draft_id, $_SESSION['pay_items']->trans_type,$_POST['ref']);

    meta_forward($_SERVER['PHP_SELF'], "AddedDraft=" . $draft_id . "&Type=" . $_SESSION['pay_items']->trans_type);
}

if (isset($_POST['Process']) && !check_trans()) {

    if (!allow_direct_transaction() && approval_required($_SESSION['pay_items']->trans_type)) {
        save_transaction($_SESSION['pay_items']->trans_type, $_SESSION["wa_current_user"]->user, Today(), $_SESSION['pay_items'], $_POST['PayType'], $_POST['person_id']);
        $draft_id = db_insert_id();
        $user_level = $_SESSION['approval']->getLevel($_SESSION['pay_items']->trans_type);
        approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, $user_level > 0 ? $user_level - 1 : 0, $_POST['memo_']);
        add_attachment_to_trans(ST_DRAFT, $draft_id, $_SESSION['pay_items']->trans_type,$_POST['ref']);
        display_notification(_('Transaction has been saved to approval list'));
        $Ajax->activate('_page_body');
    } else {
        begin_transaction();

        $_SESSION['pay_items'] = &$_SESSION['pay_items'];
        $new = $_SESSION['pay_items']->order_id == 0;

        add_new_exchange_rate(get_bank_account_currency(get_post('bank_account')), get_post('date_'), input_num('_ex_rate'));

        $trans = write_bank_transaction(
            $_SESSION['pay_items']->trans_type, $_SESSION['pay_items']->order_id, $_POST['bank_account'],
            $_SESSION['pay_items'], $_POST['date_'],
            $_POST['PayType'], $_POST['person_id'], get_post('PersonDetailID'),
            $_POST['ref'], $_POST['memo_'], true, input_num('settled_amount', null));

        $trans_type = $trans[0];
        $trans_no = $trans[1];
        new_doc_date($_POST['date_']);
        add_attachment_to_trans($trans_type, $trans_no, $trans_type, $_POST['ref']);

        $_SESSION['pay_items']->clear_items();
        unset($_SESSION['pay_items']);

        commit_transaction();

        if ($new)
            meta_forward($_SERVER['PHP_SELF'], $trans_type == ST_BANKPAYMENT ?
                "AddedID=$trans_no" : "AddedDep=$trans_no");
        else
            meta_forward($_SERVER['PHP_SELF'], $trans_type == ST_BANKPAYMENT ?
                "UpdatedID=$trans_no" : "UpdatedDep=$trans_no");

    }
}

//-----------------------------------------------------------------------------------------------

function check_item_data()
{
    if (!check_num('amount', 0)) {
        display_error(_("The amount entered is not a valid number or is less than zero."));
        set_focus('amount');
        return false;
    }
    if (isset($_POST['_ex_rate']) && input_num('_ex_rate') <= 0) {
        display_error(_("The exchange rate cannot be zero or a negative number."));
        set_focus('_ex_rate');
        return false;
    }

    if (get_company_pref('mandatory_dime_1') == 1 && empty($_POST['dimension_id'])) {
        display_error("You have to select a Dimension 1");
        set_focus('dimension_id');
        return false;
    }
    if (get_company_pref('mandatory_dime_2') == 1 && empty($_POST['dimension2_id'])) {
        display_error("You have to select a Dimension 2");
        set_focus('dimension2_id');
        return false;
    }

    return true;
}

//-----------------------------------------------------------------------------------------------

function handle_update_item()
{
    $amount = ($_SESSION['pay_items']->trans_type == ST_BANKPAYMENT ? 1 : -1) * input_num('amount');
    if ($_POST['UpdateItem'] != "" && check_item_data()) {
        $_SESSION['pay_items']->update_gl_item($_POST['Index'], $_POST['code_id'],
            $_POST['dimension_id'], $_POST['dimension2_id'], $amount, $_POST['LineMemo']);
    }
    line_start_focus();
}

//-----------------------------------------------------------------------------------------------

function handle_delete_item($id)
{
    $_SESSION['pay_items']->remove_gl_item($id);
    line_start_focus();
}

//-----------------------------------------------------------------------------------------------

function handle_new_item()
{
    if (!check_item_data())
        return;
    $amount = ($_SESSION['pay_items']->trans_type == ST_BANKPAYMENT ? 1 : -1) * input_num('amount');

    $_SESSION['pay_items']->add_gl_item($_POST['code_id'], $_POST['dimension_id'],
        $_POST['dimension2_id'], $amount, $_POST['LineMemo']);
    line_start_focus();
}

//-----------------------------------------------------------------------------------------------
$id = find_submit('Delete');
if ($id != -1)
    handle_delete_item($id);

if (isset($_POST['AddItem']))
    handle_new_item();

if (isset($_POST['UpdateItem']))
    handle_update_item();

if (isset($_POST['CancelItemChanges']) || isset($_POST['Index']))
    line_start_focus();

if (isset($_POST['go'])) {
    display_quick_entries($_SESSION['pay_items'], $_POST['person_id'], input_num('totamount'),
        $_SESSION['pay_items']->trans_type == ST_BANKPAYMENT ? QE_PAYMENT : QE_DEPOSIT);
    $_POST['totamount'] = price_format(0);
    $Ajax->activate('totamount');
    line_start_focus();
}
//-----------------------------------------------------------------------------------------------

start_form(true);

display_bank_header($_SESSION['pay_items']);

start_table(TABLESTYLE2, "width='90%'", 10);
start_row();
echo "<td>";
display_gl_items($_SESSION['pay_items']->trans_type == ST_BANKPAYMENT ?
    _("Payment Items") : _("Deposit Items"), $_SESSION['pay_items']);
gl_options_controls($_SESSION['pay_items']);
echo "</td>";
end_row();
end_table(1);

    start_table(TABLESTYLE2);

    file_row(_("Attach File") . ":", 'filename', 'filename');
    if (isset($_SESSION['pay_items']->approve_trans_id))
        show_attachments(ST_DRAFT, $_SESSION['pay_items']->approve_trans_id);
    else
        show_attachments($_SESSION['pay_items']->trans_type, $_SESSION['pay_items']->order_id);

    end_table(1);

submit_center_first('Update', _("Update"), '', null);

if (approval_required($_SESSION['pay_items']->trans_type)) {
    if (isset($_SESSION['pay_items']->approve_trans_id))
        submit('update_draft_order', _('Update Draft'), true, _('Check entered data and save document as draft'), 'default');
    else
        submit('draft_order', _('Save as Draft'), true, _('Check entered data and save document as draft'), 'default');
    if ($_SESSION['approval']->direct_post === true && !isset($_SESSION['pay_items']->approve_trans_id))
        submit_center_last('Process', $_SESSION['pay_items']->trans_type == ST_BANKPAYMENT ? _("Process Payment") : _("Process Deposit"), '', 'default');
    else
        echo "</center>";
} else
    submit_center_last('Process', $_SESSION['pay_items']->trans_type == ST_BANKPAYMENT ? _("Process Payment") : _("Process Deposit"), '', 'default');

if (isset($_SESSION['pay_items']->approve_trans_id))
    show_approval_history($_SESSION['pay_items']->approve_trans_id);
// var_dump($_SESSION['pay_items']);
end_form();

//------------------------------------------------------------------------------------------------

end_page();

