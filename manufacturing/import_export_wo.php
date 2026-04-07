<?php

$page_security = 'SA_CSVMANU';
$path_to_root = '..';

include($path_to_root."/includes/session.inc");
add_access_extensions();

include_once($path_to_root . "/includes/ui.inc");
// include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root.'/includes/ui/import_export.inc');

function check_wo_type($type ) {
    return in_array($type, array(0, 1, 2));
}

function check_wo_id($id ) {
    return check_empty_result("SELECT COUNT(*) FROM ".TB_PREF."workorders WHERE id = ".db_escape($id));
}

$action = 'import';

if (isset($_GET['action']))
    $action = $_GET['action'];
if (isset($_POST['action']))
    $action = $_POST['action'];

if (isset($_POST['export'])) {

    $fname = "work_orders_master.csv";
    $sql = "SELECT wo.* FROM ".TB_PREF."workorders wo LEFT JOIN ".TB_PREF."voided v ON v.id=wo.id AND v.type=".ST_WORKORDER." WHERE ISNULL(v.id) GROUP BY wo.id";

    $where = array();

    if ($_POST['type_id'] != -1)
        $where[] = "wo.type = ".db_escape($_POST['type_id']);
    if (!empty($_POST['string'])) {
        $str = $_POST['string'];
        $where[] = "(wo.wo_ref LIKE " . db_escape("%$str%") . " OR 
                    wo.stock_id LIKE " . db_escape("%$str%") . " OR 
                    wo.id LIKE " . db_escape("%$str%") . ")";
    }
    if (count($where))
        $sql .= ' WHERE '.implode(' AND ', $where);

    $sql .= " ORDER BY wo.id";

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
                    if(in_array($k, array('date_', 'required_by', 'released_date')))
                        $d = sql2date($d);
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

page(_('Import/Export of CSV Formatted Work Orders'));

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

            list($id, $wo_ref, $loc_code, $units_reqd, $stock_id, $date_, $type, $required_by, $released_date, $units_issued, $closed, $released, $additional_costs) = $data;

            if(!check_wo_type($type)) {
                display_error("Line $line_count: Work Order #$id, reference: $wo_ref".".\n"._('This work order type does not exist: ').$type);
                display_footer_exit();
            }
            if(!check_location($loc_code)) {
                display_error("Line $line_count: Work Order #$id, reference: $wo_ref".".\n"._('This location does not exist: #').$loc_code);
                display_footer_exit();
            }
            if(empty($date_) || empty($required_by) || empty($released_date)) {
                display_error("Line $line_count: "._('Dates cannot be empty'));
                display_footer_exit();
            }
            if(!is_valid_date($date_)) {
                display_error("Line $line_count: "._('Incorrect date value, it must be a date formated in d/m/Y').': '.$date_);
                display_footer_exit();
            }
            if(!is_valid_date($required_by)) {
                display_error("Line $line_count: "._('Incorrect date value, it must be a date formated in d/m/Y').': '.$required_by);
                display_footer_exit();
            }
            if(!is_valid_date($released_date)) {
                display_error("Line $line_count: "._('Incorrect date value, it must be a date formated in d/m/Y').': '.$released_date);
                display_footer_exit();
            }
            if(!check_item($stock_id)) {
                display_error("Line $line_count: "._('This item code does not exist or inactive: #').$stock_id);
                display_footer_exit();
            }

            if($date_ != '0000-00-00')
                $date_ = date2sql($date_);
            if($required_by != '0000-00-00')
                $required_by = date2sql($required_by);
            if($released_date != '0000-00-00')
                $released_date = date2sql($released_date);

            if (!check_wo_id($id)) {
                
                if(!check_reference($wo_ref, ST_WORKORDER)) {
                    display_error("Line $line_count: Work Order #$id, reference: $wo_ref".".\n"._('This reference is duplicated: ').$wo_ref);
                    display_footer_exit();
                }

                $sql = "INSERT INTO ".TB_PREF."workorders (
                    wo_ref, 
                    loc_code, 
                    units_reqd, 
                    stock_id,
                    date_,
                    type,
                    required_by,
                    released_date,
                    units_issued,
                    closed,
                    released,
                    additional_costs)
                VALUES (".
                    db_escape($wo_ref).", ".
                    db_escape($loc_code).", ".
                    db_escape($units_reqd).", ".
                    db_escape($stock_id).", ".
                    db_escape($date_).", ".
                    db_escape($type).", ".
                    db_escape($required_by).", ".
                    db_escape($released_date).", ".
                    db_escape($units_issued).", ".
                    db_escape($closed).", ".
                    db_escape($released).", ".
                    db_escape($additional_costs).
                ")";

                db_query($sql, 'The work order could not be added');
                display_notification("Line $line_count: Added #$wo_ref");

                $i++;
            }
            else {

                $sql = "UPDATE ".TB_PREF."workorders 
                    SET wo_ref = ".db_escape($wo_ref).",
                        loc_code = ".db_escape($loc_code).",
                        units_reqd = ".db_escape($units_reqd).",
                        stock_id = ".db_escape($stock_id).",
                        date_ = ".db_escape($date_).",
                        type = ".db_escape($type).",
                        required_by = ".db_escape($required_by).",
                        released_date = ".db_escape($released_date).",
                        units_issued = ".db_escape($units_issued).",
                        closed = ".db_escape($closed).",
                        released = ".db_escape($released).",
                        additional_costs = ".db_escape($additional_costs)."
                    WHERE id = ".db_escape($id);

                db_query($sql, 'The work order could not be updated');

                display_notification("Line $line_count: Updated #$id $wo_ref");

                $j++;
            }

            $line_count++;
        }
        // commit_transaction();

        @fclose($fp);

        $exported = true;

        if ($i+$j > 0)
            display_notification("$i work orders created, $j work orders updated.");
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
    submit_js_confirm('import', _('You are about to replace work orders data. This operation cannot be undone. Do you want to continue ?'));
}
if ($action == 'export') {

    start_table(TABLESTYLE_NOBORDER);
    start_row();
    ref_cells(_("Search Work Order:"), 'string', _('Enter fragment or leave empty'), null, null, true);
    wo_types_list_cells(_('Order Type:'), 'type_id');
    locations_list_cells(_('Destination Location:'), 'loc_code', null, _('All Locations'), true);
    end_row();
    end_table(1);

    hidden('action', 'export');
    submit_center('export', "Export CSV File");
}

end_form();

end_page();
