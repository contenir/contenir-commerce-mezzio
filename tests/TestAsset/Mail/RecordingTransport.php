<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\TestAsset\Mail;

use Contenir\Mail\Exception\RuntimeException;
use Contenir\Mail\Message;
use Contenir\Mail\Transport\TransportInterface;
use Override;

/**
 * Keeps every message it is given instead of sending it, or refuses them all once told to fail.
 */
final class RecordingTransport implements TransportInterface
{
    public bool $fail = false;

    /**
     * @var list<Message>
     */
    public array $messages = [];

    #[Override]
    public function send(Message $message): void
    {
        if ($this->fail) {
            throw new RuntimeException('The mail server refused the connection');
        }

        $this->messages[] = $message;
    }
}
