# PHASE 2 — ELECTRONICS PRODUCT CATALOGUE & ADMIN MANAGEMENT

## Project Context

We are developing a single-vendor electronics spare parts e-commerce platform using Laravel, PHP, MySQL, Blade, Tailwind CSS, and Alpine.js.

Phase 1 established:
- Core Laravel application.
- Public storefront.
- Reusable UI components.
- Initial database schema.
- Homepage.
- Shop page.
- Category pages.
- Brand pages.
- Product detail page.
- Basic SEO.
- Demo products.

This phase must extend the existing project.

DO NOT recreate the project.
DO NOT replace the existing UI.
DO NOT unnecessarily restructure the existing application.
DO NOT delete working Phase 1 functionality.

Before implementation, inspect the existing application and understand its models, migrations, routes, Blade components, controllers, and design system.

The goal of Phase 2 is to create a fully functional product catalogue and administrative product management system.

# 1. Admin Authentication and Access Control

Implement the foundation of the admin authentication system.

Requirements:
- Secure admin login.
- Admin logout.
- Admin middleware.
- Role-based access control.
- Admin route protection.
- Password hashing.
- Session security.
- CSRF protection.

The application is single-vendor.

There should be no seller registration, vendor dashboard, seller commission, or marketplace functionality.

The owner is the primary administrator.

Prepare permissions for future roles:
- Super Admin
- Product Manager
- Inventory Manager
- Support Staff

Use a suitable permission package such as Spatie Laravel Permission if it fits the existing application.

Do not grant public users access to admin routes.

# 2. Admin Dashboard

Build a professional admin dashboard using the existing design system.

Dashboard cards:
- Total Products
- Active Products
- Draft Products
- Out of Stock Products
- Low Stock Products
- Total Categories
- Total Brands
- Inventory Value

Include:
- Recent products.
- Recently updated products.
- Low stock products.
- Quick actions.
- Product creation shortcut.

Inventory value should use the cost price, not the retail price, where cost information exists.

Do not fabricate sales statistics in this phase.

The dashboard should be responsive and usable on desktop and mobile.

# 3. Advanced Product Catalogue

Implement complete product management.

Admin features:
- Create product.
- Edit product.
- View product.
- Delete product.
- Archive product.
- Restore archived product.
- Publish product.
- Unpublish product.
- Duplicate product.
- Search products.
- Filter products.
- Sort products.
- Paginate products.
- Bulk actions.

Product table columns:
- Product Image
- Product Name
- SKU
- MPN
- Brand
- Category
- Price
- Stock
- Status
- Updated At
- Actions

Filters:
- Category
- Brand
- Product Type
- Product Status
- Stock Status
- Price Range

Use server-side pagination.

Avoid loading the entire catalogue into memory.

# 4. Product Types and Dynamic Specifications

This is one of the most important requirements.

Implement a flexible electronics product specification system.

The system must allow the administrator to define product types and their corresponding specification fields.

Example product types:

## TV Screens

Specifications:
- Screen Size
- Resolution
- Panel Technology
- Panel Model
- Display Type
- Refresh Rate
- Connector Type
- Compatible TV Models

## TV Backlight Strips

Specifications:
- Strip Length
- LED Quantity
- LED Type
- Voltage
- Connector Type
- Strip Model
- Compatible Panel Models
- Compatible TV Models

## TV Mainboards

Specifications:
- Board Number
- Processor
- RAM
- Storage
- Wi-Fi Support
- Bluetooth Support
- Connector Types
- Compatible TV Models

## TV Power Boards

Specifications:
- Board Number
- Input Voltage
- Output Voltage
- Output Current
- Connector Type
- Compatible TV Models

## Capacitors

Specifications:
- Capacitance
- Voltage Rating
- Tolerance
- Temperature Rating
- Package Type
- Polarity

## Integrated Circuits

Specifications:
- IC Number
- Manufacturer
- Package Type
- Operating Voltage
- Pin Count
- Function

## Other Electronics Parts

The administrator must be able to create new product types and specification fields without editing application source code.

Specification field types must support:
- Text
- Number
- Decimal
- Boolean
- Select
- Multi-select
- Measurement with unit
- Long text

Each specification field should support:
- Name
- Label
- Field type
- Unit
- Required or optional
- Sort order
- Options where applicable
- Active/inactive status

Use a proper normalized relational schema where practical.

Suggested tables:
- product_types
- product_type_specifications
- product_specification_options
- product_specification_values

Evaluate the existing Phase 1 specification architecture before introducing new tables.

Avoid creating duplicate specification systems.

# 5. Product Creation and Editing Form

Build a professional multi-section product form.

Sections:

## General Information
- Product Name
- Slug
- SKU
- Manufacturer Part Number
- Product Type
- Brand
- Category
- Short Description
- Full Description

## Pricing
- Selling Price
- Cost Price
- Sale Price
- Currency

## Inventory
- Stock Quantity
- Low Stock Threshold
- Stock Status
- Allow Backorders

## Product Specifications
Dynamically render the fields based on the selected product type.

For example, selecting TV Backlight Strips should display the backlight specifications.

Selecting Capacitors should display capacitor specifications.

The form must not display irrelevant specifications.

## Compatibility
Allow the administrator to add compatible equipment models.

Compatibility must support:
- Manufacturer
- Equipment Type
- Model Number
- Panel Model
- Chassis Number
- Board Number
- Compatibility Notes

Allow multiple compatible models per product.

## Product Images
- Upload multiple images.
- Preview uploaded images.
- Set primary image.
- Reorder images.
- Remove images.
- Add alt text.

## Shipping Information
- Weight
- Length
- Width
- Height
- Package type

## Warranty and Condition
- Product condition
- Warranty duration
- Warranty description

## SEO
- SEO title
- Meta description
- Slug
- Canonical URL
- Image alt text

## Publishing
- Draft
- Active
- Archived

Use reusable form components.

Implement server-side validation.

Do not rely solely on frontend validation.

# 6. Cloudinary Integration

Implement Cloudinary product media management.

Requirements:
- Secure upload.
- Multiple product images.
- Image previews.
- Primary image selection.
- Image reordering.
- Image deletion.
- Image optimization.
- Responsive image delivery.
- Alt text.

Store the following in MySQL:
- Product ID
- Cloudinary public ID
- Secure URL
- Resource type
- Width
- Height
- Format
- Alt text
- Sort order

Use server-side Cloudinary credentials.

Do not expose API secrets to the browser.

Use Cloudinary transformations for product thumbnails and detail images.

Ensure image deletion from Cloudinary is handled correctly when an image is permanently removed.

Do not delete media belonging to another product.

# 7. Category Management

Implement complete category CRUD.

Requirements:
- Create categories.
- Edit categories.
- Delete categories.
- Archive categories.
- Restore categories.
- Nested categories.
- Category image management.
- Category description.
- Category slug.
- SEO title.
- Meta description.
- Category status.

Support parent and child categories.

Prevent invalid circular category relationships.

Prevent deleting categories that contain products unless those products are reassigned or the operation is explicitly handled.

Build a professional category management table.

# 8. Brand Management

Implement brand CRUD.

Requirements:
- Create brand.
- Edit brand.
- Delete brand.
- Archive brand.
- Brand logo upload.
- Brand description.
- Brand slug.
- SEO title.
- Meta description.
- Brand status.

Prevent deletion of brands that have associated products without proper reassignment or explicit handling.

# 9. Public Storefront Integration

Connect the Phase 1 storefront to the actual database.

The public shop must display database products instead of static demo data.

Homepage:
- Featured products.
- Recently added products.
- Popular categories.
- Featured brands.

Shop:
- Database-backed products.
- Search.
- Category filtering.
- Brand filtering.
- Price filtering.
- Stock filtering.
- Sorting.
- Pagination.

Category pages:
- Real category information.
- Database-backed product listings.

Brand pages:
- Real brand information.
- Database-backed product listings.

Product detail page:
- Real product information.
- Dynamic specifications.
- Compatibility information.
- Product images.
- Pricing.
- Availability.
- Related products.

Keep the Phase 1 product detail page design consistent.

# 10. Product Search

Implement database-backed search.

Search fields:
- Product name
- SKU
- MPN
- Brand
- Product specifications where practical

Implement:
- Search suggestions.
- Search results page.
- Search result highlighting where practical.
- Empty search results state.
- Search pagination.

Use MySQL search initially.

Prepare the application for Laravel Scout and Meilisearch integration in a future phase.

# 11. SEO

Improve the existing SEO foundation.

Requirements:
- Dynamic product titles.
- Dynamic product meta descriptions.
- Category SEO.
- Brand SEO.
- Canonical URLs.
- Breadcrumbs.
- SEO-friendly slugs.
- Product structured data.
- Product availability.
- Product SKU and MPN.
- Product brand.
- Product images.
- Product price and currency.

Generate structured data from actual product information.

Do not output invalid structured data for missing values.

Ensure unpublished and archived products are not publicly indexed.

Use appropriate 404 handling for invalid product, category, and brand slugs.

Implement slug uniqueness.

If a product slug changes, prepare a mechanism for preserving the previous URL through a redirect system.

# 12. Inventory Foundation

Implement basic inventory management.

Requirements:
- Stock quantity.
- Low stock threshold.
- Stock status.
- Allow backorders.
- Inventory adjustment.
- Stock adjustment reason.
- Stock movement history.

Suggested inventory movement types:
- Opening Stock
- Stock Addition
- Stock Reduction
- Damaged Stock
- Correction

Record:
- Product or variant
- Quantity change
- Previous quantity
- New quantity
- Reason
- Admin user
- Timestamp

Do not implement order-related inventory reservations in this phase. That belongs to the commerce phase.

The inventory foundation must be extensible for future stock reservations, purchase orders, and multiple inventory locations.

# 13. Bulk Import and Export

Implement CSV product import and export.

Import should support:
- SKU
- Product Name
- MPN
- Brand
- Category
- Product Type
- Price
- Cost Price
- Stock Quantity
- Description
- Status

Requirements:
- CSV template download.
- Upload validation.
- Duplicate SKU detection.
- Invalid row reporting.
- Import preview.
- Confirm import.
- Import summary.
- Export product catalogue.

Do not import malformed rows silently.

Do not overwrite existing products without explicit update rules.

For this phase, CSV is sufficient. Excel support can be added if it fits the existing architecture.

# 14. Security and Validation

Requirements:
- Admin authorization.
- Policies.
- Form Requests.
- CSRF protection.
- Input validation.
- SQL injection protection through Eloquent/query builder.
- XSS protection.
- Secure file upload validation.
- Rate limiting where appropriate.
- Audit logs for important administrative actions.

Ensure a regular customer cannot access admin product management endpoints.

# 15. Testing

Write tests for:
- Admin authentication.
- Admin authorization.
- Product creation.
- Product editing.
- Product publishing.
- Category management.
- Brand management.
- Dynamic specifications.
- SKU uniqueness.
- Product slug uniqueness.
- Product image authorization.
- Product search.
- Public product pages.
- Product filtering.
- Inventory adjustments.
- CSV import validation.

Run all existing Phase 1 tests.

Do not break existing public pages.

# 16. Execution Instructions

First inspect the existing project.

Create a concise implementation plan.

Then implement Phase 2 fully.

Do not merely generate files or pseudocode.

Run:
- Database migrations.
- Seeders.
- Automated tests.
- Frontend build.

Fix errors before declaring the phase complete.

Verify:
- Admin can create products.
- Admin can define new electronics product types.
- Product specifications render dynamically.
- Product images upload successfully.
- Products appear on the storefront.
- Product search works.
- Categories and brands work.
- Inventory adjustments are recorded.
- CSV import and export work.

At the end provide:
- Files created.
- Files modified.
- Database migrations.
- Routes added.
- Components created.
- Features implemented.
- Tests and build results.
- Remaining issues.

Do not begin Phase 3 until Phase 2 has been completed and reviewed.