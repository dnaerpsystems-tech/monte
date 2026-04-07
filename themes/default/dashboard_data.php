<?php
/**********************************************************************
 * Copyright (C) SolutionERP.
 ***********************************************************************/

$path_to_root = "../..";

include_once($path_to_root . "/themes/default/session_api.inc");
include_once($path_to_root . "/includes/ui.inc");
add_access_extensions();

if (isset($_POST['type']) && $_POST['type'] != '') {

    db_query("SET NAMES 'utf8'", 'could not get customer data');
    db_query('SET CHARACTER SET utf8', 'could not get customer data');

    // header('Content-Type: application/json; charset=UTF-8');

    switch ($_POST['type']) {

        case 'sales':
            show_sales_data();
            break;
        case 'purchase':
            show_purchase_data();
            break;
        case 'inventory':
            show_inventory_data();
            break;
        case 'manu':
            show_manu_data();
            break;
        case 'assets':
            show_fixed_assets_data();
            break;
        case 'proj':
            show_dimension_data();
            break;
        case 'gl':
            show_gl_data();
            break;
        case 'hr':
            show_hr_data();
            break;
        case 'Projects':
            show_project_data();
            break;
        case 'system':
            show_system_data();
            break;
        case 'desktop':
            show_desktop_data();
            break;

    }

}

/*************************************GL Dashboard*************************************/

function show_gl_data()
{
    echo json_encode(['receivables_count' => get_receivables(), 'payables_count' => get_payables(), 'today_deposits_count' => get_today_deposits(), 'today_payments_count' => get_today_payments(), 'top_debtors' => get_top_debtors(), 'class_balances' => get_class_balances(), 'receivables_by_age' => get_receivables_by_age(), 'bank_balances' => get_bank_balances(), 'gl_performance' => get_gl_performance(), 'cash_flow_chart_data' => get_cash_flow(),]);
}

function get_receivables()
{
    $dec = user_price_dec();
    $receivable_act = get_company_pref('debtors_act');
    $receivables = get_balance($receivable_act, 0, 0, begin_fiscalyear(), Today(), true, true)['balance'];
    $receivable = empty($receivables) ? price_format(0) : price_format(abs($receivables));
    return $receivable;
}

function get_payables()
{
    $dec = user_price_dec();
    $payable_act = get_company_pref('creditors_act');
    $payables = get_balance($payable_act, 0, 0, begin_fiscalyear(), Today(), true, true)['balance'];
    $payable = empty($payables) ? price_format(0) : price_format(abs($payables));
    return $payable;
}

function get_today_deposits()
{
    $dec = user_price_dec();
    $today_deposits = db_fetch(db_query("SELECT SUM(amount) FROM " . TB_PREF . "bank_trans WHERE trans_date = '" . date2sql(Today()) . "' AND (type = " . ST_BANKDEPOSIT . " OR type = " . ST_CUSTPAYMENT . ")"))[0];
    $today_deposits = empty($today_deposits) ? price_format(0) : price_format(abs($today_deposits));
    return $today_deposits;
}

function get_today_payments()
{
    $dec = user_price_dec();
    $today_payments = db_fetch(db_query("SELECT SUM(amount) FROM " . TB_PREF . "bank_trans WHERE trans_date = '" . date2sql(Today()) . "' AND (type = " . ST_BANKPAYMENT . " OR type = " . ST_SUPPAYMENT . ")"))[0];
    $today_payments = $today_payments ? price_format(abs($today_payments)) : price_format(0);
    return $today_payments;
}

function get_cash_flow()
{

    $year_cat_data = array();
    $year_ser_data = array();
    $month_cat_data = array();
    $month_ser_data = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_GLANALYTIC')) {
        $today = Today();

        $date = begin_month($today);
        $date = add_months($date, -11);
        list($dy, $my, $yy) = explode_date_to_dmy($date);
        list($dm, $mm, $ym) = explode_date_to_dmy($today);

        $month13 = date('Y-m-d', mktime(0, 0, 0, $my + 12, 1, $yy));
        $month12 = date('Y-m-d', mktime(0, 0, 0, $my + 11, 1, $yy));
        $month11 = date('Y-m-d', mktime(0, 0, 0, $my + 10, 1, $yy));
        $month10 = date('Y-m-d', mktime(0, 0, 0, $my + 9, 1, $yy));
        $month09 = date('Y-m-d', mktime(0, 0, 0, $my + 8, 1, $yy));
        $month08 = date('Y-m-d', mktime(0, 0, 0, $my + 7, 1, $yy));
        $month07 = date('Y-m-d', mktime(0, 0, 0, $my + 6, 1, $yy));
        $month06 = date('Y-m-d', mktime(0, 0, 0, $my + 5, 1, $yy));
        $month05 = date('Y-m-d', mktime(0, 0, 0, $my + 4, 1, $yy));
        $month04 = date('Y-m-d', mktime(0, 0, 0, $my + 3, 1, $yy));
        $month03 = date('Y-m-d', mktime(0, 0, 0, $my + 2, 1, $yy));
        $month02 = date('Y-m-d', mktime(0, 0, 0, $my + 1, 1, $yy));
        $month01 = date('Y-m-d', mktime(0, 0, 0, $my, 1, $yy));

        $sql_m = "SELECT";

        for ($i = 30; $i > 0; $i--) {
            ${"date$i"} = date('Y-m-d', mktime(0, 0, 0, $mm, $dm - $i, $ym));
            $sql_m .= " SUM(CASE WHEN trans_date = '" . ${"date$i"} . "' THEN amount ELSE 0 END) AS '${"date$i"}',";
        }
        $sql_m .= " SUM(CASE WHEN trans_date = '$ym-$mm-$dm' THEN amount ELSE 0 END) AS '$ym-$mm-$dm' FROM " . TB_PREF . "bank_trans";

        $sql_y = "SELECT SUM(CASE WHEN trans_date >= '$month01' AND trans_date < '$month02' THEN amount ELSE 0 END) AS '$month01',
		SUM(CASE WHEN trans_date >= '$month02' AND trans_date < '$month03' THEN amount ELSE 0 END) AS '$month02',
		SUM(CASE WHEN trans_date >= '$month03' AND trans_date < '$month04' THEN amount ELSE 0 END) AS '$month03',
		SUM(CASE WHEN trans_date >= '$month04' AND trans_date < '$month05' THEN amount ELSE 0 END) AS '$month04',
		SUM(CASE WHEN trans_date >= '$month05' AND trans_date < '$month06' THEN amount ELSE 0 END) AS '$month05',
		SUM(CASE WHEN trans_date >= '$month06' AND trans_date < '$month07' THEN amount ELSE 0 END) AS '$month06',
		SUM(CASE WHEN trans_date >= '$month07' AND trans_date < '$month08' THEN amount ELSE 0 END) AS '$month07',
		SUM(CASE WHEN trans_date >= '$month08' AND trans_date < '$month09' THEN amount ELSE 0 END) AS '$month08',
		SUM(CASE WHEN trans_date >= '$month09' AND trans_date < '$month10' THEN amount ELSE 0 END) AS '$month09',
		SUM(CASE WHEN trans_date >= '$month10' AND trans_date < '$month11' THEN amount ELSE 0 END) AS '$month10',
		SUM(CASE WHEN trans_date >= '$month11' AND trans_date < '$month12' THEN amount ELSE 0 END) AS '$month11',
		SUM(CASE WHEN trans_date >= '$month12' AND trans_date < '$month13' THEN amount ELSE 0 END) AS '$month12'
		FROM " . TB_PREF . "bank_trans";


        $result_m = db_fetch(db_query($sql_m, 'Transactions could not be calculated'));
        $result_y = db_fetch(db_query($sql_y, 'Transactions could not be calculated'));

        $dec = user_price_dec();
        $month_cat_data[] = '';
        $month_ser_data[] = 0;
        foreach ($result_m as $col => $val) {
            if (!is_numeric($col)) {
                $month_cat_data[] = _(date('d', strtotime($col))) . "\n" . date('M', strtotime($col));
                //$hidden_arr_m[] = date('Y-m-d', strtotime($col));
                $month_ser_data[] = round2($val, $dec);
            }
        }
        $month_cat_data[] = '';
        $month_ser_data[] = 0;
        foreach ($result_y as $col => $val) {
            if (!is_numeric($col)) {
                $year_cat_data[] = _(date('M', strtotime($col))) . "\n" . date('y', strtotime($col));
                //$hidden_arr_y[] = date('Y-m-d', strtotime($col));
                $year_ser_data[] = round2($val, $dec);
            }
        }

    }
    return ['month' => ['series' => $month_ser_data, 'categories' => $month_cat_data], 'year' => ['series' => $year_ser_data, 'categories' => $year_cat_data],];
}

function get_gl_performance()
{
    $pg = array('categories' => array(), 'series' => array(), 'series1' => array());

    if ($_SESSION["wa_current_user"]->can_access_page('SA_GLANALYTIC')) {
        global $SysPrefs;
        $weeks = 10;
        $begin = date2sql(begin_fiscalyear());
        $today1 = date2sql(Today());
        $sep = $SysPrefs->dateseps[user_date_sep()];

        $sql = "SELECT week_name, sales, costs FROM(SELECT DATE_FORMAT(tran_date, '%Y{$sep}%u') AS week_name, SUM(IF(c.ctype = 4, amount * -1, 0)) AS sales, SUM(IF(c.ctype = 6, amount, 0)) AS costs FROM " . TB_PREF . "gl_trans, " . TB_PREF . "chart_master AS a, " . TB_PREF . "chart_types AS t, " . TB_PREF . "chart_class AS c WHERE(c.ctype = 4 OR c.ctype = 6) AND account = a.account_code AND a.account_type = t.id AND t.class_id = c.cid AND tran_date >= '$begin' AND tran_date <= '$today1' GROUP BY week_name ORDER BY week_name DESC LIMIT 0, $weeks) b GROUP BY week_name ORDER BY week_name ASC";

        $result = db_query($sql, 'Transactions could not be calculated');
        $dec = user_price_dec();

        while ($myrow = db_fetch($result)) {

            $wk_array = explode($sep, $myrow['week_name']);
            $wk_meta = $wk_array[0] . ' ' . _('Week:') . $wk_array[1];
            $pg['categories'][] = $myrow['week_name'];
            $pg['series'][] = round2($myrow['sales'], $dec);
            $pg['series1'][] = round2($myrow['costs'], $dec);
        }

    }
    return $pg;
}

function get_class_balances()
{
    $pg = array('categories' => array(), 'series' => array());
    if ($_SESSION["wa_current_user"]->can_access_page('SA_GLANALYTIC')) {

        $begin = date2sql(begin_fiscalyear());
        $today1 = date2sql(Today());

        $sql = "SELECT SUM(amount) AS total, c.class_name, c.ctype FROM " . TB_PREF . "gl_trans," . TB_PREF . "chart_master AS a, " . TB_PREF . "chart_types AS t, " . TB_PREF . "chart_class AS c WHERE account = a.account_code AND a.account_type = t.id AND t.class_id = c.cid AND IF(c.ctype > 3, tran_date >= '$begin', tran_date >= '0000-00-00') AND tran_date <= '$today1' GROUP BY c.cid ORDER BY c.cid";

        $result = db_query($sql, 'Transactions could not be calculated');
        $i = 0;
        $total = 0;
        $dec = user_price_dec();
        while ($myrow = db_fetch($result)) {
            if ($myrow['ctype'] > 3) {
                $total += $myrow['total'];
                $myrow['total'] = -$myrow['total'];
                $pg['categories'][] = $myrow['class_name'];
                $pg['series'][] = round2(abs($myrow['total']), $dec);
                $i++;
            }
        }
        $calculated = _('Return');

        $pg['categories'][$i] = $calculated;
        $pg['series'][$i] = round2(-$total, $dec);
    }
    return $pg;
}

function get_receivables_by_age()
{
    if ($_SESSION["wa_current_user"]->can_access_page('SA_GLANALYTIC')) {

        $sql = "SELECT debtor_no, curr_code FROM " . TB_PREF . "debtors_master WHERE !inactive";
        $result = db_query($sql, 'could not get customers data');

        $result0 = 0;
        $result1 = 0;
        $result2 = 0;
        $result3 = 0;

        while ($myrow = db_fetch($result)) {
            $debtor = get_customer_details($myrow['debtor_no'], null, false);
            $home_curr = get_company_pref('curr_default');
            if ($home_curr != $myrow['curr_code']) $rate = get_exchange_rate_from_home_currency($myrow['curr_code'], Today()); else
                $rate = 1.0;
            $result0 += ($debtor['Balance'] - $debtor['Due']) * $rate;
            $result1 += ($debtor['Due'] - $debtor['Overdue1']) * $rate;
            $result2 += ($debtor['Overdue1'] - $debtor['Overdue2']) * $rate;
            $result3 += $debtor['Overdue2'] * $rate;
        }

        $totalr = $result3 + $result2 + $result1 + $result0;
        $sum = $totalr;

        $past1 = get_company_pref('past_due_days');
        $past2 = 2 * $past1;
        $current = _('Current');
        $nowdue = "1-" . $past1 . " " . _('Days');
        $pastdue1 = $past1 + 1 . "-" . $past2 . " " . _('Days');
        $pastdue2 = _('Over') . " " . $past2 . " " . _('Days');
        $dec = user_price_dec();
        $periods = array();
        $total = array();

        $periods[0] = $current;
        $periods[1] = $nowdue;
        $periods[2] = $pastdue1;
        $periods[3] = $pastdue2;

        $total[0] = round2(abs($result0), $dec);
        $total[1] = round2(abs($result1), $dec);
        $total[2] = round2(abs($result2), $dec);
        $total[3] = round2(abs($result3), $dec);
        return ['series' => $total, 'labels' => $periods];
    }
}

function get_top_debtors()
{
    $customers = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_SALESTRANSVIEW')) {
        $limit = 10;

        $sql = "SELECT SUM((ov_amount + ov_discount) * rate * IF(trans.type = " . ST_CUSTCREDIT . ", -1, 1)) 
            AS total, d.debtor_no, d.debtor_ref, d.name FROM " . TB_PREF . "debtor_trans AS trans, 
            " . TB_PREF . "debtors_master AS d WHERE trans.debtor_no = d.debtor_no 
            AND (trans.type = " . ST_SALESINVOICE . " OR trans.type = " . ST_CUSTCREDIT . ") 
            GROUP by d.debtor_no ORDER BY total DESC, d.debtor_no LIMIT $limit";

        $res = db_query($sql, 'could not get customer data');


        while ($result = db_fetch_assoc($res)) {
            $result['total'] = price_format($result['total']);
            $customers[] = $result;
        }
    }
    return $customers;
}

function get_bank_balances()
{
    $today = date2sql(Today());

    $sql = "SELECT bank_act, bank_account_name, bank_curr_code, SUM(amount) balance FROM " . TB_PREF . "bank_trans bt INNER JOIN " . TB_PREF . "bank_accounts ba ON bt.bank_act = ba.id WHERE trans_date <= '$today' AND inactive <> 1 GROUP BY bank_act, bank_account_name ORDER BY bank_account_name";

    $result = db_query($sql, 'error getting bank transaction');
    $rows = array();
    while ($myrow = db_fetch_assoc($result)) {
        $myrow['balance'] = price_format($myrow['balance']);
        $rows[] = $myrow;
    }
    return $rows;
}

/*************************************GL Dashboard*************************************/

/*************************************HR Dashboard*************************************/

function show_hr_data()
{
    echo json_encode(['employees_count' => get_employees(), 'docs_count' => get_docs(), 'departments_count' => get_departments(), 'unpaid_salaries_count' => get_unpaid_salaries(), 'expenses_by_departments' => get_expenses_by_departments(), 'expenses_by_dim' => get_expenses_by_dimensions(), 'emp_by_dept' => get_emp_by_dept(), 'emp_by_country' => get_emp_by_country(), 'employee_trend' => get_employee_trend(), 'employee_turnover' => get_employee_turnover(), 'emp_by_ages' => get_emp_by_ages(), 'emp_by_gender' => get_employee_by_gender_dim(),]);
}

function get_employees()
{
    $employees = db_fetch(db_query("SELECT COUNT(*) FROM " . TB_PREF . "employee"))[0];
    return $employees;
}

function get_docs()
{
    $doc = db_fetch(db_query("SELECT COUNT(*) FROM " . TB_PREF . "employee_docs d, " . TB_PREF . "document_types t WHERE d.type_id = t.type_id AND DATE_ADD(expiry_date, INTERVAL -notify_before DAY) <= '" . date2sql(Today()) . "'"))[0];
    return $doc;
}

function get_departments()
{
    $depts = db_fetch(db_query("SELECT COUNT(*) FROM " . TB_PREF . "department"))[0];
    return $depts;
}

function get_unpaid_salaries()
{
    $unpay_salaries = db_fetch(db_query("SELECT COUNT(p.payslip_no) FROM " . TB_PREF . "payslip p LEFT JOIN " . TB_PREF . "employee_trans t ON p.payslip_no = t.payslip_no WHERE t.payslip_no IS NULL"))[0];
    return $unpay_salaries;
}

function get_dimension_string_dash($id)
{
    if ($id <= 0) {
        $dim = "General";
    } else {
        $row = get_dimension($id, true);
        $dim = $row['name'];
    }

    return $dim;
}


function get_employee_by_gender_dim()
{

    $dims = $emp_m = $emp_f = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_EMPL')) {

        $sql = "SELECT 100*sum(case when gender = '1' then 1 else 0 end)/count(*) male_perc,
         100*sum(case when gender = '0' then 1 else 0 end)/count(*) fem_perc,dimension_id
         FROM " . TB_PREF . "employee where !inactive GROUP BY dimension_id";
        $res = db_query($sql, 'could not get payslip data');

        while ($myrow = db_fetch_assoc($res)) {

            $emp_m['data'][] = round2($myrow['male_perc'], 2);
            $emp_f['data'][] = round2($myrow['fem_perc'], 2);
            $dims[] = get_dimension_string_dash($myrow['dimension_id']);
        }
        $emp_m['name'] = 'Male';
        $emp_f['name'] = 'Female';
    }

    return ['series' => [$emp_m, $emp_f], 'categories' => $dims];
}

function get_expenses_by_dimensions()
{


    $rows = $emp_dim = $emp_exp = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_EMPL')) {

        $sql = "SELECT p.payable_amount,gl.dimension_id
            FROM " . TB_PREF . "payslip p, " . TB_PREF . "gl_trans gl
             WHERE gl.type =0 AND gl.dimension_id >0 and gl.type_no=p.trans_no
            GROUP BY gl.type,gl.type_no,gl.dimension_id";
        $res = db_query($sql, 'could not get payslip data');

        $dec = user_price_dec();

        while ($myrow = db_fetch_assoc($res)) {
            if (isset($rows[$myrow['dimension_id']])) {
                $amnt = $rows[$myrow['dimension_id']]['amt'] + $myrow['payable_amount'];
                $amnt1 = price_format($rows[$myrow['dimension_id']]['amt'] + $myrow['payable_amount']);
                $rows[$myrow['dimension_id']] = ['dim' => get_dimension_string_dash($myrow['dimension_id']), 'amt' => $amnt, 'amt1' => $amnt1];
            } else {
                $rows[$myrow['dimension_id']] = ['dim' => get_dimension_string_dash($myrow['dimension_id']), 'amt' => $myrow['payable_amount'], 'amt1' => price_format($myrow['payable_amount'])];
            }
        }

        foreach ($rows as $row) {
            $emp_dim[] = $row['dim'];
            $emp_exp['data'][] = round2($row['amt'], $dec);
        }

    }
    return ['series' => [$emp_exp], 'categories' => $emp_dim];
}

function get_expenses_by_departments()
{
    $rows = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_EMPL')) {

        $sql = "SELECT SUM(p.payable_amount) amt, d.dept_name, e.emp_id 
            FROM " . TB_PREF . "payslip p, " . TB_PREF . "department d, 
            " . TB_PREF . "employee e WHERE p.emp_id = e.emp_id 
            AND e.department_id = d.dept_id GROUP BY dept_name";
        $res = db_query($sql, 'could not get payslip data');

        $dec = user_price_dec();

        while ($myrow = db_fetch_assoc($res)) {
            $myrow['amt'] = price_format($myrow['amt']);
            $rows[] = $myrow;
        }

    }
    return $rows;
}


function get_emp_by_dept()
{

    $department = array();
    $emp = array();
    $sum = 0;
    if ($_SESSION["wa_current_user"]->can_access_page('SA_EMPL')) {
        $sql = "SELECT COUNT(e.emp_id) total, d.dept_name FROM " . TB_PREF . "employee e, 
            " . TB_PREF . "department d WHERE e.department_id = d.dept_id GROUP BY dept_id";

        $res = db_query($sql, 'could not get employee data');

        $dec = user_price_dec();
        $rows = array();
        while ($result = db_fetch($res)) {
            $rows[] = $result;
            $sum += round2($result['total'], $dec);
        }
        foreach ($rows as $row) {
            $emp[] = round2($row['total'], $dec);
            $department[] = $row['dept_name'];
        }
    }
    return ['series' => $emp, 'labels' => $department, 'sum' => $sum];
}

function get_emp_by_country()
{
    $countryList = array("AF" => "Afghanistan", "AL" => "Albania", "DZ" => "Algeria", "AS" => "American Samoa", "AD" => "Andorra", "AO" => "Angola", "AI" => "Anguilla", "AQ" => "Antarctica", "AG" => "Antigua and Barbuda", "AR" => "Argentina", "AM" => "Armenia", "AW" => "Aruba", "AU" => "Australia", "AT" => "Austria", "AZ" => "Azerbaijan", "BS" => "Bahamas", "BH" => "Bahrain", "BD" => "Bangladesh", "BB" => "Barbados", "BY" => "Belarus", "BE" => "Belgium", "BZ" => "Belize", "BJ" => "Benin", "BM" => "Bermuda", "BT" => "Bhutan", "BO" => "Bolivia", "BA" => "Bosnia and Herzegovina", "BW" => "Botswana", "BV" => "Bouvet Island", "BR" => "Brazil", "BQ" => "British Antarctic Territory", "IO" => "British Indian Ocean Territory", "VG" => "British Virgin Islands", "BN" => "Brunei", "BG" => "Bulgaria", "BF" => "Burkina Faso", "BI" => "Burundi", "KH" => "Cambodia", "CM" => "Cameroon", "CA" => "Canada", "CT" => "Canton and Enderbury Islands", "CV" => "Cape Verde", "KY" => "Cayman Islands", "CF" => "Central African Republic", "TD" => "Chad", "CL" => "Chile", "CN" => "China", "CX" => "Christmas Island", "CC" => "Cocos [Keeling] Islands", "CO" => "Colombia", "KM" => "Comoros", "CG" => "Congo - Brazzaville", "CD" => "Congo - Kinshasa", "CK" => "Cook Islands", "CR" => "Costa Rica", "HR" => "Croatia", "CU" => "Cuba", "CY" => "Cyprus", "CZ" => "Czech Republic", "CI" => "Côte d’Ivoire", "DK" => "Denmark", "DJ" => "Djibouti", "DM" => "Dominica", "DO" => "Dominican Republic", "NQ" => "Dronning Maud Land", "DD" => "East Germany", "EC" => "Ecuador", "EG" => "Egypt", "SV" => "El Salvador", "GQ" => "Equatorial Guinea", "ER" => "Eritrea", "EE" => "Estonia", "ET" => "Ethiopia", "FK" => "Falkland Islands", "FO" => "Faroe Islands", "FJ" => "Fiji", "FI" => "Finland", "FR" => "France", "GF" => "French Guiana", "PF" => "French Polynesia", "TF" => "French Southern Territories", "FQ" => "French Southern and Antarctic Territories", "GA" => "Gabon", "GM" => "Gambia", "GE" => "Georgia", "DE" => "Germany", "GH" => "Ghana", "GI" => "Gibraltar", "GR" => "Greece", "GL" => "Greenland", "GD" => "Grenada", "GP" => "Guadeloupe", "GU" => "Guam", "GT" => "Guatemala", "GG" => "Guernsey", "GN" => "Guinea", "GW" => "Guinea-Bissau", "GY" => "Guyana", "HT" => "Haiti", "HM" => "Heard Island and McDonald Islands", "HN" => "Honduras", "HK" => "Hong Kong SAR China", "HU" => "Hungary", "IS" => "Iceland", "IN" => "India", "ID" => "Indonesia", "IR" => "Iran", "IQ" => "Iraq", "IE" => "Ireland", "IM" => "Isle of Man", "IL" => "Israel", "IT" => "Italy", "JM" => "Jamaica", "JP" => "Japan", "JE" => "Jersey", "JT" => "Johnston Island", "JO" => "Jordan", "KZ" => "Kazakhstan", "KE" => "Kenya", "KI" => "Kiribati", "KW" => "Kuwait", "KG" => "Kyrgyzstan", "LA" => "Laos", "LV" => "Latvia", "LB" => "Lebanon", "LS" => "Lesotho", "LR" => "Liberia", "LY" => "Libya", "LI" => "Liechtenstein", "LT" => "Lithuania", "LU" => "Luxembourg", "MO" => "Macau SAR China", "MK" => "Macedonia", "MG" => "Madagascar", "MW" => "Malawi", "MY" => "Malaysia", "MV" => "Maldives", "ML" => "Mali", "MT" => "Malta", "MH" => "Marshall Islands", "MQ" => "Martinique", "MR" => "Mauritania", "MU" => "Mauritius", "YT" => "Mayotte", "FX" => "Metropolitan France", "MX" => "Mexico", "FM" => "Micronesia", "MI" => "Midway Islands", "MD" => "Moldova", "MC" => "Monaco", "MN" => "Mongolia", "ME" => "Montenegro", "MS" => "Montserrat", "MA" => "Morocco", "MZ" => "Mozambique", "MM" => "Myanmar [Burma]", "NA" => "Namibia", "NR" => "Nauru", "NP" => "Nepal", "NL" => "Netherlands", "AN" => "Netherlands Antilles", "NT" => "Neutral Zone", "NC" => "New Caledonia", "NZ" => "New Zealand", "NI" => "Nicaragua", "NE" => "Niger", "NG" => "Nigeria", "NU" => "Niue", "NF" => "Norfolk Island", "KP" => "North Korea", "VD" => "North Vietnam", "MP" => "Northern Mariana Islands", "NO" => "Norway", "OM" => "Oman", "PC" => "Pacific Islands Trust Territory", "PK" => "Pakistan", "PW" => "Palau", "PS" => "Palestinian Territories", "PA" => "Panama", "PZ" => "Panama Canal Zone", "PG" => "Papua New Guinea", "PY" => "Paraguay", "YD" => "People's Democratic Republic of Yemen", "PE" => "Peru", "PH" => "Philippines", "PN" => "Pitcairn Islands", "PL" => "Poland", "PT" => "Portugal", "PR" => "Puerto Rico", "QA" => "Qatar", "RO" => "Romania", "RU" => "Russia", "RW" => "Rwanda", "RE" => "Réunion", "BL" => "Saint Barthélemy", "SH" => "Saint Helena", "KN" => "Saint Kitts and Nevis", "LC" => "Saint Lucia", "MF" => "Saint Martin", "PM" => "Saint Pierre and Miquelon", "VC" => "Saint Vincent and the Grenadines", "WS" => "Samoa", "SM" => "San Marino", "SA" => "Saudi Arabia", "SN" => "Senegal", "RS" => "Serbia", "CS" => "Serbia and Montenegro", "SC" => "Seychelles", "SL" => "Sierra Leone", "SG" => "Singapore", "SK" => "Slovakia", "SI" => "Slovenia", "SB" => "Solomon Islands", "SO" => "Somalia", "ZA" => "South Africa", "GS" => "South Georgia and the South Sandwich Islands", "KR" => "South Korea", "ES" => "Spain", "LK" => "Sri Lanka", "SD" => "Sudan", "SR" => "Suriname", "SJ" => "Svalbard and Jan Mayen", "SZ" => "Swaziland", "SE" => "Sweden", "CH" => "Switzerland", "SY" => "Syria", "ST" => "São Tomé and Príncipe", "TW" => "Taiwan", "TJ" => "Tajikistan", "TZ" => "Tanzania", "TH" => "Thailand", "TL" => "Timor-Leste", "TG" => "Togo", "TK" => "Tokelau", "TO" => "Tonga", "TT" => "Trinidad and Tobago", "TN" => "Tunisia", "TR" => "Turkey", "TM" => "Turkmenistan", "TC" => "Turks and Caicos Islands", "TV" => "Tuvalu", "UM" => "U.S. Minor Outlying Islands", "PU" => "U.S. Miscellaneous Pacific Islands", "VI" => "U.S. Virgin Islands", "UG" => "Uganda", "UA" => "Ukraine", "SU" => "Union of Soviet Socialist Republics", "AE" => "United Arab Emirates", "GB" => "United Kingdom", "US" => "United States", "ZZ" => "Unknown or Invalid Region", "UY" => "Uruguay", "UZ" => "Uzbekistan", "VU" => "Vanuatu", "VA" => "Vatican City", "VE" => "Venezuela", "VN" => "Vietnam", "WK" => "Wake Island", "WF" => "Wallis and Futuna", "EH" => "Western Sahara", "YE" => "Yemen", "ZM" => "Zambia", "ZW" => "Zimbabwe", "AX" => "Åland Islands",);
    $country = array();
    $emp = array();
    $sum = 0;
    if ($_SESSION["wa_current_user"]->can_access_page('SA_EMPL')) {
        $sql = "SELECT COUNT(e.emp_id) total,country  FROM " . TB_PREF . "employee e where country !=''  GROUP BY country";

        $res = db_query($sql, 'could not get employee data');

        $dec = user_price_dec();
        $rows = array();
        while ($result = db_fetch($res)) {
            $rows[] = $result;
            $sum += round2($result['total'], $dec);
        }
        foreach ($rows as $row) {
            $emp[] = round2($row['total'], $dec);
            $country[] = $countryList[$row['country']];
        }
    }
    return ['series' => $emp, 'labels' => $country, 'sum' => $sum];
}

function get_employee_turnover()
{
    $trend = array();
    $emp = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_EMPL')) {
        $date = add_years(begin_month(Today()), -10);
        list($da, $mo, $yr) = explode_date_to_dmy($date);
        $date10_s = date('Y-m-d', mktime(0, 0, 0, 1, 1, $yr + 9));
        $date09_s = date('Y-m-d', mktime(0, 0, 0, 1, 1, $yr + 8));
        $date08_s = date('Y-m-d', mktime(0, 0, 0, 1, 1, $yr + 7));
        $date07_s = date('Y-m-d', mktime(0, 0, 0, 1, 1, $yr + 6));
        $date06_s = date('Y-m-d', mktime(0, 0, 0, 1, 1, $yr + 5));
        $date05_s = date('Y-m-d', mktime(0, 0, 0, 1, 1, $yr + 4));
        $date04_s = date('Y-m-d', mktime(0, 0, 0, 1, 1, $yr + 3));
        $date03_s = date('Y-m-d', mktime(0, 0, 0, 1, 1, $yr + 2));
        $date02_s = date('Y-m-d', mktime(0, 0, 0, 1, 1, $yr + 1));
        $date01_s = date('Y-m-d', mktime(0, 0, 0, 1, 1, $yr));

        $date10_e = date('Y-m-d', mktime(0, 0, 0, 12, 31, $yr + 9));
        $date09_e = date('Y-m-d', mktime(0, 0, 0, 12, 31, $yr + 8));
        $date08_e = date('Y-m-d', mktime(0, 0, 0, 12, 31, $yr + 7));
        $date07_e = date('Y-m-d', mktime(0, 0, 0, 12, 31, $yr + 6));
        $date06_e = date('Y-m-d', mktime(0, 0, 0, 12, 31, $yr + 5));
        $date05_e = date('Y-m-d', mktime(0, 0, 0, 12, 31, $yr + 4));
        $date04_e = date('Y-m-d', mktime(0, 0, 0, 12, 31, $yr + 3));
        $date03_e = date('Y-m-d', mktime(0, 0, 0, 12, 31, $yr + 2));
        $date02_e = date('Y-m-d', mktime(0, 0, 0, 12, 31, $yr + 1));
        $date01_e = date('Y-m-d', mktime(0, 0, 0, 12, 31, $yr));

        $sql = "SELECT ((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate BETWEEN  '$date01_s' AND '$date01_e' )/ 
  	    (((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date01_s')+(SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date01_e')/2))*100) AS '$date01_e' ,

         ((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate BETWEEN  '$date02_s' AND '$date02_e' )/ 
  	    (((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date02_s')+(SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date02_e')/2))*100) AS '$date02_e' ,
   
    ((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate BETWEEN  '$date03_s' AND '$date03_e' )/ 
  	    (((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date03_s')+(SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date03_e')/2))*100) AS '$date03_e' ,
   
   
    ((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate BETWEEN  '$date04_s' AND '$date04_e' )/ 
  	    (((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date04_s')+(SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date04_e')/2))*100) AS '$date04_e' ,
   
    ((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate BETWEEN  '$date05_s' AND '$date05_e' )/ 
  	    (((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date05_s')+(SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date05_e')/2))*100) AS '$date05_e' ,
   
   
    ((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate BETWEEN  '$date06_s' AND '$date06_e' )/ 
  	    (((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date06_s')+(SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date06_e')/2))*100) AS '$date06_e' ,
   
    ((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate BETWEEN  '$date07_s' AND '$date07_e' )/ 
  	    (((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date07_s')+(SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date07_e')/2))*100) AS '$date07_e' ,
   
    ((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate BETWEEN  '$date08_s' AND '$date08_e' )/ 
  	    (((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date08_s')+(SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date08_e')/2))*100) AS '$date08_e' ,
   
    ((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate BETWEEN  '$date09_s' AND '$date09_e' )/ 
  	    (((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date09_s')+(SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date09_e')/2))*100) AS '$date09_e' ,
   
    ((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate BETWEEN  '$date10_s' AND '$date10_e' )/ 
  	    (((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date10_s')+(SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE  emp_releasedate > '$date10_e')/2))*100) AS '$date10_e' ";


        $result = db_fetch(db_query($sql, 'could not get employee data'));

        $cols_arr = $hidden_arr = array();
        $val_arr = array();
        foreach ($result as $col => $val) {

            if (!is_numeric($col)) {
                $cur_date = date('Y', strtotime($col));
                $cols_arr[] = $cur_date;
                $hidden_arr[] = date('Y-m-d', strtotime($col));
                $val_arr[] = round2($val, user_price_dec());
            }
        }

        for ($i = 0; $i < count($cols_arr); $i++) {
            $emp['data'] = $val_arr;
            $trend[] = $cols_arr[$i];
        }


    }

    return ['series' => [$emp], 'categories' => $trend];
}

function get_employee_trend()
{
    $trend = array();
    $emp = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_EMPL')) {
        $begin = add_months(Today(), -1);
        $date = begin_month(Today());
        $date = add_months($date, -35);
        list($da, $mo, $yr) = explode_date_to_dmy($date);

        $date37 = date('Y-m-d', mktime(0, 0, 0, $mo + 36, 1, $yr));
        $date36 = date('Y-m-d', mktime(0, 0, 0, $mo + 35, 1, $yr));
        $date35 = date('Y-m-d', mktime(0, 0, 0, $mo + 34, 1, $yr));
        $date34 = date('Y-m-d', mktime(0, 0, 0, $mo + 33, 1, $yr));
        $date33 = date('Y-m-d', mktime(0, 0, 0, $mo + 32, 1, $yr));
        $date32 = date('Y-m-d', mktime(0, 0, 0, $mo + 31, 1, $yr));
        $date31 = date('Y-m-d', mktime(0, 0, 0, $mo + 30, 1, $yr));
        $date30 = date('Y-m-d', mktime(0, 0, 0, $mo + 29, 1, $yr));
        $date29 = date('Y-m-d', mktime(0, 0, 0, $mo + 28, 1, $yr));
        $date28 = date('Y-m-d', mktime(0, 0, 0, $mo + 27, 1, $yr));
        $date27 = date('Y-m-d', mktime(0, 0, 0, $mo + 26, 1, $yr));
        $date26 = date('Y-m-d', mktime(0, 0, 0, $mo + 25, 1, $yr));
        $date25 = date('Y-m-d', mktime(0, 0, 0, $mo + 24, 1, $yr));

        $date24 = date('Y-m-d', mktime(0, 0, 0, $mo + 23, 1, $yr));
        $date23 = date('Y-m-d', mktime(0, 0, 0, $mo + 22, 1, $yr));
        $date22 = date('Y-m-d', mktime(0, 0, 0, $mo + 21, 1, $yr));
        $date21 = date('Y-m-d', mktime(0, 0, 0, $mo + 20, 1, $yr));
        $date20 = date('Y-m-d', mktime(0, 0, 0, $mo + 19, 1, $yr));
        $date19 = date('Y-m-d', mktime(0, 0, 0, $mo + 18, 1, $yr));
        $date18 = date('Y-m-d', mktime(0, 0, 0, $mo + 17, 1, $yr));
        $date17 = date('Y-m-d', mktime(0, 0, 0, $mo + 16, 1, $yr));
        $date16 = date('Y-m-d', mktime(0, 0, 0, $mo + 15, 1, $yr));
        $date15 = date('Y-m-d', mktime(0, 0, 0, $mo + 14, 1, $yr));
        $date14 = date('Y-m-d', mktime(0, 0, 0, $mo + 13, 1, $yr));
        $date13 = date('Y-m-d', mktime(0, 0, 0, $mo + 12, 1, $yr));

        $date12 = date('Y-m-d', mktime(0, 0, 0, $mo + 11, 1, $yr));
        $date11 = date('Y-m-d', mktime(0, 0, 0, $mo + 10, 1, $yr));
        $date10 = date('Y-m-d', mktime(0, 0, 0, $mo + 9, 1, $yr));
        $date09 = date('Y-m-d', mktime(0, 0, 0, $mo + 8, 1, $yr));
        $date08 = date('Y-m-d', mktime(0, 0, 0, $mo + 7, 1, $yr));
        $date07 = date('Y-m-d', mktime(0, 0, 0, $mo + 6, 1, $yr));
        $date06 = date('Y-m-d', mktime(0, 0, 0, $mo + 5, 1, $yr));
        $date05 = date('Y-m-d', mktime(0, 0, 0, $mo + 4, 1, $yr));
        $date04 = date('Y-m-d', mktime(0, 0, 0, $mo + 3, 1, $yr));
        $date03 = date('Y-m-d', mktime(0, 0, 0, $mo + 2, 1, $yr));
        $date02 = date('Y-m-d', mktime(0, 0, 0, $mo + 1, 1, $yr));
        $date01 = date('Y-m-d', mktime(0, 0, 0, $mo, 1, $yr));

        $sql = "SELECT 
  	    (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date01') 
  	    - (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date01') AS '$date01' ,

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date02')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date02')) AS '$date02' ,

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date03')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date03')) AS '$date03' ,

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date04')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date04')) AS '$date04' , 

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date05')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date05')) AS '$date05' , 

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date06')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date06')) AS '$date06' , 

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date07')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date07')) AS '$date07' ,

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date08')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date08')) AS '$date08' , 

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date09')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date09')) AS '$date09' , 

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date10')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date10')) AS '$date10' , 

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date11')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date11')) AS '$date11' , 

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date12')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date12')) AS '$date12' ,

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date13')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date13')) AS '$date13',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date14')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date14')) AS '$date14',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date15')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date15')) AS '$date15',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date16')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date16')) AS '$date16',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date17')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date17')) AS '$date17',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date18')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date18')) AS '$date18',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date19')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date19')) AS '$date19',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date20')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date20')) AS '$date20',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date21')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date21')) AS '$date21',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date22')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date22')) AS '$date22',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date23')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date23')) AS '$date23',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date24')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date24')) AS '$date24',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date25')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date25')) AS '$date25',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date26')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date26')) AS '$date26',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date27')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date27')) AS '$date27',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date28')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date28')) AS '$date28',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date29')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date29')) AS '$date29',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date30')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date30')) AS '$date30',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date31')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date31')) AS '$date31',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date32')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date32')) AS '$date32',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date33')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date33')) AS '$date33',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date34')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date34')) AS '$date34',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date35')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date35')) AS '$date35',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date36')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date36')) AS '$date36',

		((SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_hiredate < '$date37')
		- (SELECT COUNT(emp_id) FROM " . TB_PREF . "employee WHERE emp_releasedate > '0000-00-00' AND emp_releasedate < '$date37')) AS '$date37' ";

        $result = db_fetch(db_query($sql, 'could not get employee data'));

        $cols_arr = $hidden_arr = array();
        $val_arr = array();
        foreach ($result as $col => $val) {

            if (!is_numeric($col)) {
                $cur_date = _(date('M', strtotime($col))) . "\n" . date('Y', strtotime($col));
                $cols_arr[] = $cur_date;
                $hidden_arr[] = date('Y-m-d', strtotime($col));
                $val_arr[] = round2($val, user_price_dec());
            }
        }

        for ($i = 0; $i < count($cols_arr); $i++) {
            $emp['data'] = $val_arr;
            if ($i % 4 == 0) $trend[] = $cols_arr[$i]; else
                $trend[] = '';
        }


    }
    return ['series' => [$emp], 'categories' => $trend];
}

function get_emp_by_ages()
{
    $emp_cat = array();
    $emp_age = array();
    $emp_age1 = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_EMPL')) {
        $ages = array(20, 25, 30, 35, 40, 45, 50, 55, 60, 65);

        $sql = "SELECT 
	(SELECT COUNT(*) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age < " . $ages[0] . ") 
	AS 'Under " . $ages[0] . "', 

	(SELECT COUNT(*) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[0] . " 
	AND tbl.age < " . $ages[1] . ") AS '" . $ages[0] . "-" . ($ages[1] - 1) . "',

	(SELECT COUNT(*) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[1] . " 
	AND tbl.age < " . $ages[2] . ") AS '" . $ages[1] . "-" . ($ages[2] - 1) . "', 

	(SELECT COUNT(*) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[2] . " 
	AND tbl.age < " . $ages[3] . ") AS '" . $ages[2] . "-" . ($ages[3] - 1) . "', 

	(SELECT COUNT(*) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[3] . " 
	AND tbl.age < " . $ages[4] . ") AS '" . $ages[3] . "-" . ($ages[4] - 1) . "', 

	(SELECT COUNT(*) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[4] . " 
	AND tbl.age < " . $ages[5] . ") AS '" . $ages[4] . "-" . ($ages[5] - 1) . "', 

	(SELECT COUNT(*) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[5] . " 
	AND tbl.age < " . $ages[6] . ") AS '" . $ages[5] . "-" . ($ages[6] - 1) . "', 

	(SELECT COUNT(*) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[6] . " 
	AND tbl.age < " . $ages[7] . ") AS '" . $ages[6] . "-" . ($ages[7] - 1) . "', 

	(SELECT COUNT(*) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[7] . " 
	AND tbl.age < " . $ages[8] . ") AS '" . $ages[7] . "-" . ($ages[8] - 1) . "', 

	(SELECT COUNT(*) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[8] . " 
	AND tbl.age < " . $ages[9] . ") AS '" . $ages[8] . "-" . ($ages[9] - 1) . "', 

	(SELECT COUNT(*) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[9] . ") 
	AS 'Above " . $ages[9] . "'";

        $sql1 = "SELECT 
	(SELECT AVG(tbl.age) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age < " . $ages[0] . ") 
	AS 'Under " . $ages[0] . "', 

	(SELECT AVG(tbl.age) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[0] . " 
	AND tbl.age < " . $ages[1] . ") AS '" . $ages[0] . "-" . ($ages[1] - 1) . "',

	(SELECT AVG(tbl.age) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[1] . " 
	AND tbl.age < " . $ages[2] . ") AS '" . $ages[1] . "-" . ($ages[2] - 1) . "', 

	(SELECT AVG(tbl.age) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[2] . " 
	AND tbl.age < " . $ages[3] . ") AS '" . $ages[2] . "-" . ($ages[3] - 1) . "', 

	(SELECT AVG(tbl.age) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[3] . " 
	AND tbl.age < " . $ages[4] . ") AS '" . $ages[3] . "-" . ($ages[4] - 1) . "', 

	(SELECT AVG(tbl.age) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[4] . " 
	AND tbl.age < " . $ages[5] . ") AS '" . $ages[4] . "-" . ($ages[5] - 1) . "', 

	(SELECT AVG(tbl.age) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[5] . " 
	AND tbl.age < " . $ages[6] . ") AS '" . $ages[5] . "-" . ($ages[6] - 1) . "', 

	(SELECT AVG(tbl.age) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[6] . " 
	AND tbl.age < " . $ages[7] . ") AS '" . $ages[6] . "-" . ($ages[7] - 1) . "', 

	(SELECT AVG(tbl.age) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[7] . " 
	AND tbl.age < " . $ages[8] . ") AS '" . $ages[7] . "-" . ($ages[8] - 1) . "', 

	(SELECT AVG(tbl.age) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[8] . " 
	AND tbl.age < " . $ages[9] . ") AS '" . $ages[8] . "-" . ($ages[9] - 1) . "', 

	(SELECT AVG(tbl.age) FROM (SELECT TIMESTAMPDIFF(YEAR, emp_birthdate, CURDATE()) AS age 
	FROM " . TB_PREF . "employee WHERE !inactive) AS tbl WHERE tbl.age >= " . $ages[9] . ") 
	AS 'Above " . $ages[9] . "'";

        $result = db_query($sql, 'could not get employee data');
        $result1 = db_query($sql1, 'could not get employee data');
        $sum = 0;
        $dec = user_price_dec();


        foreach ($result as $row) {
            foreach ($row as $name => $val) {
                $emp_age['data'][] = round2($val, $dec);
            }
        }
        foreach ($result1 as $row1) {
            foreach ($row1 as $name1 => $val1) {
                $emp_cat[] = $name1 . "(Avg. Age -" . round($val1) . ")";
            }
        }


    }
    return ['series' => [$emp_age], 'categories' => $emp_cat];
}

/*************************************HR Dashboard*************************************/

/***************************************desktop Dashboard***************************************/

function show_desktop_data()
{
    global $db_connections;
    $last_day = add_days((Today()), -1);
    $last_week = add_days((Today()), -7);
    $last_day_sales = db_fetch(db_query("SELECT SUM(ov_amount+ov_gst+ov_freight+ov_freight_tax+ov_discount) as last_day_sales 
                     FROM " . TB_PREF . "debtor_trans WHERE pos>0 and tran_date=" . db_escape(date2sql($last_day)) . "
                     AND type=" . ST_SALESINVOICE . " "))[0];

    $last_week_sales = db_fetch(db_query("SELECT SUM(ov_amount+ov_gst+ov_freight+ov_freight_tax+ov_discount) as last_week_sales 
                          FROM " . TB_PREF . "debtor_trans WHERE pos>0 AND tran_date between " . db_escape(date2sql($last_week)) . " AND " . db_escape(date2sql(Today())) . "
                        AND type=" . ST_SALESINVOICE . " "))[0];

    $sql = "SELECT IFNULL((SELECT SUM(dtt.ov_amount )  FROM " . TB_PREF . "debtor_trans dtt
        WHERE dtt.type=" . ST_CUSTPAYMENT . "  AND dtt.pay_mode = 1 
        AND dtt.tran_date >=" . db_escape(date2sql($last_week)) . " AND " . db_escape(date2sql(Today())) . "
         AND dtt.pos  !=0),0)as last_week_cash_sales";
    $last_week_cash_sales = db_fetch(db_query($sql))[0];

    $sql1 = "SELECT IFNULL((SELECT SUM(dtt.ov_amount ) FROM " . TB_PREF . "debtor_trans dtt
        WHERE dtt.type=" . ST_CUSTPAYMENT . " AND dtt.pay_mode = 2  AND dtt.tran_date >=" . db_escape(date2sql($last_week)) . "
   AND  dtt.tran_date <= " . db_escape(date2sql(Today())) . " AND dtt.pos  !=0),0) as last_week_card_sales";
    $last_week_card_sales = db_fetch(db_query($sql1))[0];

    echo json_encode(['last_day_sales' => price_format($last_day_sales), 'last_week_sales' => price_format($last_week_sales), 'last_week_cash_sales' => price_format($last_week_cash_sales), 'last_week_card_sales' => price_format($last_week_card_sales), 'pos_sales' => get_top_pos_data(), 'pos_area_chart' => get_pos_sales_data(), //        'top_pos_sold_items' => get_stock_top(),
        'top_pos_daily_sold_items' => get_daily_stock_top(), 'top_pos_weekly_sold_items' => get_weekly_stock_top(), 'top_pos_monthly_sold_items' => get_monthly_stock_top(), 'top_pos_yearly_sold_items' => get_yearly_stock_top(),

    ]);
}

function get_pos_sales_data()
{
    $month_data = array();
    $last_month_data = array();
    $day_data = array();
    $last_day_data = array();
    $month_array = ['01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'May', '06' => 'Jun', '07' => 'Jul', '08' => 'Aug', '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dec'];
    if ($_SESSION["wa_current_user"]->can_access_page('SA_SALESTRANSVIEW')) {
        $today = Today();
        $month_cat_data = array();
        $month_ser_data = array();
        $month_cat_data[] = '';
        $month_ser_data[] = '0';
        for ($d = 0; $d < 6; $d++) {
            $date_array = explode_date_to_dmy($today);
            $from_date = $date_array[2] . '-' . $date_array[1] . '-01';
            $to_date = $date_array[2] . '-' . $date_array[1] . '-' . days_in_month($date_array[1], $date_array[2]);
            $sql = "SELECT MONTHNAME(trans.tran_date) as name, IFNULL(SUM((ov_amount + ov_discount) * rate * IF(trans.type = " . ST_CUSTCREDIT . ", -1, 1)),0) 
            AS total FROM " . TB_PREF . "debtor_trans AS trans WHERE trans.tran_date >=" . db_escape($from_date) . " AND  
            trans.tran_date <=" . db_escape($to_date) . " AND (trans.type = " . ST_SALESINVOICE . " OR trans.type = " . ST_CUSTCREDIT . ") ";
            $res = db_fetch(db_query($sql));
            $month_cat_data[] = $month_array[$date_array[1]];
            $month_ser_data[] = round2($res['total']);
            $today = add_months($today, -1);
        }
        $month_cat_data[] = '';
        $month_ser_data[] = '0';
        $month_data = ['series' => array_reverse($month_ser_data), 'categories' => array_reverse($month_cat_data)];
        $today = add_years(Today(), -1);
        $last_month_cat_data = array();
        $last_month_ser_data = array();
        $last_month_cat_data[] = '';
        $last_month_ser_data[] = '0';
        for ($d = 0; $d < 6; $d++) {
            $date_array = explode_date_to_dmy($today);
            $from_date = $date_array[2] . '-' . $date_array[1] . '-01';
            $to_date = $date_array[2] . '-' . $date_array[1] . '-' . days_in_month($date_array[1], $date_array[2]);
            $sql = "SELECT MONTHNAME(trans.tran_date) as name, IFNULL(SUM((ov_amount + ov_discount) * rate * IF(trans.type = " . ST_CUSTCREDIT . ", -1, 1)),0) 
            AS total FROM " . TB_PREF . "debtor_trans AS trans WHERE trans.tran_date >=" . db_escape($from_date) . " AND 
            pos!=0 AND trans.tran_date <=" . db_escape($to_date) . " AND (trans.type = " . ST_SALESINVOICE . " OR trans.type = " . ST_CUSTCREDIT . ") ";

            $res = db_fetch(db_query($sql));
            $last_month_cat_data[] = $month_array[$date_array[1]];
            $last_month_ser_data[] = round2($res['total']);
            $today = add_months($today, -1);
        }
        $last_month_cat_data[] = '';
        $last_month_ser_data[] = '0';
        $last_month_data = ['series' => array_reverse($last_month_ser_data), 'categories' => array_reverse($last_month_cat_data)];
        $today = add_months(Today(), -1);
        $last_day_cat_data = array();
        $last_day_ser_data = array();
        $last_day_cat_data[] = '';
        $last_day_ser_data[] = '0';
        for ($d = 0; $d < 7; $d++) {
            $date_array = explode_date_to_dmy($today);
            $on_date = $date_array[2] . '-' . $date_array[1] . '-' . $date_array[0];
            $timestamp = strtotime($on_date);
            $day = date('d-M', $timestamp);
            $sql = "SELECT MONTHNAME(trans.tran_date) as name, IFNULL(SUM((ov_amount + ov_discount) * rate * IF(trans.type = " . ST_CUSTCREDIT . ", -1, 1)),0) 
            AS total FROM " . TB_PREF . "debtor_trans AS trans WHERE trans.tran_date =" . db_escape($on_date) . " AND  pos!=0 AND
             (trans.type = " . ST_SALESINVOICE . " OR trans.type = " . ST_CUSTCREDIT . ") ";
            $res = db_fetch(db_query($sql));
            $last_day_cat_data[] = $day;
            $last_day_ser_data[] = round2($res['total']);
            $today = add_days($today, -1);
        }
        $last_day_cat_data[] = '';
        $last_day_ser_data[] = '0';
        $last_day_data = ['series' => array_reverse($last_day_ser_data), 'categories' => array_reverse($last_day_cat_data)];
        $today = Today();
        $day_cat_data = array();
        $day_ser_data = array();
        $day_cat_data[] = '';
        $day_ser_data[] = '0';
        for ($d = 0; $d < 7; $d++) {
            $date_array = explode_date_to_dmy($today);
            $on_date = $date_array[2] . '-' . $date_array[1] . '-' . $date_array[0];
            $timestamp = strtotime($on_date);
            $day = date('d-M', $timestamp);
            $sql = "SELECT MONTHNAME(trans.tran_date) as name, IFNULL(SUM((ov_amount + ov_discount) * rate * IF(trans.type = " . ST_CUSTCREDIT . ", -1, 1)),0) 
            AS total FROM " . TB_PREF . "debtor_trans AS trans WHERE trans.tran_date =" . db_escape($on_date) . " AND pos!=0 AND
             (trans.type = " . ST_SALESINVOICE . " OR trans.type = " . ST_CUSTCREDIT . ") ";
            $res = db_fetch(db_query($sql));
            $day_cat_data[] = $day;
            $day_ser_data[] = round2($res['total']);
            $today = add_days($today, -1);
        }
        $day_cat_data[] = '';
        $day_ser_data[] = '0';
        $day_data = ['series' => array_reverse($day_ser_data), 'categories' => array_reverse($day_cat_data)];
    }

    return ['month' => ['current' => ($month_data), 'last' => ($last_month_data)], 'day' => ['current' => ($day_data), 'last' => ($last_day_data)],];
}

function get_top_pos_data()
{
    $customers = array();
    $limit = 10;

    if ($_SESSION["wa_current_user"]->can_access_page('DESKTOP_POS_INQUIRY')) {
        $to = date2sql(Today());
        $from = date2sql(add_days(Today(), -7));
        $sql = "SELECT SUM((ov_amount + ov_discount) * rate * IF(trans.type =11, -1, 1)) AS total, d.pos_name,sm.user_id
        FROM  " . TB_PREF . "debtor_trans AS trans
        LEFT JOIN " . TB_PREF . "sales_pos AS d ON d.id=trans.pos
        LEFT JOIN " . TB_PREF . "users AS sm ON sm.id=trans.pos_salesman
        WHERE  (trans.type=" . ST_SALESINVOICE . " OR trans.type=" . ST_CUSTCREDIT . ") AND trans.pos>0
        AND trans.tran_date >=" . db_escape($from) . " AND trans.tran_date <=" . db_escape($to) . " 
         GROUP BY trans.pos,trans.pos_salesman
          ORDER BY total DESC,trans.pos_salesman LIMIT $limit";

        $res = db_query($sql, 'could not get customer data');


        while ($result = db_fetch_assoc($res)) {
            $result['total'] = price_format($result['total']);
            $customers[] = $result;
        }
    }
    return $customers;


}


/***************************************desktop Dashboard***************************************/

/***************************************Setup Dashboard***************************************/

function show_system_data()
{
    global $db_connections;
    $users_no = db_fetch(db_query("SELECT COUNT(*) FROM " . TB_PREF . "users WHERE !inactive"))[0];
    $roles = db_fetch(db_query("SELECT COUNT(*) FROM " . TB_PREF . "security_roles WHERE !inactive"))[0];
    $fiscal_years = db_fetch(db_query("SELECT COUNT(*) FROM " . TB_PREF . "fiscal_year"))[0];
    $data_used = db_fetch(db_query("SELECT sum(round(((data_length + index_length) / 1024 / 1024), 2)) FROM information_schema.TABLES WHERE table_schema = '" . $db_connections[user_company()]['dbname'] . "'"))[0];


    echo json_encode(['user_count' => $users_no, 'role_count' => $roles, 'year_id' => $fiscal_years, 'data_used' => $data_used, 'top_items' => get_stock_top(), 'top_cust' => get_top_customers(), 'top_supp' => get_top_suppliers(),]);
}

/***************************************Setup Dashboard***************************************/

/***************************************Dimension Dashboard***************************************/

function show_dimension_data()
{

    $dims = db_fetch(db_query("SELECT COUNT(*) FROM " . TB_PREF . "dimensions"))[0];
    $outstandings = db_num_rows(db_query("SELECT id FROM " . TB_PREF . "dimensions WHERE closed = 0"));
    $overdue_dims = db_num_rows(db_query("SELECT id FROM " . TB_PREF . "dimensions WHERE closed = 0 AND due_date < '" . date2sql(Today()) . "'"));


    echo json_encode(['dim_count' => $dims, 'outstanding_dim_count' => $outstandings, 'overdue_dims' => $overdue_dims, 'current_count' => 0, 'top_dimensions' => top_dimensions(), 'outstanding_dimensions' => outstanding_dimensions(),]);
}

function top_dimensions()
{
    $items = array();

    $begin = date2sql(begin_fiscalyear());
    $today1 = date2sql(Today());

    $sql = "SELECT SUM(-t.amount) AS total, d.reference, d.name FROM " . TB_PREF . "gl_trans AS t," . TB_PREF . "dimensions 
	        AS d WHERE (t.dimension_id = d.id OR t.dimension2_id = d.id) AND t.tran_date >= '$begin' AND t.tran_date <= '$today1' 
	        GROUP BY d.id ORDER BY total DESC LIMIT 10";

    $result = db_query($sql, 'could not get transaction details based on projects');

    while ($res = db_fetch_assoc($result)) {
        $res['total'] = price_format($res['total']);
        $items[] = $res;
    }

    return $items;
}

function outstanding_dimensions()
{

    $items = array();

    $lastYear = date("Y-m-d", strtotime("-1 years"));
    $today1 = date2sql(Today());

    $sql = "SELECT dim.id,
		dim.reference,
		dim.name,
		dim.type_,
		dim.date_,
		dim.due_date,
		dim.closed
		FROM " . TB_PREF . "dimensions as dim WHERE id > 0 AND closed=0 AND date_ >= '$lastYear'
			AND date_ <= '$today1' ORDER BY due_date DESC";

    $result = db_query($sql, 'could not get outstanding dimensions');

    while ($myrow = db_fetch_assoc($result)) {
        $myrow['date_'] = sql2date($myrow['date_']);
        $myrow['due_date'] = sql2date($myrow['due_date']);
        $myrow['count'] = db_num_rows($result);
        $items[] = $myrow;

    }

    return $items;
}

/***************************************Dimension Dashboard***************************************/

/***************************************Fixed Assets Dashboard***************************************/
function show_fixed_assets_data()
{
    $assets = db_fetch(db_query("SELECT COUNT(*) FROM " . TB_PREF . "stock_master WHERE !inactive AND fa_class_id != ''"))[0];
    $categories = db_fetch(db_query("SELECT COUNT(*) FROM " . TB_PREF . "stock_category WHERE !inactive AND dflt_mb_flag = 'F'"))[0];
    $classes = db_fetch(db_query("SELECT COUNT(*) FROM " . TB_PREF . "stock_fa_class WHERE !inactive"))[0];
    $locations = db_fetch(db_query("SELECT COUNT(*) FROM " . TB_PREF . "locations WHERE !inactive AND fixed_asset=1"))[0];

    echo json_encode(['assets_count' => $assets, 'asset_cat_count' => $categories, 'class_count' => $classes, 'location_count' => $locations, 'top_fa_items' => top_fixed_items(), 'inventory_turnover_fa' => get_inventory_turnover_fa(), 'cat_values_fa' => cat_stock_values_fa(), 'overdue_purchase_invoices_fa' => get_overdue_purchase_invoices_fa(),]);
}

function top_fixed_items()
{
    $sec = 'SA_ASSETSANALYTIC';
    $items = array();
    if ($_SESSION["wa_current_user"]->can_access_page($sec)) {
        $sql = "SELECT SUM(m.qty * (s.material_cost + s.labour_cost + s.overhead_cost)) AS total, s.stock_id, s.description, SUM(qty) AS qty FROM " . TB_PREF . "stock_master AS s, " . TB_PREF . "stock_moves AS m WHERE s.stock_id=m.stock_id ";
        $sql .= "AND s.mb_flag='F' AND m.qty > 0 ";
        $sql .= "  GROUP by s.stock_id ORDER BY qty DESC,total DESC, s.stock_id LIMIT 10";
        $result = db_query($sql, 'could not get stock data');
        $de = user_qty_dec();
        while ($res = db_fetch_assoc($result)) {
            $res['total'] = price_format($res['total']);
            $res['qty'] = qty_format($res['qty'], null, $de);
            $items[] = $res;
        }
    }
    return $items;
}

function get_fa_stock_total_value($date)
{
    $sql = "SELECT SUM(tbl.total) FROM (SELECT SUM(move.qty) * item.material_cost AS total
    FROM " . TB_PREF . "stock_master item, " . TB_PREF . "stock_moves move WHERE item.stock_id = move.stock_id AND mb_flag = 'F' AND move.tran_date <= '" . date2sql($date) . "' GROUP BY item.stock_id) AS tbl";
    $result = db_fetch(db_query($sql, 'could not get stock data'));

    return $result[0];
}

function get_average_fa_stock_value($from, $to)
{
    $begin = new DateTime(date2sql($from));
    $end = new DateTime(date2sql($to));

    $interval = DateInterval::createFromDateString('1 day');
    $period = new DatePeriod($begin, $interval, $end);

    $days_no = 0;
    $total = 0;
    foreach ($period as $dt) {
        $date = sql2date($dt->format('Y-m-d'));
        $total += get_fa_stock_total_value($date);
        $days_no++;
    }

    return $total / $days_no;
}

function get_inventory_turnover_fa()
{
    $name = array();
    $total = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_GLANALYTIC')) {
        $date = begin_month(Today());
        $date = add_months($date, -11);
        list($dy, $my, $yy) = explode_date_to_dmy($date);

        $month13 = date('Y-m-d', mktime(0, 0, 0, $my + 12, 1, $yy));
        $month12 = date('Y-m-d', mktime(0, 0, 0, $my + 11, 1, $yy));
        $month11 = date('Y-m-d', mktime(0, 0, 0, $my + 10, 1, $yy));
        $month10 = date('Y-m-d', mktime(0, 0, 0, $my + 9, 1, $yy));
        $month09 = date('Y-m-d', mktime(0, 0, 0, $my + 8, 1, $yy));
        $month08 = date('Y-m-d', mktime(0, 0, 0, $my + 7, 1, $yy));
        $month07 = date('Y-m-d', mktime(0, 0, 0, $my + 6, 1, $yy));
        $month06 = date('Y-m-d', mktime(0, 0, 0, $my + 5, 1, $yy));
        $month05 = date('Y-m-d', mktime(0, 0, 0, $my + 4, 1, $yy));
        $month04 = date('Y-m-d', mktime(0, 0, 0, $my + 3, 1, $yy));
        $month03 = date('Y-m-d', mktime(0, 0, 0, $my + 2, 1, $yy));
        $month02 = date('Y-m-d', mktime(0, 0, 0, $my + 1, 1, $yy));
        $month01 = date('Y-m-d', mktime(0, 0, 0, $my, 1, $yy));

        $months = array($month01, $month02, $month03, $month04, $month05, $month06, $month07, $month08, $month09, $month10, $month11, $month12, $month13);
        $result_y = array();

        foreach ($months as $k => $month) {
            $month1 = sql2date($month);

            if ($k < count($months) - 1) $next_month = sql2date($months[$k + 1]);
            $def_cogs = get_company_pref('default_cogs_act');
            $cogs_group = get_gl_account($def_cogs)['account_type'];
            $accounts = get_gl_accounts(null, null, $cogs_group);
            $month_cogs = 0;
            while ($account = db_fetch($accounts)) {
                $month_cogs += get_balance($account["account_code"], 0, 0, $month1, $next_month, true, true)['balance'];
            }

            if ($k < count($months) - 1) {
                $month_avrg_val = get_average_fa_stock_value($month1, $next_month);
                $result_y[$month] = $month_avrg_val == 0 ? 0 : $month_cogs / $month_avrg_val;
            }
        }
        $dec = user_price_dec();
        foreach ($result_y as $col => $val) {
            if (!is_numeric($col)) {
                $name[] = _(date('M', strtotime($col))) . "\n" . date('y', strtotime($col));
                $total[] = round2($val, $dec);
            }
        }
    }
    return ['series' => $total, 'categories' => $name];
}

function cat_stock_values_fa()
{
    $cats = array();
    $sers = array();
    $sum = 0;
    if ($_SESSION["wa_current_user"]->can_access_page('SA_SALESTRANSVIEW')) {
        $sql = "SELECT tbl.cat_description, SUM(tbl.ItemTotal) AS ItemTotal FROM (SELECT item.category_id, category.description AS cat_description,
             SUM(move.qty) * item.material_cost AS ItemTotal FROM " . TB_PREF . "stock_master item," . TB_PREF . "stock_category category,
             " . TB_PREF . "stock_moves move WHERE item.stock_id=move.stock_id AND item.category_id=category.category_id
              AND item.mb_flag = 'F' AND move.tran_date <= '" . date2sql(Today()) . "' 
              GROUP BY item.category_id, category.description, item.stock_id HAVING SUM(move.qty) != 0 ORDER BY item.category_id) AS tbl GROUP BY tbl.category_id";

        $result = db_query($sql, 'Transactions could not be calculated');
        $rows = array();
        foreach ($result as $v) {
            $rows [] = $v;
            $sum += $v['ItemTotal'];
        }

        foreach ($rows as $v) {
            $sers[] = round2(($v['ItemTotal'] / $sum) * 100, 2);
            $cats[] = $v['cat_description'];
        }
    }

    return ['series' => $sers, 'categories' => $cats, 'sum' => price_format($sum)];
}

function get_overdue_purchase_invoices_fa()
{
    $today = date2sql(Today());

    $sql = "SELECT trans.trans_no, trans.tran_date, trans.due_date, s.supplier_id, s.supp_name,
  (trans.ov_amount + trans.ov_gst + trans.ov_discount) AS total,
  (trans.ov_amount + trans.ov_gst + trans.ov_discount - trans.alloc) AS remainder,
   DATEDIFF('$today', trans.due_date) AS days FROM " . TB_PREF . "supp_trans as trans," . TB_PREF . "supp_invoice_items as si,
   " . TB_PREF . "suppliers as s," . TB_PREF . "stock_master AS sm 
   WHERE s.supplier_id = trans.supplier_id AND trans.type = " . ST_SUPPINVOICE . "
   AND si.supp_trans_no=trans.trans_no AND si.supp_trans_type=" . ST_SUPPINVOICE . "
    AND si.stock_id=sm.stock_id AND sm.mb_flag='F'
   AND (ABS(trans.ov_amount + trans.ov_gst + trans.ov_discount) - trans.alloc) > " . FLOAT_COMP_DELTA . "
   ORDER BY days DESC";

    $res = db_query($sql, 'error getting supplier transaction');
    $rows = array();
    while ($myrow = db_fetch_assoc($res)) {
        $myrow['tran_date'] = sql2date($myrow['tran_date']);
        $myrow['due_date'] = sql2date($myrow['due_date']);
        $myrow['total'] = price_format($myrow['total']);
        $myrow['remainder'] = price_format($myrow['remainder']);
        $myrow['count'] = db_num_rows($res);
        $rows[] = $myrow;
    }
    return $rows;
}


/***************************************Fixed Assets Dashboard***************************************/

/***************************************Inventory Dashboard***************************************/

function show_inventory_data()
{
    echo json_encode(['items_sold_count' => get_items_sold_count(), 'sales_count' => price_format(get_sales_value()), 'purchased_count' => price_format(get_purchased_value()), 'purchased_order_count' => price_format(get_purchase_order_value()), 'top_sold_items' => get_stock_top(), 'values_by_category' => get_values_by_category(), 'inventory_turnover' => get_inventory_turnover(),]);
}

function get_items_sold_count()
{
    $sql = "SELECT IFNULL(ROUND(ABS(SUM(qty))),0) AS qty FROM " . TB_PREF . "stock_moves  
        WHERE type=" . ST_CUSTDELIVERY;
    $items_no = db_fetch(db_query($sql))[0];
    return $items_no;
}

function get_sales_value()
{
    $sql1 = "SELECT IFNULL(ROUND(SUM((ov_amount+ov_gst+ov_freight+ov_freight_tax)-ov_discount)),0) 
        AS sales_val FROM " . TB_PREF . "debtor_trans WHERE type=" . ST_SALESINVOICE;
    $zero_items = db_fetch(db_query($sql1))[0];
    return $zero_items;
}

function get_purchased_value()
{
    $sql2 = "SELECT  IFNULL(ROUND(SUM((ov_amount+ov_gst)-ov_discount)),0) AS purchased_val 
        FROM " . TB_PREF . "supp_trans 
        WHERE type=" . ST_SUPPINVOICE;
    $systems = db_fetch(db_query($sql2))[0];
    return $systems;
}

function get_purchase_order_value()
{
    $sql3 = "SELECT IFNULL(ROUND(SUM(total)),0) AS purchased_order_val FROM " . TB_PREF . "purch_orders ";
    $tobe_reorder = db_fetch(db_query($sql3))[0];
    return $tobe_reorder;
}

function get_dashboard_AverageCost($stock_id, $to_date)
{
    if ($to_date == null) $to_date = Today();

    $to_date = date2sql($to_date);

    $sql = "SELECT move.*, supplier.supplier_id person_id, IF(ISNULL(grn.rate), credit.rate, grn.rate) ex_rate
  		FROM " . TB_PREF . "stock_moves move
				LEFT JOIN " . TB_PREF . "supp_trans credit ON credit.trans_no=move.trans_no AND credit.type=move.type
				LEFT JOIN " . TB_PREF . "grn_batch grn ON grn.id=move.trans_no AND 25=move.type
				LEFT JOIN " . TB_PREF . "suppliers supplier ON IFNULL(grn.supplier_id, credit.supplier_id)=supplier.supplier_id
				LEFT JOIN " . TB_PREF . "debtor_trans cust_trans ON cust_trans.trans_no=move.trans_no AND cust_trans.type=move.type
				LEFT JOIN " . TB_PREF . "debtors_master debtor ON cust_trans.debtor_no=debtor.debtor_no
			WHERE stock_id=" . db_escape($stock_id) . "
			AND move.tran_date <= '$to_date' AND standard_cost > 0.001 AND qty <> 0 AND move.type <> " . ST_LOCTRANSFER;


    $sql .= " ORDER BY tran_date";

    $result = db_query($sql, "No standard cost transactions were returned");

    if ($result == false) return 0;
    $qty = $tot_cost = 0;
    while ($row = db_fetch($result)) {
        $qty += $row['qty'];
        $price = get_domestic_price($row, $stock_id);
        $tran_cost = $row['qty'] * $price;
        $tot_cost += $tran_cost;
    }
    if ($qty == 0) return 0;
    return $tot_cost / $qty;
}

function get_dashboard_kit_cost($item_code)
{
    $kit_cost = 0.00;

    // no price for kit found, get total value of all items
    $kit = get_item_kit($item_code);

    while ($item = db_fetch($kit)) {
        if ($item['item_code'] != $item['stock_id']) {
            // foreign/kit code
            $kit_cost += $item['quantity'] * get_dashboard_kit_cost($item['stock_id']);

        } else {
            if (isset($SysPrefs->use_costed_values) && $SysPrefs->use_costed_values == 1) {
                $kit_cost = get_dashboard_AverageCost($item['stock_id'], Today());

            } else {

                $kit_cost += $item['quantity'] * get_unit_cost($item['stock_id']);
            }
        }
    }

    return $kit_cost;
}

function check_modules($name)
{
    global $installed_extensions;
    $installed = false;
    if (isset($installed_extensions) && !empty($installed_extensions)) {
        foreach ($installed_extensions as $ext) {
            $hook_class = 'hooks_' . $ext['package'];
            if ($ext['active'] && class_exists($hook_class) && $name == $ext['package']) {
                $installed = true;
                break;
            }
        }
    }
    return $installed;
}

function get_stock_top()
{
    $rows = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_ITEMSTRANSVIEW')) {
        if (check_modules('desktop') || check_modules('mpos_r')) {
            $today = Today();
            $begin = add_months(Today(), -1);
            $begin1 = date2sql(add_days(Today(), -7));
            $today1 = date2sql($today);
            $sql = " SELECT  
               dtd.kit_item AS kit_item, 
               dtd.kit_item AS stock_id, 
              IF(ic.description<>'',ic.description,dtd.description) AS description, 
               SUM(dtd.quantity) AS qty1,
               (SUM(dtd.quantity / ic.quantity)/(SELECT COUNT(s.stock_id) FROM " . TB_PREF . "item_codes s WHERE s.item_code=dtd.kit_item) )AS qty,
              dtd.`unit_price`,
             SUM(dtd.unit_price*dtd.quantity) AS total,sum(dtd.quantity) as quantity
		   FROM 
           " . TB_PREF . "debtor_trans_details dtd
            INNER JOIN " . TB_PREF . "debtor_trans trans ON dtd.debtor_trans_no=trans.trans_no AND dtd.debtor_trans_type=trans.type
			LEFT JOIN " . TB_PREF . "stock_master item ON dtd.stock_id=item.stock_id
			LEFT JOIN " . TB_PREF . "item_codes ic ON dtd.kit_item=ic.item_code AND dtd.stock_id=ic.stock_id 
			LEFT JOIN " . TB_PREF . "stock_category category ON ic.category_id=category.category_id
			LEFT JOIN " . TB_PREF . "debtors_master debtor ON trans.debtor_no=debtor.debtor_no
           		WHERE dtd.kit_item !=''
               AND trans.tran_date<='$today1'
        AND (trans.type=10)
	    GROUP BY dtd.kit_item
        ORDER BY total DESC ,dtd.kit_item LIMIT 10";
            $res = db_query($sql, 'could not get stock data');
            $dq = user_qty_dec();
            while ($myrow = db_fetch_assoc($res)) {
                $myrow['qty'] = qty_format($myrow['qty'], $myrow['kit_item'], $dq);
                $cost = get_dashboard_kit_cost($myrow['kit_item']);
                $kit_cost = $cost * $myrow['qty'];
                $myrow['costs'] = price_format($kit_cost);
                $myrow['total'] = price_format($myrow['total']);
                $rows[] = $myrow;
            }
        } else {
            $today = Today();
            $begin = add_months(Today(), -1);
            $begin1 = date2sql(add_days(Today(), -7));
            $today1 = date2sql($today);
            $limit = 10;
            $sql = "SELECT SUM((trans.unit_price * trans.quantity) * d.rate) AS total, 
            s.stock_id, s.description, SUM(trans.quantity) AS qty, 
            SUM((s.material_cost + s.overhead_cost + s.labour_cost) * trans.quantity) AS costs 
            FROM " . TB_PREF . "debtor_trans_details AS trans, " . TB_PREF . "stock_master AS s, 
            " . TB_PREF . "debtor_trans AS d WHERE trans.stock_id=s.stock_id 
            AND trans.debtor_trans_type=d.type AND trans.debtor_trans_no=d.trans_no 
            AND (d.type = " . ST_SALESINVOICE . " OR d.type = " . ST_CUSTCREDIT . ") 
            AND tran_date <= '$today1' GROUP by s.stock_id ORDER BY total DESC, s.stock_id LIMIT $limit";

            $res = db_query($sql, 'could not get stock data');
            $dq = user_qty_dec();
            while ($myrow = db_fetch_assoc($res)) {
                $myrow['qty'] = qty_format($myrow['qty'], $myrow['stock_id'], $dq);
                $myrow['costs'] = price_format($myrow['costs']);
                $myrow['total'] = price_format($myrow['total']);
                $rows[] = $myrow;
            }
        }

    }
    return $rows;
}

function get_monthly_stock_top()
{
    $rows = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_ITEMSTRANSVIEW')) {
        if (check_modules('desktop') || check_modules('mpos_r')) {
            $currentYear = date('Y'); // Get the current year
            $currentMonth = date('m'); // Get the current month

            $firstDayThisMonth = date('Y-m-01', strtotime("$currentYear-$currentMonth-01"));
            $lastDayThisMonth = date('Y-m-t', strtotime("$currentYear-$currentMonth-01"));


            $sql = " SELECT  MONTH(trans.tran_date),
               dtd.kit_item AS kit_item, 
               dtd.kit_item AS stock_id, 
              IF(ic.description<>'',ic.description,dtd.description) AS description, 
               SUM(dtd.quantity) AS qty1,
               (SUM(dtd.quantity / ic.quantity)/(SELECT COUNT(s.stock_id) FROM " . TB_PREF . "item_codes s WHERE s.item_code=dtd.kit_item) )AS qty,
              dtd.`unit_price`,
             SUM(dtd.unit_price*dtd.quantity) AS total,sum(dtd.quantity) as quantity
		     FROM 
           " . TB_PREF . "debtor_trans_details dtd
            INNER JOIN " . TB_PREF . "debtor_trans trans ON dtd.debtor_trans_no=trans.trans_no AND dtd.debtor_trans_type=trans.type
			LEFT JOIN " . TB_PREF . "stock_master item ON dtd.stock_id=item.stock_id
			LEFT JOIN " . TB_PREF . "item_codes ic ON dtd.kit_item=ic.item_code AND dtd.stock_id=ic.stock_id 
			LEFT JOIN " . TB_PREF . "stock_category category ON ic.category_id=category.category_id
			LEFT JOIN " . TB_PREF . "debtors_master debtor ON trans.debtor_no=debtor.debtor_no
           		WHERE dtd.kit_item !=''
                AND trans.tran_date >= '$firstDayThisMonth' AND trans.tran_date <= '$lastDayThisMonth'
        AND (trans.type = " . ST_SALESINVOICE . " OR trans.type = " . ST_CUSTCREDIT . ") 
	    GROUP BY dtd.kit_item,MONTH(trans.tran_date)
        ORDER BY total DESC ,dtd.kit_item LIMIT 10";
            $res = db_query($sql, 'could not get stock data');
            $dq = user_qty_dec();
            while ($myrow = db_fetch_assoc($res)) {
                $myrow['qty'] = qty_format($myrow['qty'], $myrow['kit_item'], $dq);
                $cost = get_dashboard_kit_cost($myrow['kit_item']);
                $kit_cost = $cost * $myrow['qty'];
                $myrow['costs'] = price_format($kit_cost);
                $myrow['total'] = price_format($myrow['total']);
                $rows[] = $myrow;
            }
        } else {
            $currentYear = date('Y'); // Get the current year
            $currentMonth = date('m'); // Get the current month

            $firstDayThisMonth = date('Y-m-01', strtotime("$currentYear-$currentMonth-01"));
            $lastDayThisMonth = date('Y-m-t', strtotime("$currentYear-$currentMonth-01"));

            $limit = 10;
            $sql = "SELECT SUM((trans.unit_price * trans.quantity) * d.rate) AS total, 
                s.stock_id, s.description, SUM(trans.quantity) AS qty, 
                SUM((s.material_cost + s.overhead_cost + s.labour_cost) * trans.quantity) AS costs 
                FROM " . TB_PREF . "debtor_trans_details AS trans, " . TB_PREF . "stock_master AS s, 
                " . TB_PREF . "debtor_trans AS d WHERE trans.stock_id=s.stock_id 
                AND trans.debtor_trans_type=d.type AND trans.debtor_trans_no=d.trans_no 
                AND (d.type = " . ST_SALESINVOICE . " OR d.type = " . ST_CUSTCREDIT . ") 
                AND trans.tran_date >= '$firstDayThisMonth' AND trans.tran_date <= '$lastDayThisMonth'
                GROUP by s.stock_id,MONTH(d.tran_date) ORDER BY total DESC, s.stock_id LIMIT $limit";

            $res = db_query($sql, 'could not get stock data');
            $dq = user_qty_dec();
            while ($myrow = db_fetch_assoc($res)) {
                $myrow['qty'] = qty_format($myrow['qty'], $myrow['stock_id'], $dq);
                $myrow['costs'] = price_format($myrow['costs']);
                $myrow['total'] = price_format($myrow['total']);
                $rows[] = $myrow;
            }
        }
    }
    return $rows;
}

function get_weekly_stock_top()
{
    $rows = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_ITEMSTRANSVIEW')) {
        if (check_modules('desktop') || check_modules('mpos_r')) {
            $today = Today();
            $begin = date2sql(Today());
            $begin1 = date2sql(add_days(Today(), -8));

            $today1 = date2sql($today);
            $sql = " SELECT    WEEK(trans.tran_date) AS week,
               dtd.kit_item AS kit_item, 
               dtd.kit_item AS stock_id, 
              IF(ic.description<>'',ic.description,dtd.description) AS description, 
               SUM(dtd.quantity) AS qty1,
               (SUM(dtd.quantity / ic.quantity)/(SELECT COUNT(s.stock_id) FROM " . TB_PREF . "item_codes s WHERE s.item_code=dtd.kit_item) )AS qty,
              dtd.`unit_price`,
             SUM(dtd.unit_price*dtd.quantity) AS total,sum(dtd.quantity) as quantity
		     FROM 
           " . TB_PREF . "debtor_trans_details dtd
            INNER JOIN " . TB_PREF . "debtor_trans trans ON dtd.debtor_trans_no=trans.trans_no AND dtd.debtor_trans_type=trans.type
			LEFT JOIN " . TB_PREF . "stock_master item ON dtd.stock_id=item.stock_id
			LEFT JOIN " . TB_PREF . "item_codes ic ON dtd.kit_item=ic.item_code AND dtd.stock_id=ic.stock_id 
			LEFT JOIN " . TB_PREF . "stock_category category ON ic.category_id=category.category_id
			LEFT JOIN " . TB_PREF . "debtors_master debtor ON trans.debtor_no=debtor.debtor_no
           		WHERE dtd.kit_item !=''
                  AND trans.tran_date >= '$begin1' AND trans.tran_date <= '$begin'
                AND (trans.type = " . ST_SALESINVOICE . " OR trans.type = " . ST_CUSTCREDIT . ") 
                GROUP BY dtd.kit_item, WEEK(trans.tran_date)
                ORDER BY total DESC , WEEK(trans.tran_date),dtd.kit_item LIMIT 10";
            $res = db_query($sql, 'could not get stock data');
            $dq = user_qty_dec();
            while ($myrow = db_fetch_assoc($res)) {
                $myrow['qty'] = qty_format($myrow['qty'], $myrow['kit_item'], $dq);
                $cost = get_dashboard_kit_cost($myrow['kit_item']);
                $kit_cost = $cost * $myrow['qty'];
                $myrow['costs'] = price_format($kit_cost);
                $myrow['total'] = price_format($myrow['total']);
                $rows[] = $myrow;
            }
        } else {
            $today = Today();
            $begin = date2sql(Today());
            $begin1 = date2sql(add_days(Today(), -8));
            $limit = 10;
            $sql = "SELECT SUM((trans.unit_price * trans.quantity) * d.rate) AS total, 
            s.stock_id, s.description, SUM(trans.quantity) AS qty, 
            SUM((s.material_cost + s.overhead_cost + s.labour_cost) * trans.quantity) AS costs 
            FROM " . TB_PREF . "debtor_trans_details AS trans, " . TB_PREF . "stock_master AS s, 
            " . TB_PREF . "debtor_trans AS d WHERE trans.stock_id=s.stock_id 
            AND trans.debtor_trans_type=d.type AND trans.debtor_trans_no=d.trans_no 
            AND (d.type = " . ST_SALESINVOICE . " OR d.type = " . ST_CUSTCREDIT . ") 
            AND AND d.tran_date >= '$begin1' AND d.tran_date <= '$begin'
             GROUP by s.stock_id, WEEK(d.tran_date) ORDER BY total DESC, WEEK(d.tran_date), s.stock_id LIMIT $limit";

            $res = db_query($sql, 'could not get stock data');
            $dq = user_qty_dec();
            while ($myrow = db_fetch_assoc($res)) {
                $myrow['qty'] = qty_format($myrow['qty'], $myrow['stock_id'], $dq);
                $myrow['costs'] = price_format($myrow['costs']);
                $myrow['total'] = price_format($myrow['total']);
                $rows[] = $myrow;
            }
        }
    }
    return $rows;
}

function get_daily_stock_top()
{
    $rows = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_ITEMSTRANSVIEW')) {
        if (check_modules('desktop') || check_modules('mpos_r')) {
            $today = Today();
            $today1 = date2sql($today);
            $sql = " SELECT  
               dtd.kit_item AS kit_item, 
               dtd.kit_item AS stock_id, 
              IF(ic.description<>'',ic.description,dtd.description) AS description, 
               SUM(dtd.quantity) AS qty1,
               (SUM(dtd.quantity / ic.quantity)/(SELECT COUNT(s.stock_id) FROM " . TB_PREF . "item_codes s WHERE s.item_code=dtd.kit_item) )AS qty,
              dtd.`unit_price`,
             SUM(dtd.unit_price*dtd.quantity) AS total,sum(dtd.quantity) as quantity
		     FROM 
           " . TB_PREF . "debtor_trans_details dtd
            INNER JOIN " . TB_PREF . "debtor_trans trans ON dtd.debtor_trans_no=trans.trans_no AND dtd.debtor_trans_type=trans.type
			LEFT JOIN " . TB_PREF . "stock_master item ON dtd.stock_id=item.stock_id
			LEFT JOIN " . TB_PREF . "item_codes ic ON dtd.kit_item=ic.item_code AND dtd.stock_id=ic.stock_id 
			LEFT JOIN " . TB_PREF . "stock_category category ON ic.category_id=category.category_id
			LEFT JOIN " . TB_PREF . "debtors_master debtor ON trans.debtor_no=debtor.debtor_no
           		WHERE dtd.kit_item !=''
                AND trans.tran_date ='$today1'
        AND (trans.type=10)
	    GROUP BY dtd.kit_item
        ORDER BY total DESC ,dtd.kit_item LIMIT 10";

            $res = db_query($sql, 'could not get stock data');
            $dq = user_qty_dec();
            while ($myrow = db_fetch_assoc($res)) {
                $myrow['qty'] = qty_format($myrow['qty'], $myrow['kit_item'], $dq);
                $cost = get_dashboard_kit_cost($myrow['kit_item']);
                $kit_cost = $cost * $myrow['qty'];
                $myrow['costs'] = price_format($kit_cost);
                $myrow['total'] = price_format($myrow['total']);
                $rows[] = $myrow;
            }
        } else {
            $today = Today();
            $today1 = date2sql($today);
            $limit = 10;
            $sql = "SELECT SUM((trans.unit_price * trans.quantity) * d.rate) AS total, 
            s.stock_id, s.description, SUM(trans.quantity) AS qty, 
            SUM((s.material_cost + s.overhead_cost + s.labour_cost) * trans.quantity) AS costs 
            FROM " . TB_PREF . "debtor_trans_details AS trans, " . TB_PREF . "stock_master AS s, 
            " . TB_PREF . "debtor_trans AS d WHERE trans.stock_id=s.stock_id 
            AND trans.debtor_trans_type=d.type AND trans.debtor_trans_no=d.trans_no 
            AND (d.type = " . ST_SALESINVOICE . " OR d.type = " . ST_CUSTCREDIT . ") 
            AND tran_date = '$today1' GROUP by s.stock_id ORDER BY total DESC, s.stock_id LIMIT $limit";

            $res = db_query($sql, 'could not get stock data');
            $dq = user_qty_dec();
            while ($myrow = db_fetch_assoc($res)) {
                $myrow['qty'] = qty_format($myrow['qty'], $myrow['stock_id'], $dq);
                $myrow['costs'] = price_format($myrow['costs']);
                $myrow['total'] = price_format($myrow['total']);
                $rows[] = $myrow;
            }
        }
    }
    return $rows;
}

function get_yearly_stock_top()
{
    $rows = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_ITEMSTRANSVIEW')) {
        if (check_modules('desktop') || check_modules('mpos_r')) {
            $today = Today();
            $begin = get_current_fiscalyear()['begin'];
            $today1 = date2sql($today);
            $sql = " SELECT      YEAR(trans.tran_date) AS year,
               dtd.kit_item AS kit_item, 
               dtd.kit_item AS stock_id, 
              IF(ic.description<>'',ic.description,dtd.description) AS description, 
               SUM(dtd.quantity) AS qty1,
               (SUM(dtd.quantity / ic.quantity)/(SELECT COUNT(s.stock_id) FROM " . TB_PREF . "item_codes s WHERE s.item_code=dtd.kit_item) )AS qty,
              dtd.`unit_price`,
             SUM(dtd.unit_price*dtd.quantity) AS total,sum(dtd.quantity) as quantity
		     FROM 
           " . TB_PREF . "debtor_trans_details dtd
            INNER JOIN " . TB_PREF . "debtor_trans trans ON dtd.debtor_trans_no=trans.trans_no AND dtd.debtor_trans_type=trans.type
			LEFT JOIN " . TB_PREF . "stock_master item ON dtd.stock_id=item.stock_id
			LEFT JOIN " . TB_PREF . "item_codes ic ON dtd.kit_item=ic.item_code AND dtd.stock_id=ic.stock_id 
			LEFT JOIN " . TB_PREF . "stock_category category ON ic.category_id=category.category_id
			LEFT JOIN " . TB_PREF . "debtors_master debtor ON trans.debtor_no=debtor.debtor_no
           		WHERE dtd.kit_item !=''
              AND trans.tran_date >= '$begin' AND trans.tran_date <= '$today1'
        AND (trans.type=10)
	    GROUP BY dtd.kit_item,YEAR(trans.tran_date)
        ORDER BY total DESC ,YEAR(trans.tran_date),dtd.kit_item LIMIT 10";
            $res = db_query($sql, 'could not get stock data');
            $dq = user_qty_dec();
            while ($myrow = db_fetch_assoc($res)) {
                $myrow['qty'] = qty_format($myrow['qty'], $myrow['kit_item'], $dq);
                $cost = get_dashboard_kit_cost($myrow['kit_item']);
                $kit_cost = $cost * $myrow['qty'];
                $myrow['costs'] = price_format($kit_cost);
                $myrow['total'] = price_format($myrow['total']);
                $rows[] = $myrow;
            }
        } else {
            $today = Today();
            $begin = get_current_fiscalyear()['begin'];
            $today1 = date2sql($today);
            $limit = 10;
            $sql = "SELECT SUM((trans.unit_price * trans.quantity) * d.rate) AS total, 
            s.stock_id, s.description, SUM(trans.quantity) AS qty, 
            SUM((s.material_cost + s.overhead_cost + s.labour_cost) * trans.quantity) AS costs 
            FROM " . TB_PREF . "debtor_trans_details AS trans, " . TB_PREF . "stock_master AS s, 
            " . TB_PREF . "debtor_trans AS d WHERE trans.stock_id=s.stock_id 
            AND trans.debtor_trans_type=d.type AND trans.debtor_trans_no=d.trans_no 
            AND (d.type = " . ST_SALESINVOICE . " OR d.type = " . ST_CUSTCREDIT . ") 
            AND d.tran_date >= '$begin' AND d.tran_date <= '$today1'
             GROUP by s.stock_id,YEAR(d.tran_date) ORDER BY total DESC,YEAR(d.tran_date), s.stock_id LIMIT $limit";

            $res = db_query($sql, 'could not get stock data');
            $dq = user_qty_dec();
            while ($myrow = db_fetch_assoc($res)) {
                $myrow['qty'] = qty_format($myrow['qty'], $myrow['stock_id'], $dq);
                $myrow['costs'] = price_format($myrow['costs']);
                $myrow['total'] = price_format($myrow['total']);
                $rows[] = $myrow;
            }
        }
    }
    return $rows;
}

function get_values_by_category()
{
    $today = Today();
    $rows = array();
    $name = array();
    $total = array();
    $sum = 0;
    if ($_SESSION["wa_current_user"]->can_access_page('SA_SALESTRANSVIEW')) {
        $sql = "SELECT tbl.cat_description, SUM(tbl.ItemTotal) AS ItemTotal 
            FROM (SELECT item.category_id, category.description AS cat_description, 
            SUM(move.qty) * item.material_cost AS ItemTotal 
            FROM " . TB_PREF . "stock_master item," . TB_PREF . "stock_category category,
            " . TB_PREF . "stock_moves move WHERE item.stock_id=move.stock_id 
            AND item.category_id=category.category_id AND item.mb_flag <> 'D' 
            AND mb_flag <> 'F' AND move.tran_date <= '" . date2sql($today) . "' 
            GROUP BY item.category_id, category.description, item.stock_id 
            HAVING SUM(move.qty) != 0 ORDER BY item.category_id) AS tbl 
            GROUP BY tbl.category_id LIMIT 10";

        $res = db_query($sql, 'Transactions could not be calculated');
        $dec = user_price_dec();
        $sum = 0;

        while ($result = db_fetch($res)) {
            $rows[] = $result;
            $sum += round2($result['ItemTotal'], $dec);
        }
        foreach ($rows as $row) {
            if ($sum == 0) $total[] = round2($row['ItemTotal'], $dec); else
                $total[] = round2(($row['ItemTotal'] / $sum) * 100, $dec);
            $name[] = $row['cat_description'];
        }
    }
    return ['series' => $total, 'labels' => $name, 'sum' => round2($sum, $dec)];
}


/***************************************Inventory Dashboard***************************************/

/***************************************Purchase Dashboard***************************************/

function show_purchase_data()
{

    echo json_encode(['supplier_count' => get_suppliers_count(), 'purchasable_items_count' => get_purchasable_items_count(), 'top_suppliers' => get_top_suppliers(), 'overdue_purchase_invoices' => get_overdue_purchase_invoices(), 'total_purchase' => get_total_purchase(), 'purchase_percentage' => get_purchase_percentage(), 'purchase_summary_chart_data' => get_purchase_summary_chart_data(),]);
}

function get_suppliers_count()
{
    $sup_no = db_fetch(db_query("SELECT COUNT(*) FROM " . TB_PREF . "suppliers WHERE !inactive"))[0];
    return $sup_no;
}

function get_purchasable_items_count()
{
    $purchasable_items = db_fetch(db_query("SELECT COUNT(*) FROM " . TB_PREF . "stock_master WHERE !no_purchase"))[0];
    return $purchasable_items;
}

function get_top_suppliers()
{
    $rows = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_SUPPTRANSVIEW')) {
        $today = Today();
        $limit = 10;

        $sql = "SELECT SUM((trans.ov_amount + trans.ov_discount) * rate) AS total, s.supplier_id, 
        s.supp_ref, s.supp_name FROM " . TB_PREF . "supp_trans AS trans, " . TB_PREF . "suppliers AS s 
        WHERE trans.supplier_id=s.supplier_id AND (trans.type = " . ST_SUPPINVOICE . " 
        OR trans.type = " . ST_SUPPCREDIT . ") 
        GROUP by s.supplier_id 
        ORDER BY total DESC, s.supplier_id LIMIT $limit";

        $res = db_query($sql, 'could not get customer data');
        while ($myrow = db_fetch_assoc($res)) {
            $myrow['suppliername'] = $myrow["supplier_id"] . " " . $myrow["supp_name"];
            $myrow['total'] = price_format($myrow['total']);
            $rows[] = $myrow;
        }
    }
    return $rows;
}

function get_overdue_purchase_invoices()
{
    $rows = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_SUPPTRANSVIEW')) {
        $today = date2sql(Today());

        $sql = "SELECT trans.trans_no, trans.reference, trans.tran_date, trans.due_date, 
    s.supplier_id, s.supp_name, s.curr_code, (trans.ov_amount + trans.ov_gst + trans.ov_discount) AS total, 
    (trans.ov_amount + trans.ov_gst + trans.ov_discount - trans.alloc) AS remainder, 
    DATEDIFF('$today', trans.due_date) AS days FROM " . TB_PREF . "supp_trans as trans, 
    " . TB_PREF . "suppliers as s WHERE s.supplier_id = trans.supplier_id 
    AND trans.type = " . ST_SUPPINVOICE . " 
    AND (ABS(trans.ov_amount + trans.ov_gst + trans.ov_discount) - trans.alloc) > " . FLOAT_COMP_DELTA . " 
    AND DATEDIFF('$today', trans.due_date) > 0 ORDER BY days DESC";
        $res = db_query($sql, 'error getting customer transaction');

        while ($myrow = db_fetch_assoc($res)) {
            $myrow['overdue_invoice'] = get_trans_view_str(ST_SUPPINVOICE, $myrow['trans_no']);
            $myrow['tran_date'] = sql2date($myrow['tran_date']);
            $myrow['due_date'] = sql2date($myrow['due_date']);
            $myrow['total'] = price_format($myrow['total']);
            $myrow['remainder'] = price_format($myrow['remainder']);
            $myrow['name'] = $myrow['supplier_id'] . " " . $myrow['supp_name'];
            $myrow['count'] = db_num_rows($res);
            $rows[] = $myrow;
        }
    }
    return $rows;
}

function get_total_purchase()
{
    if ($_SESSION["wa_current_user"]->can_access_page('SA_SUPPTRANSVIEW')) {
        $begin = get_current_fiscalyear()['begin'];
        $end = get_current_fiscalyear()['end'];

        $sql = "SELECT SUM((trans.ov_amount + trans.ov_discount) * rate) AS total 
        FROM " . TB_PREF . "supp_trans AS trans 
        WHERE (trans.type = " . ST_SUPPINVOICE . " OR trans.type = " . ST_SUPPCREDIT . ") 
        AND tran_date >= '$begin' AND tran_date <= '$end'";
        $res = db_fetch(db_query($sql, 'could not get customer data'));

        return price_format($res[0]);
    } else return 0;
}

function get_purchase_percentage()
{
    if ($_SESSION["wa_current_user"]->can_access_page('SA_SUPPTRANSVIEW')) {
        $begin = get_current_fiscalyear()['begin'];
        $end = get_current_fiscalyear()['end'];
        $today = date2sql(Today());
        $sql = "SELECT 
        IFNULL((SELECT SUM((ov_amount + ov_discount) * rate)
        FROM " . TB_PREF . "supp_trans
        WHERE (type = " . ST_SUPPINVOICE . " OR type = " . ST_SUPPCREDIT . ") 
        AND tran_date >= '$begin' AND tran_date <= '$end'),0) /
        IFNULL((SELECT SUM((ov_amount + ov_discount) * rate)
        FROM " . TB_PREF . "supp_trans WHERE (type = " . ST_SUPPINVOICE . " 
        OR type = " . ST_SUPPCREDIT . ") 
        AND tran_date <= '$today'),1) *100 ";
        $res = db_fetch(db_query($sql, 'could not get customer data'));
        return $res[0];
    } else return 0;
}

function get_purchase_summary_chart_data()
{
    $month_data = array();
    $last_month_data = array();
    $day_data = array();
    $last_day_data = array();
    $month_array = ['01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'May', '06' => 'Jun', '07' => 'Jul', '08' => 'Aug', '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dec'];
    if ($_SESSION["wa_current_user"]->can_access_page('SA_SUPPTRANSVIEW')) {
        $today = Today();
        $month_cat_data = array();
        $month_ser_data = array();
        $month_cat_data[] = '';
        $month_ser_data[] = '0';
        for ($d = 0; $d < 6; $d++) {
            $date_array = explode_date_to_dmy($today);
            $from_date = $date_array[2] . '-' . $date_array[1] . '-01';
            $to_date = $date_array[2] . '-' . $date_array[1] . '-' . days_in_month($date_array[1], $date_array[2]);
            $sql = "SELECT MONTHNAME(trans.tran_date) as name, IFNULL(SUM((ov_amount + ov_discount) * rate * IF(trans.type = " . ST_SUPPCREDIT . ", -1, 1)),0) 
            AS total FROM " . TB_PREF . "supp_trans AS trans WHERE trans.tran_date >=" . db_escape($from_date) . " AND  
            trans.tran_date <=" . db_escape($to_date) . " AND (trans.type = " . ST_SUPPINVOICE . " OR trans.type = " . ST_SUPPCREDIT . ") ";
            $res = db_fetch(db_query($sql));
            $month_cat_data[] = $month_array[$date_array[1]];
            $month_ser_data[] = price_format($res['total']);
            $today = add_months($today, -1);
        }
        $month_cat_data[] = '';
        $month_ser_data[] = '0';
        $month_data = ['series' => array_reverse($month_ser_data), 'categories' => array_reverse($month_cat_data)];
        $today = add_years(Today(), -1);
        $last_month_cat_data = array();
        $last_month_ser_data = array();
        $last_month_cat_data[] = '';
        $last_month_ser_data[] = '0';
        for ($d = 0; $d < 6; $d++) {
            $date_array = explode_date_to_dmy($today);
            $from_date = $date_array[2] . '-' . $date_array[1] . '-01';
            $to_date = $date_array[2] . '-' . $date_array[1] . '-' . days_in_month($date_array[1], $date_array[2]);
            $sql = "SELECT MONTHNAME(trans.tran_date) as name, IFNULL(SUM((ov_amount + ov_discount) * rate * IF(trans.type = " . ST_SUPPCREDIT . ", -1, 1)),0) 
            AS total FROM " . TB_PREF . "supp_trans AS trans WHERE trans.tran_date >=" . db_escape($from_date) . " AND  
            trans.tran_date <=" . db_escape($to_date) . " AND (trans.type = " . ST_SUPPINVOICE . " OR trans.type = " . ST_SUPPCREDIT . ") ";
            $res = db_fetch(db_query($sql));
            $last_month_cat_data[] = $month_array[$date_array[1]];
            $last_month_ser_data[] = round2($res['total'], user_price_dec());
            $today = add_months($today, -1);
        }
        $last_month_cat_data[] = '';
        $last_month_ser_data[] = '0';
        $last_month_data = ['series' => array_reverse($last_month_ser_data), 'categories' => array_reverse($last_month_cat_data)];
        $today = add_months(Today(), -1);
        $last_day_cat_data = array();
        $last_day_ser_data = array();
        $last_day_cat_data[] = '';
        $last_day_ser_data[] = '0';
        for ($d = 0; $d < 7; $d++) {
            $date_array = explode_date_to_dmy($today);
            $on_date = $date_array[2] . '-' . $date_array[1] . '-' . $date_array[0];
            $timestamp = strtotime($on_date);
            $day = date('d-M', $timestamp);
            $sql = "SELECT MONTHNAME(trans.tran_date) as name, IFNULL(SUM((ov_amount + ov_discount) * rate * IF(trans.type = " . ST_SUPPCREDIT . ", -1, 1)),0) 
            AS total FROM " . TB_PREF . "supp_trans AS trans WHERE trans.tran_date =" . db_escape($on_date) . " AND 
             (trans.type = " . ST_SUPPINVOICE . " OR trans.type = " . ST_SUPPCREDIT . ") ";
            $res = db_fetch(db_query($sql));
            $last_day_cat_data[] = $day;
            $last_day_ser_data[] = round2($res['total'], user_price_dec());
            $today = add_days($today, -1);
        }
        $last_day_cat_data[] = '';
        $last_day_ser_data[] = '0';
        $last_day_data = ['series' => array_reverse($last_day_ser_data), 'categories' => array_reverse($last_day_cat_data)];
        $today = Today();
        $day_cat_data = array();
        $day_ser_data = array();
        $day_cat_data[] = '';
        $day_ser_data[] = '0';
        for ($d = 0; $d < 7; $d++) {
            $date_array = explode_date_to_dmy($today);
            $on_date = $date_array[2] . '-' . $date_array[1] . '-' . $date_array[0];
            $timestamp = strtotime($on_date);
            $day = date('d-M', $timestamp);
            $sql = "SELECT MONTHNAME(trans.tran_date) as name, IFNULL(SUM((ov_amount + ov_discount) * rate * IF(trans.type = " . ST_SUPPCREDIT . ", -1, 1)),0) 
            AS total FROM " . TB_PREF . "supp_trans AS trans WHERE trans.tran_date =" . db_escape($on_date) . " AND 
             (trans.type = " . ST_SUPPINVOICE . " OR trans.type = " . ST_SUPPCREDIT . ") ";
            $res = db_fetch(db_query($sql));
            $day_cat_data[] = $day;
            $day_ser_data[] = round2($res['total'], user_price_dec());
            $today = add_days($today, -1);
        }
        $day_cat_data[] = '';
        $day_ser_data[] = '0';
        $day_data = ['series' => array_reverse($day_ser_data), 'categories' => array_reverse($day_cat_data)];
    }
    return ['month' => ['current' => ($month_data), 'last' => ($last_month_data)], 'day' => ['current' => ($day_data), 'last' => ($last_day_data)],];
}

/***************************************Purchase Dashboard***************************************/


/***************************************Manufacturing Dashboard***************************************/

function show_manu_data()
{

    $manufactured = db_fetch(db_query("SELECT COUNT(*) FROM " . TB_PREF . "stock_master WHERE !inactive AND mb_flag='M'"))[0];
    $outstanding = db_num_rows(db_query(get_sql_for_work_orders(1, ALL_TEXT), _('could not get work orders data')));
    $wo_no = db_num_rows(db_query(get_sql_for_work_orders(0, ALL_TEXT), _('could not get work orders data')));
    $overdues = db_num_rows(db_query(get_sql_for_work_orders(1, ALL_TEXT, ALL_TEXT, '', '', true), 'could not get work orders data'));
    echo json_encode(['manu_count' => $manufactured, 'out_wo_count' => $outstanding, 'wo_count' => $wo_no, 'overdue_count' => $overdues, 'top_manu_items' => top_manu_items(), 'inventory_turnover' => get_inventory_turnover('M'), 'cat_values' => cat_stock_values_manu(), 'overdue_work_orders' => overdue_work_orders(),]);
}

function top_manu_items()
{
    $sec = 'SA_WORKORDERANALYTIC';
    $items = array();
    if ($_SESSION["wa_current_user"]->can_access_page($sec)) {
        $sql = "SELECT SUM(m.qty * (s.material_cost + s.labour_cost + s.overhead_cost)) AS total, s.stock_id, s.description, SUM(qty) AS qty FROM " . TB_PREF . "stock_master AS s, " . TB_PREF . "stock_moves AS m WHERE s.stock_id=m.stock_id ";
        $sql .= "AND s.mb_flag='M' AND m.qty > 0 ";
        $sql .= "  GROUP by s.stock_id ORDER BY qty DESC,total DESC, s.stock_id LIMIT 10";
        $result = db_query($sql, 'could not get stock data');
        $de = user_qty_dec();
        while ($res = db_fetch_assoc($result)) {
            $res['total'] = price_format($res['total']);
            $res['qty'] = qty_format($res['qty'], null, $de);
            $items[] = $res;
        }
    }
    return $items;
}

function get_stock_total_value($date, $type = 'ALL')
{
    $sql = "SELECT SUM(tbl.total) FROM (SELECT SUM(move.qty) * item.material_cost AS total
    FROM " . TB_PREF . "stock_master item, " . TB_PREF . "stock_moves move WHERE item.stock_id = move.stock_id";
    if ($type == 'M') $sql .= " AND mb_flag = 'M' "; else if ($type == 'F') $sql .= " AND mb_flag = 'F' "; else
        $sql .= " AND  mb_flag <> 'D' AND mb_flag <> 'F' ";

    $sql .= " AND move.tran_date <= '" . date2sql($date) . "' GROUP BY item.stock_id) AS tbl";
    $result = db_fetch(db_query($sql, 'could not get stock data'));

    return $result[0];
}

function get_average_stock_value($from, $to, $type = 'ALL')
{
    $begin = new DateTime(date2sql($from));
    $end = new DateTime(date2sql($to));

    $interval = DateInterval::createFromDateString('1 day');
    $period = new DatePeriod($begin, $interval, $end);

    $days_no = 0;
    $total = 0;
    foreach ($period as $dt) {
        $date = sql2date($dt->format('Y-m-d'));
        $total += get_stock_total_value($date, $type);
        $days_no++;
    }

    return $total / $days_no;
}

function get_inventory_turnover($type = 'ALL')
{
    $name = array();
    $total = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_GLANALYTIC')) {
        $date = begin_month(Today());
        $date = add_months($date, -11);
        list($dy, $my, $yy) = explode_date_to_dmy($date);

        $month13 = date('Y-m-d', mktime(0, 0, 0, $my + 12, 1, $yy));
        $month12 = date('Y-m-d', mktime(0, 0, 0, $my + 11, 1, $yy));
        $month11 = date('Y-m-d', mktime(0, 0, 0, $my + 10, 1, $yy));
        $month10 = date('Y-m-d', mktime(0, 0, 0, $my + 9, 1, $yy));
        $month09 = date('Y-m-d', mktime(0, 0, 0, $my + 8, 1, $yy));
        $month08 = date('Y-m-d', mktime(0, 0, 0, $my + 7, 1, $yy));
        $month07 = date('Y-m-d', mktime(0, 0, 0, $my + 6, 1, $yy));
        $month06 = date('Y-m-d', mktime(0, 0, 0, $my + 5, 1, $yy));
        $month05 = date('Y-m-d', mktime(0, 0, 0, $my + 4, 1, $yy));
        $month04 = date('Y-m-d', mktime(0, 0, 0, $my + 3, 1, $yy));
        $month03 = date('Y-m-d', mktime(0, 0, 0, $my + 2, 1, $yy));
        $month02 = date('Y-m-d', mktime(0, 0, 0, $my + 1, 1, $yy));
        $month01 = date('Y-m-d', mktime(0, 0, 0, $my, 1, $yy));

        $months = array($month01, $month02, $month03, $month04, $month05, $month06, $month07, $month08, $month09, $month10, $month11, $month12, $month13);
        $result_y = array();

        foreach ($months as $k => $month) {
            $month1 = sql2date($month);

            if ($k < count($months) - 1) $next_month = sql2date($months[$k + 1]);
            $def_cogs = get_company_pref('default_cogs_act');
            $cogs_group = get_gl_account($def_cogs)['account_type'];
            $accounts = get_gl_accounts(null, null, $cogs_group);
            $month_cogs = 0;
            while ($account = db_fetch($accounts)) {
                $month_cogs += get_balance($account["account_code"], 0, 0, $month1, $next_month, true, true)['balance'];
            }

            if ($k < count($months) - 1) {
                $month_avrg_val = get_average_stock_value($month1, $next_month, $type);
                $result_y[$month] = $month_avrg_val == 0 ? 0 : $month_cogs / $month_avrg_val;
            }
        }
        $dec = user_price_dec();
        foreach ($result_y as $col => $val) {
            if (!is_numeric($col)) {
                $name[] = _(date('M', strtotime($col))) . "\n" . date('y', strtotime($col));
                $total[] = round2($val, $dec);
            }
        }
    }
    return ['series' => $total, 'categories' => $name];
}

function cat_stock_values_manu()
{
    $cats = array();
    $sers = array();
    $sersf = array();
    $sum = 0;
    if ($_SESSION["wa_current_user"]->can_access_page('SA_MANUFTRANSVIEW')) {
        $sql = "SELECT tbl.cat_description, SUM(tbl.ItemTotal) AS ItemTotal FROM (SELECT item.category_id, category.description AS cat_description,
             SUM(move.qty) * item.material_cost AS ItemTotal FROM " . TB_PREF . "stock_master item," . TB_PREF . "stock_category category,
             " . TB_PREF . "stock_moves move WHERE item.stock_id=move.stock_id AND item.category_id=category.category_id
              AND item.mb_flag = 'M' AND move.tran_date <= '" . date2sql(Today()) . "' 
              GROUP BY item.category_id, category.description, item.stock_id HAVING SUM(move.qty) != 0 ORDER BY item.category_id ) AS tbl GROUP BY tbl.category_id ORDER BY tbl.ItemTotal DESC LIMIT 10";

        $result = db_query($sql, 'Transactions could not be calculated');
        $rows = array();
        foreach ($result as $v) {
            $rows [] = $v;
            $sum += $v['ItemTotal'];
        }

        foreach ($rows as $v) {
            $sers[] = round2($v['ItemTotal'], 0);
            $sersf[] = ['value' => price_format($v['ItemTotal']), 'key' => round2($v['ItemTotal'], 0),];
            $cats[] = $v['cat_description'];
        }
    }

    return ['series' => $sers, 'categories' => $cats, 'sersf' => $sersf, 'sum' => price_format($sum)];
}

function overdue_work_orders()
{
    $rows = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_MANUFTRANSVIEW')) {
        $sql = get_sql_for_work_orders(1, '', '', '', '', true);
        $res = db_query($sql, 'error getting customer transaction');
        while ($myrow = db_fetch_assoc($res)) {
            $myrow['required_by'] = sql2date($myrow['required_by']);
            $myrow['date_'] = sql2date($myrow['date_']);
            $rows[] = $myrow;
        }
    }
    return $rows;
}


/***************************************Manufacturing Dashboard***************************************/


/***************************************Sales Dashboard***************************************/

function show_sales_data()
{
    echo json_encode(['customer_count' => get_customer_count(), 'branch_count' => get_branch_count(), 'salesman_count' => get_sales_people_count(), 'areas_count' => get_areas_count(), 'top_customers' => get_top_customers(), 'sales_by_region' => get_sales_by_region(), 'overdue_sales_invoices' => get_overdue_sales_invoices(), 'overdue_recurrent_invoices' => get_overdue_recurrent_invoices(), 'total_sales' => get_total_sales(), 'sales_summary_chart_data' => get_sales_summary_chart_data(),]);
}

function get_customer_count()
{
    $debtors_no = db_fetch(db_query("SELECT COUNT(debtor_no) FROM " . TB_PREF . "debtors_master WHERE !inactive"))[0];
    return $debtors_no;
}

function get_branch_count()
{
    $branches_no = db_fetch(db_query("SELECT COUNT(branch_code) FROM " . TB_PREF . "cust_branch WHERE !inactive"))[0];
    return $branches_no;
}

function get_sales_people_count()
{
    $sales_people_no = db_fetch(db_query("SELECT COUNT(salesman_code) FROM " . TB_PREF . "salesman WHERE !inactive"))[0];
    return $sales_people_no;
}

function get_areas_count()
{
    $areas_no = db_fetch(db_query("SELECT COUNT(area_code) FROM " . TB_PREF . "areas WHERE !inactive"))[0];
    return $areas_no;
}

function get_sales_summary_chart_data()
{
    $month_data = array();
    $last_month_data = array();
    $day_data = array();
    $last_day_data = array();
    $month_array = ['01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'May', '06' => 'Jun', '07' => 'Jul', '08' => 'Aug', '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dec'];
    if ($_SESSION["wa_current_user"]->can_access_page('SA_SALESTRANSVIEW')) {
        $today = Today();
        $month_cat_data = array();
        $month_ser_data = array();
        $month_cat_data[] = '';
        $month_ser_data[] = '0';
        for ($d = 0; $d < 6; $d++) {
            $date_array = explode_date_to_dmy($today);
            $from_date = $date_array[2] . '-' . $date_array[1] . '-01';
            $to_date = $date_array[2] . '-' . $date_array[1] . '-' . days_in_month($date_array[1], $date_array[2]);
            $sql = "SELECT MONTHNAME(trans.tran_date) as name, IFNULL(SUM((ov_amount + ov_discount) * rate * IF(trans.type = " . ST_CUSTCREDIT . ", -1, 1)),0) 
            AS total FROM " . TB_PREF . "debtor_trans AS trans WHERE trans.tran_date >=" . db_escape($from_date) . " AND  
            trans.tran_date <=" . db_escape($to_date) . " AND (trans.type = " . ST_SALESINVOICE . " OR trans.type = " . ST_CUSTCREDIT . ") ";
            $res = db_fetch(db_query($sql));
            $month_cat_data[] = $month_array[$date_array[1]];
            $month_ser_data[] = $res['total'];
            $today = add_months($today, -1);
        }
        $month_cat_data[] = '';
        $month_ser_data[] = '0';
        $month_data = ['series' => array_reverse($month_ser_data), 'categories' => array_reverse($month_cat_data)];
        $today = add_years(Today(), -1);
        $last_month_cat_data = array();
        $last_month_ser_data = array();
        $last_month_cat_data[] = '';
        $last_month_ser_data[] = '0';
        for ($d = 0; $d < 6; $d++) {
            $date_array = explode_date_to_dmy($today);
            $from_date = $date_array[2] . '-' . $date_array[1] . '-01';
            $to_date = $date_array[2] . '-' . $date_array[1] . '-' . days_in_month($date_array[1], $date_array[2]);
            $sql = "SELECT MONTHNAME(trans.tran_date) as name, IFNULL(SUM((ov_amount + ov_discount) * rate * IF(trans.type = " . ST_CUSTCREDIT . ", -1, 1)),0) 
            AS total FROM " . TB_PREF . "debtor_trans AS trans WHERE trans.tran_date >=" . db_escape($from_date) . " AND  
            trans.tran_date <=" . db_escape($to_date) . " AND (trans.type = " . ST_SALESINVOICE . " OR trans.type = " . ST_CUSTCREDIT . ") ";
            $res = db_fetch(db_query($sql));
            $last_month_cat_data[] = $month_array[$date_array[1]];
            $last_month_ser_data[] = $res['total'];
            $today = add_months($today, -1);
        }
        $last_month_cat_data[] = '';
        $last_month_ser_data[] = '0';
        $last_month_data = ['series' => array_reverse($last_month_ser_data), 'categories' => array_reverse($last_month_cat_data)];
        $today = add_months(Today(), -1);
        $last_day_cat_data = array();
        $last_day_ser_data = array();
        $last_day_cat_data[] = '';
        $last_day_ser_data[] = '0';
        for ($d = 0; $d < 7; $d++) {
            $date_array = explode_date_to_dmy($today);
            $on_date = $date_array[2] . '-' . $date_array[1] . '-' . $date_array[0];
            $timestamp = strtotime($on_date);
            $day = date('d-M', $timestamp);
            $sql = "SELECT MONTHNAME(trans.tran_date) as name, IFNULL(SUM((ov_amount + ov_discount) * rate * IF(trans.type = " . ST_CUSTCREDIT . ", -1, 1)),0) 
            AS total FROM " . TB_PREF . "debtor_trans AS trans WHERE trans.tran_date =" . db_escape($on_date) . " AND 
             (trans.type = " . ST_SALESINVOICE . " OR trans.type = " . ST_CUSTCREDIT . ") ";
            $res = db_fetch(db_query($sql));
            $last_day_cat_data[] = $day;
            $last_day_ser_data[] = $res['total'];
            $today = add_days($today, -1);
        }
        $last_day_cat_data[] = '';
        $last_day_ser_data[] = '0';
        $last_day_data = ['series' => array_reverse($last_day_ser_data), 'categories' => array_reverse($last_day_cat_data)];
        $today = Today();
        $day_cat_data = array();
        $day_ser_data = array();
        $day_cat_data[] = '';
        $day_ser_data[] = '0';
        for ($d = 0; $d < 7; $d++) {
            $date_array = explode_date_to_dmy($today);
            $on_date = $date_array[2] . '-' . $date_array[1] . '-' . $date_array[0];
            $timestamp = strtotime($on_date);
            $day = date('d-M', $timestamp);
            $sql = "SELECT MONTHNAME(trans.tran_date) as name, IFNULL(SUM((ov_amount + ov_discount) * rate * IF(trans.type = " . ST_CUSTCREDIT . ", -1, 1)),0) 
            AS total FROM " . TB_PREF . "debtor_trans AS trans WHERE trans.tran_date =" . db_escape($on_date) . " AND 
             (trans.type = " . ST_SALESINVOICE . " OR trans.type = " . ST_CUSTCREDIT . ") ";
            $res = db_fetch(db_query($sql));
            $day_cat_data[] = $day;
            $day_ser_data[] = $res['total'];
            $today = add_days($today, -1);
        }
        $day_cat_data[] = '';
        $day_ser_data[] = '0';
        $day_data = ['series' => array_reverse($day_ser_data), 'categories' => array_reverse($day_cat_data)];
    }
    return ['month' => ['current' => ($month_data), 'last' => ($last_month_data)], 'day' => ['current' => ($day_data), 'last' => ($last_day_data)],];
}

function get_total_sales()
{
    $current_sale = 0;
    $total_sale = 0;
    if ($_SESSION["wa_current_user"]->can_access_page('SA_SALESTRANSVIEW')) {
        $sql = "SELECT SUM((ov_amount + ov_discount) * rate * IF(trans.type = " . ST_CUSTCREDIT . ", -1, 1)) 
            AS total FROM " . TB_PREF . "debtor_trans AS trans WHERE trans.tran_date >=" . db_escape(date2sql(begin_fiscalyear())) . " AND   trans.tran_date <=" . db_escape(date2sql(Today())) . " AND (trans.type = " . ST_SALESINVOICE . " OR trans.type = " . ST_CUSTCREDIT . ") ";
        $current_sale = db_fetch(db_query($sql))[0];
        $sql = "SELECT SUM((ov_amount + ov_discount) * rate * IF(trans.type = " . ST_CUSTCREDIT . ", -1, 1)) 
            AS total FROM " . TB_PREF . "debtor_trans AS trans WHERE trans.tran_date <=" . db_escape(date2sql(Today())) . " AND (trans.type = " . ST_SALESINVOICE . " OR trans.type = " . ST_CUSTCREDIT . ") ";
        $total_sale = db_fetch(db_query($sql))[0];
    }
    return ['current' => price_format($current_sale), 'all_time' => $total_sale, 'percent' => round2(($current_sale / ($total_sale == 0 ? 1 : $total_sale)) * 100)];
}

function get_top_customers()
{
    $customers = array();
    if ($_SESSION["wa_current_user"]->can_access_page('SA_SALESTRANSVIEW')) {
        $limit = 10;

        $sql = "SELECT SUM((ov_amount + ov_discount) * rate * IF(trans.type = " . ST_CUSTCREDIT . ", -1, 1)) 
            AS total, d.debtor_no, d.debtor_ref, d.name FROM " . TB_PREF . "debtor_trans AS trans, 
            " . TB_PREF . "debtors_master AS d WHERE trans.debtor_no = d.debtor_no 
            AND (trans.type = " . ST_SALESINVOICE . " OR trans.type = " . ST_CUSTCREDIT . ") 
            GROUP by d.debtor_no ORDER BY total DESC, d.debtor_no LIMIT $limit";

        $res = db_query($sql, 'could not get customer data');


        while ($result = db_fetch_assoc($res)) {
            $result['total'] = price_format($result['total']);
            $customers[] = $result;
        }
    }
    return $customers;
}

function get_sales_by_region()
{
    $name = array();
    $total = array();
    $sum = 0;
    if ($_SESSION["wa_current_user"]->can_access_page('SA_SALESTRANSVIEW')) {

        $sql = "SELECT SUM((ov_amount + ov_discount) * rate * IF(t.type = " . ST_CUSTCREDIT . ", -1, 1)) total, 
            a.description name FROM " . TB_PREF . "areas a, " . TB_PREF . "cust_branch b, 
            " . TB_PREF . "debtor_trans t WHERE (t.type = " . ST_SALESINVOICE . " OR t.type = " . ST_CUSTCREDIT . ") 
            AND t.branch_code = b.branch_code AND b.area = a.area_code GROUP BY name";
        $res = db_query($sql, 'Transactions could not be calculated');
        $sum = 0;
        $dec = user_price_dec();
        $rows = array();
        while ($result = db_fetch($res)) {
            $rows[] = $result;
            $sum += round2($result['total'], $dec);
        }
        foreach ($rows as $row) {
            $total[] = round2(($row['total'] / $sum) * 100, $dec);
            $name[] = $row['name'];
        }

    }
    return ['series' => $total, 'labels' => $name, 'sum' => round2($sum, $dec),];
}

function get_overdue_sales_invoices()
{
    $today = date2sql(Today());

    $sql = "SELECT trans.trans_no, trans.reference,	trans.tran_date, trans.due_date, CONCAT(debtor.debtor_no,
    ' ',debtor.name) AS customer_name, branch.br_name, debtor.curr_code, 
    (trans.ov_amount + trans.ov_gst + trans.ov_freight + trans.ov_freight_tax + trans.ov_discount) AS total, 
    (trans.ov_amount + trans.ov_gst + trans.ov_freight + trans.ov_freight_tax + trans.ov_discount - trans.alloc) 
    AS remainder, DATEDIFF('$today', trans.due_date) AS days 
    FROM " . TB_PREF . "debtor_trans as trans, " . TB_PREF . "debtors_master as debtor, 
    " . TB_PREF . "cust_branch as branch WHERE debtor.debtor_no = trans.debtor_no 
    AND trans.branch_code = branch.branch_code AND trans.type = " . ST_SALESINVOICE . " 
    AND (trans.ov_amount + trans.ov_gst + trans.ov_freight + trans.ov_freight_tax + trans.ov_discount - trans.alloc) 
    > " . FLOAT_COMP_DELTA . " AND DATEDIFF('$today', trans.due_date) > 0 ORDER BY days DESC LIMIT 30";

    $res = db_query($sql, 'error getting customer transaction');
    $rows = array();
    while ($myrow = db_fetch_assoc($res)) {
        $myrow['tran_date'] = sql2date($myrow['tran_date']);
        $myrow['due_date'] = sql2date($myrow['due_date']);
        $myrow['total'] = price_format($myrow['total']);
        $myrow['remainder'] = price_format($myrow['remainder']);
        $myrow['count'] = db_num_rows($res);
        $rows[] = $myrow;
    }
    return $rows;
}

function get_overdue_recurrent_invoices()
{
    $today = Today();
    $result = get_recurrent_invoices($today);

    function calculate_next_invoice($myrow)
    {

        if ($myrow['last_sent'] == '0000-00-00') $next = sql2date($myrow['begin']); else
            $next = sql2date($myrow['last_sent']);
        $next = add_months($next, $myrow['monthly']);
        $next = add_days($next, $myrow['days']);
        return add_days($next, -1);
    }

    $rows = array();
    while ($myrow = db_fetch_assoc($result)) {
//            $myrow['template_no']=get_customer_trans_view_str(ST_SALESORDER, $myrow['order_no']);
        if ($myrow['debtor_no'] == 0) {
            $myrow['customer'] = get_sales_group_name($myrow['group_no']);
            $myrow['branch_group'] = get_sales_group_name($myrow['group_no']);
        } else {
            $myrow['customer'] = get_customer_name($myrow['debtor_no']);
            $myrow['branch_group'] = get_branch_name($myrow['group_no']);
        }
        $myrow['next_inv'] = calculate_next_invoice($myrow);
        $rows[] = $myrow;
    }
    return $rows;
}

/***************************************Sales Dashboard***************************************/


/***************************************Project Dashboard***************************************/

function show_project_data()
{

    $project_count = db_fetch(db_query("SELECT COUNT(*) FROM " . TB_PREF . "projects "))[0];
    $estimate_count = db_fetch(db_query("SELECT COUNT(*) FROM " . TB_PREF . "project_estimates WHERE approved=1"))[0];
    $inspection_count = db_fetch(db_query("SELECT COUNT(*) FROM " . TB_PREF . "project_debtor_trans WHERE approved=1 AND type=" . ST_CUSTDELIVERY))[0];
    $project_invoice = db_fetch(db_query("SELECT COUNT(*) FROM " . TB_PREF . "project_debtor_trans WHERE  type=" . ST_SALESINVOICE))[0];


    echo json_encode(['project_count' => $project_count, 'estimate_count' => $estimate_count, 'inspection_count' => $inspection_count, 'project_invoice_count' => $project_invoice, 'top_projects' => top_projects(), 'outstanding_estimates' => get_outstanding_estimate(), 'project_value_tag' => tag_wise_project_value(),]);
}

function top_projects()
{
    $items = array();

    $begin = date2sql(begin_fiscalyear());
    $today1 = date2sql(Today());

    $sql = "SELECT SUM(t.amount) AS total, p.project_name FROM " . TB_PREF . "gl_trans AS t," . TB_PREF . "projects 
	        AS p WHERE (t.dimension_id = p.project_id OR t.dimension2_id = p.project_id) 
	        AND t.tran_date >= '$begin' AND t.tran_date <= '$today1' 
	        GROUP BY p.project_id ORDER BY total DESC LIMIT 10";

    $result = db_query($sql, 'could not get transaction details based on projects');

    while ($res = db_fetch_assoc($result)) {
        $res['total'] = price_format($res['total']);
        $items[] = $res;
    }

    return $items;
}

function tag_wise_project_value()
{
    $tags = array();
    $sers = array();
    $sum = 0;

    $sql = "SELECT tbl.tag_description,SUM(tbl.PTotal) AS ProjectAmount FROM 
                (SELECT t.id, t.description AS tag_description,SUM(amount) AS PTotal
              FROM " . TB_PREF . "tags t," . TB_PREF . "tag_associations ta," . TB_PREF . "gl_trans gl
             WHERE ta.tag_id=t.id AND (gl.dimension_id = ta.record_id OR gl.dimension2_id =ta.record_id)
              GROUP BY t.id, t.description
              ORDER BY t.id) AS tbl GROUP BY tbl.id";

    $result = db_query($sql, 'Transactions could not be calculated');
    $rows = array();
    foreach ($result as $v) {
        $rows [] = $v;
        $sum += $v['ProjectAmount'];
    }

    foreach ($rows as $v) {
        $sers[] = round2(($v['ProjectAmount'] / $sum) * 100, 2);
        $tags[] = $v['tag_description'];
    }


    return ['series' => $sers, 'categories' => $tags, 'sum' => price_format($sum)];
}

function get_outstanding_estimate()
{

    $begin = date2sql(begin_fiscalyear());
    $today1 = date2sql(Today());

    $sql = "SELECT 
			est.est_id,
            est.est_date,
			proj.project_name,
			Sum(line.quantity*line.standard_cost) AS EstValue,
			u.real_name,
			est.status,prl.level_,est.approved,
			288 as trans_type,est.user,
			Sum(line.qty_sent) AS TotSent,
			Sum(line.quantity) AS TotQuantity
		FROM " . TB_PREF . "project_estimates as est," . TB_PREF . "project_estimate_details as line, " . TB_PREF . "projects as proj, " . TB_PREF . "users as u," . TB_PREF . "project_approval_level prl";


    $sql .= " WHERE est.est_id = line.est_id
			AND est.project_id = proj.project_id
			AND est.user = u.id AND prl.approval_type=" . ST_EST_ITEM . "";

    $sql .= " AND est.est_date >= '$begin'" . " AND est.est_date <= '$today1'";
    $sql .= "  AND est.approved=1 AND line.qty_sent < line.quantity";

    $sql .= " GROUP BY est.est_id
					ORDER BY est.est_id DESC";

    $res = db_query($sql, 'error getting supplier transaction');
    $rows = array();
    while ($myrow = db_fetch_assoc($res)) {
        $myrow['est_date'] = sql2date($myrow['est_date']);
        $myrow['EstValue'] = price_format($myrow['EstValue']);
        $myrow['count'] = db_num_rows($res);
        $rows[] = $myrow;
    }
    return $rows;
}

/***************************************Project Dashboard***************************************/
