<?php
/**********************************************************************
 * Petty Cash Management Module - UI Helper Functions
 * Copyright (C) Monterose ERP System
 ***********************************************************************/

include_once($path_to_root . "/includes/ui.inc");

//==============================================================================
// STATUS DISPLAY FUNCTIONS
//==============================================================================

/**
 * Get expense status label
 */
function get_expense_status_label($status)
{
    $statuses = array(
        0 => _("Draft"),
        1 => _("Submitted"),
        2 => _("Approved"),
        3 => _("Rejected")
    );
    return isset($statuses[$status]) ? $statuses[$status] : _("Unknown");
}

/**
 * Get expense status color class
 */
function get_expense_status_color($status)
{
    $colors = array(
        0 => 'infotext',      // Draft - gray
        1 => 'currentfg',     // Submitted - blue
        2 => 'stockmankofg',  // Approved - green
        3 => 'redfg'          // Rejected - red
    );
    return isset($colors[$status]) ? $colors[$status] : 'infotext';
}

/**
 * Display expense status with color
 */
function display_expense_status($status)
{
    $label = get_expense_status_label($status);
    $color = get_expense_status_color($status);
    return "<span class='$color'><b>$label</b></span>";
}

//==============================================================================
// DROPDOWN LIST FUNCTIONS
//==============================================================================

/**
 * Petty cash accounts dropdown list
 */
function petty_cash_accounts_list($name, $selected_id = null, $all_option = false, 
                                   $submit_on_change = false, $show_inactive = false)
{
    $sql = "SELECT pca.id, CONCAT(l.location_name, ' - ', pca.pc_name) as name
            FROM ".TB_PREF."petty_cash_accounts pca
            JOIN ".TB_PREF."locations l ON pca.loc_code = l.loc_code";
    
    if (!$show_inactive) {
        $sql .= " WHERE pca.inactive = 0 AND l.inactive = 0";
    }
    $sql .= " ORDER BY l.location_name";
    
    return combo_input($name, $selected_id, $sql, 'id', 'name',
        array(
            'spec_option' => $all_option ? _("All Accounts") : false,
            'spec_id' => '',
            'select_submit' => $submit_on_change,
            'order' => false
        ));
}

function petty_cash_accounts_list_cells($label, $name, $selected_id = null, 
                                         $all_option = false, $submit_on_change = false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
    echo "<td>";
    echo petty_cash_accounts_list($name, $selected_id, $all_option, $submit_on_change);
    echo "</td>\n";
}

function petty_cash_accounts_list_row($label, $name, $selected_id = null, 
                                       $all_option = false, $submit_on_change = false)
{
    echo "<tr><td class='label'>$label</td>";
    petty_cash_accounts_list_cells(null, $name, $selected_id, $all_option, $submit_on_change);
    echo "</tr>\n";
}

/**
 * Petty cash locations dropdown (locations with PC accounts)
 */
function petty_cash_locations_list($name, $selected_id = null, $all_option = false, 
                                    $submit_on_change = false)
{
    $sql = "SELECT l.loc_code, CONCAT(l.location_name, ' (', pca.pc_name, ')') as name
            FROM ".TB_PREF."locations l
            JOIN ".TB_PREF."petty_cash_accounts pca ON pca.loc_code = l.loc_code
            WHERE l.inactive = 0 AND pca.inactive = 0
            ORDER BY l.location_name";
    
    return combo_input($name, $selected_id, $sql, 'loc_code', 'name',
        array(
            'spec_option' => $all_option ? _("All Locations") : _("-- Select Branch --"),
            'spec_id' => '',
            'select_submit' => $submit_on_change,
            'order' => false
        ));
}

function petty_cash_locations_list_cells($label, $name, $selected_id = null, 
                                          $all_option = false, $submit_on_change = false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
    echo "<td>";
    echo petty_cash_locations_list($name, $selected_id, $all_option, $submit_on_change);
    echo "</td>\n";
}

function petty_cash_locations_list_row($label, $name, $selected_id = null, 
                                        $all_option = false, $submit_on_change = false)
{
    echo "<tr><td class='label'>$label</td>";
    petty_cash_locations_list_cells(null, $name, $selected_id, $all_option, $submit_on_change);
    echo "</tr>\n";
}

/**
 * User's accessible petty cash locations dropdown
 */
function user_petty_cash_locations_list($name, $selected_id = null, $submit_on_change = false, 
                                         $user_id = 0)
{
    if ($user_id == 0) {
        $user_id = $_SESSION['wa_current_user']->user;
    }
    
    // Check if user has approve access (can see all)
    if ($_SESSION['wa_current_user']->can_access('SA_PETTYCASH_APPROVE')) {
        return petty_cash_locations_list($name, $selected_id, false, $submit_on_change);
    }
    
    // Get user's role
    $sql = "SELECT role_id FROM ".TB_PREF."users WHERE id = ".db_escape($user_id);
    $result = db_query($sql, "Could not get user role");
    $user = db_fetch($result);
    
    if (!$user) {
        return "<select name='$name'><option value=''>" . _("No access") . "</option></select>";
    }
    
    $role_id = $user['role_id'];
    
    $sql = "SELECT DISTINCT l.loc_code, CONCAT(l.location_name, ' (', pca.pc_name, ')') as name
            FROM ".TB_PREF."approval_loc_setup als
            JOIN ".TB_PREF."locations l ON l.loc_code = als.loc_code
            JOIN ".TB_PREF."petty_cash_accounts pca ON pca.loc_code = l.loc_code
            WHERE als.role_id = ".db_escape($role_id)."
            AND l.inactive = 0
            AND pca.inactive = 0
            ORDER BY l.location_name";
    
    return combo_input($name, $selected_id, $sql, 'loc_code', 'name',
        array(
            'spec_option' => _("-- Select Branch --"),
            'spec_id' => '',
            'select_submit' => $submit_on_change,
            'order' => false
        ));
}

function user_petty_cash_locations_list_cells($label, $name, $selected_id = null, 
                                               $submit_on_change = false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
    echo "<td>";
    echo user_petty_cash_locations_list($name, $selected_id, $submit_on_change);
    echo "</td>\n";
}

function user_petty_cash_locations_list_row($label, $name, $selected_id = null, 
                                             $submit_on_change = false)
{
    echo "<tr><td class='label'>$label</td>";
    user_petty_cash_locations_list_cells(null, $name, $selected_id, $submit_on_change);
    echo "</tr>\n";
}

/**
 * Expense status dropdown
 */
function expense_status_list($name, $selected_id = null, $all_option = true, 
                              $submit_on_change = false)
{
    $statuses = array(
        0 => _("Draft"),
        1 => _("Submitted"),
        2 => _("Approved"),
        3 => _("Rejected")
    );
    
    return array_selector($name, $selected_id, $statuses,
        array(
            'spec_option' => $all_option ? _("All Statuses") : false,
            'spec_id' => -1,
            'select_submit' => $submit_on_change,
            'order' => false
        ));
}

function expense_status_list_cells($label, $name, $selected_id = null, 
                                    $all_option = true, $submit_on_change = false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
    echo "<td>";
    echo expense_status_list($name, $selected_id, $all_option, $submit_on_change);
    echo "</td>\n";
}

function expense_status_list_row($label, $name, $selected_id = null, 
                                  $all_option = true, $submit_on_change = false)
{
    echo "<tr><td class='label'>$label</td>";
    expense_status_list_cells(null, $name, $selected_id, $all_option, $submit_on_change);
    echo "</tr>\n";
}

/**
 * Tax types dropdown for petty cash
 */
function pc_tax_types_list($name, $selected_id = null, $none_option = true, 
                            $submit_on_change = false)
{
    $sql = "SELECT id, CONCAT(name, ' (', rate, '%)') as name
            FROM ".TB_PREF."tax_types
            WHERE inactive = 0
            ORDER BY name";
    
    return combo_input($name, $selected_id, $sql, 'id', 'name',
        array(
            'spec_option' => $none_option ? _("No Tax") : false,
            'spec_id' => '',
            'select_submit' => $submit_on_change,
            'order' => false
        ));
}

function pc_tax_types_list_cells($label, $name, $selected_id = null, 
                                  $none_option = true, $submit_on_change = false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
    echo "<td>";
    echo pc_tax_types_list($name, $selected_id, $none_option, $submit_on_change);
    echo "</td>\n";
}

function pc_tax_types_list_row($label, $name, $selected_id = null, 
                                $none_option = true, $submit_on_change = false)
{
    echo "<tr><td class='label'>$label</td>";
    pc_tax_types_list_cells(null, $name, $selected_id, $none_option, $submit_on_change);
    echo "</tr>\n";
}

//==============================================================================
// DISPLAY HELPER FUNCTIONS
//==============================================================================

/**
 * Display petty cash balance for a location
 */
function display_petty_cash_balance($loc_code, $date = null)
{
    include_once($GLOBALS['path_to_root'] . "/gl/pettycash/includes/db/pettycash_db.inc");
    
    $balance = get_petty_cash_balance($loc_code, $date);
    $formatted = price_format($balance);
    
    if ($balance < 0) {
        return "<span class='redfg'><b>$formatted</b></span>";
    } elseif ($balance == 0) {
        return "<span class='infotext'>$formatted</span>";
    } else {
        return "<span class='stockmankofg'>$formatted</span>";
    }
}

/**
 * Display amount with color based on value
 */
function display_amount_colored($amount)
{
    $formatted = price_format($amount);
    
    if ($amount < 0) {
        return "<span class='redfg'>$formatted</span>";
    } elseif ($amount == 0) {
        return "<span class='infotext'>$formatted</span>";
    } else {
        return $formatted;
    }
}

/**
 * Display date with formatting
 */
function display_date_formatted($date)
{
    if (empty($date) || $date == '0000-00-00') {
        return "-";
    }
    return sql2date($date);
}

//==============================================================================
// GL ACCOUNT SELECTION HELPERS
//==============================================================================

/**
 * Expense GL accounts dropdown (accounts suitable for expense posting)
 */
function expense_gl_accounts_list($name, $selected_id = null, $submit_on_change = false)
{
    $sql = "SELECT cm.account_code, CONCAT(cm.account_code, ' - ', cm.account_name) as name
            FROM ".TB_PREF."chart_master cm
            JOIN ".TB_PREF."chart_types ct ON cm.account_type = ct.id
            JOIN ".TB_PREF."chart_class cc ON ct.class_id = cc.cid
            WHERE cc.ctype = 6
            AND cm.inactive = 0
            ORDER BY cm.account_code";
    
    return combo_input($name, $selected_id, $sql, 'account_code', 'name',
        array(
            'select_submit' => $submit_on_change,
            'search_box' => true,
            'size' => 35
        ));
}

function expense_gl_accounts_list_cells($label, $name, $selected_id = null, 
                                         $submit_on_change = false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
    echo "<td>";
    echo expense_gl_accounts_list($name, $selected_id, $submit_on_change);
    echo "</td>\n";
}

function expense_gl_accounts_list_row($label, $name, $selected_id = null, 
                                       $submit_on_change = false)
{
    echo "<tr><td class='label'>$label</td>";
    expense_gl_accounts_list_cells(null, $name, $selected_id, $submit_on_change);
    echo "</tr>\n";
}

/**
 * Asset GL accounts dropdown (for petty cash accounts - current assets)
 */
function asset_gl_accounts_list($name, $selected_id = null, $submit_on_change = false)
{
    $sql = "SELECT cm.account_code, CONCAT(cm.account_code, ' - ', cm.account_name) as name
            FROM ".TB_PREF."chart_master cm
            JOIN ".TB_PREF."chart_types ct ON cm.account_type = ct.id
            JOIN ".TB_PREF."chart_class cc ON ct.class_id = cc.cid
            WHERE cc.ctype = 1
            AND cm.inactive = 0
            ORDER BY cm.account_code";
    
    return combo_input($name, $selected_id, $sql, 'account_code', 'name',
        array(
            'select_submit' => $submit_on_change,
            'search_box' => true,
            'size' => 35
        ));
}

function asset_gl_accounts_list_cells($label, $name, $selected_id = null, 
                                       $submit_on_change = false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
    echo "<td>";
    echo asset_gl_accounts_list($name, $selected_id, $submit_on_change);
    echo "</td>\n";
}

function asset_gl_accounts_list_row($label, $name, $selected_id = null, 
                                     $submit_on_change = false)
{
    echo "<tr><td class='label'>$label</td>";
    asset_gl_accounts_list_cells(null, $name, $selected_id, $submit_on_change);
    echo "</tr>\n";
}

//==============================================================================
// BANK ACCOUNT HELPERS
//==============================================================================

/**
 * Cash bank accounts dropdown (for issuing petty cash)
 */
function cash_bank_accounts_list($name, $selected_id = null, $submit_on_change = false)
{
    $sql = "SELECT ba.id, CONCAT(ba.bank_account_name, ' (', ba.bank_curr_code, ')') as name
            FROM ".TB_PREF."bank_accounts ba
            WHERE ba.inactive = 0
            ORDER BY ba.bank_account_name";
    
    return combo_input($name, $selected_id, $sql, 'id', 'name',
        array(
            'select_submit' => $submit_on_change,
            'order' => false
        ));
}

function cash_bank_accounts_list_cells($label, $name, $selected_id = null, 
                                        $submit_on_change = false)
{
    if ($label != null)
        echo "<td>$label</td>\n";
    echo "<td>";
    echo cash_bank_accounts_list($name, $selected_id, $submit_on_change);
    echo "</td>\n";
}

function cash_bank_accounts_list_row($label, $name, $selected_id = null, 
                                      $submit_on_change = false)
{
    echo "<tr><td class='label'>$label</td>";
    cash_bank_accounts_list_cells(null, $name, $selected_id, $submit_on_change);
    echo "</tr>\n";
}

//==============================================================================
// VIEW LINK HELPERS
//==============================================================================

/**
 * Get link to view petty cash issuance (popup window)
 */
function get_pc_issuance_view_link($issuance_id, $reference)
{
    global $path_to_root;
    $url = $path_to_root . "/gl/pettycash/view/view_issuance.php?issuance_id=$issuance_id&popup=1";
    return "<a target='_blank' href='$url' onclick=\"javascript:openWindow(this.href,this.target); return false;\">$reference</a>";
}
/**
 * Get link to view petty cash expense (popup window)
 */
function get_pc_expense_view_link($expense_id, $reference)
{
    global $path_to_root;
    $url = $path_to_root . "/gl/pettycash/view/view_expense.php?expense_id=$expense_id&popup=1";
    return "<a target='_blank' href='$url' onclick=\"javascript:openWindow(this.href,this.target); return false;\">$reference</a>";
}

/**
 * Get link to edit petty cash expense
 */
function get_pc_expense_edit_link($expense_id)
{
    return "<a href='" . $GLOBALS['path_to_root'] . 
           "/gl/pettycash/pc_expense_entry.php?expense_id=$expense_id'>" . _("Edit") . "</a>";
}

//==============================================================================
// VALIDATION HELPERS
//==============================================================================

/**
 * Check if user can edit an expense
 */
function can_edit_expense($expense)
{
    if ($expense['status'] != 0) {
        return false;
    }
    
    if ($expense['entered_by'] != $_SESSION['wa_current_user']->user && 
        !$_SESSION['wa_current_user']->can_access('SA_PETTYCASH_APPROVE')) {
        return false;
    }
    
    return true;
}

/**
 * Check if user can delete an expense
 */
function can_delete_expense($expense)
{
    if ($expense['status'] != 0) {
        return false;
    }
    
    if (!$_SESSION['wa_current_user']->can_access('SA_PETTYCASH_APPROVE')) {
        if ($expense['entered_by'] != $_SESSION['wa_current_user']->user) {
            return false;
        }
    }
    
    return true;
}

/**
 * Check if user can approve an expense
 */
function can_approve_expense($expense)
{
    if ($expense['status'] != 1) {
        return false;
    }
    
    return $_SESSION['wa_current_user']->can_access('SA_PETTYCASH_APPROVE');
}

//==============================================================================
// LOCATIONS WITHOUT PETTY CASH DROPDOWN
//==============================================================================

/**
 * Locations without petty cash accounts dropdown (for setup)
 */
function locations_without_pc_list($name, $selected_id = null, $submit_on_change = false, 
                                    $exclude_id = 0)
{
    $sql = "SELECT l.loc_code, l.location_name
            FROM ".TB_PREF."locations l
            LEFT JOIN ".TB_PREF."petty_cash_accounts pca ON pca.loc_code = l.loc_code";
    
    if ($exclude_id > 0) {
        $sql .= " AND pca.id != ".db_escape($exclude_id);
    }
    
    $sql .= " WHERE l.inactive = 0
              AND l.fixed_asset = 0
              AND pca.id IS NULL
              ORDER BY l.location_name";
    
    return combo_input($name, $selected_id, $sql, 'loc_code', 'location_name',
        array(
            'select_submit' => $submit_on_change,
            'order' => false
        ));
}

function locations_without_pc_list_cells($label, $name, $selected_id = null, 
                                          $submit_on_change = false, $exclude_id = 0)
{
    if ($label != null)
        echo "<td>$label</td>\n";
    echo "<td>";
    echo locations_without_pc_list($name, $selected_id, $submit_on_change, $exclude_id);
    echo "</td>\n";
}

function locations_without_pc_list_row($label, $name, $selected_id = null, 
                                        $submit_on_change = false, $exclude_id = 0)
{
    echo "<tr><td class='label'>$label</td>";
    locations_without_pc_list_cells(null, $name, $selected_id, $submit_on_change, $exclude_id);
    echo "</tr>\n";
}

/**
 * All locations dropdown for editing (includes the currently selected one)
 */
function all_locations_for_edit_list($name, $selected_id = null, $current_loc_code = '', 
                                      $submit_on_change = false)
{
    $sql = "SELECT l.loc_code, l.location_name
            FROM ".TB_PREF."locations l
            LEFT JOIN ".TB_PREF."petty_cash_accounts pca ON pca.loc_code = l.loc_code
            WHERE l.inactive = 0
            AND l.fixed_asset = 0
            AND (pca.id IS NULL OR l.loc_code = ".db_escape($current_loc_code).")
            ORDER BY l.location_name";
    
    return combo_input($name, $selected_id, $sql, 'loc_code', 'location_name',
        array(
            'select_submit' => $submit_on_change,
            'order' => false
        ));
}

//-----------------------------------------------------------------------------------
// Email utility functions
//-----------------------------------------------------------------------------------

/**
 * Send mail using SMTP for petty cash notifications
 * 
 * @param string $to_email Recipient email address
 * @param string $subject Email subject
 * @param string $message Email body (can be plain text or HTML)
 * @param string $to_name Optional recipient name
 * @return bool True on success, false on failure
 */
function send_mail($to_email, $subject, $message, $to_name = '')
{
    global $path_to_root;

    if (empty($to_email)) {
        return false;
    }

    include_once($path_to_root . "/reporting/includes/class.smtp.inc");

    try {
        // Check if message contains HTML
        $is_html = (stripos($message, '<html') !== false || stripos($message, '<body') !== false);
        
        $mail = new SmtpMailer($is_html);
        $mail->add_to_address($to_email, $to_name);
        
        // Get company info for reply address
        $company = get_company_prefs();
        if (!empty($company['email'])) {
            $mail->add_reply_address($company['email'], $company['coy_name']);
        }
        
        return $mail->send($subject, $message);
    } catch (Exception $e) {
        // Log error but don't break the transaction
        error_log("Petty Cash Email Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Build HTML email body for petty cash notifications
 * 
 * @param string $title Email title/heading
 * @param string $intro Introduction text
 * @param array $details Key-value pairs for the details table
 * @param string $footer Optional footer text
 * @return string HTML email body
 */
function build_petty_cash_email($title, $intro, $details, $footer = '')
{
    $company = get_company_prefs();
    
    $body = "<html><body style='font-family: Arial, sans-serif;'>";
    $body .= "<h2 style='color: #333;'>" . $title . "</h2>";
    $body .= "<p>" . $intro . "</p>";
    $body .= "<table border='1' cellpadding='8' cellspacing='0' style='border-collapse: collapse; margin: 15px 0;'>";
    
    foreach ($details as $label => $value) {
        $body .= "<tr>";
        $body .= "<td style='background-color: #f5f5f5; font-weight: bold; width: 150px;'>" . $label . "</td>";
        $body .= "<td>" . $value . "</td>";
        $body .= "</tr>";
    }
    
    $body .= "</table>";
    
    if (!empty($footer)) {
        $body .= "<p>" . $footer . "</p>";
    }
    
    $body .= "<p style='color: #666; font-size: 12px; margin-top: 20px;'>";
    $body .= _("This is an automated message from") . " " . $company['coy_name'];
    $body .= "</p>";
    $body .= "</body></html>";
    
    return $body;
}
