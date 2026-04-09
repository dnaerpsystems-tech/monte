<?php
/**********************************************************************
 * Copyright (C) Monterose ERP System
 ***********************************************************************/
$page_security = 'SA_APPROVAL_LOC_SETUP';
$path_to_root = "..";
include($path_to_root . "/includes/session.inc");

page(_($help_context = "Approval Location Setup"));

include($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/db/inventory_db.inc");
include($path_to_root . "/admin/db/approval_loc_settings_db.inc");

simple_page_mode(true);

//-------------------------------------------------------------------------------------------

if ($Mode == 'ADD_ITEM' || $Mode == 'UPDATE_ITEM') {

    $input_error = 0;

    if ($input_error != 1) {

        if ($selected_id != -1) {
            update_approval_locations($selected_id, $_POST['role_id'], $_POST['locations']);
            $note = _('Selected Role has been updated');
        } else {
            add_approval_locations($_POST['role_id'], $_POST['locations']);
            $note = _('New Location has been added');
        }
        display_notification($note);
        $Mode = 'RESET';
    }
}

if ($Mode == 'Delete') {
    delete_approval_locations($selected_id);
    display_notification(_('Selected location assignment has been deleted'));
    $Mode = 'RESET';
}

if ($Mode == 'RESET') {
    $selected_id = -1;
    $sav = get_post('show_inactive');
    unset($_POST);
    $_POST['show_inactive'] = $sav;
}

//-------------------------------------------------------------------------------------------------

$result = get_approval_locations_all();

start_form();
start_table(TABLESTYLE);
$th = array(_("Role"), _("Location"), "", "");
table_header($th);

$k = 0;
while ($myrow = db_fetch($result)) {

    alt_table_row_color($k);
    label_cell(get_security_role($myrow['role_id'])['description']);
    label_cell(get_location_name($myrow['loc_code']));
    edit_button_cell("Edit" . $myrow["id"], _("Edit"));
    delete_button_cell("Delete" . $myrow["id"], _("Delete"));
    end_row();
}

end_table(1);

//-------------------------------------------------------------------------------------------------

div_start('edits');

start_table(TABLESTYLE2);

if ($selected_id != -1) {
    if ($Mode == 'Edit') {

        $myrow = get_approval_locations($selected_id);
        $_POST['role_id'] = $myrow["role_id"];
        $locations = get_approval_locations_with_role($myrow["role_id"]);
        $_POST['locations'] = $locations;
    }
    hidden('selected_id', $selected_id);
}

security_roles_list_row(_('Role:'), 'role_id');

location_multi_list_row(_("Location:"), 'locations', null, false, true);

end_table(1);
div_end();

submit_add_or_update_center($selected_id == -1, '', 'both');

end_form();

end_page();
