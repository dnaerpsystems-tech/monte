<?php

function check_item($stock_id, $mb_flag=false) {

    $sql = "SELECT COUNT(*) FROM ".TB_PREF."stock_master WHERE stock_id = ".db_escape($stock_id)." AND !inactive";
    if(!empty($mb_flag))
        $sql .= " AND mb_flag = ".db_escape($mb_flag);
    return check_empty_result($sql);
}

function check_location($loc_code) {
    return check_empty_result("SELECT COUNT(*) FROM ".TB_PREF."locations WHERE loc_code = ".db_escape($loc_code)." AND !inactive");
}

function check_workcentrer($id) {
    return check_empty_result("SELECT COUNT(*) FROM ".TB_PREF."workcentres WHERE id = ".db_escape($id)." AND !inactive");
}

function check_gl_code($code_id) {
    return check_empty_result("SELECT COUNT(*) FROM ".TB_PREF."chart_master WHERE account_code = ".db_escape($code_id)." AND !inactive");
}

function check_acc_group($group_id ) {
    return check_empty_result("SELECT COUNT(*) FROM ".TB_PREF."chart_types WHERE id = ".db_escape($group_id));
}

function check_dimension($dim, $type) {
    if(empty($dim))
        return true;
    return check_empty_result("SELECT COUNT(*) FROM ".TB_PREF."dimensions WHERE id = ".db_escape($dim)." AND type_ = ".db_escape($type));
}

function check_supplier($supplier) {
    if(empty($supplier))
        return false;
    return check_empty_result("SELECT COUNT(*) FROM ".TB_PREF."suppliers WHERE supp_ref = ".db_escape($supplier));
}

function check_customer($customer) {
    if(empty($customer))
        return false;
    return check_empty_result("SELECT COUNT(*) FROM ".TB_PREF."debtors_master WHERE debtor_ref = ".db_escape($customer));
}

function is_valid_date($date) {
    // without zero leading 1/21/2023
    // $d = DateTime::createFromFormat('n/j/Y', $date);
    // return $d && $d->format('n/j/Y') === $date;

    // with zero leading 01/21/2023
    // $d = DateTime::createFromFormat('m/d/Y', $date);
    // return $d && $d->format('m/d/Y') === $date;

    // with zero leading 21/01/2023
    $d = DateTime::createFromFormat('d/m/Y', $date);
    return $d && ($d->format('d/m/Y') === $date || $d->format('j/n/Y') === $date);
}

function display_import_export_file_row() {

    start_table(TABLESTYLE2);
    start_row();
    label_cell("<input type='file' id='imp' name='imp'>");
    submit_cells('import', _('Import Items'), "align=center", _('Import items from csv file to document'));
    submit_cells('export', _('Export Items'), "align=center", _('Export items to csv file'));
    end_row();
    end_table();
}

function import_items(&$order) {
    global $SysPrefs;

    if (isset($_FILES['imp']) && $_FILES['imp']['name'] != '') {

        if(isset($order->line_items) && count($order->line_items))
            $order->line_items = array();
        if(isset($order->gl_items) && count($order->gl_items))
            $order->gl_items = array();

        $trans_type = $order->trans_type;
        
        $filename = $_FILES['imp']['tmp_name'];
        $sep = ',';

        $fp = @fopen($filename, "r");
        if (!$fp)
            die("can not open file $filename");

        $i = 0;
        $line_count = 0;
        $hdr = array();

        while ($data = fgetcsv($fp, 4096, $sep)) {

            if ($line_count == 0) {
                $hdr = $data;
                $line_count++;
                continue;
            }

            switch ($trans_type) {
                case ST_SALESQUOTE:
                case ST_SALESORDER:
                case ST_CUSTDELIVERY:
                case ST_SALESINVOICE:
                    list($stock_id, $description, $price, $discount, $qty) = $data;
                    $_POST['stock_id'] = $stock_id;
                    $dec = get_qty_dec($_POST['stock_id']);
                    $_POST['qty'] = number_format2($qty, $dec);
                    $_POST['price'] = price_format($price);
                    $_POST['Disc'] = $discount;
                    $_POST['stock_id_text'] = $description;
                    if(!check_num('qty', 0) || input_num('qty') == 0) {
                        display_error("Line $line_count: Item #$stock_id".".\n"._('quantity must be a positive number'));
                        display_footer_exit();
                    }
                    if(!check_item($stock_id)) {
                        display_error("Line $line_count: "._('This item code does not exist or inactive: #').$stock_id);
                        display_footer_exit();
                    }
                    handle_new_item();
                    // echo $stock_id.'-'.$description.'-'.$qty.'-'.$price.'-'.$discount.br();
                    break;
                case ST_PURCHORDER:
                case ST_SUPPRECEIVE:
                case ST_SUPPINVOICE:
                    if($trans_type == ST_PURCHORDER)
                        list($stock_id, $description, $price, $req_del_date, $qty) = $data;    
                    else
                        list($stock_id, $description, $price, $qty) = $data;
                    $_POST['stock_id'] = $stock_id;
                    $dec = get_qty_dec($_POST['stock_id']);
                    $_POST['qty'] = number_format2($qty, $dec);
                    $_POST['price'] = price_format($price);
                    $_POST['stock_id_text'] = $description;
                    if($trans_type == ST_PURCHORDER) {
                        $_POST['req_del_date'] = $req_del_date;
                        if(!is_date($_POST['req_del_date'])) {
                            display_error("Line $line_count:"."\n"._('The date entered is in an invalid format.'));
                            display_footer_exit();
                        }
                    }
                    if(!check_num('qty', 0) || input_num('qty') == 0) {
                        display_error("Line $line_count: Item #$stock_id".".\n"._('quantity must be a positive number'));
                        display_footer_exit();
                    }
                    if(!check_item($stock_id)) {
                        display_error("Line $line_count: "._('This item code does not exist or inactive: #').$stock_id);
                        display_footer_exit();
                    }
                    handle_add_new_item();
                    break;
                case ST_LOCTRANSFER:
                    list($stock_id, $qty, $standard_cost) = $data;
                    $_POST['qty'] = $qty;
                    if(!check_num('qty', 0) || input_num('qty') == 0) {
                        display_error("Line $line_count: Item #$stock_id".".\n"._('quantity must be a positive number'));
                        display_footer_exit();
                    }
                    if(!check_item($stock_id)) {
                        display_error("Line $line_count: "._('This item code does not exist or inactive: #').$stock_id);
                        display_footer_exit();
                    }
                    add_to_order($order, $stock_id, $qty, $standard_cost);
                    break;
                case ST_JOURNAL:
                    list($code_id, $dim1, $dim2, $amount, $reference, $description, $person_id, $person_type, $person_name, $branch, $date) = $data;

                    if(!check_gl_code($code_id)) {
                        display_error("Line $line_count: "._('This account code does not exist or inactive: ').$code_id);
                        display_footer_exit();
                    }
                    if(!check_dimension($dim1, 1)) {
                        display_error("Line $line_count: "._('This dimension does not exist or inactive: #').$dim1);
                        display_footer_exit();
                    }
                    if(!check_dimension($dim2, 2)) {
                        display_error("Line $line_count: "._('This dimension does not exist or inactive: #').$dim2);
                        display_footer_exit();
                    }
                    if(!is_numeric($amount)) {
                        display_error("Line $line_count: "._('Amount must be a number'));
                        display_footer_exit();
                    }
                    if($person_type == PT_CUSTOMER && !check_customer($person_name)) {
                        display_error("Line $line_count: "._('Customer does not exist or inactive')." #".$person_name);
                        display_footer_exit();
                    }
                    if($person_type == PT_SUPPLIER && !check_supplier($person_name)) {
                        display_error("Line $line_count: "._('Supplier does not exist or inactive')." #".$person_name);
                        display_footer_exit();
                    }
                    if(!empty($date) && !is_valid_date($date)) {
                        display_error("Line $line_count: "._('Incorrect date value, it must be a date formated in d/m/Y').': '.$date);
                        display_footer_exit();
                    }

                    $_POST['code_id'] = $code_id;
                    $_POST['dimension_id'] = $dim1;
                    $_POST['dimension2_id'] = $dim2;
                    if($amount > 0) {
                        $_POST['AmountDebit'] = price_format($amount);
                        $_POST['AmountCredit'] = 0;
                    }
                    else {
                        $_POST['AmountCredit'] = price_format(-1*$amount);
                        $_POST['AmountDebit'] = 0;
                    }
                    $_POST['LineMemo'] = $reference;
                    $_POST['description'] = $description;
                    $_POST['person_id'] = $person_id;
                    $_POST['person_type_id'] = $person_type;
                    $_POST['person_name'] = $person_name;
                    $_POST['branch_id'] = $branch;
                    $_POST['date'] = $date;
                    handle_new_item();
                    break;
                case ST_BOM:
                    list($component, $loc, $workcentre_added, $qty, $parent) = $data;

                    if(!check_item($component)) {
                        display_error("Line $line_count: "._('This component does not exist or inactive: #').$component);
                        display_footer_exit();
                    }
                    if(!check_item($parent, 'M')) {
                        display_error("Line $line_count: "._('This manufacturable item does not exist or inactive: #').$parent);
                        display_footer_exit();
                    }
                    if(!check_location($loc)) {
                        display_error("Line $line_count: "._('This location does not exist or inactive: #').$loc);
                        display_footer_exit();
                    }
                    if(!check_workcentrer($workcentre_added)) {
                        display_error("Line $line_count: "._('This work center does not exist or inactive: #').$workcentre_added);
                        display_footer_exit();
                    }

                    $_POST['component'] = $component;
                    $_POST['loc_code'] = $loc;
                    $_POST['workcentre_added'] = $workcentre_added;
                    $dec = get_qty_dec($component);
                    $_POST['quantity'] = number_format2($qty, $dec);

                    if(!check_num('quantity', 0) || input_num('quantity') == 0) {
                        display_error("Line $line_count: Item #$component".".\n"._('quantity must be a positive number'));
                        display_footer_exit();
                    }

                    on_submit(get_post('stock_id'), -1);
                    break;
                default:
                    
                    break;
            }

            $line_count++;
            $i++;
        }

        @fclose($fp);

        if ($i > 0)
            display_notification("$i items added from file: ".$_FILES['imp']['name']);
    }
    else
        display_error(_('No CSV file selected'));
}

function export_items($order) {

    $trans_type = $order->trans_type;
    $line_items = $order->line_items;

    if($trans_type == ST_JOURNAL)
        $line_items = $order->gl_items;

    if (count($line_items) > 0) {

        switch($trans_type) {
            case ST_LOCTRANSFER:
                $fname = 'transfer_items.csv';
                break;
            case ST_SALESQUOTE:
                $fname = 'sales_quotation_items.csv';
                break;
            case ST_SALESORDER:
                $fname = 'sales_order_items.csv';
                break;
            case ST_CUSTDELIVERY:
                $fname = 'cust_delivery_items.csv';
                break;
            case ST_SALESINVOICE:
                $fname = 'sales_invoice_items.csv';
                break;
            case ST_PURCHORDER:
                $fname = 'purchase_order_items.csv';
                break;
            case ST_SUPPINVOICE:
                $fname = 'supp_invoice_items.csv';
                break;
            case ST_SUPPRECEIVE:
                $fname = 'grn_items.csv';
                break;
            case ST_JOURNAL:
                $fname = 'gl_journal_items.csv';
                break;
            case ST_BOM:
                $fname = 'bill_materials_items.csv';
                break;
            default:
                $fname = 'items.csv';
                break;
        }

        header('Content-type: text/x-csv');
        header('Content-Disposition: attachment; filename='.$fname);

        $i = 0;

        foreach ($line_items as $csv) {
            $hdr = '';
            $str = '';

            foreach ($csv as $k => $d) {

                if($trans_type == ST_LOCTRANSFER && in_array($k, array('item_description', 'units', 'mb_flag', 'price')))
                    continue;
                if (in_array($trans_type, array(ST_SALESQUOTE, ST_SALESORDER, ST_CUSTDELIVERY, ST_SALESINVOICE)) && in_array($k, array('id', 'units', 'mb_flag', 'tax_type', 'tax_type_name', 'src_no', 'src_id', 'standard_cost', 'descr_editable', 'valid', 'qty_done', 'qty_dispatched', 'qty_old')))
                    continue;
                if (in_array($trans_type, array(ST_SUPPINVOICE, ST_SUPPCREDIT, ST_SUPPRECEIVE)) && in_array($k, array('line_no', 'grn_item_id', 'po_detail_rec', 'units', 'tax_type', 'req_del_date', 'tax_type_name', 'qty_inv', 'receive_qty', 'qty_received', 'standard_cost', 'descr_editable')))
                    continue;
                if($trans_type == ST_PURCHORDER && in_array($k, array('line_no', 'grn_item_id', 'po_detail_rec', 'units', 'tax_type', 'tax_type_name', 'qty_inv', 'receive_qty', 'qty_received', 'standard_cost', 'descr_editable')))
                    continue;
                // if($trans_type == ST_JOURNAL && $k == 'branch_id') {
                //     $branch = get_branch($d);
                //     $d = $branch['branch_ref'];
                //     continue;
                // }

                if ($i == 0)
                    $hdr .= $k.",";

                if($d !== NULL) {
                    if($k == 'discount_percent')
                        $d = $d*100;
                    $d = str_replace(',', ' ', $d);
                    $str .= htmlspecialchars_decode($d).",";
                }
                else
                    $str .= $d.',';
            }

            if ($i == 0)
                echo $hdr."\n";

            echo $str."\n";
            $i++;
        }
        exit;
    }
    else
        display_notification('No results to download.');
}

function all_payment_terms_list_cells($label, $name, $special_option=true)
{
    $sql = "SELECT terms_indicator, terms, inactive FROM ".TB_PREF."payment_terms";

    $list = combo_input($name, null, $sql, 'terms_indicator', 'terms', array(
        'spec_option' => $special_option===true ? _("All Payment Terms") : $special_option,
        'spec_id' => 0,
    ));

    if ($label != null)
        echo "<td>$label</td>\n";
    echo "<td>";
    echo $list;
    echo "</td>\n";
}

function wo_types_list_cells($label, $name) {
    $types = array(-1 => _('All types'),
        WO_ASSEMBLY => _('Assemble'),
        WO_UNASSEMBLY => _('Unassemble'),
        WO_ADVANCED => _('Advanced Manufacture')
    );

    echo "<td>".$label."</td><td>\n";
    echo array_selector($name, null, $types, array( 'select_submit'=> true, 'async' => true ));
    echo "</td>\n";
}
