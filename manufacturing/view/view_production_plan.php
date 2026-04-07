
<?php
/**********************************************************************
 * Copyright (C) SolutionERP.
 ***********************************************************************/
$page_security = 'SA_MANUFTRANSVIEW';
$path_to_root = "../..";

include($path_to_root . "/includes/session.inc");
add_access_extensions();

page(_($help_context = "View Production Plan"), true);

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/production_plan_db.inc");

if (isset($_GET["trans_no"])) {
    $trans_no = $_GET["trans_no"];
}

$trans = get_production_plan_header($trans_no);


display_heading($systypes_array[ST_PRODUCTION_PLAN] . " #$trans_no");

echo "<br>";
start_table(TABLESTYLE2, "width='90%'");

start_row();
label_cells(_("Reference"), $trans['reference'], "class='tableheader2'");
label_cells(_("Date"), sql2date($trans['tran_date']), "class='tableheader2'");

end_row();
start_row();
label_cells(_("Location"), get_location_name($trans['loc']), "class='tableheader2'");
label_cells(_("Type"), $wo_types_array[$trans['type']], "class='tableheader2'");
end_row();


end_table(2);

start_table(TABLESTYLE, "width='90%'");

$th = array(_("Item Code"), _("Description"), _("Quantity"), _("Units"), ("Sales Order"), ("Memo"));
table_header($th);
$transfer_items = get_production_plan_items($trans_no);
$k = 0;
while ($item = db_fetch($transfer_items)) {
    alt_table_row_color($k);
    label_cell($item['stock_id']);
    label_cell($item['description']);
    qty_cell($item['qty'], false, get_qty_dec($item['stock_id']));
    label_cell($item['units']);
    label_cell($item['sales_order_id'], "align=right");
    label_cell(nl2br($item["memo_"]) . "<br>", "align=lef");
    end_row();
}
if ($trans['memo_'])
    label_row(_('Memo'), nl2br($trans["memo_"]) . "<br>", "class='tableheader2'", "colspan=6");
end_table(1);

is_voided_display(ST_LOCTRANSFER, $trans_no, _("This transfer has been voided."));

end_page(true, false, false, ST_LOCTRANSFER, $trans_no);
