<?php
/**********************************************************************
 * Petty Cash Management Module - View Issuance
 * Copyright (C) Monterose ERP System
 ***********************************************************************/
$page_security = 'SA_PETTYCASH_VIEW';
$path_to_root = "../../..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/gl/pettycash/includes/db/pettycash_db.inc");
include_once($path_to_root . "/gl/pettycash/includes/pettycash_ui.inc");

$is_popup = isset($_GET['popup']) && $_GET['popup'] == 1;
page(_($help_context = "View Petty Cash Issuance"), false, false, "", "", $is_popup);

if (!isset($_GET['issuance_id'])) {
    display_error(_("No issuance ID specified."));
    end_page();
    exit;
}

$issuance_id = $_GET['issuance_id'];
$issuance = get_petty_cash_issuance($issuance_id);

if (!$issuance) {
    display_error(_("Issuance not found."));
    end_page();
    exit;
}

display_heading(sprintf(_("Petty Cash Issuance: %s"), $issuance['reference']));

start_table(TABLESTYLE, "width='80%'");

// Header information
start_row();
label_cells(_("Reference"), $issuance['reference'], "class='label'");
label_cells(_("Date"), sql2date($issuance['issuance_date']), "class='label'");
end_row();

start_row();
label_cells(_("Branch"), $issuance['location_name'], "class='label'");
label_cells(_("Petty Cash Account"), $issuance['pc_name'], "class='label'");
end_row();

start_row();
label_cells(_("Amount"), price_format($issuance['amount']), "class='label'");
label_cells(_("From Bank Account"), $issuance['bank_account_name'], "class='label'");
end_row();

start_row();
label_cells(_("Issued By"), $issuance['issued_by_name'], "class='label'");
label_cells(_("Issued Date/Time"), sql2date($issuance['issued_date']) . " " .
    date('H:i', strtotime($issuance['issued_date'])), "class='label'");
end_row();

if (!empty($issuance['memo_'])) {
    start_row();
    label_cells(_("Memo"), $issuance['memo_'], "class='label'", "colspan='3'");
    end_row();
}

end_table(1);

// Show linked journal entry
if ($issuance['trans_no']) {
    display_heading2(_("Journal Entry"));

    $result = get_gl_trans(ST_JOURNAL, $issuance['trans_no']);

    start_table(TABLESTYLE, "width='80%'");
    $th = array(_("Account Code"), _("Account Name"), _("Debit"), _("Credit"), _("Memo"));
    table_header($th);

    while ($row = db_fetch($result)) {
        start_row();
        label_cell($row['account']);
        label_cell(get_gl_account_name($row['account']));
        if ($row['amount'] > 0) {
            amount_cell($row['amount']);
            label_cell("");
        } else {
            label_cell("");
            amount_cell(-$row['amount']);
        }
        label_cell($row['memo_']);
        end_row();
    }

    end_table(1);

    display_note(get_gl_view_str(ST_JOURNAL, $issuance['trans_no'], _("View Full Journal Entry")));
}

// Show history
display_heading2(_("History"));

$history = get_petty_cash_history(1, $issuance_id);

start_table(TABLESTYLE, "width='80%'");
$th = array(_("Date/Time"), _("Action"), _("User"), _("Comments"));
table_header($th);

while ($row = db_fetch($history)) {
    start_row();
    label_cell($row['action_date']);
    label_cell($row['action']);
    label_cell($row['action_by_name']);
    label_cell($row['comments']);
    end_row();
}

end_table(1);

// Navigation links (hide in popup mode)
if (!$is_popup) {
    br();
    hyperlink_params($path_to_root . "/gl/pettycash/inquiry/pc_balance_inquiry.php",
        _("Back to Balance Inquiry"), "");
}
end_page($is_popup);
