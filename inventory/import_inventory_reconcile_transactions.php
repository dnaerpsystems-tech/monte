<?php
/**********************************************************************
 * Copyright (C) SolutionERP.
 ***********************************************************************/
$page_security = 'SA_INVENTORY_RECONCILIATION_IMPORT';

$path_to_root = "..";
include_once($path_to_root . "/includes/ui/items_cart.inc");

include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/fixed_assets/includes/fixed_assets_db.inc");
include_once($path_to_root . "/inventory/includes/item_adjustments_ui.inc");
include_once($path_to_root . "/inventory/includes/inventory_db.inc");
include_once($path_to_root . "/inventory/includes/db/inventory_reconcilation_db.inc");

$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);

if (user_use_date_picker())
    $js .= get_js_date_picker();

$_SESSION['page_title'] = _($help_context = "Import Inventory Reconciliation");

page($_SESSION['page_title'], false, false, "", $js);

function add_to_order_reconciliation(&$order, $new_item, $new_item_qty, $standard_cost, $reconcile_code)
{
    $order->add_to_cart(count($order->line_items), $new_item, $new_item_qty, $standard_cost, null, $reconcile_code);
}

if (isset($_POST['import'])) {

    if (isset($_FILES['imp']) && $_FILES['imp']['name'] != '') {
        $bfilename = basename($_FILES['imp']['name']);
        $input_error = false;
        if (!isset($_FILES['imp']) || $_FILES['imp']['name'] == '') {
            display_error(_("Select CSV file for payment."));
            set_focus('imp');
            $input_error = true;
        } elseif (!in_array(strtoupper(substr($bfilename, strlen($bfilename) - 3)), array('CSV'))) {
            display_error(_('Only CSV files are supported.'));
            set_focus('imp');
            $input_error = true;
        } elseif ($_FILES['imp']['error'] > 0) {
            if ($_FILES['imp']['error'] == UPLOAD_ERR_INI_SIZE)
                display_error(_("The file size is over the maximum allowed."));
            else
                display_error(_("Select attachment file."));
            set_focus('imp');
            $input_error = true;
        } elseif (strlen($bfilename) > 60) {
            display_error(_("File name exceeds maximum of 60 chars. Please change filename and try again."));
            set_focus('imp');
            $input_error = true;
        }

        if (!$input_error) {
            $errors = array();
            $filename = $_FILES['imp']['tmp_name'];
            $fq = @fopen($filename, "r");
            if (!$fq)
                die("can not open file $filename");
            $lines = 0;
            $csv_data = [];
            while ($bdata = fgetcsv($fq, 4096)) {
                if ($lines++ == 0) continue;
                list($date, $loc_code, $stock_id, $qty, $unit_cost, $reconciliation_code) = $bdata;
                if (!$date || !is_date(sql2date($date))) {
                    $errors[] = _("Invalid Date on Line Number : " . $lines);

                }

                if (!is_date_in_fiscalyear(sql2date($date))) {
                    display_error(_("The entered date is out of fiscal year or is closed for further data entry."));

                }
                if (!$loc_code || !key_in_foreign_table($loc_code, 'locations', 'loc_code')) {
                    $errors[] = _("Invalid Location Code on Line Number : " . $lines);

                }
                if (!$stock_id) {
                    $errors[] = _("Invalid Item Code on Line Number : " . $lines . '-' . $stock_id);

                }
                if (!key_in_foreign_table($stock_id, 'stock_master', 'stock_id')) {
                    $errors[] = _("Item Does not exist in master on Line Number : " . $lines . '-' . $stock_id);
                }
                $mb_flag = get_mb_flag($stock_id);
                if (is_service($mb_flag)) {
                    $errors[] = _("Cannot do inventory reconciliation for Service item : $stock_id  on Line Number : " . $lines);

                }
                if (!is_numeric($qty) || $qty < 0) {
                    $errors[] = _("Invalid Quantity on Line Number : " . $lines);

                }
//

                $csv_data [] = $bdata;
            }

            if (count($errors)) {
                $data_array = array();
                foreach ($errors as $error) {
                    display_error($error);
                    set_focus('imp');
                }
            } else {
                uasort($csv_data, function ($a, $b) {
                    return strcmp($a[0], $b[0]);
                });

                uasort($csv_data, function ($a, $b) {
                    return strcmp($a[1], $b[1]);
                });

                $current_line = 0;

                $data_array = array();

                foreach ($csv_data as $data) {
                    $current_line++;
                    list($date, $loc_code, $stock_id, $qty, $reconcile_code) = $data;
                    $data_array[$date . $loc_code]['location'] = $loc_code;
                    $data_array[$date . $loc_code]['date'] = sql2date($date);
                    $data_array[$date . $loc_code]['items'][] = $data;
                }

                begin_transaction();
                foreach ($data_array as $mdata) {
                    $cart = new items_cart(ST_INVRECONCILE);
                    $cart->fixed_asset = false;
                    $date = sql2date($mdata['date']);
                    if (!is_date_in_fiscalyear($date))
                        $date = end_fiscalyear();
                    $cart->tran_date = $date;
                    $cart->clear_items();
                    $cart->reference = $Refs->get_next(ST_INVRECONCILE, null, array('location' => $mdata['location'], 'date' => $mdata['date']));
                    foreach ($mdata['items'] as $sdata) {
                        list($date, $loc_code, $stock_id, $qty, $reconcile_code) = $sdata;
                        if (empty($unit_cost))
                            $unit_cost = 0;

                        $standard_cost = get_unit_cost($stock_id);
                        add_to_order_reconciliation($cart, $stock_id, $qty, $standard_cost, $reconcile_code);
                    }
                    $merror = false;

                    if (!$merror) {
                        $tr = add_stock_reconcile($cart->line_items, $mdata['location'], $mdata['date'], $cart->reference, _("Imported Transactions"));

                        unset($cart);
                    }
                }
                commit_transaction();
                display_notification(_("Reconciliation imported successfully ."));

            }

            @fclose($fq);
        }

    } else {
        display_error("No import file selected");
    }

}

//-----------------------------------------------------------------------------------------------
start_form(true);

start_table(TABLESTYLE2);

echo "<a href='$path_to_root/inventory/inventory_reconciliation_import_template.csv'>Click Here To Download Sample File For Import </a>";
echo "<br> There should be no Comma (,) in any value in any column. Please double check before import";
echo "<br> Date Format should be  'YYYY-MM-DD' ";

br(2);
label_row("Import File:", "<input type='file' id='imp' name='imp'>");


end_table(1);

submit_center('import', "Import Transactions", true, false, 'default process');//,true,false,'process',ICON_SUBMIT);


end_form();


end_page();
