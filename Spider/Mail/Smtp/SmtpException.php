<?php

declare(strict_types=1);

namespace Spider\Mail\Smtp;

/**
 * The SMTP server rejected a command (an unexpected reply code), the
 * connection itself failed, or the mailer refused to send credentials over
 * an unencrypted connection.
 */
final class SmtpException extends \RuntimeException
{
}
