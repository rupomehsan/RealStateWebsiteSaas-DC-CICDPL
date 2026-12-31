@extends('saas.legal._page')
@section('content')
<h2>Free trial</h2>
<p>No payment is taken during the trial, so there is nothing to refund.</p>
<h2>Monthly subscription</h2>
<p>If a technical fault keeps you from using the service within 7 days of payment, you get a full refund. In other cases the current month is not refunded, but the service stays on until the end of the period.</p>
<h2>Yearly subscription</h2>
<p>If you cancel within the first 14 days, you get a full refund. After that, the remaining full months are refunded in proportion [change this to match your policy].</p>
<h2>How to apply</h2>
<p>Contact {{ implode(' / ', array_filter([$email, $whatsapp])) ?: '[e-mail/WhatsApp]' }} with your invoice number and the reason. Once it is checked, the money is returned by the same payment method within 7–10 working days.</p>
@endsection
