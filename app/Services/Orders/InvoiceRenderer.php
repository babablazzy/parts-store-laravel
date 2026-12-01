<?php

namespace App\Services\Orders;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * PDF invoice (unpaid) or receipt (paid) built from the order snapshot.
 * Text only, so it renders without the GD extension.
 */
class InvoiceRenderer
{
    public function download(Order $order): Response
    {
        $order->loadMissing(['items', 'shippingAddress', 'billingAddress', 'successfulPayment']);
        $isReceipt = $order->payment_status->isPaid();

        return Pdf::loadView('orders.invoice-pdf', ['order' => $order, 'isReceipt' => $isReceipt])
            ->setPaper('a4')
            ->download(($isReceipt ? 'receipt-' : 'invoice-').$order->number.'.pdf');
    }
}
