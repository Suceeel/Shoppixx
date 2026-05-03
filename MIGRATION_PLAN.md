# Shoppixx Migration Plan (PHP -> React + Node.js)

## Current status

- Existing PHP storefront and admin are still active.
- New React app is available in `frontend`.
- New Node.js API is available in `backend`.
- Auth API module is implemented in Node (`/api/auth/*`).

## Phase-by-phase migration

1. Auth and users
2. Products and categories
3. Cart and wishlist
4. Checkout and orders
5. Admin features

## Completed in this step (Auth backend)

- `POST /api/auth/register` (same validation flow as PHP register)
- `POST /api/auth/login` (username/email + password)
- `GET /api/auth/me` (current user from auth cookie)
- `POST /api/auth/logout`
- Optional avatar upload support (`avatar` file field)

## Completed in this step (Auth frontend)

- React routes for `login`, `register`, `profile`, `admin/dashboard`
- Protected route behavior for logged-in and admin-only pages
- Frontend auth context with cookie-session restore via `/api/auth/me`
- Login/register forms mapped to backend auth endpoints

## Completed in this step (Products and categories)

- Node API for products list with category/search/filter/sort support
- Node API for shop filter metadata (brands and price range)
- Node API for product details, gallery images, approved reviews, and related products
- Node API for home collections (featured and category blocks)
- React pages for home featured list, shop listing, and product details

## Completed in this step (Cart and wishlist)

- Node API for cart list, add item, update quantities, remove item, and cart count
- Node API for wishlist list, add/remove/toggle item, and wishlist count
- React protected pages for `cart` and `wishlist`
- Cart and wishlist actions wired from shop and product details pages

## Completed in this step (Checkout and orders)

- Node API for checkout summary (cart or buy-now), order placement, order list, order details, and cancellation
- Server-side validation for checkout required fields and payment method
- Order creation with transaction handling and cart clear-on-success
- React pages for `checkout`, `orders`, and `order details`
- Checkout wired from cart (`Proceed to Checkout`) and product details (`Buy Now`)

## Completed in this step (eSewa integration)

- eSewa signed form payload generation on checkout for `payment_method=esewa`
- Order linked to eSewa transaction UUID before redirecting to payment gateway
- Backend callback routes for eSewa success/failure handling
- Payment status updates on callback and redirect back to frontend order pages

## Completed in this step (Admin core migration)

- Admin-only backend middleware and protected admin API namespace
- Admin dashboard stats + recent activity endpoint
- Admin user management endpoints (list, toggle admin, delete)
- Admin order management endpoints (list, details, status update)
- Admin product management endpoints (list, upsert, delete)
- React admin dashboard with tabs for overview, users, orders, and products

## Completed in this step (Admin advanced modules)

- Review moderation endpoints (list, approve, delete)
- Chatbot FAQ endpoints (list, add, update, delete)
- Reporting endpoints for sales and inventory
- Category summary endpoint based on product categories
- Admin frontend tabs for reviews, FAQ, reports, and categories

## Completed in this step (Hardening pass 1)

- Secured JWT/cookie handling for safer auth behavior across environments
- Added stricter upload file validation (mime + extension whitelist)
- Improved product listing pagination defaults and caps
- Added stock decrement inside checkout transaction to prevent overselling
- Tightened payment callback handling with signed payload verification checks
- Limited admin user API fields (removed password exposure)
- Added order status transition validation for admin updates
- Strengthened frontend route/auth checks and defensive rendering on product details
- Improved checkout query validation and admin dashboard fault tolerance

## Completed in this step (Hardening pass 2)

- Added security headers (`helmet`) and auth route rate limiting
- Added CSRF token cookie + verification middleware for mutating API requests
- Updated frontend API client to send CSRF header automatically and support request timeout
- Strengthened eSewa callback safety and idempotency behavior
- Added stricter payment failure callback checks

## Completed in this step (Hardening pass 3)

- Added payment callback event audit/replay table creation and dedupe logic
- Added optional strict eSewa server-side status verification hook (`ESEWA_VERIFY_STRICT`)
- Added explicit eSewa status API env config (`ESEWA_STATUS_URL`)
- Added backend not-found and global error fallback middleware

## Run locally

### Backend

1. Copy `backend/.env.example` to `backend/.env`
2. Run:
   - `cd backend`
   - `npm run dev`

### Frontend

1. Copy `frontend/.env.example` to `frontend/.env`
2. Run:
   - `cd frontend`
   - `npm run dev`

## Notes

- Backend health check: `GET /api/health`
- Keep migrating one module at a time to avoid downtime.
