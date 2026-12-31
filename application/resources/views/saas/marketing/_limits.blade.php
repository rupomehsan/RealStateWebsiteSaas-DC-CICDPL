{{-- What a plan includes. Needs $plan. --}}
@php $l = $plan->limits ?? []; @endphp
<li>{!! $ic('check', 17) !!}<span>{{ site_text('প্রপার্টি আর ইনকোয়ারিতে কোনো সীমা নেই') }}</span></li>
@foreach($plan->points() as $point)
    <li>{!! $ic('check', 17) !!}<span>{{ $point }}</span></li>
@endforeach
@if(!$sameTrial && $plan->trial_days > 0)
    <li>{!! $ic('check', 17) !!}<span>{{ site_text(':days দিন ফ্রি ট্রায়াল', ['days' => $num($plan->trial_days)]) }}</span></li>
@endif
<li class="{{ !empty($l['custom_domain']) ? '' : 'off' }}">{!! $ic(!empty($l['custom_domain']) ? 'check' : 'x', 17) !!}<span>{{ site_text('নিজের ডোমেইন') }}</span></li>
<li class="{{ !empty($l['sms_notifications']) ? '' : 'off' }}">{!! $ic(!empty($l['sms_notifications']) ? 'check' : 'x', 17) !!}<span>{{ site_text('SMS নোটিফিকেশন') }}</span></li>
