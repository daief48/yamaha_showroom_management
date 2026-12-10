<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            'about' => ['About Apex Motors', <<<'HTML'
<p>Apex Motors was founded in Dhaka in 2008 by a small group of riders who were tired of buying bikes from showrooms that disappeared after the sale. Today we are one of the city's most trusted multi-brand motorcycle destinations, representing Yamaha, Honda, Suzuki, Bajaj, TVS, Hero, KTM, Royal Enfield, Kawasaki and Ducati under one roof.</p>
<h2>What we do</h2>
<p>We sell new and carefully inspected pre-owned motorcycles, stock thousands of genuine spare parts and riding gear, and run a full-service workshop staffed by factory-trained mechanics. Every bike we sell is delivered with complete paperwork, and every repair is backed by our 30-day labour guarantee.</p>
<h2>Our promise</h2>
<ul>
<li>Transparent pricing with no hidden fees. What you see on the tag is what you pay.</li>
<li>Genuine parts only, with a 6-month replacement warranty.</li>
<li>Honest advice. If a cheaper bike suits you better, we will tell you.</li>
<li>Post-sale care: free first service and priority workshop booking.</li>
</ul>
<h2>Visit us</h2>
<p>House 12, Road 5, Banani, Dhaka 1213. Open Saturday to Thursday, 10:00 AM to 8:00 PM. Closed on Fridays.</p>
HTML],
            'terms' => ['Terms & Conditions', <<<'HTML'
<p>These terms govern your use of the Apex Motors website and your purchases of motorcycles, spare parts and workshop services. By placing an order or booking you agree to them.</p>
<h2>1. Orders and pricing</h2>
<p>All prices are in Bangladeshi Taka (BDT) and may change without notice until an order is confirmed. We reserve the right to cancel an order if an item is mispriced or unavailable; any payment already received will be refunded in full.</p>
<h2>2. Payments</h2>
<p>Spare part orders can be paid by cash on delivery or, where enabled, through SSLCommerz, bKash or Nagad. An order is treated as paid only after the payment gateway confirms the transaction to our server.</p>
<h2>3. Delivery</h2>
<p>Delivery charges are shown at checkout (standard rates: Dhaka ৳60, outside Dhaka ৳120; free above the displayed threshold). Delivery times are estimates and not guaranteed.</p>
<h2>4. Returns and refunds</h2>
<p>Unused parts in original packaging may be returned within 7 days of delivery. Refunds are issued to the original payment method within 7 working days of the return being received and inspected.</p>
<h2>5. Motorcycle bookings</h2>
<p>A booking amount reserves a motorcycle for up to 7 days. The booking amount is adjusted against the final price and is refundable if the booking is cancelled before registration formalities begin.</p>
<h2>6. Workshop services</h2>
<p>Service estimates are indicative. The final cost is confirmed after inspection and we will seek your approval before any additional work. Vehicles left unclaimed for more than 30 days after completion may incur storage charges.</p>
<h2>7. Warranty</h2>
<p>New motorcycles carry the manufacturer's warranty. Genuine parts carry a 6-month replacement warranty. Warranty does not cover misuse, accidents or unauthorised modifications.</p>
<h2>8. Contact</h2>
<p>Questions about these terms? Email hello@apexmotors.test or call +880 1711-000100.</p>
HTML],
            'privacy' => ['Privacy Policy', <<<'HTML'
<p>Apex Motors respects your privacy. This policy explains what personal information we collect, why we collect it and how we protect it.</p>
<h2>Information we collect</h2>
<ul>
<li>Account details: name, email address, phone number and password (stored hashed).</li>
<li>Delivery details: addresses you provide when ordering parts.</li>
<li>Vehicle details: the bikes you add to your garage and your service history.</li>
<li>Order and payment records. We never see or store your card number; online payments are handled by the payment gateway.</li>
</ul>
<h2>How we use it</h2>
<p>We use your information to process orders, schedule services and test rides, send order and service updates, and respond to your enquiries. We send promotional messages only if you opt in.</p>
<h2>Sharing</h2>
<p>We share data only with delivery partners and payment gateways as needed to fulfil your order, or when required by law. We do not sell personal data.</p>
<h2>Your rights</h2>
<p>You can view and update your details from your profile at any time and may request deletion of your account by contacting us.</p>
<h2>Security and cookies</h2>
<p>We use encrypted connections, hashed passwords and role-based access for staff. We use essential cookies to keep you signed in and remember your cart.</p>
<h2>Contact</h2>
<p>Privacy questions: hello@apexmotors.test.</p>
HTML],
        ];
        foreach ($pages as $slug => [$title, $body]) {
            Page::updateOrCreate(['slug' => $slug], ['title' => $title, 'body' => $body]);
        }
    }
}
