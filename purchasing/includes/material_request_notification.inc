<?php
/**********************************************************************
 * Material Request Module - Notification Functions
 * Copyright (C) Monterose ERP System
 ***********************************************************************/

include_once($path_to_root . "/reporting/includes/class.smtp.inc");
include_once($path_to_root . "/purchasing/includes/db/material_request_db.inc");
include_once($path_to_root . "/admin/db/users_db.inc");
include_once($path_to_root . "/admin/db/attachments_db.inc");

/**
 * Send material request notification email
 * 
 * @param int $request_id - The request ID
 * @param string $notification_type - Type: 'submitted', 'approved', 'rejected', 'transferred', 'ordered', 'completed'
 * @return bool - Success or failure
 */
function send_material_request_notification($request_id, $notification_type)
{
    global $path_to_root;
    
    $request = get_material_request($request_id);
    if (!$request) {
        return false;
    }
    
    $recipients = array();
    $subject = '';
    $body = '';
    
    switch ($notification_type) {
        case 'submitted':
            // Notify all users at destination location
            $result = get_users_for_location($request['to_loc']);
            while ($user = db_fetch($result)) {
                if (!empty($user['email'])) {
                    $recipients[] = array(
                        'email' => $user['email'],
                        'name' => $user['real_name']
                    );
                }
            }
            $subject = sprintf(_("New Material Request %s Submitted"), $request['reference']);
            $body = build_submitted_email_body($request);
            break;
            
        case 'approved':
            // Notify the requester
            $requester = get_user($request['requested_by']);
            if ($requester && !empty($requester['email'])) {
                $recipients[] = array(
                    'email' => $requester['email'],
                    'name' => $requester['real_name']
                );
            }
            $subject = sprintf(_("Material Request %s Approved"), $request['reference']);
            $body = build_approved_email_body($request);
            break;
            
        case 'rejected':
            // Notify the requester
            $requester = get_user($request['requested_by']);
            if ($requester && !empty($requester['email'])) {
                $recipients[] = array(
                    'email' => $requester['email'],
                    'name' => $requester['real_name']
                );
            }
            $subject = sprintf(_("Material Request %s Rejected"), $request['reference']);
            $body = build_rejected_email_body($request);
            break;
            
        case 'transferred':
            // Notify the requester
            $requester = get_user($request['requested_by']);
            if ($requester && !empty($requester['email'])) {
                $recipients[] = array(
                    'email' => $requester['email'],
                    'name' => $requester['real_name']
                );
            }
            $subject = sprintf(_("Transfer Created for Material Request %s"), $request['reference']);
            $body = build_transferred_email_body($request);
            break;
            
        case 'ordered':
            // Notify the requester
            $requester = get_user($request['requested_by']);
            if ($requester && !empty($requester['email'])) {
                $recipients[] = array(
                    'email' => $requester['email'],
                    'name' => $requester['real_name']
                );
            }
            $subject = sprintf(_("Purchase Order Created for Material Request %s"), $request['reference']);
            $body = build_ordered_email_body($request);
            break;
            
        case 'completed':
            // Notify the requester
            $requester = get_user($request['requested_by']);
            if ($requester && !empty($requester['email'])) {
                $recipients[] = array(
                    'email' => $requester['email'],
                    'name' => $requester['real_name']
                );
            }
            $subject = sprintf(_("Material Request %s Completed"), $request['reference']);
            $body = build_completed_email_body($request);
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

        // Attach any files uploaded against this Material Request
        $attachments = get_attached_documents(ST_MATERIALREQUEST, $request_id);
        while ($att = db_fetch($attachments)) {
            $file_path = company_path() . '/attachments/' . $att['unique_name'];
            if (file_exists($file_path)) {
                $mailer->add_attachments($file_path, $att['filename']);
            }
        }

        return $mailer->send($subject, $body);
    } catch (Exception $e) {
        // Log error but don't break the flow
        error_log("Material Request Notification Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Build email body for submitted notification
 */
function build_submitted_email_body($request)
{
    $company = get_company_prefs();
    $details = get_material_request_details($request['request_id']);
    
    $items_html = "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse;'>";
    $items_html .= "<tr style='background-color: #f0f0f0;'>";
    $items_html .= "<th>" . _("Item Code") . "</th>";
    $items_html .= "<th>" . _("Description") . "</th>";
    $items_html .= "<th>" . _("Quantity") . "</th>";
    $items_html .= "<th>" . _("Unit") . "</th>";
    $items_html .= "</tr>";
    
    while ($detail = db_fetch($details)) {
        $items_html .= "<tr>";
        $items_html .= "<td>" . htmlspecialchars($detail['stock_id']) . "</td>";
        $items_html .= "<td>" . htmlspecialchars($detail['description']) . "</td>";
        $items_html .= "<td align='right'>" . number_format2($detail['quantity_requested'], 2) . "</td>";
        $items_html .= "<td>" . htmlspecialchars($detail['unit']) . "</td>";
        $items_html .= "</tr>";
    }
    $items_html .= "</table>";
    
    $priority_label = material_request::get_priority_label($request['priority']);
    
    $body = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
        <h2>" . _("New Material Request Submitted") . "</h2>
        
        <p>" . _("A new material request has been submitted and requires your attention.") . "</p>
        
        <table style='margin-bottom: 20px;'>
            <tr><td><strong>" . _("Reference:") . "</strong></td><td>{$request['reference']}</td></tr>
            <tr><td><strong>" . _("From Location:") . "</strong></td><td>{$request['from_loc_name']}</td></tr>
            <tr><td><strong>" . _("To Location:") . "</strong></td><td>{$request['to_loc_name']}</td></tr>
            <tr><td><strong>" . _("Requested By:") . "</strong></td><td>{$request['requested_by_name']}</td></tr>
            <tr><td><strong>" . _("Request Date:") . "</strong></td><td>" . sql2date($request['request_date']) . "</td></tr>
            <tr><td><strong>" . _("Required Date:") . "</strong></td><td>" . ($request['required_date'] ? sql2date($request['required_date']) : '-') . "</td></tr>
            <tr><td><strong>" . _("Priority:") . "</strong></td><td>{$priority_label}</td></tr>
        </table>
        
        <h3>" . _("Requested Items:") . "</h3>
        {$items_html}
        
        " . (!empty($request['memo_']) ? "<p><strong>" . _("Memo:") . "</strong> " . nl2br(htmlspecialchars($request['memo_'])) . "</p>" : "") . "
        
        <p style='margin-top: 20px;'>" . _("Please log in to the system to review and approve/reject this request.") . "</p>
        
        <hr>
        <p style='color: #666; font-size: 12px;'>" . _("This is an automated message from") . " {$company['coy_name']}</p>
    </body>
    </html>";
    
    return $body;
}

/**
 * Build email body for approved notification
 */
function build_approved_email_body($request)
{
    $company = get_company_prefs();
    
    $body = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
        <h2>" . _("Material Request Approved") . "</h2>
        
        <p>" . _("Your material request has been approved.") . "</p>
        
        <table style='margin-bottom: 20px;'>
            <tr><td><strong>" . _("Reference:") . "</strong></td><td>{$request['reference']}</td></tr>
            <tr><td><strong>" . _("From Location:") . "</strong></td><td>{$request['from_loc_name']}</td></tr>
            <tr><td><strong>" . _("To Location:") . "</strong></td><td>{$request['to_loc_name']}</td></tr>
            <tr><td><strong>" . _("Approved By:") . "</strong></td><td>{$request['approved_by_name']}</td></tr>
            <tr><td><strong>" . _("Approved Date:") . "</strong></td><td>" . sql2date(substr($request['approved_date'], 0, 10)) . "</td></tr>
        </table>
        
        <p>" . _("The request is now ready for processing (stock transfer or purchase order creation).") . "</p>
        
        <hr>
        <p style='color: #666; font-size: 12px;'>" . _("This is an automated message from") . " {$company['coy_name']}</p>
    </body>
    </html>";
    
    return $body;
}

/**
 * Build email body for rejected notification
 */
function build_rejected_email_body($request)
{
    $company = get_company_prefs();
    
    $body = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
        <h2 style='color: #c00;'>" . _("Material Request Rejected") . "</h2>
        
        <p>" . _("Your material request has been rejected.") . "</p>
        
        <table style='margin-bottom: 20px;'>
            <tr><td><strong>" . _("Reference:") . "</strong></td><td>{$request['reference']}</td></tr>
            <tr><td><strong>" . _("From Location:") . "</strong></td><td>{$request['from_loc_name']}</td></tr>
            <tr><td><strong>" . _("To Location:") . "</strong></td><td>{$request['to_loc_name']}</td></tr>
            <tr><td><strong>" . _("Rejected By:") . "</strong></td><td>{$request['rejected_by_name']}</td></tr>
            <tr><td><strong>" . _("Rejected Date:") . "</strong></td><td>" . sql2date(substr($request['rejected_date'], 0, 10)) . "</td></tr>
        </table>
        
        <p><strong>" . _("Rejection Reason:") . "</strong></p>
        <p style='background-color: #fff0f0; padding: 10px; border-left: 3px solid #c00;'>" 
        . nl2br(htmlspecialchars($request['rejection_reason'])) . "</p>
        
        <hr>
        <p style='color: #666; font-size: 12px;'>" . _("This is an automated message from") . " {$company['coy_name']}</p>
    </body>
    </html>";
    
    return $body;
}

/**
 * Build email body for transfer created notification
 */
function build_transferred_email_body($request)
{
    $company = get_company_prefs();
    
    $body = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
        <h2>" . _("Stock Transfer Created") . "</h2>
        
        <p>" . _("A stock transfer has been created for your material request.") . "</p>
        
        <table style='margin-bottom: 20px;'>
            <tr><td><strong>" . _("Reference:") . "</strong></td><td>{$request['reference']}</td></tr>
            <tr><td><strong>" . _("From Location:") . "</strong></td><td>{$request['from_loc_name']}</td></tr>
            <tr><td><strong>" . _("To Location:") . "</strong></td><td>{$request['to_loc_name']}</td></tr>
        </table>
        
        <p>" . _("Please log in to the system to view the transfer details.") . "</p>
        
        <hr>
        <p style='color: #666; font-size: 12px;'>" . _("This is an automated message from") . " {$company['coy_name']}</p>
    </body>
    </html>";
    
    return $body;
}

/**
 * Build email body for PO created notification
 */
function build_ordered_email_body($request)
{
    $company = get_company_prefs();
    
    $body = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
        <h2>" . _("Purchase Order Created") . "</h2>
        
        <p>" . _("A purchase order has been created for your material request.") . "</p>
        
        <table style='margin-bottom: 20px;'>
            <tr><td><strong>" . _("Reference:") . "</strong></td><td>{$request['reference']}</td></tr>
            <tr><td><strong>" . _("To Location:") . "</strong></td><td>{$request['to_loc_name']}</td></tr>
        </table>
        
        <p>" . _("Please log in to the system to view the purchase order details.") . "</p>
        
        <hr>
        <p style='color: #666; font-size: 12px;'>" . _("This is an automated message from") . " {$company['coy_name']}</p>
    </body>
    </html>";
    
    return $body;
}

/**
 * Build email body for completed notification
 */
function build_completed_email_body($request)
{
    $company = get_company_prefs();
    
    $body = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
        <h2 style='color: #080;'>" . _("Material Request Completed") . "</h2>
        
        <p>" . _("Your material request has been fully processed and completed.") . "</p>
        
        <table style='margin-bottom: 20px;'>
            <tr><td><strong>" . _("Reference:") . "</strong></td><td>{$request['reference']}</td></tr>
            <tr><td><strong>" . _("From Location:") . "</strong></td><td>{$request['from_loc_name']}</td></tr>
            <tr><td><strong>" . _("To Location:") . "</strong></td><td>{$request['to_loc_name']}</td></tr>
        </table>
        
        <p>" . _("All requested items have been transferred or ordered.") . "</p>
        
        <hr>
        <p style='color: #666; font-size: 12px;'>" . _("This is an automated message from") . " {$company['coy_name']}</p>
    </body>
    </html>";
    
    return $body;
}

