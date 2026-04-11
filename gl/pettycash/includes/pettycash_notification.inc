<?php
/**********************************************************************
 * Petty Cash Management Module - Notification Functions
 * Copyright (C) Monterose ERP System
 ***********************************************************************/

include_once($path_to_root . "/reporting/includes/class.smtp.inc");
include_once($path_to_root . "/gl/pettycash/includes/db/pettycash_db.inc");
include_once($path_to_root . "/admin/db/users_db.inc");
include_once($path_to_root . "/admin/db/attachments_db.inc");

/**
 * Send petty cash expense notification email
 * 
 * @param int $expense_id - The expense ID
 * @param string $notification_type - Type: 'submitted', 'approved', 'rejected'
 * @return bool - Success or failure
 */
function send_petty_cash_expense_notification($expense_id, $notification_type)
{
    global $path_to_root;
    
    $expense = get_petty_cash_expense($expense_id);
    if (!$expense) {
        return false;
    }
    
    $pc_account = get_petty_cash_account_by_location($expense['loc_code']);
    
    $recipients = array();
    $subject = '';
    $body = '';
    
    switch ($notification_type) {
        case 'submitted':
            // Notify all users with SA_PETTYCASH_APPROVE permission
            $approvers = get_petty_cash_approver_emails();
            while ($user = db_fetch($approvers)) {
                if (!empty($user['email'])) {
                    $recipients[] = array(
                        'email' => $user['email'],
                        'name' => $user['real_name']
                    );
                }
            }
            $subject = sprintf(_("Petty Cash Expense %s Submitted for Approval"), $expense['reference']);
            $body = build_pc_submitted_email_body($expense, $pc_account);
            break;
            
        case 'approved':
            // Notify the submitter
            $submitter = get_user($expense['entered_by']);
            if ($submitter && !empty($submitter['email'])) {
                $recipients[] = array(
                    'email' => $submitter['email'],
                    'name' => $submitter['real_name']
                );
            }
            $subject = sprintf(_("Petty Cash Expense %s Approved"), $expense['reference']);
            $body = build_pc_approved_email_body($expense, $pc_account);
            break;
            
        case 'rejected':
            // Notify the submitter
            $submitter = get_user($expense['entered_by']);
            if ($submitter && !empty($submitter['email'])) {
                $recipients[] = array(
                    'email' => $submitter['email'],
                    'name' => $submitter['real_name']
                );
            }
            $subject = sprintf(_("Petty Cash Expense %s Rejected"), $expense['reference']);
            $body = build_pc_rejected_email_body($expense, $pc_account);
            break;
            
        default:
            return false;
    }
    
    // Send emails
    if (empty($recipients)) {
        return false;
    }
    
    try {
        $mailer = new SmtpMailer(true);
        
        foreach ($recipients as $recipient) {
            $mailer->add_to_address($recipient['email'], $recipient['name']);
        }
        
        // Attach any files uploaded against this Petty Cash Expense
        $attachments = get_attached_documents(ST_PETTYCASH_EXPENSE, $expense_id);
        while ($att = db_fetch($attachments)) {
            $file_path = company_path() . '/attachments/' . $att['unique_name'];
            if (file_exists($file_path)) {
                $mailer->add_attachments($file_path, $att['filename']);
            }
        }
        
        return $mailer->send($subject, $body);
    } catch (Exception $e) {
        // Log error but don't break the flow
        error_log("Petty Cash Notification Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Send petty cash issuance notification email
 * 
 * @param int $issuance_id - The issuance ID
 * @return bool - Success or failure
 */
function send_petty_cash_issuance_notification($issuance_id)
{
    global $path_to_root;
    
    $issuance = get_petty_cash_issuance($issuance_id);
    if (!$issuance) {
        return false;
    }
    
    $pc_account = get_petty_cash_account_by_location($issuance['loc_code']);
    
    $recipients = array();
    
    // Notify all users at the destination location
    $result = get_users_for_pc_location($issuance['loc_code']);
    while ($user = db_fetch($result)) {
        if (!empty($user['email'])) {
            $recipients[] = array(
                'email' => $user['email'],
                'name' => $user['real_name']
            );
        }
    }
    
    if (empty($recipients)) {
        return false;
    }
    
    $subject = sprintf(_("Petty Cash Issuance %s - Funds Added"), $issuance['reference']);
    $body = build_pc_issuance_email_body($issuance, $pc_account);
    
    try {
        $mailer = new SmtpMailer(true);
        
        foreach ($recipients as $recipient) {
            $mailer->add_to_address($recipient['email'], $recipient['name']);
        }
        
        return $mailer->send($subject, $body);
    } catch (Exception $e) {
        error_log("Petty Cash Issuance Notification Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get users with petty cash approval permission
 */
function get_petty_cash_approver_emails()
{
    // Get users who have access to SA_PETTYCASH_APPROVE
    $sql = "SELECT DISTINCT u.id, u.user_id, u.real_name, u.email
            FROM " . TB_PREF . "users u
            JOIN " . TB_PREF . "security_roles r ON u.role_id = r.id
            WHERE u.inactive = 0 
            AND u.email IS NOT NULL 
            AND u.email != ''
            AND (r.sections LIKE '%81%' OR r.areas LIKE '%8133%')
            ORDER BY u.real_name";
    return db_query($sql, "Could not get approvers");
}

/**
 * Get users for a specific location (for petty cash)
 */
function get_users_for_pc_location($loc_code)
{
    $sql = "SELECT DISTINCT u.id, u.user_id, u.real_name, u.email
            FROM " . TB_PREF . "users u
            JOIN " . TB_PREF . "approval_loc_setup als ON u.role_id = als.role_id
            WHERE als.loc_code = " . db_escape($loc_code) . "
            AND u.inactive = 0
            AND u.email IS NOT NULL
            AND u.email != ''
            ORDER BY u.real_name";
    return db_query($sql, "Could not get location users");
}

/**
 * Build email body for submitted notification
 */
function build_pc_submitted_email_body($expense, $pc_account)
{
    $company = get_company_pref('coy_name');
    $submitter = get_user($expense['entered_by']);
    $total = $expense['total_amount'] + $expense['total_tax'];
    
    $body = "<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #2c3e50; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; background: #f9f9f9; }
        .details { background: white; padding: 15px; margin: 15px 0; border-left: 4px solid #3498db; }
        .amount { font-size: 24px; color: #e74c3c; font-weight: bold; }
        .footer { padding: 15px; text-align: center; font-size: 12px; color: #777; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 8px; border-bottom: 1px solid #eee; }
        .label { font-weight: bold; width: 40%; }
        .btn { display: inline-block; padding: 10px 20px; background: #3498db; color: white; 
               text-decoration: none; border-radius: 5px; margin-top: 15px; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h2>" . _("Petty Cash Expense Submitted") . "</h2>
        </div>
        <div class='content'>
            <p>" . sprintf(_("A new petty cash expense has been submitted for approval from %s."), 
                          $pc_account['pc_name']) . "</p>
            
            <div class='details'>
                <table>
                    <tr><td class='label'>" . _("Reference:") . "</td><td>" . $expense['reference'] . "</td></tr>
                    <tr><td class='label'>" . _("Branch:") . "</td><td>" . $pc_account['location_name'] . "</td></tr>
                    <tr><td class='label'>" . _("Date:") . "</td><td>" . sql2date($expense['expense_date']) . "</td></tr>
                    <tr><td class='label'>" . _("Submitted By:") . "</td><td>" . $submitter['real_name'] . "</td></tr>
                    <tr><td class='label'>" . _("Net Amount:") . "</td><td>" . price_format($expense['total_amount']) . "</td></tr>
                    <tr><td class='label'>" . _("Tax Amount:") . "</td><td>" . price_format($expense['total_tax']) . "</td></tr>
                    <tr><td class='label'>" . _("Total Amount:") . "</td><td class='amount'>" . price_format($total) . "</td></tr>
                </table>
            </div>";
    
    if (!empty($expense['memo_'])) {
        $body .= "<p><strong>" . _("Memo:") . "</strong> " . nl2br(htmlspecialchars($expense['memo_'])) . "</p>";
    }
    
    // Add expense items
    $body .= "<h3>" . _("Expense Items:") . "</h3>
              <table style='background:white;'>
                <tr style='background:#3498db;color:white;'>
                    <th style='padding:10px;text-align:left;'>" . _("Description") . "</th>
                    <th style='padding:10px;text-align:right;'>" . _("Amount") . "</th>
                    <th style='padding:10px;text-align:right;'>" . _("Tax") . "</th>
                </tr>";
    
    $details = get_petty_cash_expense_details($expense['expense_id']);
    while ($detail = db_fetch($details)) {
        $body .= "<tr>
                    <td style='padding:10px;'>" . htmlspecialchars($detail['description']) . "</td>
                    <td style='padding:10px;text-align:right;'>" . price_format($detail['amount']) . "</td>
                    <td style='padding:10px;text-align:right;'>" . price_format($detail['tax_amount']) . "</td>
                  </tr>";
    }
    $body .= "</table>";
    
    $body .= "</div>
        <div class='footer'>
            <p>" . $company . " - " . _("Petty Cash Management System") . "</p>
        </div>
    </div>
</body>
</html>";
    
    return $body;
}

/**
 * Build email body for approved notification
 */
function build_pc_approved_email_body($expense, $pc_account)
{
    $company = get_company_pref('coy_name');
    $approver = get_user($expense['approved_by']);
    $total = $expense['total_amount'] + $expense['total_tax'];
    
    $body = "<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #27ae60; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; background: #f9f9f9; }
        .details { background: white; padding: 15px; margin: 15px 0; border-left: 4px solid #27ae60; }
        .amount { font-size: 24px; color: #27ae60; font-weight: bold; }
        .footer { padding: 15px; text-align: center; font-size: 12px; color: #777; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 8px; border-bottom: 1px solid #eee; }
        .label { font-weight: bold; width: 40%; }
        .status { display: inline-block; padding: 5px 15px; background: #27ae60; color: white; 
                  border-radius: 20px; font-weight: bold; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h2>" . _("Petty Cash Expense Approved") . "</h2>
        </div>
        <div class='content'>
            <p style='text-align:center;'><span class='status'>" . _("APPROVED") . "</span></p>
            <p>" . sprintf(_("Your petty cash expense %s has been approved."), $expense['reference']) . "</p>
            
            <div class='details'>
                <table>
                    <tr><td class='label'>" . _("Reference:") . "</td><td>" . $expense['reference'] . "</td></tr>
                    <tr><td class='label'>" . _("Branch:") . "</td><td>" . $pc_account['location_name'] . "</td></tr>
                    <tr><td class='label'>" . _("Date:") . "</td><td>" . sql2date($expense['expense_date']) . "</td></tr>
                    <tr><td class='label'>" . _("Approved By:") . "</td><td>" . ($approver ? $approver['real_name'] : '-') . "</td></tr>
                    <tr><td class='label'>" . _("Approved On:") . "</td><td>" . sql2date($expense['approved_date']) . "</td></tr>
                    <tr><td class='label'>" . _("Total Amount:") . "</td><td class='amount'>" . price_format($total) . "</td></tr>
                </table>
            </div>
            
            <p>" . _("The GL posting has been completed and the petty cash balance has been updated.") . "</p>
        </div>
        <div class='footer'>
            <p>" . $company . " - " . _("Petty Cash Management System") . "</p>
        </div>
    </div>
</body>
</html>";
    
    return $body;
}

/**
 * Build email body for rejected notification
 */
function build_pc_rejected_email_body($expense, $pc_account)
{
    $company = get_company_pref('coy_name');
    $rejector = get_user($expense['rejected_by']);
    $total = $expense['total_amount'] + $expense['total_tax'];
    
    $body = "<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #e74c3c; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; background: #f9f9f9; }
        .details { background: white; padding: 15px; margin: 15px 0; border-left: 4px solid #e74c3c; }
        .reason { background: #fff3cd; padding: 15px; margin: 15px 0; border-left: 4px solid #ffc107; }
        .footer { padding: 15px; text-align: center; font-size: 12px; color: #777; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 8px; border-bottom: 1px solid #eee; }
        .label { font-weight: bold; width: 40%; }
        .status { display: inline-block; padding: 5px 15px; background: #e74c3c; color: white; 
                  border-radius: 20px; font-weight: bold; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h2>" . _("Petty Cash Expense Rejected") . "</h2>
        </div>
        <div class='content'>
            <p style='text-align:center;'><span class='status'>" . _("REJECTED") . "</span></p>
            <p>" . sprintf(_("Your petty cash expense %s has been rejected."), $expense['reference']) . "</p>
            
            <div class='details'>
                <table>
                    <tr><td class='label'>" . _("Reference:") . "</td><td>" . $expense['reference'] . "</td></tr>
                    <tr><td class='label'>" . _("Branch:") . "</td><td>" . $pc_account['location_name'] . "</td></tr>
                    <tr><td class='label'>" . _("Date:") . "</td><td>" . sql2date($expense['expense_date']) . "</td></tr>
                    <tr><td class='label'>" . _("Rejected By:") . "</td><td>" . ($rejector ? $rejector['real_name'] : '-') . "</td></tr>
                    <tr><td class='label'>" . _("Rejected On:") . "</td><td>" . sql2date($expense['rejected_date']) . "</td></tr>
                    <tr><td class='label'>" . _("Total Amount:") . "</td><td>" . price_format($total) . "</td></tr>
                </table>
            </div>";
    
    if (!empty($expense['rejection_reason'])) {
        $body .= "<div class='reason'>
                    <strong>" . _("Rejection Reason:") . "</strong><br>
                    " . nl2br(htmlspecialchars($expense['rejection_reason'])) . "
                  </div>";
    }
    
    $body .= "<p>" . _("Please review the rejection reason and resubmit if necessary.") . "</p>
        </div>
        <div class='footer'>
            <p>" . $company . " - " . _("Petty Cash Management System") . "</p>
        </div>
    </div>
</body>
</html>";
    
    return $body;
}

/**
 * Build email body for issuance notification
 */
function build_pc_issuance_email_body($issuance, $pc_account)
{
    $company = get_company_pref('coy_name');
    $issuer = get_user($issuance['issued_by']);
    $balance = get_petty_cash_balance($issuance['loc_code']);
    
    $body = "<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #3498db; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; background: #f9f9f9; }
        .details { background: white; padding: 15px; margin: 15px 0; border-left: 4px solid #3498db; }
        .amount { font-size: 24px; color: #27ae60; font-weight: bold; }
        .balance { font-size: 18px; color: #3498db; font-weight: bold; }
        .footer { padding: 15px; text-align: center; font-size: 12px; color: #777; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 8px; border-bottom: 1px solid #eee; }
        .label { font-weight: bold; width: 40%; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h2>" . _("Petty Cash Funds Issued") . "</h2>
        </div>
        <div class='content'>
            <p>" . sprintf(_("Petty cash funds have been issued to %s."), $pc_account['pc_name']) . "</p>
            
            <div class='details'>
                <table>
                    <tr><td class='label'>" . _("Reference:") . "</td><td>" . $issuance['reference'] . "</td></tr>
                    <tr><td class='label'>" . _("Branch:") . "</td><td>" . $pc_account['location_name'] . "</td></tr>
                    <tr><td class='label'>" . _("Date:") . "</td><td>" . sql2date($issuance['issuance_date']) . "</td></tr>
                    <tr><td class='label'>" . _("Issued By:") . "</td><td>" . ($issuer ? $issuer['real_name'] : '-') . "</td></tr>
                    <tr><td class='label'>" . _("Amount Issued:") . "</td><td class='amount'>+" . price_format($issuance['amount']) . "</td></tr>
                    <tr><td class='label'>" . _("Current Balance:") . "</td><td class='balance'>" . price_format($balance) . "</td></tr>
                </table>
            </div>";
    
    if (!empty($issuance['memo_'])) {
        $body .= "<p><strong>" . _("Memo:") . "</strong> " . nl2br(htmlspecialchars($issuance['memo_'])) . "</p>";
    }
    
    $body .= "</div>
        <div class='footer'>
            <p>" . $company . " - " . _("Petty Cash Management System") . "</p>
        </div>
    </div>
</body>
</html>";
    
    return $body;
}
