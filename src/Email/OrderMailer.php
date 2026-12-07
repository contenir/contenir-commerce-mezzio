<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Email;

use Contenir\Commerce\Mezzio\Exception\InvalidArgumentException;
use Contenir\Commerce\Model\Entity\AbstractOrderEntity;
use Contenir\Commerce\Model\Repository\OrderItemRepository;
use Contenir\Mail\Message;
use Contenir\Mail\Mime\HtmlToText;
use Contenir\Mail\Transport\TransportInterface;
use Mezzio\Template\TemplateRendererInterface;
use Throwable;

/**
 * Sends one order email: renders its template inside the email layout, adds a plain-text alternative read from the
 * HTML, hands it to contenir-mail's transport, and records it in the email log. Nothing is thrown: an email that
 * cannot be rendered or sent is logged as failed, with the reason.
 *
 * The template receives "order", contenir-commerce's AbstractOrderEntity; "lines", its order lines; "subject"; and
 * whatever the email adds. The layout receives "content", the rendered body, and "subject". Both are rendered with
 * "layout" set to false, so that a renderer that wraps pages in the site's layout leaves emails alone.
 *
 * @api
 */
final readonly class OrderMailer
{
    public function __construct(
        private TemplateRendererInterface $templates,
        private TransportInterface $transport,
        private OrderItemRepository $orderItems,
        private EmailLog $log,
        private OrderEmailOptions $options,
    ) {}

    /**
     * Sends the email about the order to the recipient, and says whether it was sent.
     *
     * @param array<string, mixed> $params What the email's template receives besides the order and its lines.
     */
    public function send(OrderEmail $email, AbstractOrderEntity $order, ?string $recipient, array $params = []): bool
    {
        $subject = $this->options->subject($email, $order->orderRef);
        try {
            $message = (new Message())->setFrom($this->options->from, $this->options->fromName)
                ->setTo($recipient ?? throw new InvalidArgumentException('The order has no email address'))
                ->setSubject($subject);
            $html = $this->render($email, $order, $subject, $params);
            $this->transport->send($message->setText((new HtmlToText())->convert($html))->setHtml($html));
        } catch (Throwable $e) {
            $this->log->record($order, $recipient ?? '', $subject, $email, $e);

            return false;
        }

        $this->log->record($order, $recipient, $subject, $email);

        return true;
    }

    /**
     * @param array<string, mixed> $params
     *
     * @throws Throwable When a template cannot be rendered, or the order's lines cannot be read.
     */
    private function render(OrderEmail $email, AbstractOrderEntity $order, string $subject, array $params): string
    {
        $content = $this->templates->render($this->options->template($email), [
            ...$params,
            'order'   => $order,
            'lines'   => $this->orderItems->findByOrderId($order->getId()),
            'subject' => $subject,
            'layout'  => false,
        ]);

        return $this->templates->render($this->options->layout, [
            'content' => $content,
            'subject' => $subject,
            'layout'  => false,
        ]);
    }
}
