<?php

use Mailer\Mailer\Exception;
use Mailer\Mailer\PHPMailer;
use Mailer\Mailer\SMTP;

include_once(dirname(__FILE__) . "/mailer/src/Exception.php");
include_once(dirname(__FILE__) . "/mailer/src/PHPMailer.php");
include_once(dirname(__FILE__) . "/mailer/src/SMTP.php");


class SmtpMailer
{

    var $mailer = null;

    public function __construct($is_html = true)
    {
        $this->mailer = new PHPMailer();
        $this->mailer->isSMTP();
        $this->mailer->SMTPDebug = SMTP::DEBUG_OFF;
        $this->mailer->Host = 'outlook.office365.com';
        $this->mailer->Port = 587;
        $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $this->mailer->SMTPAuth = true;
        $this->mailer->Username = 'system.alert@solutionerp.co';
        $this->mailer->Password = 'Mohamed251290*';
        $this->mailer->isHTML($is_html);
        $this->mailer->CharSet = "UTF-8";
        $this->mailer->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
    }

    public function add_to_address($to, $to_name)
    {
        $emails = explode(',', $to);
        foreach ($emails as $email){
            $this->mailer->addAddress($email, $to_name);     //Add a recipient
        }
    }

    public function add_bcc_address($bcc, $bcc_name)
    {
        $emails = explode(',', $bcc);
        foreach ($emails as $email){
            $this->mailer->addBCC($email, $bcc_name);     //Add a recipient
        }

    }

    public function add_reply_address($reply_to, $reply_name)
    {
        $this->mailer->ClearReplyTos();
        $emails = explode(',', $reply_to);
        foreach ($emails as $email){
            $this->mailer->addReplyTo($email, $reply_name);
        }

    }

    public function add_attachments($file, $name)
    {
        $this->mailer->addAttachment($file, $name);     //Add a recipient
    }

    public function send($subject, $message)
    {
        try {
            $this->mailer->setFrom('system.alert@solutionerp.co', 'System Alert');
            $this->mailer->Subject = $subject;
            $this->mailer->Body = $message;
            if ($this->mailer->send()) {
                return true;
            } else {
                return false;
            }
        } catch (Exception $e) {
            return false;
        }
    }

}
