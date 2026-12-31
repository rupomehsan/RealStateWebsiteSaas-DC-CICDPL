@extends('saas.legal._page')
@section('content')
<h2>What information is kept</h2>
<p><b>Merchants:</b> name, e-mail, phone, shop details and payment records. <b>Buyers:</b> the name, phone and address given in an order. This information belongs to the merchant concerned; the Platform only stores and processes it.</p>
<h2>How it is used</h2>
<p>To run the service, and for billing, security and support. Information is not sold. Each shop's data is kept separate, and one shop cannot see another shop's data.</p>
<h2>Third parties</h2>
<p>Payment gateways (such as SSLCommerz), e-mail and SMS providers, and the hosting provider. They receive only the information they need.</p>
<h2>Storage and deletion</h2>
<p>Information is kept while the account is active, and deleted a set time after cancellation. Merchants can export all their own data from the admin panel at any time.</p>
<h2>Cookies</h2>
<p>Cookies and local storage are used where needed to keep login and the cart working.</p>
<h2>Contact</h2>
<p>{{ $email ?: '[Add the e-mail address for data requests]' }}</p>
@endsection
