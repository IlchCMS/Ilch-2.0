<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Shop\Mappers;

use Ilch\Mapper;
use Modules\Shop\Models\Address;
use Modules\Shop\Models\Order as OrdersModel;
use Modules\Shop\Mappers\Address as AddressMapper;
use Modules\Shop\Mappers\Orderdetails as OrderdetailsMapper;

class Orders extends Mapper
{
    /**
     * Gets orders.
     *
     * @param array $where
     * @return OrdersModel[]|[]
     */
    public function getOrders(array $where = []): array
    {
        $orderdetailsMapper = new OrderdetailsMapper();

        $ordersArray = $this->db()->select()
            ->fields(['o.id', 'o.invoiceAddressId', 'o.deliveryAddressId', 'o.datetime', 'o.invoicefilename', 'o.datetimeInvoiceSent', 'o.willCollect', 'o.selector', 'o.confirmCode', 'o.status'])
            ->from(['o' => 'shop_orders'])
            ->join(['c' => 'shop_customers'], 'o.customerId = c.id', 'INNER', ['customerId' => 'c.id', 'c.email'])
            ->join(['cu' => 'shop_currencies'], 'o.currencyId = cu.id', 'INNER', ['currencyId' => 'cu.id'])
            ->join(['ia' => 'shop_addresses'], 'o.invoiceAddressId = ia.id', 'INNER', ['invoiceAddressId' => 'ia.id', 'invoiceAddressCustomerId' => 'ia.customerId', 'invoiceAddressPrename' => 'ia.prename', 'invoiceAddressLastname' => 'ia.lastname', 'invoiceAddressStreet' => 'ia.street', 'invoiceAddressPostcode' => 'ia.postcode', 'invoiceAddressCity' => 'ia.city', 'invoiceAddressCountry' => 'ia.country'])
            ->join(['da' => 'shop_addresses'], 'o.deliveryAddressId = da.id', 'INNER', ['deliveryAddressId' => 'da.id', 'deliveryAddressCustomerId' => 'da.customerId', 'deliveryAddressPrename' => 'da.prename', 'deliveryAddressLastname' => 'da.lastname', 'deliveryAddressStreet' => 'da.street', 'deliveryAddressPostcode' => 'da.postcode', 'deliveryAddressCity' => 'da.city', 'deliveryAddressCountry' => 'da.country'])
            ->where($where)
            ->order(['o.status' => 'ASC', 'o.id' => 'DESC'])
            ->execute()
            ->fetchRows();

        if (empty($ordersArray)) {
            return [];
        }

        $orderIds = [];
        foreach ($ordersArray as $orderRow) {
            $orderIds[] = $orderRow['id'];
        }

        $orderdetails = $orderdetailsMapper->getOrderdetailsBy(['orderId' => $orderIds]);

        $orderdetailsAssoc = [];
        foreach ($orderdetails as $orderdetail) {
            $orderdetailsAssoc[$orderdetail->getOrderId()][] = $orderdetail;
        }

        $orders = [];
        foreach ($ordersArray as $orderRow) {
            $orderModel = new OrdersModel();
            $orderModel->setId($orderRow['id']);
            $orderModel->setDatetime($orderRow['datetime']);
            $orderModel->setCurrencyId($orderRow['currencyId']);
            $orderModel->setCustomerId($orderRow['customerId']);

            $addressModel = new Address();
            $addressModel->setId($orderRow['invoiceAddressId']);
            $addressModel->setCustomerID($orderRow['invoiceAddressCustomerId']);
            $addressModel->setPrename($orderRow['invoiceAddressPrename']);
            $addressModel->setLastname($orderRow['invoiceAddressLastname']);
            $addressModel->setStreet($orderRow['invoiceAddressStreet']);
            $addressModel->setPostcode($orderRow['invoiceAddressPostcode']);
            $addressModel->setCity($orderRow['invoiceAddressCity']);
            $addressModel->setCountry($orderRow['invoiceAddressCountry']);
            $orderModel->setInvoiceAddress($addressModel);

            $addressModel = new Address();
            $addressModel->setId($orderRow['deliveryAddressId']);
            $addressModel->setCustomerID($orderRow['deliveryAddressCustomerId']);
            $addressModel->setPrename($orderRow['deliveryAddressPrename']);
            $addressModel->setLastname($orderRow['deliveryAddressLastname']);
            $addressModel->setStreet($orderRow['deliveryAddressStreet']);
            $addressModel->setPostcode($orderRow['deliveryAddressPostcode']);
            $addressModel->setCity($orderRow['deliveryAddressCity']);
            $addressModel->setCountry($orderRow['deliveryAddressCountry']);
            $orderModel->setDeliveryAddress($addressModel);

            $orderModel->setEmail($orderRow['email']);
            $orderModel->setOrderdetails($orderdetailsAssoc[$orderRow['id']] ?? []);
            $orderModel->setInvoiceFilename($orderRow['invoicefilename'] ?? '');
            $orderModel->setDatetimeInvoiceSent($orderRow['datetimeInvoiceSent'] ?? '');
            $orderModel->setWillCollect((int)($orderRow['willCollect'] ?? 0));
            $orderModel->setSelector($orderRow['selector'] ?? '');
            $orderModel->setConfirmCode($orderRow['confirmCode'] ?? '');
            $orderModel->setStatus((int)($orderRow['status'] ?? 0));

            $orders[] = $orderModel;
        }

        return $orders;
    }

    /**
     * Gets order by id.
     *
     * @param int $id
     * @return false|OrdersModel
     */
    public function getOrderById(int $id): OrdersModel|bool
    {
        $order = $this->getOrders(['o.id' => $id]);
        return reset($order);
    }

    /**
     * Gets order by selector.
     *
     * @param string $selector
     * @return false|OrdersModel
     */
    public function getOrderBySelector(string $selector): OrdersModel|bool
    {
        $order = $this->getOrders(['o.selector' => $selector]);
        return reset($order);
    }

    /**
     * Get orders by customer id. Or in other words all orders of a customer.
     *
     * @param int $customerId
     * @return OrdersModel[]
     */
    public function getOrdersByCustomerId(int $customerId): array
    {
        return $this->getOrders(['c.id' => $customerId]);
    }

    /**
     * Inserts or updates order model.
     *
     * @param OrdersModel $order
     * @return int ID of the saved order.
     */
    public function save(OrdersModel $order): int
    {
        $addressMapper = new AddressMapper();
        $orderdetailsMapper = new OrderdetailsMapper();

        $order->getInvoiceAddress()->setId($addressMapper->save($order->getInvoiceAddress()));
        $order->getDeliveryAddress()->setId($addressMapper->save($order->getDeliveryAddress()));

        $fields = [
            'datetime' => $order->getDatetime(),
            'currencyId' => $order->getCurrencyId(),
            'customerId' => $order->getCustomerId(),
            'invoiceAddressId' => $order->getInvoiceAddress()->getId(),
            'deliveryAddressId' => $order->getDeliveryAddress()->getId(),
            'invoicefilename' => $order->getInvoiceFilename(),
            'datetimeInvoiceSent' => $order->getDatetimeInvoiceSent(),
            'willCollect' => $order->getWillCollect(),
            'selector' => $order->getSelector(),
            'confirmCode' => $order->getConfirmCode(),
            'status' => $order->getStatus(),
        ];

        if ($order->getId()) {
            $id = $order->getId();

            $this->db()->update('shop_orders')
                ->values($fields)
                ->where(['id' => $order->getId()])
                ->execute();
        } else {
            $id = $this->db()->insert('shop_orders')
                ->values($fields)
                ->execute();
        }

        foreach ($order->getOrderdetails() as $orderdetail) {
            $orderdetail->setOrderId($id);
        }

        $orderdetailsMapper->save($order->getOrderdetails());

        return $id;
    }

    /**
     * Inserts or updates order status.
     *
     * @param OrdersModel $order
     * @return int|null ID of the order if the status update affected a row, otherwise null.
     */
    public function updateStatus(OrdersModel $order): ?int
    {
        $affectedRows = (int)$this->db()->update('shop_orders')
            ->values(['status' => $order->getStatus()])
            ->where(['id' => $order->getId()])
            ->execute();

        return $affectedRows > 0 ? $order->getId() : null;
    }

    /**
     * Deletes order with given id.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        return (bool) $this->db()->delete('shop_orders')
            ->where(['id' => $id])
            ->execute();
    }

    /**
     * Returns the end date of the statutory retention period for the
     * order's invoice.
     *
     * Only orders that still have an invoice file are retention
     * documents. The retention period starts at the end of the
     * calendar year in which the order was placed.
     *
     * @param OrdersModel $order
     * @param int         $retentionYears Configured retention period in years
     * @return \DateTime|null Null if the order has no invoice file
     */
    public function getInvoiceRetentionEnd(OrdersModel $order, int $retentionYears): ?\DateTime
    {
        // Without an invoice file there is nothing to retain.
        if (empty($order->getInvoiceFilename())) {
            return null;
        }

        try {
            $startDate = new \DateTime($order->getDatetime());
        } catch (\Exception) {
            // Malformed date: count the retention period from the current year.
            $startDate = new \DateTime();
        }

        // German transition rule: documents arising before 2025 were
        // subject to the previous 10-year period (4th Bureaucracy
        // Reduction Act). The configured period is therefore never
        // applied below 10 years for those.
        $years = ((int) $startDate->format('Y') < 2025)
            ? max($retentionYears, 10)
            : $retentionYears;

        return $startDate
            ->modify('last day of December')
            ->modify('+' . $years . ' years');
    }

    /**
     * Checks whether the order's invoice is still within the statutory
     * retention period. Such an order must not be deleted.
     *
     * @param OrdersModel $order
     * @param int         $retentionYears
     * @return bool
     */
    public function isWithinInvoiceRetentionPeriod(OrdersModel $order, int $retentionYears): bool
    {
        $retentionEnd = $this->getInvoiceRetentionEnd($order, $retentionYears);

        return $retentionEnd !== null && $retentionEnd > new \DateTime();
    }

    /**
     * Deletes the invoice PDF file of the given order on disk.
     *
     * @param OrdersModel $order
     * @return bool true if a file was deleted
     */
    public function deleteInvoiceFile(OrdersModel $order): bool
    {
        $filename = $order->getInvoiceFilename();

        if (empty($filename)) {
            return false;
        }

        $filePath = ROOT_PATH . '/application/modules/shop/static/invoice/' . $filename . '.pdf';

        if (is_file($filePath)) {
            return @unlink($filePath);
        }

        return false;
    }

    /**
     * Completely deletes the order: the order row (order details cascade
     * via foreign key), the invoice and delivery address rows, and the
     * invoice PDF file on disk.
     *
     * @param int $id
     * @return bool
     */
    public function deleteComplete(int $id): bool
    {
        $order = $this->getOrderById($id);

        if (!$order) {
            return false;
        }

        $this->deleteInvoiceFile($order);

        // Delete the order row first, so the address rows are no longer
        // referenced (regardless of the FK constraint definition).
        if (!$this->delete($id)) {
            return false;
        }

        // The address rows are not covered by a foreign key cascade from
        // shop_orders, so they have to be removed explicitly.
        $addressMapper = new AddressMapper();

        $invoiceAddressId = $order->getInvoiceAddress()->getId();
        if ($invoiceAddressId !== null) {
            $addressMapper->delete($invoiceAddressId);
        }

        $deliveryAddressId = $order->getDeliveryAddress()->getId();
        if ($deliveryAddressId !== null) {
            $addressMapper->delete($deliveryAddressId);
        }

        return true;
    }
}
