<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_SUPPTRANSVIEW';
$path_to_root = "../..";

include_once($path_to_root . "/purchasing/includes/purchasing_db.inc");
include_once($path_to_root . "/includes/ui/items_cart.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/purchasing/includes/purchasing_ui.inc");

$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(900, 500);
page(_($help_context = "View Supplier Invoice"), true, false, "", $js);

if (isset($_GET["trans_no"])) {
    $trans_no = $_GET["trans_no"];
} elseif (isset($_POST["trans_no"])) {
    $trans_no = $_POST["trans_no"];
}

$supp_trans = new supp_trans(ST_SUPPINVOICE);

read_supp_invoice($trans_no, ST_SUPPINVOICE, $supp_trans);

$supplier_curr_code = get_supplier_currency($supp_trans->supplier_id);

if (!empty($SysPrefs->prefs['company_logo_on_views']))
    company_logo_on_view();

display_heading(_("SUPPLIER INVOICE") . " # " . $trans_no);
echo "<br>";

start_table(TABLESTYLE, "width='95%'");
start_row();
label_cells(_("Supplier"), $supp_trans->supplier_name, "class='tableheader2'");
label_cells(_("Supplier's Vat"), $supp_trans->supp_vat, "class='tableheader2'");
label_cells(_("Reference"), $supp_trans->reference, "class='tableheader2'");
label_cells(_("Supplier's Reference"), $supp_trans->supp_reference, "class='tableheader2'");
if($supp_trans->dimension2!=0){

    $dimension = get_dimension( $supp_trans->dimension2);
    $dimension_name_2 = $dimension['reference'] . " - " . $dimension['name'];
    label_cells(_("Dimension")."-"."2", $dimension_name_2, "class='tableheader2'");

}
end_row();
start_row();
label_cells(_("Invoice Date"), $supp_trans->tran_date, "class='tableheader2'");
label_cells(_("Due Date"), $supp_trans->due_date, "class='tableheader2'");
if($supp_trans->dimension!=0) {
    $dimensions = get_dimension($supp_trans->dimension);
    $dimension_name_1 = $dimensions['reference'] . " - " . $dimensions['name'];
    label_cells(_("Dimension") . "-" . "1", $dimension_name_1, "class='tableheader2'");
}
if (!is_company_currency($supplier_curr_code))
    label_cells(_("Currency"), $supplier_curr_code, "class='tableheader2'");
end_row();
comments_display_row(ST_SUPPINVOICE, $trans_no);

end_table(1);

$total_gl = display_gl_items($supp_trans, 2);
foreach ($supp_trans->grn_items as $stock_item) {

    $factor = get_conversion_factor($stock_item->item_code, $stock_item->units);
    if ($factor != 1) {
        $mqqty = $stock_item->this_quantity_inv / $factor;
        $mprice = ($stock_item->this_quantity_inv * $stock_item->chg_price) / $mqqty;
        $stock_item->this_quantity_inv = $mqqty;
        $stock_item->chg_price = $mprice;
    }
}
$total_grn = display_grn_items($supp_trans, 2);

$display_sub_tot = number_format2($total_gl + $total_grn, user_price_dec());

start_table(TABLESTYLE, "width='95%'");
label_row(_("Sub Total"), $display_sub_tot, "align=right", "nowrap align=right width='15%'");

$tax_items = get_trans_tax_details(ST_SUPPINVOICE, $trans_no);
display_supp_trans_tax_details($tax_items, 1);

$display_total = number_format2($supp_trans->ov_amount + $supp_trans->ov_gst, user_price_dec());

label_row(_("TOTAL INVOICE") . ' (' . $supplier_curr_code . ')', $display_total, "colspan=1 align=right", "nowrap align=right");

end_table(1);

$voided = is_voided_display(ST_SUPPINVOICE, $trans_no, _("This invoice has been voided."));

if (!$voided) {
    display_allocations_to(PT_SUPPLIER, $supp_trans->supplier_id, ST_SUPPINVOICE, $trans_no,
        ($supp_trans->ov_amount + $supp_trans->ov_gst));
}

end_page(true, false, false, ST_SUPPINVOICE, $trans_no);

