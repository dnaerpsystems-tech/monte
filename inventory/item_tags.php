<?php
/**********************************************************************
 * Copyright (C) SolutionERP.
 ***********************************************************************/
$path_to_root = "..";
include($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/types.inc"); // For tag constants
include_once($path_to_root . "/inventory/includes/db/item_tags_db.inc");
include($path_to_root . "/includes/ui.inc");

// Set up page security based on what type of tags we're working with
if (@$_GET['type'] == "item" || get_post('type') == TAG_ITEM) {
    $page_security = 'SA_ITEM_TAGS';
}
if (!isset($_POST['type'])) {
    if ($_GET['type'] == "item")
        $_POST['type'] = TAG_ITEM;
    else
        die(_("Unspecified tag type"));
}

$_SESSION['page_title'] = _($help_context = "Item Tags");


page($_SESSION['page_title']);

simple_page_mode(true);

//-----------------------------------------------------------------------------------

function can_process()
{
    if (strlen($_POST['name']) == 0) {
        display_error(_("The tag name cannot be empty."));
        set_focus('name');
        return false;
    }
    return true;
}

//-----------------------------------------------------------------------------------

if ($Mode == 'ADD_ITEM' || $Mode == 'UPDATE_ITEM') {
    if (can_process()) {
        if ($selected_id != -1) {
            if ($ret = update_item_tag($selected_id, $_POST['name'], $_POST['description']))
                display_notification(_('Selected tag settings have been updated'));
        } else {
            if ($ret = add_item_tag($_POST['type'], $_POST['name'], $_POST['description']))
                display_notification(_('New tag has been added'));
        }
        if ($ret) $Mode = 'RESET';
    }
}

//-----------------------------------------------------------------------------------

function can_delete($selected_id)
{
    if ($selected_id == -1)
        return false;
    $result = get_records_associated_with_item_tag($selected_id);

    if (db_num_rows($result) > 0) {
        display_error(_("Cannot delete this item  tag because records have been created referring to it."));
        return false;
    }

    return true;
}


//-----------------------------------------------------------------------------------

if ($Mode == 'Delete') {
    if (can_delete($selected_id)) {
        delete_item_tag($selected_id);
        display_notification(_('Selected tag has been deleted'));
    }
    $Mode = 'RESET';
}

//-----------------------------------------------------------------------------------

if ($Mode == 'RESET') {
    $selected_id = -1;
    $_POST['name'] = $_POST['description'] = '';
}

//-----------------------------------------------------------------------------------

$result = get_item_tags($_POST['type'], check_value('show_inactive'));

start_form();
start_table(TABLESTYLE);
$th = array(_("Tag Name"), _("Tag Description"), "", "");
inactive_control_column($th);
table_header($th);

$k = 0;
while ($myrow = db_fetch($result)) {
    alt_table_row_color($k);

    label_cell($myrow['name']);
    label_cell($myrow['description']);
    inactive_control_cell($myrow["id"], $myrow["inactive"], 'tags', 'id');
    edit_button_cell("Edit" . $myrow["id"], _("Edit"));
    delete_button_cell("Delete" . $myrow["id"], _("Delete"));
    end_row();
}

inactive_control_row($th);
end_table(1);

//-----------------------------------------------------------------------------------

start_table(TABLESTYLE2);

if ($selected_id != -1) // We've selected a tag 
{
    if ($Mode == 'Edit') {
        // Editing an existing tag
        $myrow = get_item_tag($selected_id);

        $_POST['name'] = $myrow["name"];
        $_POST['description'] = $myrow["description"];
    }
    // Note the selected tag
    hidden('selected_id', $selected_id);
}

text_row_ex(_("Tag Name:"), 'name', 15, 200);
text_row_ex(_("Tag Description:"), 'description', 40, 200);
hidden('type');

end_table(1);

submit_add_or_update_center($selected_id == -1, '', 'both');

end_form();

//------------------------------------------------------------------------------------

end_page();

