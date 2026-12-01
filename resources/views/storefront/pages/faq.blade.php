@php
    $questions = [
        [
            'question' => 'How do I know a part will fit my TV?',
            'answer' => 'Compare the part number (MPN) or board number on your original part with the one on our product page, and check the Compatibility section. If you are unsure, contact us with your TV model number and a photo of the part label.',
        ],
        [
            'question' => 'What is the difference between SKU and MPN?',
            'answer' => 'The SKU is our own stock code for the product. The MPN (manufacturer part number) is the number printed on the part itself by its maker. Searching by MPN is usually the fastest way to find an exact match.',
        ],
        [
            'question' => 'Do you sell new or used parts?',
            'answer' => 'Most parts are brand new. Some boards are professionally refurbished or used and tested; the condition is always shown on the product page.',
        ],
        [
            'question' => 'Do universal mainboards work with any TV?',
            'answer' => 'Universal boards support many panels but must be loaded with firmware that matches your screen’s resolution and LVDS configuration. Check the specifications and notes on the product page.',
        ],
        [
            'question' => 'Can I order online?',
            'answer' => 'Online checkout is being set up. For now, please contact us to place an order, quoting the SKU shown on the product page.',
        ],
        [
            'question' => 'Do you deliver outside Nigeria?',
            'answer' => 'Yes. We ship within Nigeria and internationally. See our shipping information page for details.',
        ],
        [
            'question' => 'What warranty do I get?',
            'answer' => 'Warranty terms vary by product type and condition and are listed on each product page. See our return policy for how to make a claim.',
        ],
    ];
@endphp

<x-layouts.page
    title="Frequently asked questions"
    description="Answers to common questions about finding compatible electronics spare parts, part numbers, warranty, ordering and delivery."
    intro="Quick answers about choosing parts, ordering and delivery.">

    @php
        $faqSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => collect($questions)->map(fn (array $item): array => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
            ])->all(),
        ];
    @endphp
    @push('structured-data')
        <script type="application/ld+json">@json($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
    @endpush

    <div class="max-w-3xl divide-y divide-line rounded-(--radius-card) border border-line">
        @foreach ($questions as $item)
            <details class="group p-5 [&_summary::-webkit-details-marker]:hidden" @if ($loop->first) open @endif>
                <summary class="flex cursor-pointer items-center justify-between gap-4 font-semibold text-ink-900">
                    <h2 class="text-base">{{ $item['question'] }}</h2>
                    <x-icon name="chevron-down" class="size-5 text-muted transition group-open:rotate-180" />
                </summary>
                <p class="mt-3 text-sm leading-6 text-ink-800">{{ $item['answer'] }}</p>
            </details>
        @endforeach
    </div>

    <p class="mt-8 text-sm text-muted">
        Still have a question? <a href="{{ route('pages.contact') }}" class="font-medium text-brand-700 underline underline-offset-2">Contact us</a>.
    </p>
</x-layouts.page>
