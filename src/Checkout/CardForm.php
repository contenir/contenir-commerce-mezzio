<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Checkout;

use Contenir\Commerce\Exception\InvalidArgumentException;
use Contenir\Commerce\Payment\CardDetails;
use SensitiveParameter;

use function preg_match;

/**
 * Reads the card the buyer typed from the payment form: "card_name", "card_number", "card_expiry_month" (1 to 12),
 * "card_expiry_year" (four digits) and "card_cvn". The card goes from the request to contenir-commerce's CardDetails
 * and nowhere else: it is never kept in the session, never shown again in the form, and a problem names the field,
 * never what was typed.
 *
 * @api
 */
final class CardForm
{
    public const array FIELDS = ['card_name', 'card_number', 'card_expiry_month', 'card_expiry_year', 'card_cvn'];

    /**
     * The card, or a sentence for the buyer saying which field is not valid.
     */
    public static function fromRequestBody(#[SensitiveParameter] mixed $body): CardDetails|string
    {
        $month = RequestBody::string($body, 'card_expiry_month');
        $year  = RequestBody::string($body, 'card_expiry_year');
        if (1 !== preg_match('/^\d{1,2}$/D', $month) || 1 !== preg_match('/^\d{4}$/D', $year)) {
            return 'Please enter the card\'s expiry month and year.';
        }

        try {
            return new CardDetails(
                RequestBody::string($body, 'card_name'),
                RequestBody::string($body, 'card_number'),
                (int) $month,
                (int) $year,
                RequestBody::string($body, 'card_cvn'),
            );
        } catch (InvalidArgumentException $e) {
            return "{$e->getMessage()}.";
        }
    }
}
