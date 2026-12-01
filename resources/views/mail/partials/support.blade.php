@php
    $contact = config('store.contact');
    $channels = array_filter([
        $contact['phone'] ? 'call '.$contact['phone'] : null,
        $contact['whatsapp'] ? 'WhatsApp '.$contact['whatsapp'] : null,
    ]);
@endphp
Need help? Reply to this email{{ $channels ? ', '.implode(', ', $channels) : '' }}, or visit [our contact page]({{ route('pages.contact') }}).
