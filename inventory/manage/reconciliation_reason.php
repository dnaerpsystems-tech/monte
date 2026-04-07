<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_RECON';
$path_to_root = "../..";
include($path_to_root . "/includes/session.inc");

page(_($help_context = "Inventory Reconciliation Reason"));

include_once($path_to_root . "/includes/ui.inc");

include_once($path_to_root . "/inventory/includes/db/reconciliation_reason_db.inc");

simple_page_mode(false);
//----------------------------------------------------------------------------------
if ($Mode == 'ADD_ITEM' || $Mode == 'UPDATE_ITEM') {

    //initialise no input errors assumed initially before we test
    $input_error = 0;

    if (strlen($_POST['code']) == 0) {
        $input_error = 1;
        display_error(_("The Reconciliation code cannot be empty."));
        set_focus('code');
    }
    $code=get_reconciliation_reason_by_id($_POST['code']);
    if ($_POST['code'] ==$code['code']) {
        $input_error = 1;
        display_error(_("The Reconciliation code is already exist."));
        set_focus('code');
    }
    if (strlen($_POST['description']) == 0) {
        $input_error = 1;
        display_error(_("The Reconciliation Reason cannot be empty."));
        set_focus('description');
    }

    if ($input_error != 1) {
        write_reconciliation_reason($selected_id,$_POST['code'], $_POST['description']);
        if ($selected_id != '')
            display_notification(_('Selected Reconciliation Reason has been updated'));
        else
            display_notification(_('New Reconciliation Reason has been added'));
        $Mode = 'RESET';
    }
}

//----------------------------------------------------------------------------------

if ($Mode == 'Delete') {

    // PREVENT DELETES IF DEPENDENT RECORDS IN 'stock_master'


        delete_reconciliation_reason($selected_id);
        display_notification(_('Selected Reconciliation Reason has been deleted'));

    $Mode = 'RESET';
}

if ($Mode == 'RESET') {
    $selected_id = '';
    $sav = get_post('show_inactive');
    unset($_POST);
    $_POST['show_inactive'] = $sav;
}

//----------------------------------------------------------------------------------

$result = get_all_reconciliation_reason(check_value('show_inactive'));

start_form();
start_table(TABLESTYLE, "width='40%'");
$th = array(_('Code'), _('Description'), "", "");
inactive_control_column($th);

table_header($th);
$k = 0; //row colour counter

while ($myrow = db_fetch($result)) {

    alt_table_row_color($k);

    label_cell($myrow["code"]);
    label_cell($myrow["name"]);
    $id = html_specials_encode($myrow["code"]);
    inactive_control_cell($id, $myrow["inactive"], 'item_units', 'code');
    edit_button_cell("Edit" . $id, _("Edit"));
    delete_button_cell("Delete" . $id, _("Delete"));
    end_row();
}

inactive_control_row($th);
end_table(1);

//----------------------------------------------------------------------------------

start_table(TABLESTYLE2);

if ($selected_id != '') {
    if ($Mode == 'Edit') {
        //editing an existing item category

        $myrow = get_reconciliation_reason_by_id($selected_id);
        $_POST['code'] = $myrow["code"];
        $_POST['description'] = $myrow["name"];

    }
    hidden('selected_id', $myrow["code"]);
}
if ($selected_id != '') {
    label_row(_("Reconciliation Code:"), $_POST['code']);
    hidden('code', $_POST['code']);
} else{

    text_row(_("Reconciliation Code:"), 'code', null, 20, 20);
}
text_row(_("Reconciliation Reason:"), 'description', null, 40, 40);
end_table(1);

submit_add_or_update_center($selected_id == '', '', 'both');

end_form();

end_page();

