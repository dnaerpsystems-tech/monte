<?php
/**********************************************************************
 * Petty Cash Management Module - Branch Petty Cash Account Setup
 * Copyright (C) Monterose ERP System
 ***********************************************************************/
$page_security = 'SA_PETTYCASH_SETUP';
$path_to_root = "../..";

include($path_to_root . "/includes/session.inc");
page(_($help_context = "Branch Petty Cash Account Setup"));

include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/gl/pettycash/includes/db/pettycash_db.inc");
include_once($path_to_root . "/gl/pettycash/includes/pettycash_ui.inc");

simple_page_mode(true);

//-----------------------------------------------------------------------------------
// Add or Update Processing
//-----------------------------------------------------------------------------------
if ($Mode == 'ADD_ITEM' || $Mode == 'UPDATE_ITEM') {
    $input_error = 0;

    // Validate location
    if (strlen($_POST['loc_code']) == 0) {
        $input_error = 1;
        display_error(_("You must select a branch/location."));
        set_focus('loc_code');
    }

    // Validate GL account
    if ($input_error == 0 && strlen($_POST['pc_gl_account']) == 0) {
        $input_error = 1;
        display_error(_("You must select a GL account for petty cash."));
        set_focus('pc_gl_account');
    }

    // Validate name
    if ($input_error == 0 && strlen($_POST['pc_name']) == 0) {
        $input_error = 1;
        display_error(_("The petty cash account name cannot be empty."));
        set_focus('pc_name');
    }

    // Check for duplicate location (on add only)
    if ($input_error == 0 && $Mode == 'ADD_ITEM') {
        if (location_has_petty_cash_account($_POST['loc_code'])) {
            $input_error = 1;
            display_error(_("This branch already has a petty cash account configured."));
            set_focus('loc_code');
        }
    }

    // Check for duplicate location (on update, excluding current record)
    if ($input_error == 0 && $Mode == 'UPDATE_ITEM') {
        if (location_has_petty_cash_account($_POST['loc_code'], $selected_id)) {
            $input_error = 1;
            display_error(_("This branch already has a petty cash account configured."));
            set_focus('loc_code');
        }
    }

    // Validate max limit
    $max_limit = input_num('max_limit', 0);
    if ($input_error == 0 && $max_limit < 0) {
        $input_error = 1;
        display_error(_("Maximum limit cannot be negative."));
        set_focus('max_limit');
    }

    if ($input_error == 0) {
        if ($Mode == 'UPDATE_ITEM') {
            update_petty_cash_account(
                $selected_id,
                $_POST['pc_gl_account'],
                $_POST['pc_name'],
                $max_limit
            );
            display_notification(_('Branch petty cash account has been updated.'));
        } else {
            add_petty_cash_account(
                $_POST['loc_code'],
                $_POST['pc_gl_account'],
                $_POST['pc_name'],
                $max_limit
            );
            display_notification(_('New branch petty cash account has been added.'));
        }
        $Mode = 'RESET';
    }
}

//-----------------------------------------------------------------------------------
// Delete Processing
//-----------------------------------------------------------------------------------
if ($Mode == 'Delete') {
    $cancel_delete = 0;

    // Check if there are any issuances or expenses for this account
    $account = get_petty_cash_account($selected_id);
    if ($account) {
        // Check for issuances
        $sql = "SELECT COUNT(*) as cnt FROM ".TB_PREF."petty_cash_issuance 
                WHERE loc_code = ".db_escape($account['loc_code']);
        $result = db_query($sql, "Could not check issuances");
        $row = db_fetch($result);
        if ($row['cnt'] > 0) {
            $cancel_delete = 1;
            display_error(_("Cannot delete this account because petty cash issuances exist for this branch."));
        }

        // Check for expenses
        if (!$cancel_delete) {
            $sql = "SELECT COUNT(*) as cnt FROM ".TB_PREF."petty_cash_expense 
                    WHERE loc_code = ".db_escape($account['loc_code']);
            $result = db_query($sql, "Could not check expenses");
            $row = db_fetch($result);
            if ($row['cnt'] > 0) {
                $cancel_delete = 1;
                display_error(_("Cannot delete this account because petty cash expenses exist for this branch."));
            }
        }

        // Check for GL transactions
        if (!$cancel_delete) {
            $sql = "SELECT COUNT(*) as cnt FROM ".TB_PREF."gl_trans 
                    WHERE account = ".db_escape($account['pc_gl_account']);
            $result = db_query($sql, "Could not check GL transactions");
            $row = db_fetch($result);
            if ($row['cnt'] > 0) {
                $cancel_delete = 1;
                display_error(_("Cannot delete this account because GL transactions exist for this account."));
            }
        }
    }

    if (!$cancel_delete) {
        $sql = "DELETE FROM ".TB_PREF."petty_cash_accounts WHERE id = ".db_escape($selected_id);
        db_query($sql, "Could not delete petty cash account");
        display_notification(_('Branch petty cash account has been deleted.'));
    }
    $Mode = 'RESET';
}

//-----------------------------------------------------------------------------------
// Reset Mode
//-----------------------------------------------------------------------------------
if ($Mode == 'RESET') {
    $selected_id = -1;
    $_POST['loc_code'] = '';
    $_POST['pc_gl_account'] = '';
    $_POST['pc_name'] = '';
    $_POST['max_limit'] = '';
}

//-----------------------------------------------------------------------------------
// Display Existing Accounts List
//-----------------------------------------------------------------------------------
$result = get_all_petty_cash_accounts(check_value('show_inactive'));

start_form();

start_table(TABLESTYLE, "width='80%'");

$th = array(
    _("Branch/Location"),
    _("Petty Cash Name"),
    _("GL Account"),
    _("Maximum Limit"),
    _("Current Balance"),
    "", ""
);
inactive_control_column($th);
table_header($th);

$k = 0;
while ($myrow = db_fetch($result)) {
    alt_table_row_color($k);

    label_cell($myrow['location_name']);
    label_cell($myrow['pc_name']);
    label_cell($myrow['pc_gl_account'] . " - " . $myrow['gl_account_name']);
    amount_cell($myrow['max_limit']);
    
    // Calculate and display current balance
    $balance = get_petty_cash_balance($myrow['loc_code']);
    echo "<td align='right'>" . display_petty_cash_balance($myrow['loc_code']) . "</td>";

    inactive_control_cell($myrow['id'], $myrow['inactive'], 'petty_cash_accounts', 'id');
    edit_button_cell("Edit" . $myrow['id'], _("Edit"));
    delete_button_cell("Delete" . $myrow['id'], _("Delete"));

    end_row();
}

inactive_control_row($th);
end_table(1);

//-----------------------------------------------------------------------------------
// Entry/Edit Form
//-----------------------------------------------------------------------------------
start_table(TABLESTYLE2);

if ($selected_id != -1) {
    if ($Mode == 'Edit') {
        $myrow = get_petty_cash_account($selected_id);
        $_POST['loc_code'] = $myrow['loc_code'];
        $_POST['pc_gl_account'] = $myrow['pc_gl_account'];
        $_POST['pc_name'] = $myrow['pc_name'];
        $_POST['max_limit'] = $myrow['max_limit'];
    }
    hidden('selected_id', $selected_id);
}

// Location dropdown
if ($selected_id != -1) {
    // Editing - show locked location or use special dropdown
    label_row(_("Branch/Location:"), get_post('loc_code') . " - " . 
              get_location_name(get_post('loc_code')));
    hidden('loc_code', $_POST['loc_code']);
} else {
    // Adding new - show only locations without PC accounts
    echo "<tr><td class='label'>" . _("Branch/Location:") . "</td><td>";
    echo locations_without_pc_list('loc_code', null, false);
    echo "</td></tr>";
}

// GL Account dropdown
gl_all_accounts_list_row(_("Petty Cash GL Account:"), 'pc_gl_account', null, false, false, 
                          _("Select GL Account"));

// Name
text_row(_("Petty Cash Name:"), 'pc_name', null, 50, 60);

// Maximum limit
amount_row(_("Maximum Limit:"), 'max_limit', null, null, _("Leave empty or 0 for no limit"));

end_table(1);

submit_add_or_update_center($selected_id == -1, '', 'both');

end_form();

//-----------------------------------------------------------------------------------
// Helper function to get location name
//-----------------------------------------------------------------------------------
function get_location_name($loc_code) {
    $sql = "SELECT location_name FROM ".TB_PREF."locations WHERE loc_code = ".db_escape($loc_code);
    $result = db_query($sql, "Could not get location name");
    $row = db_fetch($result);
    return $row ? $row['location_name'] : '';
}

end_page();
