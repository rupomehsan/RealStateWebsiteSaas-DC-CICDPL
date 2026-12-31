@extends('saas.legal._page')
@section('content')
<h2>Getting started</h2>
<ol>
    <li><a href="/signup">Sign up</a>, choose your shop's name and address, and enter the code we e-mail you.</li>
    <li>In the admin panel, add your logo and contact number under "Site settings", then your own products, prices and delivery areas.</li>
    <li>Arrange the hero section, gallery, FAQ and reviews under "Content Management".</li>
    <li>Put your shop link on your Facebook page or in an ad. Orders appear under "Orders" in the admin panel.</li>
</ol>
<h2>Frequently asked questions</h2>
@if($domain_plans)
<p><b>Can I use my own domain?</b> Yes, {{ $domain_plans }}. Add it under Admin → "Custom domain" and set the DNS record shown there.</p>
@endif
<p><b>How do I pay?</b> Admin → "Billing and plan". Pay online (card/bKash), or use Send Money on bKash/Nagad and enter the Transaction ID.</p>
<p><b>What happens if I pay late?</b> The shop stays on for {{ $grace_days }} days. After that it is paused, but all your data stays safe.</p>
<p><b>Can I download my data?</b> Yes, you can download all of it as JSON from the billing page.</p>
<h2>Support</h2>
<p>WhatsApp: {{ $whatsapp ?: '[add number]' }} · E-mail: {{ $email ?: '[add address]' }} · Hours: {{ $hours ?: '[for example 10 am – 8 pm]' }}</p>
@endsection
