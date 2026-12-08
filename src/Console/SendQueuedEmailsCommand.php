<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Console;

use Closure;
use Contenir\Commerce\Mezzio\Email\QueuedOrderEmails;
use Contenir\Commerce\Mezzio\Factory\Services;
use Psr\Container\ContainerInterface;
use Throwable;

use function in_array;
use function sprintf;
use function str_starts_with;
use function strlen;
use function substr;

/**
 * contenir-commerce-emails: sends the order emails queued where the site's own listeners don't run, such as in the
 * CMS, through QueuedOrderEmails from the site's container. Cron runs it every minute:
 *
 *     * * * * * cd /path/to/site && php vendor/bin/contenir-commerce-emails
 *
 * @api
 */
final readonly class SendQueuedEmailsCommand
{
    public const int SUCCESS = 0;

    public const int ERROR = 1;

    public const int USAGE = 2;

    public const string HELP = <<<'TEXT'
        Usage: contenir-commerce-emails [--container=FILE] [--limit=N]

        Sends the order emails queued in commerce_order_email_queue, oldest first.

          --container=FILE  The PHP file that returns the site's container (config/container.php)
          --limit=N         The most emails to send in this run (50)
          --help            Shows this help

        TEXT;

    /**
     * @param Closure(string): ContainerInterface $container Loads the container from its file.
     * @param Closure(string): void               $out       Writes to standard output.
     * @param Closure(string): void               $err       Writes to standard error.
     */
    public function __construct(
        private Closure $container,
        private Closure $out,
        private Closure $err,
    ) {}

    /**
     * The text after $prefix, or null when $arg doesn't start with it or has nothing after it.
     */
    private static function value(string $arg, string $prefix): ?string
    {
        $value = str_starts_with($arg, $prefix) ? substr($arg, strlen($prefix)) : '';

        return '' === $value ? null : $value;
    }

    /**
     * @param list<string> $args The arguments after the command's name.
     */
    public function run(array $args): int
    {
        if (in_array('--help', $args, strict: true)) {
            ($this->out)(self::HELP);

            return self::SUCCESS;
        }

        $file  = ContainerFile::DEFAULT;
        $limit = QueuedOrderEmails::DEFAULT_LIMIT;
        foreach ($args as $arg) {
            $container = self::value($arg, '--container=');
            $count     = (int) self::value($arg, '--limit=');
            if (null === $container && $count < 1) {
                ($this->err)(sprintf("Unknown argument %s\n\n%s", $arg, self::HELP));

                return self::USAGE;
            }

            $file  = $container ?? $file;
            $limit = null === $container ? $count : $limit;
        }

        return $this->send($file, $limit);
    }

    private function send(string $file, int $limit): int
    {
        try {
            $report = Services::get(($this->container)($file), QueuedOrderEmails::class)->sendWaiting($limit);
        } catch (Throwable $e) {
            ($this->err)("{$e->getMessage()}\n");

            return self::ERROR;
        }

        ($this->out)(sprintf(
            "%d sent, %d failed (see the email log), %d for orders no longer there\n",
            $report->sent,
            $report->failed,
            $report->missing,
        ));

        return self::SUCCESS;
    }
}
