<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContactMessageRequest;
use App\Models\ContactMessage;
use App\Models\Faq;
use Illuminate\Support\Facades\Schema;

class StaticPageController extends Controller
{
    public function about()
    {
        return view('storefront.about');
    }

    public function contact()
    {
        return view('storefront.contact');
    }

    public function sendContact(ContactMessageRequest $request)
    {
        try {
            if (! Schema::hasTable('contact_messages')) {
                throw new \RuntimeException('contact_messages table missing');
            }
            ContactMessage::create($request->safe()->only(['name', 'email', 'phone', 'subject', 'message']));
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'We could not send your message right now. Please call us instead.');
        }

        return redirect()->route('contact')->with('success', 'Thanks! Your message has been sent. We will reply within one business day.');
    }

    public function faq()
    {
        $faqs = collect();
        try {
            if (Schema::hasTable('faqs')) {
                $faqs = Faq::active()->get();
            }
        } catch (\Throwable) {
        }

        if ($faqs->isEmpty()) {
            $faqs = collect([
                ['How do I book a test ride?', 'Open any bike page and press "Book a Test Ride", or visit the Test Ride page. Pick a date and time slot and our team will confirm by phone.'],
                ['Which payment methods do you accept?', 'We accept Cash on Delivery, bKash, Nagad and cards via SSLCommerz. Bike bookings can be secured with a refundable token amount.'],
                ['Can I finance a bike with EMI?', 'Yes. Use the EMI calculator on any bike page to estimate monthly instalments. Our sales team will guide you through bank partners and paperwork.'],
                ['How long does delivery of spare parts take?', 'Inside Dhaka typically 1-2 working days, outside Dhaka 3-5 working days. You can follow your order on the Track Order page.'],
                ['Do you offer warranty on new bikes?', 'All new bikes ship with the manufacturer warranty. Genuine spare parts carry a limited warranty as stated on the product page.'],
                ['How do I book a service appointment?', 'Go to Service > Book a Service, choose a package or individual jobs, select your bike from your garage and pick a slot.'],
                ['Can I return or cancel an order?', 'Unshipped orders can be cancelled from your dashboard. Eligible items can be returned within 7 days of delivery in original condition.'],
            ])->map(fn ($f) => (object) ['question' => $f[0], 'answer' => $f[1]]);
        }

        return view('storefront.faq', compact('faqs'));
    }
}
