# PHASE 3 — CUSTOMER ACCOUNTS, SHOPPING CART & WISHLIST

## Project Context

We are building a single-vendor electronics spare parts e-commerce platform using:

- Laravel
- PHP
- MySQL
- Blade
- Tailwind CSS
- Alpine.js
- Vite

Phase 1 established the application foundation and public pages.

Phase 2 implemented the product catalogue, product types, technical specifications, category management, brand management, Cloudinary media management, inventory foundation, and admin product management.

Phase 3 must extend the existing project.

DO NOT recreate the application.
DO NOT replace existing working functionality.
DO NOT modify the existing design system unnecessarily.
DO NOT introduce multi-vendor functionality.

Before coding, inspect the current application and understand its existing models, database schema, routes, components, authentication, and product catalogue.

The objective is to build a complete customer account system, persistent cart, wishlist, and customer dashboard.

# 1. Customer Authentication

Implement secure customer authentication.

Features:
- Customer registration.
- Customer login.
- Customer logout.
- Forgot password.
- Password reset.
- Email verification foundation.
- Remember me.
- Session management.
- Account activation status.
- Account profile management.

Registration fields:
- First name.
- Last name.
- Email address.
- Phone number.
- Password.
- Password confirmation.

Requirements:
- Email must be unique.
- Passwords must be securely hashed.
- Validate all registration and login fields.
- Prevent inactive customers from accessing their accounts.
- Protect authenticated customer routes.
- Maintain separation between customer authentication and admin authorization.
- Do not allow customers to register as administrators.

Use Laravel's existing authentication capabilities where possible.

Do not unnecessarily create a separate customer table if the existing users table can properly support the requirements.

# 2. Customer Account Dashboard

Create a professional customer dashboard.

Route:
`/account`

Dashboard sections:
- Welcome message.
- Account overview.
- Recent orders placeholder.
- Wishlist summary.
- Saved addresses summary.
- Account profile shortcut.
- Shopping cart shortcut.
- Account security shortcut.

Recent orders should display a proper empty state because order management is not implemented until Phase 4.

Do not fabricate customer orders.

Create a responsive customer account layout with:
- Account sidebar.
- Mobile navigation.
- Page header.
- Breadcrumbs.
- Main content area.

Use the existing design system.

# 3. Customer Profile Management

Route:
`/account/profile`

Features:
- View profile.
- Edit first name.
- Edit last name.
- Edit email address.
- Edit phone number.
- Update profile information.

Requirements:
- Validate all fields.
- Email must remain unique.
- Changing email should require verification before it becomes the verified email.
- Record updated timestamps.
- Display success and error notifications.
- Prevent unauthorized profile access.

# 4. Address Book

Route:
`/account/addresses`

Implement customer address management.

Features:
- Add address.
- Edit address.
- Delete address.
- View addresses.
- Set default shipping address.
- Set default billing address.

Address fields:

- Address title (Home, Office, etc.).
- Recipient name.
- Phone number.
- Country.
- State or region.
- City.
- Postal code.
- Street address.
- Apartment, suite, or additional address information.
- Address type.
- Default shipping address.
- Default billing address.

The address system must support Nigeria and international countries.

Do not hardcode Nigerian states as the only supported regions.

Use country-aware validation where appropriate.

Requirements:
- Customers can only manage their own addresses.
- A customer may have multiple addresses.
- A customer can have only one default shipping address.
- A customer can have only one default billing address.
- Deleting an address must correctly handle default address reassignment.

Prepare this address structure for use in the Phase 4 checkout.

# 5. Persistent Shopping Cart

Implement a fully functional shopping cart.

The cart must work for both:
- Guest customers.
- Authenticated customers.

Create appropriate database tables.

Suggested tables:

## carts
- id
- user_id nullable
- session_id nullable
- currency
- status
- expires_at nullable
- timestamps

## cart_items
- id
- cart_id
- product_id
- product_variant_id nullable
- quantity
- timestamps

Review the existing product and variant schema before implementing these tables.

Add appropriate foreign keys and unique constraints.

The cart must persist in the database.

Do not implement the cart only using browser localStorage.

## Cart functionality

- Add product to cart.
- Remove product.
- Update quantity.
- View cart.
- Clear cart.
- Display product image.
- Display product name.
- Display SKU.
- Display unit price.
- Display quantity.
- Display subtotal.
- Display cart total.
- Continue shopping.
- Proceed to checkout placeholder.

The cart must be responsive.

## Cart business rules

1. Never trust product prices supplied by the browser.
2. Retrieve current product prices from the database.
3. Validate product availability.
4. Validate stock quantity.
5. Reject invalid quantities.
6. Prevent adding archived products.
7. Prevent adding unpublished products.
8. Prevent adding products that do not permit backorders when stock is insufficient.
9. Recalculate totals server-side.
10. Validate stock again when updating cart quantities.

Cart quantities must be positive integers.

Use decimal-safe monetary calculations.

Do not reserve stock in this phase.

Inventory reservation will be implemented in Phase 4.

# 6. Guest Cart and Login Cart Merging

This feature is mandatory.

When a guest customer adds products to their cart and subsequently registers or logs in, the guest cart should merge into the customer's authenticated cart.

Merge rules:

- Existing matching cart items should have their quantities combined.
- Different products should remain separate.
- Product variants must be handled correctly.
- Invalid or unavailable products should be excluded or flagged.
- Stock limits must be respected.
- Cart totals must be recalculated.
- Guest cart should be marked as merged or cleared.
- The customer's existing cart should not be lost.

Use database transactions.

Protect against duplicate merges.

Do not create multiple active carts for the same authenticated customer.

# 7. Wishlist System

Implement a complete wishlist.

Suggested tables:

## wishlists
- id
- user_id
- name
- is_default
- visibility
- timestamps

## wishlist_items
- id
- wishlist_id
- product_id
- timestamps

Features:
- Create wishlist.
- Rename wishlist.
- Delete wishlist.
- Add product.
- Remove product.
- View wishlist.
- Move product to cart.
- Check product availability.
- Display current product price.
- Display product images.

Allow multiple wishlists per customer.

Each customer should have a default wishlist.

Prevent duplicate products in the same wishlist.

Wishlist products should remain saved even when they are temporarily out of stock.

Do not reserve inventory for wishlist products.

## Wishlist UI

Create:
`/account/wishlist`

Include:
- Product grid.
- Product images.
- Product title.
- SKU.
- Price.
- Stock status.
- Add to cart button.
- Remove from wishlist button.
- Empty wishlist state.

Also implement a wishlist toggle on the public product detail page.

For guest customers, wishlist functionality should require login. Display a clear login prompt when a guest attempts to add a product to their wishlist.

# 8. Cart UI and Interactions

Create:
`/cart`

Use the existing UI component system.

The cart page should include:
- Page title.
- Breadcrumbs.
- Cart item list.
- Quantity controls.
- Remove item.
- Product image.
- Product details.
- Unit price.
- Item subtotal.
- Cart summary.
- Continue shopping button.
- Checkout button.

Cart quantity changes should update the cart without unnecessary full page reloads.

Use Alpine.js or the existing frontend interaction approach.

Display loading states during requests.

Display clear success and error messages.

Do not use JavaScript to calculate the authoritative cart total.

The server must return the recalculated cart totals.

# 9. Cart Icon and Mini Cart

Implement a reusable cart component in the storefront header.

Features:
- Cart item count.
- Mini cart dropdown or drawer.
- Recently added cart items.
- Product images.
- Product names.
- Quantity.
- Subtotal.
- View cart.
- Checkout shortcut.

The cart item count should reflect the actual persisted cart.

Update the cart component after successful cart operations.

For guests, use the current session cart.

For authenticated users, use the customer's active cart.

# 10. Product Detail Page Integration

Connect the existing product detail page to the cart and wishlist.

Features:
- Quantity selector.
- Add to cart.
- Add to wishlist.
- Cart success notification.
- Stock validation.
- Product availability display.

Ensure the product detail page continues to display:
- Electronics product specifications.
- Compatibility information.
- Product type.
- SKU.
- MPN.
- Product images.
- Warranty.
- Price.

Do not break the Phase 2 product specifications component.

# 11. Customer Account Security

Implement:
- Authorization policies.
- Secure session handling.
- CSRF protection.
- Rate limiting for authentication routes.
- Password reset token expiration.
- Input validation.
- Ownership checks.

Customers must not be able to:
- Access another customer's cart.
- Access another customer's wishlist.
- Access another customer's addresses.
- Edit another customer's profile.
- Delete another customer's wishlist items.

Use Laravel policies or equivalent authorization mechanisms.

Do not rely only on frontend checks.

# 12. Database Design

Review the existing schema before implementing migrations.

Create or update:
- users
- carts
- cart_items
- wishlists
- wishlist_items
- addresses

Do not duplicate existing tables.

Use foreign keys.

Use appropriate indexes.

Use unique constraints to prevent duplicate cart and wishlist items.

Ensure database relationships are defined correctly in Eloquent models.

Use soft deletes only where they provide a genuine business benefit.

# 13. Testing

Write tests for:

## Authentication
- Customer registration.
- Customer login.
- Customer logout.
- Password reset.
- Account access restrictions.

## Profile
- Profile updates.
- Email uniqueness.
- Unauthorized profile access.

## Address Book
- Address creation.
- Address update.
- Address deletion.
- Default address management.
- Ownership authorization.

## Cart
- Add product.
- Update quantity.
- Remove product.
- Clear cart.
- Stock validation.
- Price recalculation.
- Guest cart persistence.
- Authenticated cart persistence.
- Cart merging.

## Wishlist
- Add product.
- Remove product.
- Multiple wishlists.
- Duplicate prevention.
- Wishlist ownership.

## Storefront
- Product detail integration.
- Cart icon count.
- Mini cart.
- Wishlist toggle.
- Cart responsive layout.

Run all Phase 1 and Phase 2 tests.

Do not break existing catalogue or admin functionality.

# 14. Phase Boundaries

Do not implement:
- Payment gateways.
- Order placement.
- Payment verification.
- Refunds.
- Shipping API integration.
- GIG Logistics.
- Shipment creation.
- Shipment tracking.
- WebSocket chat.
- Resend email integration.
- Advanced inventory reservation.

These are reserved for Phase 4 and Phase 5.

The checkout button should point to a clearly marked checkout placeholder or a route that indicates checkout will be available in Phase 4.

Do not create fake orders or payment transactions.

# 15. Execution Instructions

Before coding:

1. Inspect the existing Laravel project.
2. Review all relevant models and migrations.
3. Review the existing customer authentication.
4. Review product and variant relationships.
5. Review the existing storefront design.
6. Present a concise implementation plan.

Then implement Phase 3 completely.

After implementation:
- Run migrations.
- Run seeders if needed.
- Run automated tests.
- Run the frontend build.
- Fix errors.
- Verify guest cart behavior.
- Verify authenticated cart behavior.
- Verify cart merging.
- Verify wishlist behavior.
- Verify customer address management.
- Verify authorization.

At the end, provide:
- Files created.
- Files modified.
- Database migrations.
- Routes added.
- Components created.
- Features implemented.
- Tests and build results.
- Remaining issues.

Do not begin Phase 4 until Phase 3 is completed and reviewed.