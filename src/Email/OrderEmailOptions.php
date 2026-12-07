<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Email;

use Contenir\Commerce\Mezzio\Exception\InvalidArgumentException;

use function get_debug_type;
use function is_array;
use function is_string;
use function rawurlencode;
use function sprintf;
use function strtr;

/**
 * The order emails' settings, from the "contenir_commerce_mezzio.emails" config key: the sender, the shop's address
 * for its notification, each email's subject and template, the layout the bodies are rendered in, and the tracking
 * page of each carrier.
 *
 * @api
 *
 * @mago-expect lint:cyclomatic-complexity One check per setting; each method reads one kind of setting.
 */
final readonly class OrderEmailOptions
{
    public const string DEFAULT_LAYOUT = 'contenir-commerce::email/layout';

    /**
     * @param non-empty-string      $from         The sender's address.
     * @param string|null           $fromName     The sender's name.
     * @param string|null           $shop         The address the shop's notification of a paid order goes to; none is
     *                                            sent when null.
     * @param array<string, string> $subjects     Each email's subject by OrderEmail value, with "{orderRef}" for the
     *                                            order's reference; the email's default when left out.
     * @param array<string, non-empty-string> $templates Each email's template by OrderEmail value; the email's default when
     *                                            left out.
     * @param non-empty-string      $layout       The template each body is rendered in, as "content".
     * @param array<string, string> $trackingUrls Each carrier's tracking page by the carrier's name as staff record it,
     *                                            with "{trackingNumber}" for the parcel's tracking number.
     *
     * @mago-expect lint:excessive-parameter-list One parameter per setting.
     */
    public function __construct(
        public string $from,
        public ?string $fromName = null,
        public ?string $shop = null,
        private array $subjects = [],
        private array $templates = [],
        public string $layout = self::DEFAULT_LAYOUT,
        private array $trackingUrls = [],
    ) {}

    /**
     * @param array<mixed> $config The application config.
     *
     * @throws InvalidArgumentException When the sender is missing, or a setting is of the wrong type.
     *
     * @mago-expect analysis:mixed-assignment The config is untyped; each setting is checked here.
     */
    public static function fromConfig(array $config): self
    {
        $package = $config['contenir_commerce_mezzio'] ?? [];
        $emails  = is_array($package) ? $package['emails'] ?? [] : [];
        if (! is_array($emails)) {
            throw new InvalidArgumentException('contenir_commerce_mezzio.emails must be an array');
        }

        return new self(
            self::required($emails['from'] ?? null, 'from'),
            self::optional($emails, 'from_name'),
            self::optional($emails, 'shop'),
            self::strings($emails, 'subjects'),
            self::strings($emails, 'templates'),
            self::required($emails['layout'] ?? self::DEFAULT_LAYOUT, 'layout'),
            self::strings($emails, 'tracking_urls'),
        );
    }

    /**
     * @param array<mixed> $emails
     *
     * @throws InvalidArgumentException When the setting is neither a string nor null.
     *
     * @mago-expect analysis:mixed-assignment The config is untyped; the setting is checked here.
     */
    private static function optional(array $emails, string $key): ?string
    {
        $value = $emails[$key] ?? null;

        return null === $value || is_string($value) ? $value : throw self::wrongType($key, 'a string', $value);
    }

    /**
     * @return non-empty-string
     *
     * @throws InvalidArgumentException When the setting is not a string, or is empty.
     */
    private static function required(mixed $value, string $key): string
    {
        return is_string($value) && '' !== $value ? $value : throw self::wrongType($key, 'a non-empty string', $value);
    }

    /**
     * @param array<mixed> $emails
     *
     * @return array<string, non-empty-string>
     *
     * @throws InvalidArgumentException When the setting is not an array of non-empty strings by name.
     *
     * @mago-expect analysis:mixed-assignment The config is untyped; each entry is checked here.
     */
    private static function strings(array $emails, string $key): array
    {
        $value   = $emails[$key] ?? [];
        $strings = [];
        foreach (is_array($value) ? $value : [$value] as $name => $string) {
            if (! is_string($name) || ! is_string($string) || '' === $string) {
                throw self::wrongType($key, 'an array of non-empty strings by name', $value);
            }

            $strings[$name] = $string;
        }

        return $strings;
    }

    private static function wrongType(string $key, string $expected, mixed $value): InvalidArgumentException
    {
        return new InvalidArgumentException(sprintf(
            'contenir_commerce_mezzio.emails.%s must be %s, got %s',
            $key,
            $expected,
            get_debug_type($value),
        ));
    }

    /**
     * The email's subject for the order.
     */
    public function subject(OrderEmail $email, string $orderRef): string
    {
        return strtr($this->subjects[$email->value] ?? $email->defaultSubject(), ['{orderRef}' => $orderRef]);
    }

    /**
     * The template the email's body is rendered with.
     *
     * @return non-empty-string
     */
    public function template(OrderEmail $email): string
    {
        return $this->templates[$email->value] ?? $email->defaultTemplate();
    }

    /**
     * The page that tracks a parcel, or null when the carrier has none or there is no tracking number.
     */
    public function trackingUrl(?string $carrier, ?string $trackingNumber): ?string
    {
        $url = $this->trackingUrls[$carrier ?? ''] ?? null;

        return (
            null === $url || null === $trackingNumber
                ? null
                : strtr($url, ['{trackingNumber}' => rawurlencode($trackingNumber)])
        );
    }
}
