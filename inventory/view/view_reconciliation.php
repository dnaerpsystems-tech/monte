<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_ITEMSTRANSVIEW';
$path_to_root = "../..";

include($path_to_root . "/includes/session.inc");

page(_($help_context = "View Reconciliation Adjustment"), true);

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/inventory/includes/inventory_db.inc");
include_once($path_to_root . "/inventory/includes/db/inventory_reconcilation_db.inc");

if (isset($_GET["trans_no"])) {
    $trans_no = $_GET["trans_no"];
}

display_heading($systypes_array[ST_INVRECONCILE] . " #$trans_no");

br(1);
$reconcile_items = get_stock_reconcile_items($trans_no);
$k = 0;
$header_shown = false;
while ($reconcile = db_fetch($reconcile_items)) {

    if (!$header_shown) {

        start_table(TABLESTYLE2, "width='90%'");
        start_row();
        label_cells(_("At Location"), $reconcile['location_name'], "class='tableheader2'");
        label_cells(_("Reference"), $reconcile['reference'], "class='tableheader2'", "colspan=6");
        label_cells(_("Date"), sql2date($reconcile['tran_date']), "class='tableheader2'");
        end_row();
        comments_display_row(ST_INVRECONCILE, $trans_no);

        end_table();
        $header_shown = true;

        echo "<br>";
        start_table(TABLESTYLE, "width='90%'");

        $th = array(_("Item Code"), _("Description"), _("Reconcile Quantity"), _("Variance"),
            _("Unit"),  _("Shelf Number"),_("Reason"),_("Unit Cost"));
        table_header($th);
    }

    alt_table_row_color($k);

    label_cell($reconcile['stock_id']);
    label_cell($reconcile['description']);
    qty_cell($reconcile['variants'], false, get_qty_dec($reconcile['stock_id']));
    $qoh = get_qoh_on_date($reconcile['stock_id'],$reconcile['loc_code']);
    label_cell($reconcile['qty']);
    label_cell($reconcile['units']);
    label_cell($reconcile['shelf_no']);
    $reason=get_reconciliation_reason($reconcile['reconciliation_code']);
    label_cell($reason['name']);
    amount_decimal_cell($reconcile['standard_cost']);
    end_row();
}

end_table(1);

is_voided_display(ST_INVRECONCILE, $trans_no, _("This reconciliation has been voided."));

end_page(true, false, false, ST_INVRECONCILE, $trans_no);
