<?php
/**
 * Created by PhpStorm.
 * User: MB
 * Date: 19-05-2018
 * Time: 09:57 AM
 */

$page_security = 'SA_PRODUCTION_PLAN_INQUIRY';
$path_to_root = '../..';
include($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/ui/items_cart.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/admin/db/fiscalyears_db.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/gl/includes/gl_db.inc");
include_once($path_to_root . "/admin/db/voiding_db.inc");
include_once($path_to_root . "/inventory/includes/inventory_db.inc");

include_once($path_to_root . "/reporting/includes/reporting.inc");
add_access_extensions();
$js = '';
set_focus('account');
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();

page(_($help_context = "Production Plan Inquiry"), false, false, '', $js);

//-----------------------------------------------------------------------------------
// Ajax updates
//
if (get_post('Search')) {
    $Ajax->activate('tr_pending_tbl');
}

start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();
ref_cells(_("#:"), 'ProductionId', '', null, '', true);
ref_cells(_("Reference:"), 'Ref', '', null, _('Enter reference fragment or leave empty'));

date_cells(_("From:"), 'FromDate', '', null, 0, -1, 0);
date_cells(_("To:"), 'ToDate');
locations_list_cells(_("Location:"), 'StockLocation', null, true);
end_row();
end_table();
start_table(TABLESTYLE_NOBORDER);
start_row();
stock_manufactured_items_list_cells(_("for item:"), 'SelectedStockItem', null, true);
check_cells(_('Show All:'), 'show_all', check_value('show_all'));

submit_cells('Search', _("Search"), '', '', 'default');
end_row();
end_table(1);

hidden('prompt_message', "");
hidden('void_message', "");
function systype_name($dummy, $type)
{
    global $systypes_array;

    return $systypes_array[$type];
}

function create_workorder($row)
{
    if ($row['status'] == 0) {
        return button('approve' . $row["trans_no"], "Process Work Order", "Process Work Order", ICON_OK);

    } else {
        return 'Work Order Created';
    }
}

function prt_link($row)
{
    return print_document_link($row['trans_no'], _("Print"), true, ST_PRODUCTION_PLAN, ICON_PRINT);
}

function view_link($row)
{
    return viewer_link($row["trans_no"], 'manufacturing/view/view_production_plan.php?trans_no=' . $row["trans_no"]);
}

function edit_link($row)
{
    if ($row['status'] == 0) {
        return pager_link(_("Edit Plan"), "/manufacturing/production_plan_entry.php?ModifyProduction=" . $row["trans_no"], ICON_EDIT);

    } else {
        return '';
    }
}

$aid = find_submit('approve');
if ($aid > 0) {
    $pr = get_all_production_plan_details($aid);
    $mpr = array();
    $no_bom = '';
    while ($mrow = db_fetch($pr)) {
        $mpr[] = $mrow;
        if (!has_bom($mrow['stock_id']) && $mrow['type'] != WO_ADVANCED)
            $no_bom = $mrow['stock_id'];
    }
    if ($no_bom == '') {
        foreach ($mpr as $pr_items) {
            $ref = $Refs->get_next(ST_WORKORDER);
            $trans_no = add_work_order_pr($ref, $pr_items['loc'], $pr_items['qty'], $pr_items['stock_id'], $pr_items['type'], sql2date($pr_items['tran_date']),
                sql2date($pr_items['req_date']), $pr_items['wmemo'], 0, '', 0, '', $pr_items['plan_id']);
            $Refs->save(ST_WORKORDER, $trans_no, $ref);
        }
        $pt = get_production_plan_header($aid);
        update_production_status($pt['trans_id'], 1);
        display_notification(_("Work Order has been generated"));
    } else {
        display_error(_("Unable to procees the production plan. Some of the items does not have BOM " . $no_bom));
    }

    $Ajax->activate('tr_pending_tbl');
}


$sql = get_sql_for_production_plan_inquiry(get_post('FromDate'),
    get_post('ToDate'), get_post('StockLocation'), get_post('Ref'), get_post('show_all'), get_post('SelectedStockItem'), get_post('ProductionId'));

$cols = array(
    _("Date") => array('name' => '', 'type' => 'date', 'ord' => 'desc'),
    _("Trans #") => array('fun' => 'view_link', 'align' => 'center'),
    _("Location"),
    _("Reference") => array('align' => 'center'),
    array('insert' => true, 'fun' => 'edit_link'),
    array('insert' => true, 'fun' => 'create_workorder'),
    array('insert' => true, 'fun' => 'prt_link'),
);
$table = new_db_pager('tr_pending_tbl', $sql, $cols);

$table->width = "80%";

display_db_pager($table);

end_form();
end_page();
