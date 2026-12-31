{{--
    Who runs the site. Registration number and phone are optional: a public
    page leaves them out, a draft marks them.
--}}
@props(['draft' => false, 'lang' => 'en'])

@php
    $labels = $lang === 'ms'
        ? ['name' => 'Nama perniagaan', 'number' => 'Nombor pendaftaran', 'address' => 'Alamat', 'email' => 'E-mel', 'phone' => 'Telefon']
        : ['name' => 'Business name', 'number' => 'Registration number', 'address' => 'Address', 'email' => 'Email', 'phone' => 'Phone'];
@endphp

<ul>
    <li>{{ $labels['name'] }}: <x-legal.value field="business_name" /></li>
    @if($draft || \App\Support\Legal::value('registration_number'))
        <li>{{ $labels['number'] }}: <x-legal.value field="registration_number" /></li>
    @endif
    <li>{{ $labels['address'] }}: <x-legal.value field="address" /></li>
    <li>{{ $labels['email'] }}:
        @if($email = \App\Support\Legal::value('contact_email'))
            <a href="mailto:{{ $email }}">{{ $email }}</a>
        @else
            <x-legal.value field="contact_email" />
        @endif
    </li>
    @if($draft || \App\Support\Legal::value('phone'))
        <li>{{ $labels['phone'] }}: <x-legal.value field="phone" /></li>
    @endif
</ul>
