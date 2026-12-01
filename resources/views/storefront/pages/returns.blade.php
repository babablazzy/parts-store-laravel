<x-layouts.page
    title="Return policy"
    description="Return and warranty policy for electronics spare parts bought from {{ config('store.name') }}: eligibility, timeframes and how to make a claim."
    intro="What to do if a part is faulty, damaged or not what you ordered."
    draft>
    <div class="prose-store">
        <h2>Warranty periods</h2>
        <p>Each product page shows the warranty that applies to that item. Warranty periods differ by product type and condition (new, refurbished or used).</p>

        <h2>Eligible returns</h2>
        <ul>
            <li>Items that are faulty on arrival or fail within their warranty period.</li>
            <li>Items that arrive damaged in transit (report within 24 hours of delivery).</li>
            <li>Items that differ from the product description or part number ordered.</li>
        </ul>

        <h2>Returns we cannot accept</h2>
        <ul>
            <li>Parts damaged by incorrect installation, wrong voltage, liquid or physical impact.</li>
            <li>Parts that have been modified, soldered or had labels or seals removed.</li>
            <li>Mainboards programmed with incorrect firmware by the customer.</li>
            <li>Parts ordered incorrectly where the description and part number were accurate, unless agreed with us in advance.</li>
        </ul>

        <h2>How to make a claim</h2>
        <ol>
            <li><a href="{{ route('pages.contact') }}">Contact us</a> with your order details, the SKU and a description of the problem.</li>
            <li>Include photos or a short video showing the fault where possible.</li>
            <li>We will confirm whether the item is eligible and explain how to send it back.</li>
            <li>Once received and inspected, we will replace the item or issue a refund.</li>
        </ol>
    </div>
</x-layouts.page>
