<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['How do I book a test ride?', 'Open any bike page and click "Book a test ride", or visit the Test Ride page, choose the bike, a date and a time slot. Our team will confirm by phone or SMS. Please bring your valid driving licence.'],
            ['Can I buy a motorcycle on EMI?', 'Yes. Use the EMI calculator on any bike page to estimate monthly instalments. We work with partner banks and NBFIs; typical down payment is 20% with tenure up to 48 months. Our sales team will guide you through the paperwork.'],
            ['What documents are needed to purchase a bike?', 'You need your NID or passport copy, two passport-size photographs and a valid driving licence. Registration and tax token are handled by our team after purchase; fees are quoted upfront.'],
            ['Do you sell used motorcycles?', 'We list inspected pre-owned bikes with service history, odometer reading and owner count. Each used bike passes a 40-point check and includes a 3-month service warranty.'],
            ['How much is delivery for spare parts?', 'Delivery is ৳60 inside Dhaka and ৳120 outside Dhaka. Orders of ৳5,000 or more qualify for free delivery. Dhaka orders typically arrive in 1-2 days; other districts in 3-5 days.'],
            ['Which payment methods do you accept?', 'Cash on delivery is available on all part orders. Online payments (cards, bKash, Nagad via SSLCommerz) are enabled when your order checkout shows them. Showroom purchases can be paid by cash, bank transfer or EMI.'],
            ['Can I return or exchange a spare part?', 'Unused parts in original packaging can be returned within 7 days of delivery. Electrical parts are exchangeable only if defective. Contact us with your order number to start a return.'],
            ['How do I book a service appointment?', 'Go to Service Center, choose a service or package, pick your bike from your garage, then select a date and slot. The workshop confirms every request. The workshop is closed on Fridays.'],
            ['How accurate is the service cost estimate?', 'The estimate is based on the service price and your bike\'s engine size. The final cost is confirmed after inspection, and we will always call you before doing any work beyond the estimate.'],
            ['Do your bikes come with a warranty?', 'New bikes carry the manufacturer\'s warranty (typically 2 years or 24,000 km depending on the brand). Genuine parts carry a 6-month replacement warranty, and our workshop guarantees its labour for 30 days.'],
        ];
        foreach ($rows as $i => [$q, $a]) {
            Faq::updateOrCreate(['question' => $q], ['answer' => $a, 'sort' => $i, 'is_active' => true]);
        }
    }
}
