<?php

namespace App\Services;

use App\Models\BikeBooking;
use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceService
{
    /** Shared company / issuer block for every document. */
    private function company(): array
    {
        return [
            'name' => setting('invoice_company_name', setting('site_name', 'Apex Motors')),
            'tagline' => setting('site_tagline', ''),
            'address' => setting('invoice_company_address', setting('showroom_address', '')),
            'phone' => setting('showroom_phone', ''),
            'email' => setting('showroom_email', ''),
            'bin' => setting('invoice_bin', ''),
            'established' => setting('established_year', ''),
            'footer' => setting('invoice_footer_note', ''),
        ];
    }

    public function pdf(Order $order): \Barryvdh\DomPDF\PDF
    {
        $order->loadMissing(['items', 'payments', 'coupon']);

        return Pdf::loadView('invoices.order', [
            'order' => $order,
            'company' => $this->company(),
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

    public function bikeBookingPdf(BikeBooking $booking): \Barryvdh\DomPDF\PDF
    {
        $booking->loadMissing(['bike.brand', 'user']);

        return Pdf::loadView('invoices.bike-booking', [
            'booking' => $booking,
            'company' => $this->company(),
        ])->setPaper('a4');
    }

    public function bikeBookingFilename(BikeBooking $booking): string
    {
        return 'Booking-'.$booking->booking_no.'.pdf';
    }

    public function downloadBikeBooking(BikeBooking $booking)
    {
        return $this->bikeBookingPdf($booking)->download($this->bikeBookingFilename($booking));
    }
}
