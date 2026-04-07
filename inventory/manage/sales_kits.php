<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_SALESKIT';
$path_to_root = "../..";
include_once($path_to_root . "/includes/session.inc");
include($path_to_root . "/reporting/includes/tcpdf.php");
$js = "";
if ($SysPrefs->use_popup_windows && $SysPrefs->use_popup_search)
    $js .= get_js_open_window(900, 500);

page(_($help_context = "Sales Kits & Alias Codes"), false, false, "", $js);

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/data_checks.inc");

check_db_has_stock_items(_("There are no items defined in the system."));

simple_page_mode(true);

//--------------------------------------------------------------------------------------------------
function display_kit_items($selected_kit)
{
    $result = get_item_kit($selected_kit);
    div_start('bom');
    start_table(TABLESTYLE, "width='60%'");
    $th = array(_("Stock Item"), _("Description"), _("Quantity"), _("Units"),
        '', '');
    table_header($th);

    $k = 0;
    while ($myrow = db_fetch($result)) {

        alt_table_row_color($k);

        label_cell($myrow["stock_id"]);
        label_cell($myrow["comp_name"]);
        qty_cell($myrow["quantity"], false,
            $myrow["units"] == '' ? user_qty_dec() : get_qty_dec($myrow["stock_id"]));
        label_cell($myrow["units"] == '' ? _('kit') : $myrow["units"]);
        edit_button_cell("Edit" . $myrow['id'], _("Edit"));
        delete_button_cell("Delete" . $myrow['id'], _("Delete"));
        end_row();

    } //END WHILE LIST LOOP
    end_table();
    div_end();
}

function del_kit_image($stock_id)
{
    foreach (array('jpg', 'png', 'gif') as $ext) {
        $filename = company_path() . '/kit_images/' . item_img_name($stock_id) . "." . $ext;
        if (file_exists($filename) && !unlink($filename))
            return false;
    }
    return true;
}

function show_kit_image($stock_id)
{
    global $SysPrefs;

    $check_remove_image = false;
    $stock_img_link = _("No image");

    if (@$stock_id)
        foreach (array('jpg', 'png', 'gif') as $ext) {
            $file = company_path() . '/kit_images/' . item_img_name($stock_id) . ".$ext";
            if (file_exists($file)) {
                // rand() call is necessary here to avoid caching problems.
                $check_remove_image = true; // fixme
                $stock_img_link = "<img id='item_img' alt = '[" . $stock_id . ".$ext" . "]' src='" . $file . "?nocache=" . rand() . "'"
                    . " height='" . $SysPrefs->pic_height . "' border='0'>";
                break;
            }
        }

    label_row("&nbsp;", $stock_img_link);
    if ($check_remove_image)
        check_row(_("Delete Image:"), 'del_image');
}

$upload_file = "";
if (isset($_FILES['pic']) && $_FILES['pic']['name'] != '') {
    global $Ajax;
    $stock_id = $_POST['item_code']==''?$_POST['kit_code']:$_POST['item_code'];
    $result = $_FILES['pic']['error'];
    $upload_file = 'Yes'; //Assume all is well to start off with
    $filename = company_path() . '/kit_images';
    if (!file_exists($filename)) {
        mkdir($filename);
    }
    $filename .= "/" . item_img_name($stock_id) . (substr(trim($_FILES['pic']['name']), strrpos($_FILES['pic']['name'], '.')));

    if ($_FILES['pic']['error'] == UPLOAD_ERR_INI_SIZE) {
        display_error(_('The file size is over the maximum allowed.'));
        $upload_file = 'No';
    } elseif ($_FILES['pic']['error'] > 0) {
        display_error(_('Error uploading file.'));
        $upload_file = 'No';
    }

    //But check for the worst
    if ((list($width, $height, $type, $attr) = getimagesize($_FILES['pic']['tmp_name'])) !== false)
        $imagetype = $type;
    else
        $imagetype = false;

    if ($imagetype != IMAGETYPE_GIF && $imagetype != IMAGETYPE_JPEG && $imagetype != IMAGETYPE_PNG) {    //File type Check
        display_warning(_('Only graphics files can be uploaded'));
        $upload_file = 'No';
    } elseif (!in_array(strtoupper(substr(trim($_FILES['pic']['name']), strlen($_FILES['pic']['name']) - 3)), array('JPG', 'PNG', 'GIF'))) {
        display_warning(_('Only graphics files are supported - a file extension of .jpg, .png or .gif is expected'));
        $upload_file = 'No';
    } elseif ($_FILES['pic']['size'] > ($SysPrefs->max_image_size * 1024)) { //File Size Check
        display_warning(_('The file size is over the maximum allowed. The maximum size allowed in KB is') . ' ' . $SysPrefs->max_image_size);
        $upload_file = 'No';
    } elseif ($_FILES['pic']['type'] == "text/plain") {  //File type Check
        display_warning(_('Only graphics files can be uploaded'));
        $upload_file = 'No';
    } elseif (!del_kit_image($stock_id)) {
        display_error(_('The existing image could not be removed'));
        $upload_file = 'No';
    }

    if ($upload_file == 'Yes') {
        $result = move_uploaded_file($_FILES['pic']['tmp_name'], $filename);
        if ($msg = check_image_file($filename)) {
            display_error($msg);
            unlink($filename);
            $upload_file = 'No';
        }
    }
    $Ajax->activate('details');
    /* EOF Add Image upload for New Item  - by Ori */
}


//--------------------------------------------------------------------------------------------------

function update_kit($selected_kit, $component_id)
{
    global $Mode, $Ajax;
    $_SESSION['kit_check'] = array();
    if (!check_num('quantity', 0)) {
        display_error(_("The quantity entered must be numeric and greater than zero."));
        set_focus('quantity');
        return 0;
    } elseif (get_post('description') == '') {
        display_error(_("Item code description cannot be empty."));
        set_focus('description');
        return 0;
    } elseif ($component_id == -1)    // adding new component to alias/kit with optional kit creation
    {
        if ($selected_kit == '') { // New kit/alias definition
            if (get_post('kit_code') == '') {
                display_error(_("Kit/alias code cannot be empty."));
                set_focus('kit_code');
                return 0;
            }
            $kit = get_item_kit(get_post('kit_code'));
            if (db_num_rows($kit)) {
                $input_error = 1;
                display_error(_("This item code is already assigned to stock item or sale kit."));
                set_focus('kit_code');
                return 0;
            }
        }
    }

    /*Now check to see that the component is not already in the kit */
    if ($selected_kit==get_post('component') ||check_item_in_kit($component_id, $selected_kit, get_post('component'))) {
        display_error(_("The selected component is already in this kit. You can modify it's quantity but it cannot appear more than once in the same kit."));
        set_focus('component');
        return 0;
    }
    check_kit_can_be_added($selected_kit,get_post('component'));
    if(in_array('exist',$_SESSION['kit_check'])){
        display_error(_("The selected component is already using this kit as component."));
        set_focus('component');
        return 0;
    }
    if ($component_id == -1) { // new component in alias/kit
        if ($selected_kit == '') {
            $selected_kit = get_post('kit_code');
            $msg = _("New alias code has been created.");
        } else
            $msg = _("New component has been added to selected kit.");

        add_item_code($selected_kit, get_post('component'), get_post('description'),
            get_post('category'), input_num('quantity'), 0, get_post('units'));
        display_notification($msg);

    } else { // update component
        $props = get_kit_props($selected_kit);
        update_item_code($component_id, $selected_kit, get_post('component'),
            $props['description'], $props['category_id'], input_num('quantity'), 0, get_post('units'));
        display_notification(_("Component of selected kit has been updated."));
    }
    unset($_SESSION['kit_check']);
    $Mode = 'RESET';
    $Ajax->activate('_page_body');

    return $selected_kit;
}

//--------------------------------------------------------------------------------------------------

if (get_post('update_name')) {
    if (check_value('del_image'))
        del_kit_image( get_post('item_code'));
    update_kit_props(get_post('item_code'), get_post('description'), get_post('category'), get_post('units'));
    display_notification(_('Kit common properties has been updated'));
    $Ajax->activate('_page_body');
}

if ($Mode == 'ADD_ITEM' || $Mode == 'UPDATE_ITEM') {
    if ($selected_kit = update_kit(get_post('item_code'), $selected_id))
        $_POST['item_code'] = $selected_kit;
}

if ($Mode == 'Delete') {
    // Before removing last component from selected kit check
    // if selected kit is not included in any other kit.
    //
    $other_kits = get_where_used($_POST['item_code']);
    $num_kits = db_num_rows($other_kits);

    $kit = get_item_kit($_POST['item_code']);
    if ((db_num_rows($kit) == 1) && $num_kits) {

        $msg = _("This item cannot be deleted because it is the last item in the kit used by following kits")
            . ':<br>';

        while ($num_kits--) {
            $kit = db_fetch($other_kits);
            $msg .= "'" . $kit[0] . "'";
            if ($num_kits) $msg .= ',';
        }
        display_error($msg);
    }else if(!check_kit_usage($_POST['item_code'], false)){
        display_error(_("This kit cannot be deleted because it has transactions"));
    }else {
        delete_item_code($selected_id);
        display_notification(_("The component item has been deleted from this bom"));
        $Mode = 'RESET';
    }
}

if ($Mode == 'RESET') {
    $selected_id = -1;
    unset($_POST['quantity']);
    unset($_POST['component']);
}

function check_kit_usage($item_code, $dispmsg = true)
{
    $msg = kit_in_foreign_codes($item_code);

    if ($msg != '') {
        if ($dispmsg) display_error($msg);
        return false;
    }
    return true;
}

function check_kit_can_be_added($item_code,$component,$cont=array())
{

    $kit = get_item_kit($component);
    while ($item = db_fetch($kit)) {
        if (!$item['is_foreign'] && $item['item_code'] != $item['stock_id']) {
            if($item_code==$item['stock_id']){
                $_SESSION['kit_check'][] = 'exist';
                break;
            }
            check_kit_can_be_added($item_code,$item['stock_id'],$cont);
        }
    }
}
//--------------------------------------------------------------------------------------------------

start_form(true);

echo "<center>" . _("Select a sale kit:") . "&nbsp;";
echo sales_items_kits_list('item_code', null, _('New kit'), true);
echo "</center><br>";
$props = get_kit_props($_POST['item_code']);

$fresh_kit = get_post('item_code') == '' || check_kit_usage($_POST['item_code'], false);

if (list_updated('item_code')) {
    if (get_post('item_code') == '')
        $_POST['description'] = '';
    $Ajax->activate('_page_body');
}

$selected_kit = $_POST['item_code'];
//----------------------------------------------------------------------------------
if (get_post('item_code') == '') {
// New sales kit entry
    start_table(TABLESTYLE2);
    text_row(_("Alias/kit code:"), 'kit_code', null, 20, 20);
} else {
    // Kit selected so display bom or edit component
    $_POST['description'] = $props['description'];
    $_POST['category'] = $props['category_id'];
    $_POST['units'] = $props['units'];
    start_table(TABLESTYLE2);
    text_row(_("Description:"), 'description', null, 50, 200);
    stock_categories_list_row(_("Category:"), 'category', null);
    stock_units_list_row(_('Units of Measure:'), 'units', null, $fresh_kit);
    file_row(_("Image File (.jpg)") . ":", 'pic', 'pic'); // fixme: png/gif
    show_kit_image(@$_POST['item_code']);
    submit_row('update_name', _("Update"), false, 'align=center colspan=2', _('Update kit/alias name'), true);
    end_row();
    end_table(1);
    display_kit_items($selected_kit);
    echo '<br>';
    start_table(TABLESTYLE2);
}

if ($Mode == 'Edit') {
    $myrow = get_item_code($selected_id);
    $_POST['component'] = $myrow["stock_id"];
    $_POST['quantity'] = number_format2($myrow["quantity"], get_qty_dec($myrow["stock_id"]));
}
hidden("selected_id", $selected_id);


if (get_post('item_code') == '') { // new kit/alias
    if ($Mode != 'ADD_ITEM' && $Mode != 'UPDATE_ITEM') {
        $_POST['description'] = is_array($props) ? $props['description'] : '';
        $_POST['category'] = is_array($props) ? $props['category_id'] : '';
    }
    text_row(_("Description:"), 'description', null, 50, 200);
    stock_categories_list_row(_("Category:"), 'category', null);
    stock_units_list_row(_('Units of Measure:'), 'units', null, $fresh_kit);
}




if(check_item_is_kit(get_post('component'))){
    $res = get_kit_edit_info(get_post('component'));
    $dec = $res["decimals"] == '' ? user_qty_dec() : $res["decimals"];
    $units = $res["units"] == '' ? _('kits') : $res["units"];
}else{
    $res = get_item_edit_info(get_post('component'));
    $dec = $res["decimals"] == '' ? user_qty_dec() : $res["decimals"];
    $units = $res["units"] == '' ? _('kits') : $res["units"];
}

if (list_updated('component')) {
    $_POST['quantity'] = number_format2(1, $dec);
    $Ajax->activate('quantity');
    $Ajax->activate('category');
}
sales_local_items_list_row(_("Component:"), 'component', null, false, true);
qty_row(_("Quantity:"), 'quantity', number_format2(1, $dec), '', $units, $dec);

if (get_post('item_code') == '') {
    file_row(_("Image File (.jpg)") . ":", 'pic', 'pic'); // fixme: png/gif
    show_kit_image(@$_POST['item_code']);
}

end_table(1);
submit_add_or_update_center($selected_id == -1, '', 'both');
end_form();
//----------------------------------------------------------------------------------

end_page();

