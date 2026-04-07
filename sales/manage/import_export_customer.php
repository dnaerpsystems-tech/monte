<?php

$page_security = 'SA_CSVSALES';
$path_to_root = "../..";


include($path_to_root.'/includes/session.inc');
add_access_extensions();

include_once($path_to_root.'/includes/ui.inc');
include_once($path_to_root.'/includes/ui/import_export.inc');

function check_customer_id($debtor_no) {
    return check_empty_result("SELECT COUNT(*) FROM ".TB_PREF."debtors_master where debtor_no = ".db_escape($debtor_no));
}

$action = 'import';

if (isset($_GET['action']))
    $action = $_GET['action'];
if (isset($_POST['action']))
    $action = $_POST['action'];

if (isset($_POST['export'])) {

    $fname = "debtors_master.csv";
    $sql = "SELECT debtor_no, name, debtor_ref, address, tax_id, curr_code, sales_type, dimension_id,   dimension2_id, credit_status, payment_terms, discount, pymt_discount, credit_limit, notes, inactive FROM ".TB_PREF."debtors_master";

    $where = array();

    if (!empty($_POST['payment_terms']))
        $where[] = "payment_terms = " . db_escape($_POST['payment_terms']);
    if (!empty($_POST['dimension_id']))
        $where[] = "dimension_id = " . db_escape($_POST['dimension_id']);
    if (!empty($_POST['dimension2_id']))
        $where[] = "dimension2_id = " . db_escape($_POST['dimension2_id']);
    if (!empty($_POST['string'])) {
        $str = $_POST['string'];
        $where[] = "(debtor_no LIKE " . db_escape("%$str%") . " OR 
                    name LIKE " . db_escape("%$str%") . " OR 
                    debtor_ref LIKE " . db_escape("%$str%") . " OR 
                    address LIKE " . db_escape("%$str%") . " OR 
                    tax_id LIKE " . db_escape("%$str%") . "  OR 
                    notes LIKE " . db_escape("%$str%") . ")";
    }
    if (count($where))
        $sql .= ' WHERE ' . implode(' AND ', $where);

    $sql .= " ORDER BY debtor_no";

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

page(_('Import/Export of CSV Formatted Customers'));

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

            list($debtor_no, $name, $debtor_ref, $address, $tax_id, $curr_code, $sales_type, $dimension_id, $dimension2_id, $credit_status, $payment_terms, $discount, $pymt_discount, $credit_limit, $notes, $inactive) = $data;

            $can_import = 1;

            if(empty($sales_type))
                $sales_type = 1;
            if(empty($inactive))
                $inactive = 0;
            if(empty($dimension_id))
                $dimension_id = 0;
            if(empty($dimension2_id))
                $dimension2_id = 0;
            if(empty($discount))
                $discount = 0;
            if(empty($pymt_discount))
                $pymt_discount = 0;
            if(empty($credit_limit))
                $credit_limit = 0;

            if(!is_numeric($sales_type)) {
                display_error("Line $line_count: "._('Incorrect sales_type value, it must be a positive interger').': '.$sales_type);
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
                display_error("Line $line_count: "._('This dimension2 does not exist or inactive: #').$dimension2_id);
                $can_import = 0;
            }
            if(!is_numeric($payment_terms)) {
                display_error("Line $line_count: "._('Incorrect payment_terms value, it must be a positive interger').': '.$payment_terms);
                $can_import = 0;
            }
            if(!is_numeric($discount)) {
                display_error("Line $line_count: "._('Incorrect discount value, it must be a number').': '.$discount);
                $can_import = 0;
            }
            if(!is_numeric($pymt_discount)) {
                display_error("Line $line_count: "._('Incorrect pymt_discount value, it must be a number').': '.$pymt_discount);
                $can_import = 0;
            }
            if(!is_numeric($credit_limit)) {
                display_error("Line $line_count: "._('Incorrect credit_limit value, it must be a number').': '.$credit_limit);
                $can_import = 0;
            }

            if($can_import == 0)
                display_footer_exit();

            if (!check_customer_id($debtor_no)) {
                $sql = "INSERT INTO ".TB_PREF."debtors_master (
                    debtor_no, 
                    name, 
                    debtor_ref, 
                    address,
                    tax_id, 
                    curr_code, 
                    sales_type, 
                    dimension_id, 
                    dimension2_id, 
                    credit_status,
                    payment_terms, 
                    discount, 
                    pymt_discount, 
                    credit_limit, 
                    notes, 
                    inactive)
                VALUES (".
                    db_escape($debtor_no).", ".
                    db_escape($name).", ".
                    db_escape($debtor_ref).", ".
                    db_escape($address).", ".
                    db_escape($tax_id).", ".
                    db_escape($curr_code).", ".
                    db_escape($sales_type).", ".
                    db_escape($dimension_id).", ".
                    db_escape($dimension2_id).", ".
                    db_escape($credit_status).", ".
                    db_escape($payment_terms).", ".
                    db_escape($discount).", ".
                    db_escape($pymt_discount).", ".
                    db_escape($credit_limit).", ".
                    db_escape($notes).", ".
                    db_escape($inactive).", ".
                ")";

                db_query($sql, 'The customer could not be added');
                display_notification("Line $line_count: Added #$debtor_no $debtor_ref $name");

                $i++;
            }
            else {
                $sql = "UPDATE ".TB_PREF."debtors_master 
                    SET name = ".db_escape($name).",
                        debtor_ref = ".db_escape($debtor_ref).",
                        address = ".db_escape($address).",
                        tax_id = ".db_escape($tax_id).",
                        curr_code = ".db_escape($curr_code).",
                        sales_type = ".db_escape($sales_type).",
                        dimension_id = ".db_escape($dimension_id).",
                        dimension2_id = ".db_escape($dimension2_id).",
                        credit_status = ".db_escape($credit_status).",
                        payment_terms = ".db_escape($payment_terms).",
                        discount = ".db_escape($discount).",
                        pymt_discount = ".db_escape($pymt_discount).",
                        credit_limit = ".db_escape($credit_limit).",
                        notes = ".db_escape($notes).",
                        inactive = ".db_escape($inactive)."
                    WHERE debtor_no = ".db_escape($debtor_no);

                db_query($sql, 'The customer could not be updated');

                display_notification("Line $line_count: Updated #$debtor_no $debtor_ref $name");

                $j++;
            }

            $line_count++;
        }
        // commit_transaction();

        @fclose($fp);

        $exported = true;

        if ($i+$j > 0)
            display_notification("$i customer created, $j customer updated.");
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
    submit_js_confirm('import', _('You are about to replace customers data. This operation cannot be undone. Do you want to continue ?'));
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
