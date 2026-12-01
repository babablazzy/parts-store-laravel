# PHASE 4 — CHECKOUT, PAYMENTS, ORDERS & INVENTORY MANAGEMENT

## Project Context

We are building a professional electronics spare-parts ecommerce platform using:

- Laravel (PHP)
- MySQL
- Blade templates
- Tailwind CSS
- Alpine.js
- Cloudinary for product media
- Redis for queues and caching (where configured)
- Paystack and/or Flutterwave for payments
- GIG Logistics integration will be implemented in a later phase.

Phases 1–3 have established the storefront, product catalogue, admin product management, customer accounts, address book, persistent shopping cart, and wishlist.

Before implementation, inspect the existing codebase, database schema, models, services, controllers, routes, Blade components, and previous phase work. Extend existing functionality rather than rebuilding it. Do not duplicate existing tables, models, or features.

## 1. Checkout Experience

Build a polished, responsive, multi-step checkout experience.

Checkout should support:

1. Customer information
2. Delivery address selection
3. Delivery method selection
4. Order summary
5. Payment method selection
6. Order confirmation

Requirements:

- Logged-in customers should be able to select a saved address or add a new one.
- Guest checkout should be supported.
- Guest customers must provide their name, email, phone number, and delivery address.
- Logged-in customers should not need to re-enter information already available in their profile.
- Allow customers to add delivery instructions.
- Clearly display item quantities, unit prices, discounts, subtotal, shipping estimate, and grand total.
- Allow customers to return to previous checkout steps without losing entered information.
- Validate all information on the server.
- Do not trust prices, quantities, discounts, or totals submitted by the browser.
- Recalculate all amounts using current database records before creating an order.

## 2. International and Local Checkout

The store serves both Nigerian and international customers.

Design checkout and pricing to accommodate:

- Nigeria
- Other supported countries
- International telephone numbers
- International postal codes
- State, province, region, and city fields
- Different address formats
- Different currencies where supported.

Use NGN as the initial store base currency.

Implement a proper currency architecture so that additional currencies can be introduced without rewriting checkout or order calculations.

Do not implement speculative exchange rates. If multi-currency display is not configured, show NGN prices consistently.

Persist the currency and exchange-rate information used for each order so historical orders do not change when currency settings are updated.

## 3. Shipping Calculation Foundation

Prepare a shipping calculation architecture that will later integrate with GIG Logistics.

Create a shipping service interface that supports:

- Shipping cost calculation
- Available delivery methods
- Delivery estimates
- Destination validation
- Shipping service metadata.

For this phase, implement a configurable shipping method system.

Administrators should be able to configure shipping methods, prices, delivery descriptions, and supported destinations.

Support:

- Flat-rate shipping
- Free shipping above a configurable order amount
- Destination-based shipping rules
- Local delivery options.

Do not hardcode shipping prices inside controllers or Blade files.

Design the architecture so GIG Logistics can replace or extend the manual shipping calculation service in Phase 5.

Clearly indicate when a shipping amount is an estimate rather than a confirmed carrier quotation.

## 4. Payment Integration

Implement payment processing using a clean payment gateway architecture.

Support Paystack initially, and structure the code so Flutterwave or another provider can be added without rewriting the checkout system.

Create:

- Payment gateway interface
- Paystack service
- Payment initialization
- Payment verification
- Payment transaction records
- Payment status management
- Payment callback handling
- Webhook handling.

Important requirements:

- Initialize payments from the server.
- Never mark an order as paid based only on a browser redirect.
- Verify transactions with the gateway server-to-server.
- Verify webhook signatures according to the provider's documentation.
- Ensure webhook processing is idempotent.
- Prevent duplicate payment records and duplicate order fulfillment.
- Store gateway transaction references.
- Store payment failure reasons where appropriate.
- Do not store card details, PINs, CVVs, or other sensitive payment credentials.
- Keep secret keys in environment variables.
- Provide sandbox/test mode support.

Payment statuses should include:

- Pending
- Processing
- Successful
- Failed
- Cancelled
- Refunded
- Partially refunded.

Order creation and payment initialization must be carefully designed so customers do not accidentally create duplicate orders when refreshing or retrying checkout.

## 5. Order Management

Create a complete order management system.

Suggested database entities:

- orders
- order_items
- order_addresses
- payments
- payment_refunds
- order_status_histories
- shipping_methods
- shipping_zones
- shipping_zone_rules.

Adapt the schema to existing tables rather than duplicating existing functionality.

Every order must have:

- Unique human-readable order number
- Customer reference where applicable
- Customer contact information
- Billing address where applicable
- Delivery address snapshot
- Currency
- Subtotal
- Discount amount
- Shipping amount
- Tax amount where applicable
- Grand total
- Payment status
- Order status
- Notes
- Creation and update timestamps.

Order items must preserve historical snapshots of:

- Product name
- SKU
- Product reference
- Unit price
- Quantity
- Discount
- Line total
- Relevant product specifications.

Do not rely solely on live product records to display historical orders. Products may be renamed, edited, unpublished, or deleted in the future.

## 6. Order Status Workflow

Implement a clear order lifecycle.

Suggested statuses:

- Pending Payment
- Confirmed
- Processing
- Ready for Dispatch
- Shipped
- Delivered
- Cancelled
- Returned.

Payment status and order status must remain separate.

For example, a successful payment does not automatically mean an order has been shipped.

Record every meaningful order status change in order_status_histories, including:

- Previous status
- New status
- User or administrator responsible
- Optional note
- Timestamp.

Implement business rules to prevent invalid status transitions.

## 7. Inventory Management

Build a reliable inventory reservation and deduction system.

Requirements:

- Track available stock.
- Track reserved stock.
- Prevent overselling.
- Validate stock availability during checkout.
- Reserve stock when an order is successfully placed according to the chosen payment workflow.
- Release reservations when payment fails or expires.
- Deduct stock when the order reaches the appropriate fulfillment point.
- Restore stock when a valid cancellation or return is processed.
- Record all stock movements.

Suggested inventory movement types:

- Stock received
- Stock adjustment
- Order reservation
- Reservation released
- Order fulfillment
- Customer return
- Damaged stock adjustment.

Use database transactions and row-level locking where necessary to prevent concurrent purchases from overselling stock.

Never allow stock quantities to become negative.

Do not delete inventory movement history.

Make inventory reservation expiry configurable. Use Laravel scheduled tasks and queues where appropriate.

## 8. Discounts and Coupons

Implement a basic but extensible coupon system.

Administrators should be able to create coupons with:

- Coupon code
- Fixed discount or percentage discount
- Minimum order amount
- Maximum discount
- Start date
- Expiry date
- Usage limit
- Per-customer usage limit
- Active/inactive status.

Support product-specific and category-specific coupon restrictions if practical.

Validate coupons on the server.

Prevent customers from applying expired, disabled, or exhausted coupons.

Persist the applied discount in the order snapshot.

Do not allow discounts to reduce an order below zero.

## 9. Customer Account — Orders

Extend the customer dashboard with:

- Order history
- Order details
- Order status
- Payment status
- Payment reference
- Downloadable invoice
- Delivery address
- Ordered products
- Reorder functionality where stock permits.

Customers must only be able to view their own orders.

Guest customers should receive a secure order confirmation link or order lookup mechanism. Do not expose order details through predictable order numbers alone.

## 10. Admin Dashboard — Orders

Build a professional admin order management interface.

Administrators should be able to:

- View all orders
- Search by order number
- Filter by order status
- Filter by payment status
- Filter by date range
- Filter by customer
- View full order details
- View payment transactions
- Update order status subject to valid transitions
- Add internal notes
- Add customer-visible notes where appropriate
- Cancel orders where permitted
- Process refunds through supported gateway functionality or record manually verified refunds.

Clearly distinguish internal notes from customer-visible notes.

Record administrator actions in an audit trail.

## 11. Invoices and Receipts

Generate professional downloadable PDF invoices and payment receipts.

Invoices should contain:

- Store logo and business information
- Invoice number
- Order number
- Invoice date
- Customer information
- Billing and delivery addresses
- Product descriptions
- SKU
- Quantities
- Unit prices
- Subtotal
- Discount
- Shipping
- Tax where applicable
- Total
- Payment status.

Use historical order snapshots.

Do not generate invoices with inconsistent or recalculated historical amounts.

## 12. Email Notifications — Foundation

Prepare event-based notification architecture for the Resend integration in Phase 5.

Create notification events for:

- Order placed
- Payment successful
- Payment failed
- Order confirmed
- Order processing
- Order shipped
- Order delivered
- Order cancelled
- Refund processed.

Use Laravel notifications or a clean notification service.

Queue notifications rather than slowing down checkout.

For now, use Laravel's configurable mail system or a development mail driver. Do not hardcode a provider.

Create clean, reusable email templates that can later be connected to Resend.

## 13. Security and Reliability

Implement:

- CSRF protection
- Server-side validation
- Authorization policies
- Rate limiting on checkout and payment endpoints
- Secure guest order access
- Payment signature verification
- Idempotency protection
- Database transactions
- Proper exception handling
- Audit logging for sensitive administrative actions.

Never expose payment secrets, internal exception traces, or sensitive customer data.

Use appropriate database indexes and foreign keys.

## 14. UI and User Experience

Maintain the established design system from previous phases.

Requirements:

- Consistent buttons, inputs, alerts, tables, cards, badges, and modals.
- Responsive mobile checkout.
- Clear loading states.
- Clear validation errors.
- Empty states for order history.
- Order success page.
- Payment failure and retry pages.
- Accessible form labels.
- No browser alert() dialogs.
- No inconsistent one-off styling.

Checkout must feel simple and trustworthy.

## 15. Testing

Write meaningful automated tests.

Cover:

- Guest checkout
- Authenticated checkout
- Address validation
- Cart validation
- Product price recalculation
- Coupon validation
- Shipping calculation
- Insufficient stock
- Concurrent stock reservation
- Order creation
- Payment initialization
- Payment verification
- Invalid webhook signature
- Duplicate webhook processing
- Payment failure
- Order status transitions
- Customer order authorization
- Invoice generation
- Inventory release and deduction.

Use gateway fakes or mocks for automated tests. Never use live payment credentials in automated tests.

## 16. Code Organization

Keep business logic out of controllers.

Use appropriate:

- Form Requests
- Policies
- Services
- Interfaces
- Events
- Listeners
- Notifications
- Jobs
- Enums or constants
- Database transactions.

Keep the application as a maintainable Laravel modular monolith.

Do not introduce unnecessary microservices or excessive abstractions.

## 17. Scope Restrictions

This phase should NOT implement:

- GIG Logistics live API integration
- Resend live integration
- WebSocket customer support chat
- Advanced shipment tracking
- Product reviews
- Affiliate systems
- Multi-vendor functionality.

Those belong to later phases.

## 18. Completion Criteria

Phase 4 is complete when:

1. Customers can complete checkout as guests or registered users.
2. Shipping methods and costs are calculated correctly.
3. Customers can pay through Paystack sandbox mode.
4. Payments are independently verified server-side.
5. Orders are created with complete historical snapshots.
6. Duplicate payment callbacks cannot duplicate fulfillment.
7. Inventory reservations prevent overselling.
8. Customers can view their order history and details.
9. Administrators can manage orders and payment statuses.
10. Invoices and receipts can be generated.
11. Order notifications are queued.
12. Automated tests cover the critical purchase and payment lifecycle.

Before declaring completion, run the automated test suite, fix failures, and provide a summary of the database changes, routes, services, environment variables, and any manual setup still required.