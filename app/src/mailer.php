<?php
/*
 * Gmail SMTP mailer for dbGENVOC (PHPMailer).
 *
 * Sends DAC-committee notifications and applicant confirmations through
 * Gmail's SMTP server using credentials from the environment:
 *   GMAIL_USERNAME       - full Gmail address, e.g. portal@gmail.com
 *   GMAIL_APP_PASSWORD   - Google App Password (Google Account > Security > 2-Step Verification > App passwords)
 *   DAC_EMAIL            - comma-separated DAC committee recipients
 *
 * All functions fail soft: they log the error and return false so that a mail
 * outage never breaks page rendering (the old shell_exec(...) mail scripts
 * could hang or crash the request).
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../vendor/phpmailer/PHPMailer/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/PHPMailer/SMTP.php';

function dbgenvoc_mailer()
{
    $mailer = new PHPMailer\PHPMailer\PHPMailer(true);
    $mailer->isSMTP();
    $mailer->Host = 'smtp.gmail.com';
    $mailer->SMTPAuth = true;
    $mailer->Username = GMAIL_USERNAME;
    $mailer->Password = GMAIL_APP_PASSWORD;
    $mailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mailer->Port = 587;
    $mailer->Timeout = 10;
    $mailer->CharSet = 'UTF-8';
    $mailer->setFrom(GMAIL_USERNAME, GMAIL_FROM_NAME);
    return $mailer;
}

/**
 * Send an email to the DAC committee.
 * Returns true on success, false on failure (error is written to error_log).
 */
function send_dac_email($subject, $htmlBody, $replyTo = null)
{
    if (GMAIL_USERNAME === '' || GMAIL_APP_PASSWORD === '') {
        error_log('dbGENVOC mail: GMAIL_USERNAME/GMAIL_APP_PASSWORD not configured; DAC email not sent.');
        return false;
    }

    try {
        $mailer = dbgenvoc_mailer();
        foreach (preg_split('/[\s,]+/', DAC_EMAIL) as $rcpt) {
            $rcpt = trim($rcpt);
            if ($rcpt !== '') {
                $mailer->addAddress($rcpt);
            }
        }
        if ($replyTo) {
            $mailer->addReplyTo($replyTo);
        }
        $mailer->isHTML(true);
        $mailer->Subject = $subject;
        $mailer->Body = $htmlBody;
        $mailer->AltBody = strip_tags(str_replace('<br>', "\n", $htmlBody));
        $mailer->send();
        return true;
    } catch (Throwable $e) {
        error_log('dbGENVOC mail (DAC): ' . (isset($mailer) ? $mailer->ErrorInfo : $e->getMessage()));
        return false;
    }
}

/**
 * Send a confirmation email to a registration applicant.
 * Returns true on success, false on failure.
 */
function send_applicant_confirmation($toEmail, $toName)
{
    if (GMAIL_USERNAME === '' || GMAIL_APP_PASSWORD === '') {
        error_log('dbGENVOC mail: GMAIL_USERNAME/GMAIL_APP_PASSWORD not configured; applicant email not sent.');
        return false;
    }

    $body = '
        <p>Dear ' . htmlspecialchars($toName) . ',</p>
        <p>We appreciate your interest in dbGENVOC germline data. The dbGENVOC Data Access
        Committee (DACO) will review the research proposal and determine whether access can be
        provided. The procedure of determination normally is about <b>five working days</b> after
        submission of the registration form. We will contact you with login credentials through
        email after successful fulfillment of all the requirements.</p>
        <p>Thank you.<br>dbGENVOC team</p>
        <p style="color:#888">This is an auto generated email.</p>';

    try {
        $mailer = dbgenvoc_mailer();
        $mailer->addAddress($toEmail, $toName);
        $mailer->isHTML(true);
        $mailer->Subject = 'dbGENVOC germline data request received';
        $mailer->Body = $body;
        $mailer->AltBody = strip_tags($body);
        $mailer->send();
        return true;
    } catch (Throwable $e) {
        error_log('dbGENVOC mail (applicant): ' . (isset($mailer) ? $mailer->ErrorInfo : $e->getMessage()));
        return false;
    }
}
