<?php
/**
 * CRITICAL FIX: Trial Balance Batch Loading Optimization
 * 
 * This file provides optimized functions to replace the N+1 query pattern
 * in Trial Balance with batch loading (3 queries instead of 400+)
 * 
 * PROBLEM: Trial Balance calls get_balance() 3-4 times per account
 *          With 100 accounts = 400+ database queries = Very slow!
 * 
 * SOLUTION: Batch-load ALL accounts' balances in 3 efficient queries
 * 
 * Author: Performance Optimization Team
 * Date: 2025-11-19
 * Version: 3.0 - SQL Escape Fix
 */

// Define version constant for verification
define('TB_OPTIMIZATION_VERSION', '3.0.2025-11-19');

// ============================================================================
// BATCH GET BALANCES FOR ALL ACCOUNTS
// ============================================================================

/**
 * Get balances for ALL accounts in one query (instead of looping)
 * 
 * @param array $account_codes Array of account codes to get balances for
 * @param int $dimension Dimension filter
 * @param int $dimension2 Dimension2 filter  
 * @param string $from_date Start date
 * @param string $to_date End date
 * @param bool $from_incl Include from date
 * @param bool $to_incl Include to date
 * @return array Associative array [account_code => ['debit' => X, 'credit' => Y, 'balance' => Z]]
 */
function get_balances_batch($account_codes, $dimension, $dimension2, $from_date, $to_date, $from_incl = true, $to_incl = true)
{
    if (empty($account_codes)) {
        return array();
    }

    global $db;
    
    $from = date2sql($from_date);
    $to = date2sql($to_date);

    // Build account list for IN clause
    // DO NOT use db_escape() - it adds quotes! Use mysqli_real_escape_string instead
    $escaped_accounts = array();
    foreach ($account_codes as $code) {
        // Escape ONLY the value, then add OUR quotes
        $clean_code = mysqli_real_escape_string($db, $code);
        $escaped_accounts[] = "'" . $clean_code . "'";
    }
    $account_list = implode(",", $escaped_accounts);

    // Build SQL for batch balance query
    $sql = "SELECT 
                account,
                SUM(IF(amount > 0, amount, 0)) as debit,
                SUM(IF(amount < 0, -amount, 0)) as credit,
                SUM(amount) as balance
            FROM " . TB_PREF . "gl_trans
            WHERE account IN ($account_list)";

    if ($from_date != "" && $from_date != "0000-00-00") {
        if ($from_incl)
            $sql .= " AND tran_date >= '$from'";
        else
            $sql .= " AND tran_date > '$from'";
    }
    
    if ($to_date != "" && $to_date != "0000-00-00") {
        if ($to_incl)
            $sql .= " AND tran_date <= '$to'";
        else
            $sql .= " AND tran_date < '$to'";
    }

    if ($dimension != 0)
        $sql .= " AND dimension_id = " . ($dimension < 0 ? 0 : db_escape($dimension));
    if ($dimension2 != 0)
        $sql .= " AND dimension2_id = " . ($dimension2 < 0 ? 0 : db_escape($dimension2));

    $sql .= " GROUP BY account";

    $result = db_query($sql, "Could not get balances batch");

    // Build result array with all account balances
    $balances = array();
    while ($row = db_fetch($result)) {
        $balances[$row['account']] = array(
            'debit' => round2($row['debit'], user_price_dec()),
            'credit' => round2($row['credit'], user_price_dec()),
            'balance' => round2($row['balance'], user_price_dec())
        );
    }

    // Fill in zero balances for accounts with no transactions
    foreach ($account_codes as $account_code) {
        if (!isset($balances[$account_code])) {
            $balances[$account_code] = array(
                'debit' => 0,
                'credit' => 0,
                'balance' => 0
            );
        }
    }

    return $balances;
}

/**
 * Get opening balances for clearing trial balance (batch version)
 */
function get_opening_balances_batch($account_codes, $dimension, $dimension2, $begin_date)
{
    global $db;
    
    if (empty($account_codes)) {
        return array();
    }

    $begin = date2sql($begin_date);
    
    // Build account list for IN clause
    // DO NOT use db_escape() - it adds quotes! Use mysqli_real_escape_string instead
    $escaped_accounts = array();
    foreach ($account_codes as $code) {
        // Escape ONLY the value, then add OUR quotes
        $clean_code = mysqli_real_escape_string($db, $code);
        $escaped_accounts[] = "'" . $clean_code . "'";
    }
    $account_list = implode(",", $escaped_accounts);

    $sql = "SELECT 
                account,
                SUM(IF(amount > 0, amount, 0)) as debit,
                SUM(IF(amount < 0, -amount, 0)) as credit,
                SUM(amount) as balance
            FROM " . TB_PREF . "gl_trans
            WHERE account IN ($account_list)
                AND tran_date = '$begin'";

    if ($dimension != 0)
        $sql .= " AND dimension_id = " . ($dimension < 0 ? 0 : db_escape($dimension));
    if ($dimension2 != 0)
        $sql .= " AND dimension2_id = " . ($dimension2 < 0 ? 0 : db_escape($dimension2));

    $sql .= " GROUP BY account";

    $result = db_query($sql, "Could not get opening balances batch");

    $balances = array();
    while ($row = db_fetch($result)) {
        $balances[$row['account']] = array(
            'debit' => round2($row['debit'], user_price_dec()),
            'credit' => round2($row['credit'], user_price_dec()),
            'balance' => round2($row['balance'], user_price_dec())
        );
    }

    // Fill in zero balances
    foreach ($account_codes as $account_code) {
        if (!isset($balances[$account_code])) {
            $balances[$account_code] = array(
                'debit' => 0,
                'credit' => 0,
                'balance' => 0
            );
        }
    }

    return $balances;
}

// ============================================================================
// OPTIMIZED TRIAL BALANCE DISPLAY FUNCTION
// ============================================================================

/**
 * Optimized version of display_trial_balance that uses batch loading
 * 
 * This replaces the original function which made 3-4 queries per account
 * Now makes only 3-4 queries TOTAL for all accounts
 */
function display_trial_balance_optimized($type, $typename)
{
    global $path_to_root, $SysPrefs,
           $k, $pdeb, $pcre, $cdeb, $ccre, $tdeb, $tcre, $pbal, $cbal, $tbal;

    $printtitle = 0;
    $k = 0;

    // Get date ranges
    $begin = get_fiscalyear_begin_for_date($_POST['TransFromDate']);
    if (date1_greater_date2($begin, $_POST['TransFromDate']))
        $begin = $_POST['TransFromDate'];
    $begin = add_days($begin, -1);

    // Get all accounts under this type
    $accounts = get_gl_accounts(null, null, $type);
    
    // Collect all account codes for batch loading
    $account_codes = array();
    $accounts_array = array();
    while ($account = db_fetch($accounts)) {
        $account_codes[] = $account["account_code"];
        $accounts_array[] = $account;
    }

    // BATCH LOAD: Get balances for ALL accounts in just 3 queries!
    $prev_balances = array();
    $curr_balances = array();
    $tot_balances = array();
    $open_balances = array();
    
    if (!empty($account_codes)) {
        if (@$SysPrefs->clear_trial_balance_opening) {
            $open_balances = get_opening_balances_batch(
                $account_codes, 
                $_POST['Dimension'], 
                $_POST['Dimension2'], 
                $begin
            );
        }
        
        $prev_balances = get_balances_batch(
            $account_codes, 
            $_POST['Dimension'], 
            $_POST['Dimension2'], 
            $begin, 
            $_POST['TransFromDate'], 
            false, 
            false
        );
        
        $curr_balances = get_balances_batch(
            $account_codes, 
            $_POST['Dimension'], 
            $_POST['Dimension2'], 
            $_POST['TransFromDate'], 
            $_POST['TransToDate'], 
            true, 
            true
        );
        
        $tot_balances = get_balances_batch(
            $account_codes, 
            $_POST['Dimension'], 
            $_POST['Dimension2'], 
            $begin, 
            $_POST['TransToDate'], 
            false, 
            true
        );
    }

    // Store totals for this group
    $Apdeb = $pdeb;
    $Apcre = $pcre;
    $Acdeb = $cdeb;
    $Accre = $ccre;
    $Atdeb = $tdeb;
    $Atcre = $tcre;
    $Apbal = $pbal;
    $Acbal = $cbal;
    $Atbal = $tbal;

    // Now display each account using pre-loaded balances
    foreach ($accounts_array as $account) {
        $account_code = $account["account_code"];
        
        // Get balances from batch arrays (already loaded!)
        $prev = isset($prev_balances[$account_code]) ? $prev_balances[$account_code] : array('debit' => 0, 'credit' => 0, 'balance' => 0);
        $curr = isset($curr_balances[$account_code]) ? $curr_balances[$account_code] : array('debit' => 0, 'credit' => 0, 'balance' => 0);
        $tot = isset($tot_balances[$account_code]) ? $tot_balances[$account_code] : array('debit' => 0, 'credit' => 0, 'balance' => 0);
        
        // Calculate offset if clearing opening balance
        $offset = 0;
        if (@$SysPrefs->clear_trial_balance_opening && isset($open_balances[$account_code])) {
            $open = $open_balances[$account_code];
            $offset = min($open['debit'], $open['credit']);
        }

        // Skip if all zeros and NoZero is checked
        if (check_value("NoZero") && !$prev['balance'] && !$curr['balance'] && !$tot['balance'])
            continue;

        // Print type header if not yet printed
        if (!$printtitle) {
            if (!check_value('GroupTotalOnly')) {
                start_row("class='inquirybg' style='font-weight:bold'");
                label_cell(_("Group") . " - " . $type . " - " . $typename, "colspan=8");
                end_row();
            }
            $printtitle = 1;
        }

        if (!check_value('GroupTotalOnly')) {
            alt_table_row_color($k);

            $url = "<a href='$path_to_root/gl/inquiry/gl_account_inquiry.php?TransFromDate=" . $_POST["TransFromDate"] . "&TransToDate=" . $_POST["TransToDate"] . "&account=" . $account["account_code"] . "&Dimension=" . $_POST["Dimension"] . "&Dimension2=" . $_POST["Dimension2"] . "'>" . $account["account_code"] . "</a>";

            label_cell($url);
            label_cell($account["account_name"]);
        }
        
        if (check_value('Balance')) {
            if (!check_value('GroupTotalOnly')) {
                display_debit_or_credit_cells($prev['balance']);
                display_debit_or_credit_cells($curr['balance']);
                display_debit_or_credit_cells($tot['balance']);
            }
        } else {
            if (!check_value('GroupTotalOnly')) {
                amount_cell($prev['debit'] - $offset);
                amount_cell($prev['credit'] - $offset);
                amount_cell($curr['debit']);
                amount_cell($curr['credit']);
                amount_cell($tot['debit'] - $offset);
                amount_cell($tot['credit'] - $offset);
            }
            $pdeb += $prev['debit'];
            $pcre += $prev['credit'];
            $cdeb += $curr['debit'];
            $ccre += $curr['credit'];
            $tdeb += $tot['debit'];
            $tcre += $tot['credit'];
        }
        
        $pbal += $prev['balance'];
        $cbal += $curr['balance'];
        $tbal += $tot['balance'];
        end_row();
    }

    // Recursively process sub-types
    $result = get_account_types(false, false, $type);
    while ($accounttype = db_fetch($result)) {
        if (!$printtitle) {
            start_row("class='inquirybg' style='font-weight:bold'");
            label_cell(_("Group") . " - " . $type . " - " . $typename, "colspan=8");
            end_row();
            $printtitle = 1;
        }
        display_trial_balance_optimized($accounttype["id"], $accounttype["name"] . ' (' . $typename . ')');
    }

    // Display totals for this group
    start_row("class='inquirybg' style='font-weight:bold'");
    if (!check_value('GroupTotalOnly'))
        label_cell(_("Total") . " - " . $typename, "colspan=2");
    else
        label_cell(" - " . $typename, "colspan=2");

    if (!check_value('Balance')) {
        amount_cell($pdeb - $Apdeb);
        amount_cell($pcre - $Apcre);
        amount_cell($cdeb - $Acdeb);
        amount_cell($ccre - $Accre);
        amount_cell($tdeb - $Atdeb);
        amount_cell($tcre - $Atcre);
    } else {
        display_debit_or_credit_cells($pbal - $Apbal);
        display_debit_or_credit_cells($cbal - $Acbal);
        display_debit_or_credit_cells($tbal - $Atbal);
    }
    end_row();
}

?>

