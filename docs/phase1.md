# PHASE 1 — LARAVEL ELECTRONICS SPARE PARTS E-COMMERCE PROJECT

## Project Overview

Build the foundation of a professional, SEO-friendly, single-vendor electronics spare parts e-commerce platform.

The business has one seller: the platform owner. This is NOT a multi-vendor marketplace.

The store will sell electronics spare parts to customers in Nigeria and internationally.

The application will eventually include product management, inventory, shopping cart, wishlist, checkout, payments, GIG Logistics shipping, customer accounts, real-time chat, email notifications, and a comprehensive admin dashboard.

For this phase, focus exclusively on the core application foundation, reusable UI components, database setup, and public-facing storefront pages.

Do not attempt to implement all future functionality in Phase 1.

## Technology Stack

- Laravel (use the version installed by Composer)
- PHP
- MySQL
- Blade templates
- Tailwind CSS
- Alpine.js for lightweight interactions
- Vite
- Laravel Eloquent ORM
- Laravel migrations and seeders
- Pest or PHPUnit for testing

Use a clean, maintainable, modular Laravel architecture.

Do not introduce unnecessary frontend frameworks such as React, Vue, or Next.js.

## 1. Project Foundation

Configure the application for MySQL.

Create the appropriate environment configuration and database connection.

Establish the project structure for:

- Models
- Controllers
- Form Requests
- Services
- Policies
- Blade components
- Layouts
- Public pages
- Admin pages (reserved for later phases)
- Tests

Create a clean route structure.

Separate public storefront routes from future customer and admin routes.

Use named routes consistently.

Create a basic README.md documenting:
- Project setup
- Installation instructions
- Environment configuration
- Database migration commands
- Seeder commands
- Development server commands
- Project structure
- Phase 1 implementation details

Do not hardcode database credentials or API keys.

## 2. Design System and UI Components

Establish a consistent design system before building the pages.

Design direction:
- Modern and professional electronics e-commerce store.
- Premium, trustworthy appearance.
- Clean white or light neutral backgrounds.
- Dark text.
- One consistent brand accent color.
- Responsive desktop, tablet, and mobile layouts.
- Professional typography.
- Consistent spacing and border radius.
- Subtle hover effects.
- Good accessibility.
- Fast and lightweight interface.

Build reusable Blade components for:

- Buttons
- Inputs
- Select fields
- Textareas
- Checkboxes
- Badges
- Cards
- Modals
- Dropdowns
- Alerts
- Toast notifications
- Breadcrumbs
- Pagination
- Empty states
- Loading skeletons
- Product cards
- Product image galleries
- Price displays
- Stock status indicators
- Search bars

Create reusable layouts for:
- Public storefront
- Authentication pages
- Future admin dashboard

The storefront header must include:
- Brand logo
- Product search
- Navigation
- Shop categories
- Account link
- Wishlist icon
- Cart icon
- Mobile navigation

Create a consistent footer with:
- About the business
- Contact information
- Shop links
- Customer support
- Shipping information
- Return policy
- Privacy policy
- Terms and conditions
- Newsletter section

Use reusable components rather than duplicating markup.

## 3. Public Storefront Pages

Build the following pages:

### Homepage

Include:
- Hero section with prominent product search.
- Shop by category.
- Featured products.
- Popular electronics spare parts.
- Featured brands.
- Recently added products.
- Promotional banner.
- Why customers should shop with us.
- Customer reviews section (use clearly marked demo data).
- Newsletter subscription section.
- Footer.

### Shop Page

Route:
`/shop`

Include:
- Product grid.
- Search field.
- Category filter UI.
- Brand filter UI.
- Price filter UI.
- Stock availability filter UI.
- Sorting UI.
- Pagination.

The filters may initially use the seeded demo product data.

### Category Page

Route:
`/category/{slug}`

Include:
- Category title.
- Breadcrumb navigation.
- Category description.
- Product listing.
- Relevant filter UI.

### Brand Page

Route:
`/brand/{slug}`

Include:
- Brand information.
- Brand logo.
- Products associated with the brand.

### Product Detail Page

Route:
`/product/{slug}`

This page is extremely important.

It must be designed specifically for electronics spare parts.

The page should have:

1. Product image gallery.
2. Product title.
3. Brand/manufacturer.
4. SKU.
5. Manufacturer part number (MPN).
6. Price.
7. Availability/stock status.
8. Product type.
9. Short description.
10. Full product description.
11. Technical specifications.
12. Compatibility information.
13. Product condition.
14. Warranty information.
15. Quantity selector.
16. Add-to-cart button UI.
17. Wishlist button UI.
18. Shipping information section.
19. Related products.
20. Breadcrumbs.
21. SEO metadata.

Create a flexible technical specification display.

Electronics products do not all have the same specifications.

For example:

A TV screen may have:
- Screen size
- Resolution
- Panel technology
- Panel model
- Display type
- Connector type
- Refresh rate
- Compatible TV models

A TV backlight strip may have:
- Strip length
- LED quantity
- Voltage
- Connector type
- Strip model
- Compatible panel models
- Compatible TV models

A power board may have:
- Board number
- Input voltage
- Output voltage
- Output current
- Connector type
- Compatible TV models

A capacitor may have:
- Capacitance
- Voltage rating
- Tolerance
- Temperature rating
- Package type

The specification display must be flexible.

Do not create a product detail page with a fixed set of specifications that only works for one electronics category.

Use a structured, reusable specification component capable of displaying different technical attributes based on product type.

Use a clean two-column specification table or definition-list layout.

Support:
- Specification groups
- Specification labels
- Specification values
- Units
- Optional values
- Different product types

The product detail page should visually separate:
- General product information
- Technical specifications
- Compatibility
- Warranty
- Shipping details

Use demo data for now.

The product detail page should be ready to connect to the full product catalogue in Phase 2.

### Additional Public Pages

Build:
- About Us
- Contact Us
- FAQ
- Shipping Information
- Return Policy
- Privacy Policy
- Terms and Conditions

Create clean reusable page layouts.

Do not use fake business contact information. Use configurable placeholders.

## 4. Initial Database Schema

Create migrations for the initial foundation.

Include:

### Categories
- id
- name
- slug
- description
- image
- parent_id
- status
- timestamps

### Brands
- id
- name
- slug
- description
- logo
- status
- timestamps

### Products

Create the initial product model and migration with:
- id
- category_id
- brand_id
- name
- slug
- sku
- mpn
- product_type
- short_description
- description
- price
- currency
- stock_quantity
- condition
- warranty_information
- weight
- length
- width
- height
- status
- timestamps

### Product Specifications

Create a flexible schema that supports technical specifications.

Use a normalized structure or a suitable JSON structure for product specifications.

The architecture must allow the Phase 2 product catalogue to support different specification types without requiring new database columns for every product category.

### Product Images

Include:
- product_id
- image URL
- Cloudinary public ID (nullable for Phase 1)
- alt text
- sort order
- timestamps

The database should be designed so that Phase 2 can extend it without unnecessary restructuring.

Use appropriate foreign keys, indexes, and unique constraints.

Use decimal types for prices.

Do not store monetary values as floating-point numbers.

## 5. Demo Data

Create seeders for:
- Categories
- Brands
- Products
- Product specifications
- Product images

Include realistic electronics spare parts demo data.

Use products such as:
- Samsung TV backlight strips
- LG TV power boards
- Universal TV mainboards
- Television replacement screens
- Electronic capacitors
- LED drivers

Use placeholder images only where appropriate.

Make the seeded products suitable for demonstrating the flexible product detail page.

## 6. SEO Foundation

Implement basic technical SEO across all public pages.

Include:
- Dynamic page titles.
- Dynamic meta descriptions.
- Canonical URLs.
- Open Graph metadata.
- Twitter card metadata.
- Breadcrumbs.
- Semantic HTML.
- Image alt attributes.
- SEO-friendly slugs.
- Proper heading hierarchy.
- Responsive design.
- Basic sitemap.xml generation.
- Robots.txt.

Product pages should have metadata based on the product.

Category pages should have metadata based on the category.

Do not create duplicate metadata across all pages.

Prepare the product page structure for Product structured data in a later SEO phase.

## 7. Search

Create the initial product search interface.

Search should support:
- Product name
- SKU
- Manufacturer part number
- Brand

Use MySQL-based search for this phase.

The search interface should be designed so that Meilisearch or Laravel Scout can be integrated in a later phase without rewriting the entire storefront.

## 8. Code Quality

Follow Laravel conventions.

Requirements:
- Use controllers for HTTP handling.
- Use Eloquent relationships.
- Use Form Requests where validation is required.
- Avoid massive controllers.
- Avoid putting business logic directly in Blade templates.
- Use reusable Blade components.
- Use named routes.
- Use route model binding where appropriate.
- Avoid unnecessary packages.
- Avoid duplicated code.
- Keep methods readable.
- Use database transactions when appropriate.
- Include basic tests for public pages, product routes, and database relationships.

Do not create fake functionality.

If a button belongs to a future phase, either make it a clearly defined UI placeholder or disable it with an appropriate message.

Do not claim that cart, payment, shipping, or chat functionality works before it has been implemented.

## 9. Phase Boundaries

Phase 1 must NOT implement:

- Full shopping cart functionality.
- Wishlist persistence.
- Payment gateway integrations.
- GIG Logistics API integration.
- WebSocket chat.
- Resend email integration.
- Full customer account functionality.
- Full admin product CRUD.
- Advanced inventory management.
- Order management.
- Refund management.
- Wholesale pricing.
- Multi-currency checkout.

These will be implemented in subsequent phases.

## 10. Execution Instructions

Before coding:

1. Inspect the existing Laravel project.
2. Inspect the installed PHP and Laravel versions.
3. Inspect the existing files.
4. Check whether Tailwind CSS and Vite are already configured.
5. Avoid overwriting existing configurations unnecessarily.
6. Present a concise implementation plan.

Then implement Phase 1.

Do not stop after generating a plan.

After implementation:
- Run migrations.
- Run seeders.
- Run tests.
- Run the frontend build.
- Fix errors.
- Verify all public routes.
- Verify the product detail page with different electronics product types.
- Ensure the application works correctly.

At the end, provide:
- Files created.
- Files modified.
- Database migrations created.
- Routes implemented.
- Components created.
- Commands executed.
- Tests and build results.
- Any remaining issues.

Do not begin Phase 2 until Phase 1 is completed and reviewed.