<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Email;

/**
 * What one run of QueuedOrderEmails did with the emails it took: how many went out, how many failed (each is in the
 * email log with the reason), and how many were about an order that is no longer there.
 *
 * @api
 */
final readonly class QueuedEmailsSent
{
    public function __construct(
        public int $sent = 0,
        public int $failed = 0,
        public int $missing = 0,
    ) {}

    public function add(?bool $sent): self
    {
        return match ($sent) {
            true  => new self($this->sent + 1, $this->failed, $this->missing),
            false => new self($this->sent, $this->failed + 1, $this->missing),
            null  => new self($this->sent, $this->failed, $this->missing + 1),
        };
    }
}
