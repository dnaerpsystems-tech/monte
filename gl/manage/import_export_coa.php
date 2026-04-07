<?php

$page_security = 'SA_CSVSALES';
$path_to_root = "../..";

include($path_to_root."/includes/session.inc");


include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root.'/includes/ui/import_export.inc');

$action = 'import';

if (isset($_GET['action']))
    $action = $_GET['action'];
if (isset($_POST['action']))
    $action = $_POST['action'];

if (isset($_POST['export'])) {

    if(get_post('acc_group') == 1) {
        $fname = "chart_types.csv";
        $sql = "SELECT id, name, class_id, parent, inactive FROM ".TB_PREF."chart_types";
    }
    else {
        $fname = "chart_master.csv";
        $sql = "SELECT account_code, account_code2, account_name, account_type, inactive FROM ".TB_PREF."chart_master";

        $where = array();

        if (!empty($_POST['group_id']))
            $where[] = "group_id = " . db_escape($_POST['group_id']);
        if (!empty($_POST['string'])) {
            $str = $_POST['string'];
            $where[] = "(account_code LIKE " . db_escape("%$str%") . " OR 
                    account_code2 LIKE " . db_escape("%$str%") . " OR 
                    account_name LIKE " . db_escape("%$str%") . ")";
        }
        if (count($where))
            $sql .= ' WHERE ' . implode(' AND ', $where);

        $sql .= " ORDER BY account_code";
    }
    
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

page(_('Import/Export of CSV formatted chart of accounts'));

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

            if(get_post('acc_group') == 1) {
                list($id, $name, $class_id, $parent, $inactive) = $data;

                if (!check_acc_group($id)) {
                    $sql = "INSERT INTO ".TB_PREF."chart_types (
                        id, 
                        name, 
                        class_id, 
                        parent, 
                        inactive)
                    VALUES (".
                        db_escape($id).", ".
                        db_escape($name).", ".
                        db_escape($class_id).", ".
                        db_escape($parent).", ".
                        db_escape($inactive).
                    ")";

                    db_query($sql, 'The account group could not be added');
                    display_notification("Line $line_count: Added #$id $name");

                    $i++;
                }
                else {
                    $sql = "UPDATE ".TB_PREF."chart_types 
                    SET name = ".db_escape($name).",
                        class_id = ".db_escape($class_id).",
                        parent = ".db_escape($parent).",
                        inactive = ".db_escape($inactive)."
                    WHERE id = ".db_escape($id);

                    db_query($sql, 'The gl account could not be updated');

                    display_notification("Line $line_count: Updated #$id $name");

                    $j++;
                }
            }
            else {
                list($account_code, $account_code2, $account_name, $account_type, $inactive) = $data;

                if(!check_group_id($account_type)) {
                    display_error("Line $line_count: Account #$account_code $account_name".".\n"._('This account group does not exist: ').$account_type);
                    display_footer_exit();
                }

                if (!check_gl_code($account_code)) {
                    $sql = "INSERT INTO ".TB_PREF."chart_master (
                        account_code, 
                        account_code2, 
                        account_name, 
                        account_type,
                        inactive)
                    VALUES (".
                        db_escape($account_code).", ".
                        db_escape($account_code2).", ".
                        db_escape($account_name).", ".
                        db_escape($account_type).", ".
                        db_escape($inactive).
                    ")";

                    db_query($sql, 'The gl account could not be added');
                    display_notification("Line $line_count: Added #$account_code $account_name");

                    $i++;
                }
                else {
                    $sql = "UPDATE ".TB_PREF."chart_master 
                    SET account_code2 = ".db_escape($account_code2).",
                        account_name = ".db_escape($account_name).",
                        account_type = ".db_escape($account_type).",
                        inactive = ".db_escape($inactive)."
                    WHERE account_code = ".db_escape($account_code);

                    db_query($sql, 'The gl account could not be updated');

                    display_notification("Line $line_count: Updated #$account_code $account_name");

                    $j++;
                }
            }

            $line_count++;
        }
        // commit_transaction();

        @fclose($fp);

        $exported = true;

        if ($i+$j > 0)
            display_notification("$i account created, $j account updated.");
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

if(list_updated('acc_group'))
    $Ajax->activate('_page_body');

start_table(TABLESTYLE_NOBORDER);
array_selector_row(_('Import/Export For:'), 'acc_group', null, array(_('Chart of Accounts'), _('Account Groups')), array('select_submit'=>true));
end_table(1);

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
    submit_js_confirm('import', _('You are about to replace gl account data. This operation cannot be undone. Do you want to continue ?'));
}
if ($action == 'export') {

    if(empty($_POST['acc_group'])) {
        start_table(TABLESTYLE_NOBORDER);
        start_row();
        ref_cells(_("Search Account:"), 'string', _('Enter fragment or leave empty'), null, null, true);
        gl_account_types_list_cells(_('Account Group:'), 'group_id', null, _('No Group Filter'));
        end_row();
        end_table(1);
    }

    hidden('action', 'export');
    submit_center('export', "Export CSV File");
}

end_form();

end_page();
