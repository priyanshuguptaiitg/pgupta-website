<?php
/**
 * Email Notifications System for BitPe
 * Handles sending email notifications for recharge requests and other events
 */

// Ensure APP_NAME / APP_URL / MAIL_* constants are available even when this
// file is loaded without core.php first (require_once makes this a no-op when
// core.php already pulled config.php in).
require_once __DIR__ . '/../config.php';

class EmailNotifications {
    private $from_email;
    private $from_name;
    private $site_name;
    private $base_url;
    private $dataManager;
    
    public function __construct($dataManager = null) {
        $this->from_email = MAIL_FROM;
        $this->from_name = MAIL_FROM_NAME;
        $this->site_name = APP_NAME;
        $this->base_url = APP_URL; // Configured in config.php
        $this->dataManager = $dataManager;
    }
    
    /**
     * Send recharge request notification email
     */
    public function sendRechargeNotification($username, $email, $request_data, $status) {
        $subject = $this->getSubjectByStatus($status);
        $html_body = $this->buildRechargeEmailTemplate($username, $request_data, $status);
        $text_body = $this->buildRechargeEmailText($username, $request_data, $status);
        
        return $this->sendEmail($email, $subject, $html_body, $text_body);
    }
    
    /**
     * Send welcome email for new recharge request submission
     */
    public function sendRechargeSubmissionEmail($username, $email, $request_data) {
        $subject = "Recharge Request Submitted - Request #{$request_data['id']}";
        
        $html_body = $this->buildSubmissionEmailTemplate($username, $request_data);
        $text_body = $this->buildSubmissionEmailText($username, $request_data);
        
        return $this->sendEmail($email, $subject, $html_body, $text_body);
    }
    
    /**
     * Send admin notification for new recharge request
     */
    public function sendAdminRechargeAlert($request_data) {
        // Get admin emails
        $admin_emails = $this->getAdminEmails();
        
        if (empty($admin_emails)) {
            return false;
        }
        
        $subject = "New Recharge Request - #{$request_data['id']} - ₹{$request_data['amount_inr']}";
        $html_body = $this->buildAdminAlertTemplate($request_data);
        $text_body = $this->buildAdminAlertText($request_data);
        
        $success = true;
        foreach ($admin_emails as $admin_email) {
            $result = $this->sendEmail($admin_email, $subject, $html_body, $text_body);
            if (!$result) {
                $success = false;
            }
        }
        
        return $success;
    }
    
    /**
     * Get subject line based on status
     */
    private function getSubjectByStatus($status) {
        $subjects = [
            'approved' => 'Recharge Request Approved - Your Wallet Has Been Credited',
            'rejected' => 'Recharge Request Update - Review Required',
            'cancelled' => 'Recharge Request Cancelled',
            'pending' => 'Recharge Request Received - Under Review'
        ];
        
        return $subjects[$status] ?? 'Recharge Request Update';
    }
    
    /**
     * Build HTML email template for recharge notifications
     */
    private function buildRechargeEmailTemplate($username, $request_data, $status) {
        $status_colors = [
            'approved' => '#4CAF50',
            'rejected' => '#f44336',
            'cancelled' => '#9E9E9E',
            'pending' => '#FF9800'
        ];
        
        $status_icons = [
            'approved' => '✅',
            'rejected' => '❌',
            'cancelled' => '⚪',
            'pending' => '⏳'
        ];
        
        $status_color = $status_colors[$status] ?? '#666';
        $status_icon = $status_icons[$status] ?? '📄';
        
        $amount_inr = number_format($request_data['amount_inr']);
        $amount_btc = number_format($request_data['amount_btc'], 8);
        $request_date = date('M j, Y \a\t g:i A', strtotime($request_data['request_date']));
        
        $message_content = $this->getStatusMessage($status, $request_data);
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Recharge Request Update</title>
        </head>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background-color: #f4f4f4;'>
            <div style='max-width: 600px; margin: 0 auto; background-color: #ffffff; box-shadow: 0 0 10px rgba(0,0,0,0.1);'>
                <!-- Header -->
                <div style='background: linear-gradient(135deg, #1a365d 0%, #2d5aa0 100%); color: white; padding: 30px; text-align: center;'>
                    <h1 style='margin: 0; font-size: 28px; font-weight: bold;'>
                        <span style='font-size: 32px;'>₿</span> BitPe
                    </h1>
                    <p style='margin: 10px 0 0 0; opacity: 0.9;'>Your Trusted Bitcoin Wallet</p>
                </div>
                
                <!-- Status Banner -->
                <div style='background-color: {$status_color}; color: white; padding: 20px; text-align: center;'>
                    <h2 style='margin: 0; font-size: 24px;'>
                        {$status_icon} Request " . ucfirst($status) . "
                    </h2>
                </div>
                
                <!-- Content -->
                <div style='padding: 30px;'>
                    <p style='font-size: 18px; margin-bottom: 20px;'>Hello <strong>{$username}</strong>,</p>
                    
                    <div style='background-color: #f8f9fa; padding: 20px; border-radius: 8px; border-left: 4px solid {$status_color}; margin-bottom: 20px;'>
                        {$message_content}
                    </div>
                    
                    <!-- Request Details -->
                    <div style='background-color: #ffffff; border: 1px solid #e0e0e0; border-radius: 8px; padding: 20px; margin-bottom: 20px;'>
                        <h3 style='margin-top: 0; color: #1a365d; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px;'>Request Details</h3>
                        
                        <table style='width: 100%; border-collapse: collapse;'>
                            <tr>
                                <td style='padding: 8px 0; font-weight: bold; width: 40%;'>Request ID:</td>
                                <td style='padding: 8px 0;'>#{$request_data['id']}</td>
                            </tr>
                            <tr>
                                <td style='padding: 8px 0; font-weight: bold;'>Amount (INR):</td>
                                <td style='padding: 8px 0; font-size: 18px; color: #1a365d; font-weight: bold;'>₹{$amount_inr}</td>
                            </tr>
                            <tr>
                                <td style='padding: 8px 0; font-weight: bold;'>Amount (BTC):</td>
                                <td style='padding: 8px 0; font-family: monospace;'>{$amount_btc} BTC</td>
                            </tr>
                            <tr>
                                <td style='padding: 8px 0; font-weight: bold;'>Request Date:</td>
                                <td style='padding: 8px 0;'>{$request_date}</td>
                            </tr>
                            <tr>
                                <td style='padding: 8px 0; font-weight: bold;'>Status:</td>
                                <td style='padding: 8px 0;'>
                                    <span style='background-color: {$status_color}; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px; text-transform: uppercase; font-weight: bold;'>
                                        {$status_icon} " . ucfirst($status) . "
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    " . (isset($request_data['admin_notes']) && !empty($request_data['admin_notes']) ? "
                    <div style='background-color: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 15px; margin-bottom: 20px;'>
                        <h4 style='margin-top: 0; color: #856404;'>Admin Note:</h4>
                        <p style='margin-bottom: 0; color: #856404;'>{$request_data['admin_notes']}</p>
                    </div>
                    " : "") . "
                    
                    <!-- Action Button -->
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='{$this->base_url}/pages/dashboard.php' style='background: linear-gradient(135deg, #1a365d 0%, #2d5aa0 100%); color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 16px; display: inline-block;'>
                            View Dashboard
                        </a>
                    </div>
                    
                    " . ($status === 'approved' ? "
                    <div style='background-color: #d4edda; border: 1px solid #c3e6cb; border-radius: 8px; padding: 15px; margin-bottom: 20px;'>
                        <h4 style='margin-top: 0; color: #155724;'>🎉 Your wallet has been credited!</h4>
                        <p style='margin-bottom: 0; color: #155724;'>The Bitcoin has been added to your account and is ready for use. You can now make transfers or purchases using your updated balance.</p>
                    </div>
                    " : "") . "
                </div>
                
                <!-- Footer -->
                <div style='background-color: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #e0e0e0;'>
                    <p style='margin: 0 0 10px 0; font-size: 14px; color: #666;'>
                        This is an automated message from BitPe. Please do not reply to this email.
                    </p>
                    <p style='margin: 0; font-size: 12px; color: #999;'>
                        © " . date('Y') . " BitPe. All rights reserved. | 
                        <a href='{$this->base_url}/pages/about.php#privacy' style='color: #999;'>Privacy Policy</a> | 
                        <a href='{$this->base_url}/pages/about.php#terms' style='color: #999;'>Terms of Service</a>
                    </p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * Build plain text email for recharge notifications
     */
    private function buildRechargeEmailText($username, $request_data, $status) {
        $amount_inr = number_format($request_data['amount_inr']);
        $amount_btc = number_format($request_data['amount_btc'], 8);
        $request_date = date('M j, Y \a\t g:i A', strtotime($request_data['request_date']));
        
        $message_content = $this->getStatusMessageText($status, $request_data);
        
        return "
BitPe - Recharge Request Update

Hello {$username},

{$message_content}

REQUEST DETAILS:
- Request ID: #{$request_data['id']}
- Amount (INR): ₹{$amount_inr}
- Amount (BTC): {$amount_btc} BTC
- Request Date: {$request_date}
- Status: " . strtoupper($status) . "

" . (isset($request_data['admin_notes']) && !empty($request_data['admin_notes']) ? "
ADMIN NOTE:
{$request_data['admin_notes']}
" : "") . "

View your dashboard: {$this->base_url}/pages/dashboard.php

This is an automated message from BitPe. Please do not reply to this email.

© " . date('Y') . " BitPe. All rights reserved.
        ";
    }
    
    /**
     * Build submission confirmation email template
     */
    private function buildSubmissionEmailTemplate($username, $request_data) {
        $amount_inr = number_format($request_data['amount_inr']);
        $amount_btc = number_format($request_data['amount_btc'], 8);
        $request_date = date('M j, Y \a\t g:i A', strtotime($request_data['request_date']));
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Recharge Request Submitted</title>
        </head>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background-color: #f4f4f4;'>
            <div style='max-width: 600px; margin: 0 auto; background-color: #ffffff; box-shadow: 0 0 10px rgba(0,0,0,0.1);'>
                <!-- Header -->
                <div style='background: linear-gradient(135deg, #1a365d 0%, #2d5aa0 100%); color: white; padding: 30px; text-align: center;'>
                    <h1 style='margin: 0; font-size: 28px; font-weight: bold;'>
                        <span style='font-size: 32px;'>₿</span> BitPe
                    </h1>
                    <p style='margin: 10px 0 0 0; opacity: 0.9;'>Your Trusted Bitcoin Wallet</p>
                </div>
                
                <!-- Status Banner -->
                <div style='background-color: #FF9800; color: white; padding: 20px; text-align: center;'>
                    <h2 style='margin: 0; font-size: 24px;'>⏳ Request Submitted</h2>
                </div>
                
                <!-- Content -->
                <div style='padding: 30px;'>
                    <p style='font-size: 18px; margin-bottom: 20px;'>Hello <strong>{$username}</strong>,</p>
                    
                    <div style='background-color: #fff3cd; padding: 20px; border-radius: 8px; border-left: 4px solid #FF9800; margin-bottom: 20px;'>
                        <h3 style='margin-top: 0; color: #856404;'>🎯 Request Successfully Submitted!</h3>
                        <p style='margin-bottom: 0; color: #856404;'>Your recharge request has been received and is now in our review queue. Our admin team will process it shortly and you'll be notified via email once it's approved.</p>
                    </div>
                    
                    <!-- Request Details -->
                    <div style='background-color: #ffffff; border: 1px solid #e0e0e0; border-radius: 8px; padding: 20px; margin-bottom: 20px;'>
                        <h3 style='margin-top: 0; color: #1a365d; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px;'>Request Details</h3>
                        
                        <table style='width: 100%; border-collapse: collapse;'>
                            <tr>
                                <td style='padding: 8px 0; font-weight: bold; width: 40%;'>Request ID:</td>
                                <td style='padding: 8px 0;'>#{$request_data['id']}</td>
                            </tr>
                            <tr>
                                <td style='padding: 8px 0; font-weight: bold;'>Amount (INR):</td>
                                <td style='padding: 8px 0; font-size: 18px; color: #1a365d; font-weight: bold;'>₹{$amount_inr}</td>
                            </tr>
                            <tr>
                                <td style='padding: 8px 0; font-weight: bold;'>Amount (BTC):</td>
                                <td style='padding: 8px 0; font-family: monospace;'>{$amount_btc} BTC</td>
                            </tr>
                            <tr>
                                <td style='padding: 8px 0; font-weight: bold;'>Submitted:</td>
                                <td style='padding: 8px 0;'>{$request_date}</td>
                            </tr>
                            <tr>
                                <td style='padding: 8px 0; font-weight: bold;'>Status:</td>
                                <td style='padding: 8px 0;'>
                                    <span style='background-color: #FF9800; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px; text-transform: uppercase; font-weight: bold;'>
                                        ⏳ PENDING REVIEW
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <!-- What's Next -->
                    <div style='background-color: #e7f3ff; border: 1px solid #b8daff; border-radius: 8px; padding: 15px; margin-bottom: 20px;'>
                        <h4 style='margin-top: 0; color: #004085;'>📋 What happens next?</h4>
                        <ul style='margin-bottom: 0; color: #004085;'>
                            <li>Our admin team will review your request (usually within 24 hours)</li>
                            <li>You'll receive an email notification once it's processed</li>
                            <li>If approved, the Bitcoin will be instantly added to your wallet</li>
                            <li>You can track the status anytime on your dashboard</li>
                        </ul>
                    </div>
                    
                    <!-- Action Button -->
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='{$this->base_url}/pages/dashboard.php' style='background: linear-gradient(135deg, #1a365d 0%, #2d5aa0 100%); color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 16px; display: inline-block;'>
                            Track Request Status
                        </a>
                    </div>
                </div>
                
                <!-- Footer -->
                <div style='background-color: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #e0e0e0;'>
                    <p style='margin: 0 0 10px 0; font-size: 14px; color: #666;'>
                        This is an automated confirmation from BitPe. Please do not reply to this email.
                    </p>
                    <p style='margin: 0; font-size: 12px; color: #999;'>
                        © " . date('Y') . " BitPe. All rights reserved.
                    </p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * Build submission confirmation text email
     */
    private function buildSubmissionEmailText($username, $request_data) {
        $amount_inr = number_format($request_data['amount_inr']);
        $amount_btc = number_format($request_data['amount_btc'], 8);
        $request_date = date('M j, Y \a\t g:i A', strtotime($request_data['request_date']));
        
        return "
BitPe - Recharge Request Submitted

Hello {$username},

Your recharge request has been successfully submitted and is now in our review queue.

REQUEST DETAILS:
- Request ID: #{$request_data['id']}
- Amount (INR): ₹{$amount_inr}
- Amount (BTC): {$amount_btc} BTC
- Submitted: {$request_date}
- Status: PENDING REVIEW

WHAT'S NEXT:
- Our admin team will review your request (usually within 24 hours)
- You'll receive an email notification once it's processed
- If approved, the Bitcoin will be instantly added to your wallet
- You can track the status anytime on your dashboard

Track your request: {$this->base_url}/pages/dashboard.php

This is an automated confirmation from BitPe. Please do not reply to this email.

© " . date('Y') . " BitPe. All rights reserved.
        ";
    }
    
    /**
     * Build admin alert email template
     */
    private function buildAdminAlertTemplate($request_data) {
        $amount_inr = number_format($request_data['amount_inr']);
        $amount_btc = number_format($request_data['amount_btc'], 8);
        $request_date = date('M j, Y \a\t g:i A', strtotime($request_data['request_date']));
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>New Recharge Request - Admin Alert</title>
        </head>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background-color: #f4f4f4;'>
            <div style='max-width: 600px; margin: 0 auto; background-color: #ffffff; box-shadow: 0 0 10px rgba(0,0,0,0.1);'>
                <!-- Header -->
                <div style='background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; padding: 30px; text-align: center;'>
                    <h1 style='margin: 0; font-size: 28px; font-weight: bold;'>
                        🚨 Admin Alert
                    </h1>
                    <p style='margin: 10px 0 0 0; opacity: 0.9;'>New Recharge Request Pending</p>
                </div>
                
                <!-- Content -->
                <div style='padding: 30px;'>
                    <div style='background-color: #fff3cd; border-left: 4px solid #ffc107; padding: 20px; border-radius: 8px; margin-bottom: 20px;'>
                        <h3 style='margin-top: 0; color: #856404;'>⚡ Action Required</h3>
                        <p style='margin-bottom: 0; color: #856404;'>A new recharge request has been submitted and requires admin approval.</p>
                    </div>
                    
                    <!-- Request Details -->
                    <div style='background-color: #ffffff; border: 2px solid #ffc107; border-radius: 8px; padding: 20px; margin-bottom: 20px;'>
                        <h3 style='margin-top: 0; color: #1a365d; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px;'>Request Details</h3>
                        
                        <table style='width: 100%; border-collapse: collapse;'>
                            <tr>
                                <td style='padding: 10px 0; font-weight: bold; width: 30%; border-bottom: 1px solid #f0f0f0;'>Request ID:</td>
                                <td style='padding: 10px 0; border-bottom: 1px solid #f0f0f0; font-size: 16px; font-weight: bold; color: #dc3545;'>#{$request_data['id']}</td>
                            </tr>
                            <tr>
                                <td style='padding: 10px 0; font-weight: bold; border-bottom: 1px solid #f0f0f0;'>User:</td>
                                <td style='padding: 10px 0; border-bottom: 1px solid #f0f0f0; font-weight: bold;'>{$request_data['username']}</td>
                            </tr>
                            <tr>
                                <td style='padding: 10px 0; font-weight: bold; border-bottom: 1px solid #f0f0f0;'>Amount (INR):</td>
                                <td style='padding: 10px 0; border-bottom: 1px solid #f0f0f0; font-size: 20px; color: #1a365d; font-weight: bold;'>₹{$amount_inr}</td>
                            </tr>
                            <tr>
                                <td style='padding: 10px 0; font-weight: bold; border-bottom: 1px solid #f0f0f0;'>Amount (BTC):</td>
                                <td style='padding: 10px 0; border-bottom: 1px solid #f0f0f0; font-family: monospace; font-size: 16px;'>{$amount_btc} BTC</td>
                            </tr>
                            <tr>
                                <td style='padding: 10px 0; font-weight: bold;'>Submitted:</td>
                                <td style='padding: 10px 0;'>{$request_date}</td>
                            </tr>
                        </table>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='{$this->base_url}/pages/admin/recharges.php' style='background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 16px; display: inline-block; margin: 0 10px 10px 0;'>
                            ✅ Review & Approve
                        </a>
                        <a href='{$this->base_url}/pages/admin/recharges.php' style='background: linear-gradient(135deg, #1a365d 0%, #2d5aa0 100%); color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 16px; display: inline-block;'>
                            📊 View All Requests
                        </a>
                    </div>
                    
                    <div style='background-color: #e7f3ff; border: 1px solid #b8daff; border-radius: 8px; padding: 15px; margin-bottom: 20px;'>
                        <h4 style='margin-top: 0; color: #004085;'>ℹ️ Quick Actions</h4>
                        <p style='margin-bottom: 0; color: #004085;'>Log into the admin panel to review this request and take appropriate action. The user will be automatically notified once you approve or reject the request.</p>
                    </div>
                </div>
                
                <!-- Footer -->
                <div style='background-color: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #e0e0e0;'>
                    <p style='margin: 0; font-size: 12px; color: #999;'>
                        This is an automated admin alert from BitPe.
                    </p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * Build admin alert text email
     */
    private function buildAdminAlertText($request_data) {
        $amount_inr = number_format($request_data['amount_inr']);
        $amount_btc = number_format($request_data['amount_btc'], 8);
        $request_date = date('M j, Y \a\t g:i A', strtotime($request_data['request_date']));
        
        return "
BitPe - Admin Alert: New Recharge Request

ACTION REQUIRED: A new recharge request requires your review.

REQUEST DETAILS:
- Request ID: #{$request_data['id']}
- User: {$request_data['username']}
- Amount (INR): ₹{$amount_inr}
- Amount (BTC): {$amount_btc} BTC
- Submitted: {$request_date}

Review and take action: {$this->base_url}/pages/admin/recharges.php

The user will be automatically notified once you approve or reject the request.

This is an automated admin alert from BitPe.
        ";
    }
    
    /**
     * Get status-specific message content
     */
    private function getStatusMessage($status, $request_data) {
        $amount_inr = number_format($request_data['amount_inr']);
        
        switch ($status) {
            case 'approved':
                return "<h3 style='margin-top: 0; color: #155724;'>🎉 Great news! Your recharge request has been approved!</h3>
                        <p style='margin-bottom: 0; color: #155724;'>The requested amount of ₹{$amount_inr} has been successfully processed and the equivalent Bitcoin has been added to your wallet. You can now use these funds for transactions.</p>";
                        
            case 'rejected':
                return "<h3 style='margin-top: 0; color: #721c24;'>📋 Your recharge request requires attention</h3>
                        <p style='margin-bottom: 0; color: #721c24;'>Unfortunately, your request for ₹{$amount_inr} could not be processed at this time. Please review the admin notes below and contact support if you need assistance.</p>";
                        
            case 'cancelled':
                return "<h3 style='margin-top: 0; color: #383d41;'>⚪ Your recharge request has been cancelled</h3>
                        <p style='margin-bottom: 0; color: #383d41;'>Your request for ₹{$amount_inr} has been cancelled as requested. No charges have been processed.</p>";
                        
            case 'pending':
                return "<h3 style='margin-top: 0; color: #856404;'>⏳ Your recharge request is being reviewed</h3>
                        <p style='margin-bottom: 0; color: #856404;'>Your request for ₹{$amount_inr} has been received and is currently under review by our admin team. We'll notify you once it's processed.</p>";
                        
            default:
                return "<h3 style='margin-top: 0;'>📄 Your recharge request has been updated</h3>
                        <p style='margin-bottom: 0;'>There has been an update to your recharge request for ₹{$amount_inr}. Please check the details below.</p>";
        }
    }
    
    /**
     * Get status-specific message content for text email
     */
    private function getStatusMessageText($status, $request_data) {
        $amount_inr = number_format($request_data['amount_inr']);
        
        switch ($status) {
            case 'approved':
                return "Great news! Your recharge request for ₹{$amount_inr} has been approved and the Bitcoin has been added to your wallet.";
                
            case 'rejected':
                return "Your recharge request for ₹{$amount_inr} could not be processed. Please review the admin notes and contact support if needed.";
                
            case 'cancelled':
                return "Your recharge request for ₹{$amount_inr} has been cancelled as requested.";
                
            case 'pending':
                return "Your recharge request for ₹{$amount_inr} is being reviewed by our admin team.";
                
            default:
                return "Your recharge request for ₹{$amount_inr} has been updated.";
        }
    }
    
    /**
     * Get admin email addresses
     */
    private function getAdminEmails() {
        if (!$this->dataManager) {
            return [];
        }
        
        $db = $this->dataManager->getConnection();
        $stmt = $db->prepare("SELECT email FROM users WHERE role = 'admin' AND email IS NOT NULL AND email != ''");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $emails = [];
        while ($row = $result->fetch_assoc()) {
            $emails[] = $row['email'];
        }
        
        return $emails;
    }
    
    /**
     * Send email using PHP's mail function
     * In production, consider using a service like SendGrid, Mailgun, or AWS SES
     */
    private function sendEmail($to_email, $subject, $html_body, $text_body = null) {
        // Validate email
        if (!filter_var($to_email, FILTER_VALIDATE_EMAIL)) {
            error_log("Invalid email address: $to_email");
            return false;
        }
        
        // Headers
        $headers = [
            'From' => "{$this->from_name} <{$this->from_email}>",
            'Reply-To' => $this->from_email,
            'X-Mailer' => 'PHP/' . phpversion(),
            'MIME-Version' => '1.0'
        ];
        
        // Create multipart message if text body is provided
        if ($text_body) {
            $boundary = uniqid('boundary_');
            $headers['Content-Type'] = "multipart/alternative; boundary=\"$boundary\"";
            
            $body = "--$boundary\r\n";
            $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
            $body .= $text_body . "\r\n";
            $body .= "--$boundary\r\n";
            $body .= "Content-Type: text/html; charset=UTF-8\r\n";
            $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
            $body .= $html_body . "\r\n";
            $body .= "--$boundary--";
        } else {
            $headers['Content-Type'] = 'text/html; charset=UTF-8';
            $body = $html_body;
        }
        
        // Convert headers array to string
        $header_string = '';
        foreach ($headers as $key => $value) {
            $header_string .= "$key: $value\r\n";
        }
        $header_string = rtrim($header_string);
        
        // Send email
        $success = mail($to_email, $subject, $body, $header_string);
        
        if (!$success) {
            error_log("Failed to send email to: $to_email, Subject: $subject");
        } else {
            error_log("Email sent successfully to: $to_email, Subject: $subject");
        }
        
        return $success;
    }
    
    /**
     * Log email activity to database
     */
    public function logEmailActivity($email, $type, $status, $subject = '') {
        if (!$this->dataManager) {
            return false;
        }
        
        $db = $this->dataManager->getConnection();
        $stmt = $db->prepare("INSERT INTO email_logs (email, type, status, subject, sent_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssss", $email, $type, $status, $subject);
        
        return $stmt->execute();
    }
}

// Helper function to send recharge notification emails
function sendRechargeEmailNotification($username, $request_data, $status) {
    require_once __DIR__ . '/../DataManager.php';
    
    $dataManager = new DataManager();
    $db = $dataManager->getConnection();
    
    // Get user email
    $stmt = $db->prepare("SELECT email FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($user = $result->fetch_assoc()) {
        $emailNotifications = new EmailNotifications($dataManager);
        
        if ($status === 'pending') {
            return $emailNotifications->sendRechargeSubmissionEmail($username, $user['email'], $request_data);
        } else {
            return $emailNotifications->sendRechargeNotification($username, $user['email'], $request_data, $status);
        }
    }
    
    return false;
}

// Helper function to send admin alert emails
function sendAdminRechargeAlert($request_data) {
    require_once __DIR__ . '/../DataManager.php';
    
    $dataManager = new DataManager();
    $emailNotifications = new EmailNotifications($dataManager);
    
    return $emailNotifications->sendAdminRechargeAlert($request_data);
}
?>