<?php

declare(strict_types=1);

namespace Spider\Mail\Smtp;

/** The SMTP server rejected a command (an unexpected reply code) or the connection itself failed. */
final class SmtpException extends \RuntimeException
{
}
