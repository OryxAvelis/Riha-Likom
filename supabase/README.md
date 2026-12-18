# Supabase setup

This schema is for a dedicated Riha Like Supabase project. Do not apply it to a
project that already contains another application's tables. The connected
project previously inspected contains unrelated data and must remain untouched.

## Database setup

1. Create a new Supabase project for Riha Like.
2. In that project's SQL Editor, run `migrations/20261217000000_initial_schema.sql`
   once, then `migrations/20261217000001_seed_catalog.sql`.
3. Confirm that the `product-images` Storage bucket exists. It is public-read
   for product images, limited to 5 MiB and JPEG, PNG, or WebP; only an
   administrator may upload, update, or delete objects.
4. In Supabase Authentication, create the owner's user without enabling public
   sign-up. Then use the SQL Editor to add that existing Auth user to
   `admin_profiles` as `owner`:

   ```sql
   insert into public.admin_profiles (id, display_name, role)
   select id, 'Store Owner', 'owner'
   from auth.users
   where email = 'owner@example.com'
   on conflict (id) do update
     set display_name = excluded.display_name,
         role = 'owner',
         updated_at = now();
   ```

   Replace the example email and display name in the SQL Editor; do not send
   account passwords or API secrets in chat.

## Vercel setup

Import the repository into Vercel with `web` as the Root Directory and the
Next.js framework preset. Configure these environment variables for Preview
and Production:

- `NEXT_PUBLIC_SUPABASE_URL`: the URL from the dedicated project.
- `NEXT_PUBLIC_SUPABASE_ANON_KEY`: its publishable/anon key.

Never set a Supabase service-role key as a `NEXT_PUBLIC_*` variable or expose
it to browser code. The app uses Supabase Auth and row-level security directly.
After deployment, set the production site URL in Supabase Auth's URL
configuration and add the Vercel deployment URL to its allowed redirect URLs.

## Data and access rules

- Catalog reads expose active products, brands, categories, variants, images,
  sizes, concentrations, and only the explicitly public site settings.
- Coupon codes, customer details, orders, addresses, inventory movements, and
  private settings are never readable by anonymous users.
- Product and category links are many-to-many through `product_categories`.
- A product variant represents one concentration/size combination and owns
  its SKU, prices, and stock.
- A cart does not reserve stock. `create_cod_order` validates and locks variant
  rows in a deterministic order, checks aggregate quantities, creates order
  snapshots, and deducts stock in one transaction. Competing checkouts cannot
  oversell; a failed order rolls back all deductions.
- `admin_list_inventory` exposes exact stock only to admins.
  `admin_adjust_inventory` records manual stock changes. The
  `admin_set_order_status` RPC handles valid order transitions and restocks a
  cancelled or returned order once. Do not update stock or order status through
  direct client table writes.
- Order item snapshots retain the purchased product name, brand, SKU,
  concentration, bottle size, and prices if catalog records later change.
- RLS is enabled on every application table. Admin write policies require an
  authenticated `admin_profiles` row with role `admin` or `owner`.

The initial schema SQL is transactional but is a one-time migration: do not
re-run it after it has succeeded. The catalog seed is safe to re-run.
