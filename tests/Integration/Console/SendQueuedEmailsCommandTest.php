<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\Integration\Console;

use Contenir\Commerce\Mezzio\Console\SendQueuedEmailsCommand;
use Contenir\Commerce\Mezzio\Exception\InvalidArgumentException;
use Contenir\Commerce\Mezzio\Tests\Trait\QueuedEmailsTrait;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

use function count;

/**
 * contenir-commerce-emails over the shop's container, with what it writes kept.
 */
#[Group('integration')]
#[Group('console')]
final class SendQueuedEmailsCommandTest extends TestCase
{
    use QueuedEmailsTrait;

    private string $err = '';

    /**
     * @var list<string>
     */
    private array $files = [];

    private string $out = '';

    /**
     * @return array<string, array{list<string>, string}>
     */
    public static function containerFileProvider(): array
    {
        return [
            'the default' => [[], 'config/container.php'],
            'given'       => [['--container=site/container.php'], 'site/container.php'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unknownArgumentProvider(): array
    {
        return [
            'an option it has not' => ['--verbose'],
            'no limit at all'      => ['--limit=0'],
            'a limit not a number' => ['--limit=ten'],
            'a container unnamed'  => ['--container='],
        ];
    }

    #[Test]
    public function aContainerThatCannotBeLoadedIsAnError(): void
    {
        $command = new SendQueuedEmailsCommand(
            static fn(string $file): ContainerInterface => throw new InvalidArgumentException("No {$file}"),
            $this->write(...),
            $this->writeError(...),
        );

        static::assertSame(
            [SendQueuedEmailsCommand::ERROR, "No config/container.php\n", ''],
            [$command->run([]), $this->err, $this->out],
        );
    }

    #[DataProvider('unknownArgumentProvider')]
    #[Test]
    public function anUnknownArgumentShowsTheHelp(string $arg): void
    {
        static::assertSame(
            [SendQueuedEmailsCommand::USAGE, "Unknown argument {$arg}\n\n" . SendQueuedEmailsCommand::HELP, []],
            [$this->command()->run([$arg]), $this->err, $this->files],
        );
    }

    #[Test]
    public function helpSaysHowToRunIt(): void
    {
        static::assertSame(
            [SendQueuedEmailsCommand::SUCCESS, SendQueuedEmailsCommand::HELP, []],
            [$this->command()->run(['--help']), $this->out, $this->files],
        );
    }

    #[Test]
    public function itSaysWhatItSent(): void
    {
        $this->fulfilment()->markDispatched($this->paidOrder());
        $this->fulfilment()->markDispatched($this->paidOrder());

        static::assertSame(
            [
                SendQueuedEmailsCommand::SUCCESS,
                "1 sent, 0 failed (see the email log), 0 for orders no longer there\n",
                1,
            ],
            [$this->command()->run(['--limit=1']), $this->out, count($this->transport->messages)],
        );
    }

    /**
     * @param list<string> $args
     */
    #[DataProvider('containerFileProvider')]
    #[Test]
    public function theContainerComesFromItsFile(array $args, string $file): void
    {
        $this->command()->run($args);

        static::assertSame([$file], $this->files);
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpQueuedEmails();
    }

    private function command(): SendQueuedEmailsCommand
    {
        return new SendQueuedEmailsCommand(
            function (string $file): ContainerInterface {
                $this->files[] = $file;

                return $this->container;
            },
            $this->write(...),
            $this->writeError(...),
        );
    }

    private function write(string $text): void
    {
        $this->out .= $text;
    }

    private function writeError(string $text): void
    {
        $this->err .= $text;
    }
}
