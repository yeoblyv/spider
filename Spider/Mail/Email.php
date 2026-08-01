<?php

declare(strict_types=1);

namespace Spider\Mail;

/** An email to send: at least one of $textBody/$htmlBody must be set. Rejects CR/LF in $subject for the same header-injection reason as {@see Address}. */
final readonly class Email
{
    /**
     * @param list<Address> $to
     * @param list<Address> $cc
     * @param list<Address> $bcc
     */
    public function __construct(
        public Address $from,
        public array $to,
        public string $subject,
        public ?string $textBody = null,
        public ?string $htmlBody = null,
        public array $cc = [],
        public array $bcc = [],
        public ?Address $replyTo = null,
    ) {
        if (preg_match('/[\r\n]/', $subject) === 1) {
            throw new \InvalidArgumentException('Subject must not contain CR/LF.');
        }
        if ($to === []) {
            throw new \InvalidArgumentException('An email needs at least one "to" recipient.');
        }
        if ($textBody === null && $htmlBody === null) {
            throw new \InvalidArgumentException('An email needs a text body, an HTML body, or both.');
        }
    }

    /**
     * Every envelope recipient (to + cc + bcc) — what RCPT TO is sent for,
     * distinct from the To/Cc headers shown in the message itself.
     *
     * @return list<Address>
     */
    public function envelopeRecipients(): array
    {
        return [...$this->to, ...$this->cc, ...$this->bcc];
    }
}
