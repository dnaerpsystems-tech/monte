<?php

$page_security = 'SA_CSVPURCHASE';
$path_to_root = '../..';

include($path_to_root."/includes/session.inc");

include_once($path_to_root.'/includes/ui.inc');
include_once($path_to_root.'/includes/ui/import_export.inc');

function check_supplier_id($supplier_id) {
    return check_empty_result("SELECT COUNT(*) FROM ".TB_PREF."suppliers WHERE supplier_id = ".db_escape($supplier_id));
}

$action = 'import';

if (isset($_GET['action']))
    $action = $_GET['action'];
if (isset($_POST['action']))
    $action = $_POST['action'];

if (isset($_POST['export'])) {

    $fname = "suppliers_master.csv";
    $sql = "SELECT supplier_id, supp_name, supp_ref, address, supp_address, gst_no, contact, supp_account_no, website, bank_account, curr_code, payment_terms, tax_included, dimension_id, dimension2_id, tax_group_id, credit_limit, purchase_account, payable_account, payment_discount_account, notes, inactive FROM ".TB_PREF."suppliers";

    $where = array();

    if (!empty($_POST['payment_terms']))
        $where[] = "payment_terms = " . db_escape($_POST['payment_terms']);
    if (!empty($_POST['dimension_id']))
        $where[] = "dimension_id = " . db_escape($_POST['dimension_id']);
    if (!empty($_POST['dimension2_id']))
        $where[] = "dimension2_id = " . db_escape($_POST['dimension2_id']);
    if (!empty($_POST['string'])) {
        $str = $_POST['string'];
        $where[] = "(supplier_id LIKE " . db_escape("%$str%") . " OR 
                    supp_name LIKE " . db_escape("%$str%") . " OR 
                    supp_ref LIKE " . db_escape("%$str%") . " OR 
                    address LIKE " . db_escape("%$str%") . " OR 
                    supp_address LIKE " . db_escape("%$str%") . "  OR 
                    notes LIKE " . db_escape("%$str%") . "  OR 
                    gst_no LIKE " . db_escape("%$str%") . "  OR 
                    supp_account_no LIKE " . db_escape("%$str%") . " OR 
                    website LIKE " . db_escape("%$str%") . ")";
    }
    if (count($where))
        $sql .= ' WHERE ' . implode(' AND ', $where);

    $sql .= " ORDER BY supplier_id";

    $result = db_query($sql, 'Could not select csv data');

    if (db_num_rows($result) > 0) {
        header('Content-type: text/x-csv');
        header('Content-Disposition: attachment; filename='.$fname);

        $i = 0;

        while ($csv = db_fetch_assoc($result)) {
            $hdr = '';
            $str = '';

            foreach ($csv as $k => $d) {

                // Fix me, this is just an ugly hack to force 
                // csv file treats a large number as a string
                if(is_numeric($d) && $d > 999999999)
                    $d = '="'.$d.'"';

                if ($i == 0)
                    $hdr .= $k.",";

                if($d !== NULL) {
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

page(_('Import/Export of CSV Formatted Suppliers'));

$exported = false;

if (isset($_POST['import'])) {
    if (isset($_FILES['imp']) && $_FILES['imp']['name'] != '') {
        $filename = $_FILES['imp']['tmp_name'];
        $sep = $_POST['sep'];

        $fp = @fopen($filename, "r");
        if (!$fp)
            die("can not open file $filename");

        $i = 0;
        $j = 0;
        $line_count = 0;
        $hdr = array();

        // begin_transaction();

        while ($data = fgetcsv($fp, 4096, $sep)) {

            if ($line_count == 0) {
                $hdr = $data;
                $line_count++;
                continue;
            }

            // echo $data[0];
            // display_footer_exit();

            list($supplier_id, $supp_name, $supp_ref, $address, $supp_address, $gst_no, $contact, $supp_account_no, $website, $bank_account, $curr_code, $payment_terms, $tax_included, $dimension_id, $dimension2_id, $tax_group_id, $credit_limit, $purchase_account, $payable_account, $payment_discount_account, $notes, $inactive) = $data;

            $can_import = 1;

            if(empty($tax_included))
                $tax_included = 0;
            if(empty($inactive))
                $inactive = 0;
            if(empty($credit_limit))
                $credit_limit = 0;
            if(empty($dimension_id))
                $dimension_id = 0;
            if(empty($dimension2_id))
                $dimension2_id = 0;

            if(!is_numeric($payment_terms)) {
                display_error("Line $line_count: "._('Incorrect payment_terms value, it must be a positive interger').': '.$payment_terms);
                $can_import = 0;
            }
            if(!is_numeric($tax_included)) {
                display_error("Line $line_count: "._('Incorrect tax_included value, it must be a positive interger').': '.$tax_included);
                $can_import = 0;
            }
            if(!check_dimension($dimension_id, 1)) {
                display_error("Line $line_count: "._('This dimension does not exist or inactive: #').$dimension_id);
                $can_import = 0;
            }
            if(!check_dimension($dimension2_id, 2)) {
                display_error("Line $line_count: "._('This dimension does not exist or inactive: #').$dimension2_id);
                $can_import = 0;
            }
            if(!is_numeric($tax_group_id)) {
                display_error("Line $line_count: "._('Incorrect tax_group_id value, it must be an interger').': '.$tax_group_id);
                $can_import = 0;
            }
            if(!is_numeric($credit_limit)) {
                display_error("Line $line_count: "._('Incorrect credit_limit value, it must be a number').': '.$credit_limit);
                $can_import = 0;
            }
            if(!empty($purchase_account) && !check_gl_code($purchase_account)) {
                display_error("Line $line_count: "._('This account code does not exist or inactive: ').$purchase_account);
                $can_import = 0;
            }
            if(!empty($payable_account) && !check_gl_code($payable_account)) {
                display_error("Line $line_count: "._('This account code does not exist or inactive: ').$payable_account);
                $can_import = 0;
            }
            if(!empty($payment_discount_account) && !check_gl_code($payment_discount_account)) {
                display_error("Line $line_count: "._('This account code does not exist or inactive: ').$payment_discount_account);
                $can_import = 0;
            }

            if($can_import == 0)
                display_footer_exit();

            if (!check_supplier_id($supplier_id)) {
                $sql = "INSERT INTO ".TB_PREF."suppliers (
                    supplier_id, 
                    supp_name, 
                    supp_ref, 
                    address,
                    supp_address, 
                    gst_no, 
                    contact, 
                    supp_account_no, 
                    website, 
                    bank_account,
                    curr_code, 
                    payment_terms, 
                    tax_included, 
                    dimension_id, 
                    dimension2_id, 
                    tax_group_id, 
                    credit_limit, 
                    purchase_account, 
                    payable_account, 
                    payment_discount_account, 
                    notes, 
                    inactive)
                VALUES (".
                    db_escape($supplier_id).", ".
                    db_escape($supp_name).", ".
                    db_escape($supp_ref).", ".
                    db_escape($address).", ".
                    db_escape($supp_address).", ".
                    db_escape($gst_no).", ".
                    db_escape($contact).", ".
                    db_escape($supp_account_no).", ".
                    db_escape($website).", ".
                    db_escape($bank_account).", ".
                    db_escape($curr_code).", ".
                    db_escape($payment_terms).", ".
                    db_escape($tax_included).", ".
                    db_escape($dimension_id).", ".
                    db_escape($dimension2_id).", ".
                    db_escape($tax_group_id).", ".
                    db_escape($credit_limit).", ".
                    db_escape($purchase_account).", ".
                    db_escape($payable_account).", ".
                    db_escape($payment_discount_account).", ".
                    db_escape($notes).", ".
                    db_escape($inactive).
                ")";

                db_query($sql, 'The supplier could not be added');
                display_notification("Line $line_count: Added #$supplier_id $supp_ref $supp_name");

                $i++;
            }
            else {
                $sql = "UPDATE ".TB_PREF."suppliers 
                    SET supp_name = ".db_escape($supp_name).",
                        supp_ref = ".db_escape($supp_ref).",
                        address = ".db_escape($address).",
                        supp_address = ".db_escape($supp_address).",
                        gst_no = ".db_escape($gst_no).",
                        contact = ".db_escape($contact).",
                        supp_account_no = ".db_escape($supp_account_no).",
                        website = ".db_escape($website).",
                        bank_account = ".db_escape($bank_account).",
                        curr_code = ".db_escape($curr_code).",
                        payment_terms = ".db_escape($payment_terms).",
                        tax_included = ".db_escape($tax_included).",
                        dimension_id = ".db_escape($dimension_id).",
                        dimension2_id = ".db_escape($dimension2_id).",
                        tax_group_id = ".db_escape($tax_group_id).",
                        credit_limit = ".db_escape($credit_limit).",
                        purchase_account = ".db_escape($purchase_account).",
                        payable_account = ".db_escape($payable_account).",
                        payment_discount_account = ".db_escape($payment_discount_account).",
                        notes = ".db_escape($notes).",
                        inactive = ".db_escape($inactive)."  
                    WHERE supplier_id = ".db_escape($supplier_id);

                db_query($sql, 'The supplier could not be updated');

                display_notification("Line $line_count: Updated #$supplier_id $supp_ref $supp_name");

                $j++;
            }

            $line_count++;
        }
        // commit_transaction();

        @fclose($fp);

        $exported = true;

        if ($i+$j > 0)
            display_notification("$i supplier created, $j supplier updated.");
    }
    else
        display_error(_('No CSV file selected'));
}

if ($action == 'import') 
    echo 'Import';
else
    hyperlink_params($_SERVER['PHP_SELF'], _('Import'), "action=import", false);
echo '&nbsp;|&nbsp;';

if ($action == 'export')
    echo 'Export';
else
    hyperlink_params($_SERVER['PHP_SELF'], _('Export'), "action=export", false);
echo "<br><br>";

start_form(true);

if ($action == 'import') {

    if(!$exported)
        display_warning(_('WARNING! This action is irreversible, please back up the system before importing to prevent unexpected data problems'));

    if (!isset($_POST['sep']))
        $_POST['sep'] = ",";

    start_table(TABLESTYLE, "width=40%");
    text_row("Field separator:", 'sep', $_POST['sep'], 2, 1);
    label_row("CSV Import File:", "<input type='file' id='imp' name='imp'>");
    end_table(1);

    submit_center('import', "Import CSV File");
    submit_js_confirm('import', _('You are about to replace suppliers data. This operation cannot be undone. Do you want to continue ?'));
}
if ($action == 'export') {

    start_table(TABLESTYLE_NOBORDER);
    start_row();
    ref_cells(_("Enter Search String:"), 'string', _('Enter fragment or leave empty'), null, null, true);
    dimensions_list_cells(_('Dimension 1:'), 'dimension_id', null, true, _('No dimension filter'));
    dimensions_list_cells(_('Dimension 2:'), 'dimension2_id', null, true, _('No dimension filter'));
    all_payment_terms_list_cells(_('Payment Terms:'), 'payment_terms');
    end_row();
    end_table(1);

    hidden('action', 'export');
    submit_center('export', "Export CSV File");
}

end_form();

end_page();
