<x-layouts.page
    title="Terms and conditions"
    description="Terms and conditions for using the {{ config('store.name') }} website and buying electronics spare parts from us."
    intro="The terms that apply when you use this website or buy from us."
    draft>
    <div class="prose-store">
        <p><strong>Last updated:</strong> 27 November 2026 (draft)</p>

        <h2>About these terms</h2>
        <p>These terms apply to your use of this website and to purchases from {{ config('store.name') }}. By using the website or placing an order you agree to them.</p>

        <h2>Product information</h2>
        <p>We take care to describe parts accurately, including part numbers, specifications and compatibility. Compatibility lists are a guide; please confirm that the part matches your original before installation. Product images may be illustrative.</p>

        <h2>Prices</h2>
        <p>Prices are shown in Nigerian Naira (₦) unless stated otherwise. We may change prices at any time, but changes do not affect orders we have already confirmed.</p>

        <h2>Orders</h2>
        <p>An order is accepted only when we confirm it. We may decline or cancel an order, for example if an item is out of stock or a pricing error has occurred, in which case any payment made will be refunded.</p>

        <h2>Installation</h2>
        <p>Electronics repairs involve mains voltage and should be carried out by a qualified person. We are not responsible for damage or injury resulting from incorrect installation.</p>

        <h2>Warranty and returns</h2>
        <p>Warranty and returns are covered by our <a href="{{ route('pages.returns') }}">return policy</a>.</p>

        <h2>Trademarks</h2>
        <p>Brand and model names are used only to identify compatible equipment. Unless stated, we are not affiliated with or endorsed by those manufacturers.</p>

        <h2>Contact</h2>
        <p>Questions about these terms? <a href="{{ route('pages.contact') }}">Contact us</a>.</p>
    </div>
</x-layouts.page>
