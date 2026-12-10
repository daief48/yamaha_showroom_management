<?php

namespace App\Services;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceService
{
    public function pdf(Order $order): \Barryvdh\DomPDF\PDF
    {
        $order->loadMissing(['items', 'payments']);

        return Pdf::loadView('invoices.order', [
            'order' => $order,
            'company' => [
                'name' => setting('site_name', 'Apex Motors'),
                'address' => setting('showroom_address', ''),
                'phone' => setting('showroom_phone', ''),
                'email' => setting('showroom_email', ''),
            ],
        ])->setPaper('a4');
    }

    public function filename(Order $order): string
    {
        return 'Invoice-'.$order->order_no.'.pdf';
    }

    public function download(Order $order)
    {
        return $this->pdf($order)->download($this->filename($order));
    }
}
