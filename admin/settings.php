<?php

$page_security = 'SA_APPROVAL_SETUP';
$path_to_root  = '..';

include_once($path_to_root.'/includes/session.inc');
include_once($path_to_root.'/includes/types.inc');
add_access_extensions();

$js = '';
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(900, 500);

include_once($path_to_root.'/includes/ui.inc');
include_once($path_to_root.'/includes/db/approval_db.inc');
page(_($help_context = "Approval Rules"));
simple_page_mode(true);
unset($_SESSION['level_no']);

//--------------------------------------------------------------------------

function can_process($selected_id) {
    $levl_array = array();
    for($i=1; $i<=$_POST['level_no']; $i++){
        $levl_array[] = $_POST['role_id'.$i];
    }
    $temp_array = array_unique($levl_array);

    if(sizeof($levl_array) != sizeof($temp_array)) {
        display_error(_('Duplicated approval role.'));
        return false;
    }
    return true;
}

//--------------------------------------------------------------------------

if ($Mode=='ADD_ITEM' || $Mode=='UPDATE_ITEM') {

    if (can_process($selected_id)) {
        begin_transaction();

        delete_transaction_approval_rules($selected_id);

        if($_POST['level_no'] > 0) {
            for ($i=1; $i <= $_POST['level_no']; $i++) {
                add_transaction_approval_rule($selected_id, $_POST['role_id'.$i], $i);
            }
        }

        commit_transaction();

        if(isset($_SESSION['approval']))
            unset($_SESSION['approval']);

        display_notification(_('Approval rules for selected transaction type has been updated.'));
        $Mode = 'RESET';
    }
}

if($Mode == 'RESET') {
    $selected_id = -1;
    unset($_SESSION['level_no']);
}

//--------------------------------------------------------------------------

start_form();

if(list_updated('level_no')) {
    $_SESSION['level_no'] = $_POST['level_no'];
    $Ajax->activate('_page_body');
}

start_table(TABLESTYLE);
$th = array(_('Transaction Type'));
$max_levels = 0;
$level_count = 0;
foreach($systypes_array as $type_id => $type_str) {
    $myrows1 = get_transaction_approval_rule($type_id);
    if($max_levels < db_num_rows($myrows1))
        $max_levels = db_num_rows($myrows1);
}
for($i=1; $i<=$max_levels; $i++) {
    $th[] = _('Level').'&nbsp;'.$i;
}
$th[] = _('Edit');
inactive_control_column($th);

table_header($th);

$k = 0;

foreach($systypes_array as $i=>$type) {

    if(in_array($i, array(ST_CUSTOMER, ST_SUPPLIER, ST_DIMENSION, ST_SALESQUOTE, ST_SALESORDER, ST_COSTUPDATE,ST_DRAFT,ST_INVRECONCILE,ST_PRODUCTION_PLAN)))
        continue;

    if($selected_id == $i)
        start_row("class='overduebg'");
    else
        alt_table_row_color($k);

    label_cell($type);
    $myrows2 = get_transaction_approval_rule($i);
    $level_no = db_num_rows($myrows2);

    if($level_no == 0) {
        for($t=1; $t<=$max_levels; $t++) {
            label_cell('');
        }
    }
    elseif($level_no > 0 && $level_no < $max_levels) {
        while($rule = db_fetch($myrows2)) {
            $role_name = get_security_role($rule['role_id'])['role'];
            label_cell($role_name);
        }
        for($t=$level_no; $t<$max_levels; $t++) {
            label_cell('');
        }
    }
    elseif($level_no == $max_levels) {
        while($rule = db_fetch($myrows2)) {
            $role_name = get_security_role($rule['role_id'])['role'];
            label_cell($role_name);
        }
    }

    edit_button_cell('Edit'.$i, _('Edit'));
    end_row();
}
end_table();

if($selected_id != -1)
    display_note(_('Marked row is being edited'), 0, 0, "class='overduefg'");

start_table(TABLESTYLE2);

if($selected_id != -1) {

    if($Mode == 'Edit') {
        $myrows3 = get_transaction_approval_rule($selected_id);
        $_POST['level_no'] = isset($_SESSION['level_no']) ? $_SESSION['level_no'] : db_num_rows($myrows3);
        foreach($myrows3 as $rule) {
            $_POST['role_id'.$rule['approval_level']] = $rule['role_id'];
        }
    }
    hidden('selected_id', $selected_id);

    label_row(_('Transaction Type:'), $systypes_array[$selected_id]);
    approval_number_list_row(_('Levels Number:'), 'level_no', null, 1, 9, _('Approval Not Required'), true); // Maximum 9 levels
    if(isset($_POST['level_no'])) {
        for($i=1; $i<=$_POST['level_no']; $i++) {
            security_roles_list_row(_('Level').'&nbsp;'.$i.':', 'role_id'.$i);
        }
    }
}

end_table(1);

if($selected_id != -1)
    submit_add_or_update_center(false, '', 'both');

end_form();
end_page();
