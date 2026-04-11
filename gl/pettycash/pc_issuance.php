<?php
/**********************************************************************
 * Petty Cash Management Module - Petty Cash Issuance
 * Copyright (C) Monterose ERP System
 *
 * Finance issues petty cash to branches
 ***********************************************************************/
$page_security = 'SA_PETTYCASH_ISSUANCE';
$path_to_root = "../..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");
include_once($path_to_root . "/gl/includes/gl_ui.inc");
include_once($path_to_root . "/gl/pettycash/includes/db/pettycash_db.inc");
include_once($path_to_root . "/gl/pettycash/includes/pettycash_ui.inc");

$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();

if (isset($_GET['AddedID'])) {
    $issuance_id = $_GET['AddedID'];

    page(_($help_context = "Petty Cash Issuance"), false, false, "", $js);

    $issuance = get_petty_cash_issuance($issuance_id);

    display_notification_centered(sprintf(_("Petty Cash Issuance %s has been processed."),
        $issuance['reference']));

    display_note(get_gl_view_str(ST_JOURNAL, $issuance['trans_no'],
        _("&View the GL Journal Entry")), 0, 1);

    hyperlink_params($_SERVER['PHP_SELF'], _("Enter &New Issuance"), "NewIssuance=1");

    display_footer_exit();
}

page(_($help_context = "Petty Cash Issuance"), false, false, "", $js);

//-----------------------------------------------------------------------------------
// Ajax update when location or bank account changes
//-----------------------------------------------------------------------------------
if (list_updated('loc_code') || list_updated('source_bank_account')) {
    $Ajax->activate('_page_body');
}

//-----------------------------------------------------------------------------------
// Handle new issuance request
//-----------------------------------------------------------------------------------
if (isset($_GET['NewIssuance']) || !isset($_POST['loc_code'])) {
    $_POST['issuance_date'] = new_doc_date();
    $_POST['memo_'] = '';
    $_POST['amount'] = '';
    $_POST['loc_code'] = '';
    $_POST['source_bank_account'] = '';
}

//-----------------------------------------------------------------------------------
// Validation
//-----------------------------------------------------------------------------------
function can_process()
{
    global $Refs;

    // Validate date
    if (!is_date($_POST['issuance_date'])) {
        display_error(_("The entered date is invalid."));
        set_focus('issuance_date');
        return false;
    }

    if (!is_date_in_fiscalyear($_POST['issuance_date'])) {
        display_error(_("The entered date is out of fiscal year or is closed for further data entry."));
        set_focus('issuance_date');
        return false;
    }

    // Validate location
    if (strlen($_POST['loc_code']) == 0) {
        display_error(_("You must select a branch/location."));
        set_focus('loc_code');
        return false;
    }

    // Check if location has petty cash account
    $pc_account = get_petty_cash_account_by_location($_POST['loc_code']);
    if (!$pc_account) {
        display_error(_("The selected branch does not have a petty cash account configured."));
        set_focus('loc_code');
        return false;
    }

    // Validate amount
    if (!check_num('amount', 0.01)) {
        display_error(_("The amount must be a positive number."));
        set_focus('amount');
        return false;
    }

    // Check max limit if set
    $amount = input_num('amount');
    if ($pc_account['max_limit'] > 0) {
        $current_balance = get_petty_cash_balance($_POST['loc_code']);
        $new_balance = $current_balance + $amount;
        if ($new_balance > $pc_account['max_limit']) {
            display_error(sprintf(_("This issuance would exceed the maximum limit of %s for this branch. Current balance: %s"),
                price_format($pc_account['max_limit']), price_format($current_balance)));
            set_focus('amount');
            return false;
        }
    }

    // Validate bank account
    if (!isset($_POST['source_bank_account']) || strlen($_POST['source_bank_account']) == 0) {
        display_error(_("You must select a source bank account."));
        set_focus('source_bank_account');
        return false;
    }

    return true;
}

//-----------------------------------------------------------------------------------
// Process Issuance
//-----------------------------------------------------------------------------------
if (isset($_POST['Process']) && can_process()) {
    global $Refs;

    $pc_account = get_petty_cash_account_by_location($_POST['loc_code']);
    $bank_account = get_bank_account($_POST['source_bank_account']);
    $amount = input_num('amount');
    $issuance_date = $_POST['issuance_date'];
    $memo = $_POST['memo_'];

    begin_transaction();

    // Create issuance record with reference from form
    $reference = $_POST['reference'];
    $issuance_id = add_petty_cash_issuance(
        $_POST['loc_code'],
        $issuance_date,
        $amount,
        $_POST['source_bank_account'],
        $memo,
        $reference
    );

    $issuance = get_petty_cash_issuance($issuance_id);

    // Create Journal Entry
    // Dr: Petty Cash Account (branch)
    // Cr: Bank Account

    $trans_no = get_next_trans_no(ST_JOURNAL);

    // Debit petty cash account
    add_gl_trans(ST_JOURNAL, $trans_no, $issuance_date, $pc_account['pc_gl_account'],
        0, 0, sprintf(_("Petty Cash Issuance %s to %s"), $reference, $pc_account['pc_name']),
        $amount, null);

    // Credit bank account
    add_gl_trans(ST_JOURNAL, $trans_no, $issuance_date, $bank_account['account_code'],
        0, 0, sprintf(_("Petty Cash Issuance %s to %s"), $reference, $pc_account['pc_name']),
        -$amount, null);

    // Add bank transaction
    add_bank_trans(ST_JOURNAL, $trans_no, $_POST['source_bank_account'],
        $reference, $issuance_date, -$amount, PT_MISC, 0,
        get_company_pref('curr_default'), "", 1);

    // Save reference
    $Refs->save(ST_JOURNAL, $trans_no, $reference);

    // Add journal header
    add_journal(ST_JOURNAL, $trans_no, $amount, $issuance_date, get_company_pref('curr_default'),
        $reference, '', 1, $issuance_date, $issuance_date);

    // Add comments
    add_comments(ST_JOURNAL, $trans_no, $issuance_date,
        sprintf(_("Petty Cash Issuance to %s. %s"), $pc_account['pc_name'], $memo));

    // Update issuance with journal reference
    update_petty_cash_issuance_trans($issuance_id, ST_JOURNAL, $trans_no);

    // Add history
    add_petty_cash_history(1, $issuance_id, 'issued', json_encode(array(
        'journal_no' => $trans_no,
        'amount' => $amount,
        'bank_account' => $bank_account['bank_account_name']
    )));

    // Send notification to branch users
    send_petty_cash_issuance_notification($issuance_id);

    commit_transaction();

    meta_forward($_SERVER['PHP_SELF'], "AddedID=$issuance_id");
}

//-----------------------------------------------------------------------------------
// Display Form
//-----------------------------------------------------------------------------------
start_form();

start_outer_table(TABLESTYLE2);

table_section(1);

date_row(_("Issuance Date:"), 'issuance_date', '', true);
ref_row(_("Reference:"), 'reference', '', $Refs->get_next(ST_PETTYCASH_ISSUANCE, null, get_post('issuance_date')), false, ST_PETTYCASH_ISSUANCE, array('date' => get_post('issuance_date')));

echo "<tr><td class='label'>" . _("Branch/Location:") . "</td><td>";
echo petty_cash_locations_list('loc_code', null, false, true);
echo "</td></tr>";

// Show current balance if location selected
if (!empty($_POST['loc_code'])) {
    $pc_account = get_petty_cash_account_by_location($_POST['loc_code']);
    if ($pc_account) {
        $current_balance = get_petty_cash_balance($_POST['loc_code']);
        label_row(_("Current Balance:"), display_petty_cash_balance($_POST['loc_code']));
        if ($pc_account['max_limit'] > 0) {
            label_row(_("Maximum Limit:"), price_format($pc_account['max_limit']));
            $available = $pc_account['max_limit'] - $current_balance;
            label_row(_("Available to Issue:"),
                "<span class='" . ($available > 0 ? 'stockmankofg' : 'redfg') . "'>" .
                price_format($available) . "</span>");
        }
    }
}

table_section(2);

amount_row(_("Amount:"), 'amount');

cash_bank_accounts_list_row(_("From Bank Account:"), 'source_bank_account', null, false);

textarea_row(_("Memo:"), 'memo_', null, 40, 4);

end_outer_table(1);

// Show preview of journal entry
if (!empty($_POST['loc_code']) && !empty($_POST['amount']) && input_num('amount') > 0) {
    $pc_account = get_petty_cash_account_by_location($_POST['loc_code']);
    if ($pc_account && !empty($_POST['source_bank_account'])) {
        $bank_account = get_bank_account($_POST['source_bank_account']);
        if ($bank_account) {
            $amount = input_num('amount');

            display_heading(_("Journal Entry Preview"));
            start_table(TABLESTYLE, "width='60%'");
            $th = array(_("Account"), _("Account Name"), _("Debit"), _("Credit"));
            table_header($th);

            // Debit line
            start_row();
            label_cell($pc_account['pc_gl_account']);
            label_cell($pc_account['gl_account_name'] . " (" . $pc_account['pc_name'] . ")");
            amount_cell($amount);
            label_cell("");
            end_row();

            // Credit line
            start_row();
            label_cell($bank_account['account_code']);
            label_cell(get_gl_account_name($bank_account['account_code']) . " (" . $bank_account['bank_account_name'] . ")");
            label_cell("");
            amount_cell($amount);
            end_row();

            end_table(1);
        }
    }
}

submit_center('Process', _("Process Issuance"), true, '', 'default');

end_form();

//-----------------------------------------------------------------------------------
// Notification function
//-----------------------------------------------------------------------------------
function send_petty_cash_issuance_notification($issuance_id)
{
    global $path_to_root;

    $issuance = get_petty_cash_issuance($issuance_id);
    if (!$issuance) return;

    // Get users for the branch
    $users = get_users_for_petty_cash_location($issuance['loc_code']);
    if (!$users) return;

    $company = get_company_prefs();

    $subject = sprintf(_("Petty Cash Issued: %s"), $issuance['reference']);

    $body = "<html><body>";
    $body .= "<h2>" . _("Petty Cash Issuance Notification") . "</h2>";
    $body .= "<p>" . sprintf(_("A petty cash issuance has been made to your branch.")) . "</p>";
    $body .= "<table border='1' cellpadding='5' cellspacing='0'>";
    $body .= "<tr><td><b>" . _("Reference") . "</b></td><td>" . $issuance['reference'] . "</td></tr>";
    $body .= "<tr><td><b>" . _("Branch") . "</b></td><td>" . $issuance['pc_name'] . "</td></tr>";
    $body .= "<tr><td><b>" . _("Amount") . "</b></td><td>" . price_format($issuance['amount']) . "</td></tr>";
    $body .= "<tr><td><b>" . _("Date") . "</b></td><td>" . sql2date($issuance['issuance_date']) . "</td></tr>";
    $body .= "<tr><td><b>" . _("Issued By") . "</b></td><td>" . $issuance['issued_by_name'] . "</td></tr>";
    if (!empty($issuance['memo_'])) {
        $body .= "<tr><td><b>" . _("Memo") . "</b></td><td>" . $issuance['memo_'] . "</td></tr>";
    }
    $body .= "</table>";
    $body .= "<p>" . _("You can now use this petty cash for approved expenses.") . "</p>";
    $body .= "<p><small>" . _("This is an automated message from") . " " . $company['coy_name'] . "</small></p>";
    $body .= "</body></html>";

    // Send to each user
    while ($user = db_fetch($users)) {
        if (!empty($user['email'])) {
            send_mail($user['email'], $user['real_name'], $subject, $body,
                $company['email'], $company['coy_name']);
        }
    }
}

/**
 * Get users who have access to a petty cash location
 */
function get_users_for_petty_cash_location($loc_code)
{
    $sql = "SELECT DISTINCT u.id, u.user_id, u.real_name, u.email
            FROM ".TB_PREF."approval_loc_setup als
            JOIN ".TB_PREF."users u ON u.role_id = als.role_id
            WHERE als.loc_code = ".db_escape($loc_code)."
            AND u.email IS NOT NULL
            AND u.email != ''
            AND u.inactive = 0";
    return db_query($sql, "Could not get users for location");
}

/**
 * Simple mail function
 */
function send_mail($to_email, $to_name, $subject, $body, $from_email, $from_name)
{
    global $path_to_root;

    include_once($path_to_root . "/reporting/includes/class.mail.inc");

    $mail = new email($from_name, $from_email);
    $mail->to($to_email);
    $mail->subject($subject);
    $mail->text($body);
    $mail->send();
}

end_page();
