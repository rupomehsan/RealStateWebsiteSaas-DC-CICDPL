@extends('saas.legal._page')
@section('content')
<h2>1. The service</h2>
<p>{{ $app }} (the "Platform") provides merchants with software to run an online shop (product catalogue, cart, order management, CMS). The merchant is responsible for the shop, its products, its prices and its dealings with buyers.</p>
<h2>2. Account</h2>
<p>You must give correct information when you sign up. The merchant is responsible for keeping the account password secret. One merchant may open more than one shop.</p>
<h2>3. Subscription and payment</h2>
<p>After the free trial, a monthly or yearly fee is due according to the plan. If payment is not made on time, the shop is paused after a grace period of {{ $grace_days }} days. It runs again as soon as payment is made.</p>
<h2>4. Prohibited use</h2>
<p>Products that are illegal, fraudulent, counterfeit or banned under the laws of Bangladesh may not be sold. If the rules are broken, the Platform may close the shop without prior notice.</p>
<h2>5. Cancellation and data</h2>
<p>The merchant may cancel the subscription at any time. Data can be exported for {{ $purge_days }} days after cancellation; after that it may be deleted.</p>
<h2>6. Limitation of liability</h2>
<p>The Platform tries to provide an uninterrupted service as far as possible, but its liability for loss caused by technical faults or by third parties (payment gateways, couriers) is limited.</p>
<h2>7. Contact</h2>
<p>{{ implode(' · ', array_filter([$address, $email, $phone])) ?: '[Add your address, e-mail and phone number]' }}</p>
@endsection
