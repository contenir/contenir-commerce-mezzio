<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Checkout;

use Contenir\Commerce\Exception\OrderNotFoundException;
use Contenir\Commerce\Model\Entity\AbstractOrderEntity;
use Contenir\Commerce\Model\Repository\OrderItemRepository;
use Contenir\Db\Model\EntityManager;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Throwable;

/**
 * Deletes a pending order whose card was declined, with its lines, so that the buyer never sees it and the shop
 * never has to clear it. A pending order holds no stock and no voucher, so nothing else changes.
 *
 * @api
 */
final readonly class PendingOrders
{
    public function __construct(
        private EntityManager $em,
        private OrderItemRepository $orderItems,
    ) {}

    /**
     * @throws OrderNotFoundException When the order has not been saved.
     * @throws Throwable Database errors, after rolling back.
     */
    public function delete(AbstractOrderEntity $order): void
    {
        $this->em->transactional(
            /**
             * @throws OrderNotFoundException
             * @throws DbModelException
             */
            function () use ($order): void {
                foreach ($this->orderItems->findByOrderId($order->getId()) as $line) {
                    $this->em->delete($line);
                }

                $this->em->delete($order);
            },
        );
    }
}
