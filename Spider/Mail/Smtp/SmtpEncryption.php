<?php

declare(strict_types=1);

namespace Spider\Mail\Smtp;

enum SmtpEncryption
{
    /** Plaintext connection, no TLS at all. */
    case None;
    /** Implicit TLS from the first byte (the classic port-465 style). */
    case Tls;
    /** Plaintext connection upgraded to TLS via the STARTTLS command (the port-587 style). */
    case StartTls;
}
