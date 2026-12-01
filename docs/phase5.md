# PHASE 5 — GIG LOGISTICS, RESEND EMAIL & REAL-TIME CUSTOMER SUPPORT

## Project Context

We are building a professional electronics spare-parts ecommerce platform using:

- Laravel (PHP)
- MySQL
- Blade
- Tailwind CSS
- Alpine.js
- Cloudinary
- Redis where configured
- Laravel Reverb and Laravel Echo
- GIG Logistics API
- Resend transactional email API
- Paystack payment integration

Phases 1–4 have established the storefront, catalogue, admin dashboard, customer accounts, cart, wishlist, checkout, payment processing, order management, inventory, and invoices.

Before implementing anything, inspect the existing project thoroughly. Reuse existing models, tables, services, events, jobs, notifications, and components. Do not duplicate existing functionality or break previous phases.

---

# 1. GIG LOGISTICS INTEGRATION

Build a proper GIG Logistics integration using its official API and the credentials supplied by the project owner.

Documentation and API discovery:

- Developer portal: https://dev-portal.giglogistics.com/
- API documentation: https://api-docs.giglogistics.com/

Read the available documentation before implementation.

Do not assume endpoint names, request parameters, authentication methods, response formats, or webhook support. Confirm them from the actual documentation and credentials.

## 1.1 Architecture

Create a shipping integration architecture that separates the application from GIG Logistics.

Suggested components:

- ShippingProviderInterface
- GigLogisticsService
- ShippingRateService
- ShipmentCreationService
- ShipmentTrackingService
- ShipmentCancellationService, if supported
- ShippingWebhookController, if supported
- ShippingLabelService, if supported.

The application must not call GIG Logistics endpoints directly from controllers.

Keep API credentials in environment variables.

Create a configurable API client with:

- Authentication
- Request timeout
- Retry handling
- Error handling
- Request logging
- Response normalization.

Never expose API keys or secrets in logs or frontend responses.

## 1.2 Domestic Shipping

Support domestic deliveries within Nigeria.

Where supported by the official API, implement:

- Origin location
- Destination location
- Delivery service selection
- Package information
- Shipping rate quotation
- Shipment creation
- Shipment reference
- Waybill number
- Shipment tracking
- Delivery status.

Allow the administrator to configure the store's shipping origin and dispatch information.

Use the customer's actual delivery address.

Do not hardcode Uyo, Lagos, Abuja, or any other city as the origin.

## 1.3 International Shipping

Support international shipments where the GIG Logistics API and the merchant's account permit them.

Research and confirm:

- Available destination countries
- International shipment quotation
- Required sender information
- Required receiver information
- Customs information
- Package dimensions and weight
- Declared item value
- Currency requirements
- Shipment creation
- Tracking
- Available delivery services
- Restrictions on electronics spare parts.

Do not assume all countries are supported.

Do not assume that every spare part can be shipped internationally. Provide a mechanism to flag restricted products and destinations.

For international orders, support customs-related information where required, including:

- Item description
- Quantity
- Declared value
- Country of origin where known
- HS code where available
- Package weight and dimensions.

Do not invent HS codes or customs declarations.

## 1.4 Shipping Quotes

Implement real-time shipping quotation where supported.

The quotation process should:

1. Read the order's delivery address.
2. Read package details.
3. Request available shipping options.
4. Normalize provider responses.
5. Present available services and prices.
6. Save the selected shipping service and quote reference.
7. Revalidate the quote before shipment creation if required.

Do not present a manually configured shipping estimate as a live GIG quotation.

If the API is unavailable, provide a configurable fallback shipping method and clearly communicate that the amount is an estimate.

## 1.5 Package Management

Create package configuration for products.

Support:

- Weight
- Length
- Width
- Height
- Package quantity
- Fragile status
- Special handling notes.

Where product dimensions are missing, allow administrators to configure package dimensions during fulfillment.

Calculate total shipment weight and dimensions appropriately.

Do not silently submit incomplete package data when the carrier requires it.

## 1.6 Shipment Creation

Allow administrators to create a shipment from an eligible paid order.

The process should:

1. Validate the order.
2. Validate payment status.
3. Validate delivery address.
4. Validate package details.
5. Retrieve or validate the selected shipping service.
6. Submit the shipment to GIG Logistics.
7. Save the provider response.
8. Save the shipment reference and waybill number.
9. Update shipment status.
10. Record the administrator who initiated the shipment.

Protect against duplicate shipment creation.

If an API request times out, do not blindly retry shipment creation without checking whether the provider already created the shipment.

Use idempotency support if documented.

## 1.7 Shipment Tracking

Build a tracking service.

Customers should be able to view shipment progress from their order dashboard.

Administrators should be able to view detailed tracking information.

Normalize provider statuses into internal shipment statuses such as:

- Pending
- Shipment Created
- Picked Up
- In Transit
- Out for Delivery
- Delivered
- Delivery Failed
- Returned
- Cancelled.

Map only statuses that can be reliably identified from the provider's actual response.

Store tracking history rather than overwriting all previous tracking information.

If GIG provides webhooks, implement secure webhook handling.

If webhooks are unavailable, use scheduled tracking synchronization jobs with sensible polling intervals.

Do not repeatedly poll every shipment unnecessarily.

## 1.8 Shipment Database

Inspect the existing schema and extend it appropriately.

Suggested entities:

- shipments
- shipment_items
- shipment_tracking_events
- shipping_provider_requests
- shipping_rate_quotes.

Store:

- Internal shipment reference
- Order reference
- Provider
- Provider shipment ID
- Waybill number
- Service name
- Shipping cost
- Currency
- Origin
- Destination
- Package details
- Current status
- Tracking timestamps
- API response metadata where appropriate.

Avoid storing unnecessary personal data in provider logs.

---

# 2. RESEND TRANSACTIONAL EMAIL INTEGRATION

Integrate Resend using its official API and a suitable Laravel integration.

Official documentation:

https://resend.com/docs

Configure:

- RESEND_API_KEY
- RESEND_FROM_EMAIL
- RESEND_FROM_NAME.

Use environment variables. Never commit secrets.

## 2.1 Email Architecture

Create a clean notification system using Laravel notifications, mailables, queued jobs, or a combination where appropriate.

Avoid sending emails synchronously during checkout.

Use queues.

Support:

- Order confirmation
- Payment confirmation
- Payment failure
- Order processing
- Shipment confirmation
- Shipment tracking updates
- Out-for-delivery notification
- Delivery confirmation
- Cancellation
- Refund notification
- Account verification
- Password reset.

Reuse existing Phase 4 notification events instead of creating duplicate events.

## 2.2 Email Templates

Create professional, responsive HTML email templates consistent with the store's branding.

Templates should include:

- Store logo
- Brand colours
- Clear headings
- Order details where relevant
- Useful action links
- Customer support contact information
- Mobile-friendly layout.

Create reusable email layouts and components.

Avoid putting the entire email design inside notification classes.

## 2.3 Email Reliability

Implement:

- Queued delivery
- Failed job handling
- Retry policies
- Logging
- Email delivery records
- Duplicate notification protection where appropriate.

If supported by the Resend account and API, implement webhook handling for delivery events, bounces, complaints, and other useful events.

Verify webhook signatures using the documented method.

Do not assume delivery merely because the API accepted an email request.

Never send sensitive payment information in email.

---

# 3. REAL-TIME CUSTOMER SUPPORT CHAT

Implement real-time customer support chat using Laravel Reverb and Laravel Echo.

Use the existing Laravel broadcasting infrastructure where available.

Do not introduce a third-party chat service unless absolutely necessary.

## 3.1 Chat Architecture

Create:

- Conversations
- Conversation participants
- Messages
- Message attachments
- Read receipts
- Conversation status
- Assignment records where useful.

Suggested message types:

- Text
- Image
- File
- System message.

Create a clean service layer for conversation and message management.

## 3.2 Customer Chat Interface

Add a customer support chat interface.

Customers should be able to:

- Start a conversation
- Send messages
- Receive messages in real time
- View previous messages
- Upload supported attachments
- See message timestamps
- See read status
- See whether support is online, if presence support is configured.

Logged-in customers should have persistent chat history.

If guest chat is supported, design a secure guest identity and conversation-access mechanism.

Never allow one customer to access another customer's conversations.

## 3.3 Admin Chat Interface

Build an admin support inbox.

Administrators should be able to:

- View conversations
- Search conversations
- Filter by status
- Open conversations
- Reply in real time
- Assign conversations to staff where roles permit
- Mark conversations as resolved
- Reopen conversations
- View customer details
- View relevant customer orders where authorized.

Display unread message counts.

Use clear visual distinctions between customer messages, staff messages, and system messages.

## 3.4 Reverb and Broadcasting

Configure:

- Laravel Reverb
- Laravel Echo
- Private channels
- Channel authorization
- Authentication
- Queue workers.

Use private channels for customer conversations.

Ensure a customer can only subscribe to their own conversation channels and authorized staff can subscribe according to their permissions.

Do not broadcast private customer information to public channels.

Use queued broadcasting where appropriate.

Implement reconnection and message-loading behaviour so users do not lose messages when their internet connection drops.

## 3.5 Attachments

Use Cloudinary for image attachments where appropriate.

Validate:

- MIME type
- File size
- Allowed extensions
- Upload permissions.

Do not allow executable files or unsafe uploads.

Store attachment metadata in the database.

---

# 4. ADMIN SETTINGS

Extend the admin settings area to manage integrations.

Create settings for:

- GIG Logistics credentials and environment
- Shipping origin
- Default package information
- Resend configuration
- Store email addresses
- Chat availability
- Support contact information.

Secrets must remain encrypted or stored securely in environment configuration.

Do not display complete API secrets after saving.

Provide connection testing where supported.

Do not expose administrative integration settings to ordinary customers.

---

# 5. CUSTOMER ORDER EXPERIENCE

Update customer order pages to display:

- Shipment status
- Carrier name
- Waybill number
- Tracking information
- Delivery method
- Estimated delivery date when available
- Tracking history.

Provide a tracking link only when a valid provider tracking URL is available.

Customers should receive email notifications for meaningful shipment status changes.

Avoid sending repeated emails for unchanged tracking statuses.

---

# 6. ADMIN ORDER FULFILLMENT

Improve the admin order details page.

Administrators should be able to:

- Review paid orders awaiting dispatch
- Enter or confirm package dimensions
- Request live shipping quotations
- Select a shipping service
- Create shipments
- View waybills
- Print or download labels where supported
- Refresh tracking
- View tracking history
- Handle shipment exceptions.

Prevent shipment creation for unpaid or otherwise ineligible orders unless an explicitly authorized administrative override is implemented and audited.

Keep order status and shipment status separate.

A shipment being created does not automatically mean an order has been delivered.

---

# 7. SECURITY AND RELIABILITY

Implement:

- Secure API credential management
- Webhook signature validation
- Private channel authorization
- Rate limiting
- File upload validation
- Queue retries
- Idempotent event processing
- Duplicate shipment prevention
- API timeout handling
- Safe logging
- Audit logging.

Do not log API credentials, access tokens, payment secrets, or full sensitive customer records.

Ensure failed external service requests do not corrupt local orders.

External API failures must not cause customers to lose paid orders.

---

# 8. TESTING

Write automated tests for:

### GIG Logistics
- Authentication handling
- Rate quotation
- Invalid addresses
- Unsupported destinations
- Shipment creation
- Duplicate shipment prevention
- API timeout handling
- Tracking synchronization
- Invalid webhook signatures.

### Resend
- Notification generation
- Queue dispatch
- Template rendering
- Failed email handling
- Duplicate notification prevention
- Webhook event processing.

### Chat
- Conversation creation
- Customer authorization
- Staff authorization
- Message creation
- Private channel authorization
- Attachment validation
- Read receipts
- Reconnection and message history.

Use fake HTTP responses and mock external APIs. Do not make live API calls in automated tests.

---

# 9. SCOPE RESTRICTIONS

Do not implement:

- Multi-vendor marketplace
- Advanced AI chatbot
- WhatsApp integration
- SMS marketing campaigns
- Social media integrations
- Affiliate marketing
- Advanced CRM functionality.

Keep the scope focused on logistics, transactional email, and customer support chat.

---

# 10. COMPLETION CRITERIA

Phase 5 is complete when:

1. GIG Logistics credentials can be configured securely.
2. Domestic shipping quotations work where supported.
3. International shipping functionality is implemented only for verified supported destinations and services.
4. Administrators can create shipments from eligible orders.
5. Shipment references and waybill numbers are saved.
6. Customers can view tracking information.
7. Tracking updates are synchronized reliably.
8. Resend sends transactional emails through queued jobs.
9. Email templates are professional and responsive.
10. Laravel Reverb provides real-time customer support chat.
11. Customers can only access their own conversations.
12. Authorized administrators can manage support conversations.
13. Attachments are validated and securely stored.
14. Automated tests cover all critical integrations.
15. External service failures do not corrupt orders or payment records.

Before declaring completion, provide:

- Database changes
- New models and services
- New routes
- New jobs and events
- Environment variables
- Queue and Reverb configuration
- Required GIG Logistics account permissions
- Required Resend domain verification
- Manual deployment steps
- Any API capabilities that could not be verified or implemented.