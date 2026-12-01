<x-layouts.page
    title="Shipping information"
    description="How {{ config('store.name') }} packages and delivers electronics spare parts within Nigeria and internationally, including fragile TV screens."
    intro="How we pack and deliver your parts."
    draft>
    <div class="prose-store">
        <h2>Where we deliver</h2>
        <p>We deliver to addresses across Nigeria and ship internationally. Delivery options available to you depend on your location and the size of your order.</p>

        <h2>Delivery costs and times</h2>
        <p>
            Delivery costs are based on your destination and on the weight and package size of the items you order. Each
            product page lists its shipping weight and package dimensions. Exact costs and estimated delivery times will be shown
            at checkout when online ordering opens; until then, we will confirm them when you order with us directly.
        </p>

        <h2>Packaging</h2>
        <ul>
            <li>Circuit boards are shipped in anti-static bags with protective padding.</li>
            <li>Screens and display panels are double-boxed with rigid corner protection.</li>
            <li>Small components are packed in labelled bags so values are easy to identify.</li>
        </ul>

        <h2>Fragile items</h2>
        <p>
            Please inspect screens and panels in the presence of the courier where possible, and report any visible transit
            damage to us within 24 hours of delivery with photos of the packaging and the item.
        </p>

        <h2>Questions</h2>
        <p>For help with a delivery, <a href="{{ route('pages.contact') }}">contact us</a> with your order details.</p>
    </div>
</x-layouts.page>
