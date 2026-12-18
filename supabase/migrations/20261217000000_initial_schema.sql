begin;

create extension if not exists pgcrypto;

do $$ begin
  create type public.gender_type as enum ('men', 'women', 'unisex');
exception when duplicate_object then null;
end $$;

do $$ begin
  create type public.order_status as enum ('pending_confirmation', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'returned');
exception when duplicate_object then null;
end $$;

do $$ begin
  create type public.payment_status as enum ('pending_collection', 'collected', 'cancelled', 'refunded');
exception when duplicate_object then null;
end $$;

create table public.admin_profiles (
  id uuid primary key references auth.users(id) on update restrict on delete cascade,
  display_name text not null check (length(btrim(display_name)) between 1 and 120),
  role text not null default 'admin' check (role in ('admin', 'owner')),
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table public.brands (
  id text primary key,
  name text not null unique check (length(btrim(name)) between 1 and 120),
  slug text not null unique,
  logo_path text,
  is_active boolean not null default false,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table public.categories (
  id text primary key,
  name text not null check (length(btrim(name)) between 1 and 120),
  slug text not null unique,
  gender public.gender_type,
  position integer not null default 0 check (position >= 0),
  is_active boolean not null default true,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table public.concentrations (
  id text primary key,
  name text not null unique check (length(btrim(name)) between 1 and 120),
  sort_order integer not null default 0 check (sort_order >= 0),
  created_at timestamptz not null default now()
);

create table public.sizes (
  id text primary key,
  name text not null check (length(btrim(name)) between 1 and 200),
  volume_ml integer not null unique check (volume_ml > 0),
  sort_order integer not null default 0 check (sort_order >= 0),
  created_at timestamptz not null default now()
);

create table public.products (
  id uuid primary key default gen_random_uuid(),
  legacy_id text unique,
  brand_id text not null references public.brands(id) on update cascade on delete restrict,
  name text not null check (length(btrim(name)) between 1 and 200),
  slug text not null unique,
  description text,
  keywords text[] not null default '{}',
  gender public.gender_type not null,
  image_path text,
  image_tone text,
  is_featured boolean not null default false,
  is_new boolean not null default false,
  popularity integer not null default 0 check (popularity >= 0),
  is_active boolean not null default true,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),
  deleted_at timestamptz
);

create table public.product_categories (
  product_id uuid not null references public.products(id) on update cascade on delete cascade,
  category_id text not null references public.categories(id) on update cascade on delete cascade,
  primary key (product_id, category_id)
);

create table public.product_variants (
  id uuid primary key default gen_random_uuid(),
  legacy_id text unique,
  product_id uuid not null references public.products(id) on update cascade on delete restrict,
  concentration_id text not null references public.concentrations(id) on update cascade on delete restrict,
  size_id text not null references public.sizes(id) on update cascade on delete restrict,
  sku text not null unique check (length(btrim(sku)) between 1 and 80),
  regular_price integer not null check (regular_price >= 0),
  sale_price integer check (sale_price is null or sale_price >= 0),
  stock_quantity integer not null default 0 check (stock_quantity >= 0),
  is_active boolean not null default true,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),
  deleted_at timestamptz,
  unique (product_id, concentration_id, size_id),
  check (sale_price is null or sale_price <= regular_price)
);

create table public.product_images (
  id uuid primary key default gen_random_uuid(),
  product_id uuid not null references public.products(id) on update cascade on delete cascade,
  variant_id uuid references public.product_variants(id) on update cascade on delete set null,
  storage_path text not null,
  alt_text text,
  position integer not null default 0 check (position >= 0),
  created_at timestamptz not null default now()
);

create table public.inventory_movements (
  id uuid primary key default gen_random_uuid(),
  variant_id uuid not null references public.product_variants(id) on update cascade on delete restrict,
  quantity_change integer not null check (quantity_change <> 0),
  reason text not null check (reason in ('order_created', 'order_restocked', 'admin_adjustment')),
  note text,
  reference text,
  created_by uuid references auth.users(id) on update restrict on delete set null,
  created_at timestamptz not null default now(),
  check (
    (reason = 'admin_adjustment' and note is not null)
    or (reason <> 'admin_adjustment' and reference is not null)
  )
);

create table public.coupons (
  id uuid primary key default gen_random_uuid(),
  code text not null unique check (code = upper(btrim(code)) and length(code) between 2 and 40),
  type text not null check (type in ('percentage', 'fixed')),
  percentage_value integer check (percentage_value between 1 and 100),
  fixed_amount integer check (fixed_amount >= 0),
  minimum_amount integer not null default 0 check (minimum_amount >= 0),
  label text,
  is_active boolean not null default true,
  starts_at timestamptz,
  ends_at timestamptz,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),
  check (
    (type = 'percentage' and percentage_value is not null and fixed_amount is null)
    or (type = 'fixed' and fixed_amount is not null and percentage_value is null)
  ),
  check (ends_at is null or starts_at is null or ends_at >= starts_at)
);

create table public.orders (
  id uuid primary key default gen_random_uuid(),
  reference text not null unique
    check (reference = upper(reference) and length(reference) between 8 and 64),
  customer_name text not null check (length(btrim(customer_name)) between 1 and 160),
  customer_phone text not null check (length(customer_phone) between 6 and 32),
  customer_email text check (customer_email is null or length(customer_email) <= 254),
  status public.order_status not null default 'pending_confirmation',
  payment_status public.payment_status not null default 'pending_collection',
  payment_method text not null default 'cash_on_delivery'
    check (payment_method = 'cash_on_delivery'),
  subtotal_amount integer not null check (subtotal_amount >= 0),
  discount_amount integer not null default 0 check (discount_amount between 0 and subtotal_amount),
  delivery_fee integer not null default 0 check (delivery_fee >= 0),
  grand_total integer not null check (grand_total = subtotal_amount - discount_amount + delivery_fee),
  coupon_code text,
  idempotency_key text unique check (idempotency_key is null or length(idempotency_key) between 16 and 200),
  restocked boolean not null default false,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table public.order_items (
  id uuid primary key default gen_random_uuid(),
  order_id uuid not null references public.orders(id) on update cascade on delete restrict,
  variant_id uuid references public.product_variants(id) on update cascade on delete set null,
  product_name text not null,
  brand_name text not null,
  sku text not null,
  concentration text not null,
  size_ml integer not null check (size_ml > 0),
  quantity integer not null check (quantity between 1 and 99),
  unit_price integer not null check (unit_price >= 0),
  regular_price integer not null check (regular_price >= 0),
  line_total integer not null check (line_total = unit_price * quantity),
  created_at timestamptz not null default now(),
  check (regular_price >= unit_price)
);

create table public.order_addresses (
  id uuid primary key default gen_random_uuid(),
  order_id uuid not null unique references public.orders(id) on update cascade on delete restrict,
  city text not null check (length(btrim(city)) between 1 and 120),
  region text not null check (length(btrim(region)) between 1 and 120),
  address_line text not null check (length(btrim(address_line)) between 1 and 500),
  instructions text check (instructions is null or length(instructions) <= 1000),
  created_at timestamptz not null default now()
);

create table public.coupon_redemptions (
  id uuid primary key default gen_random_uuid(),
  coupon_id uuid not null references public.coupons(id) on update cascade on delete restrict,
  order_id uuid not null references public.orders(id) on update cascade on delete restrict,
  discount_amount integer not null check (discount_amount >= 0),
  created_at timestamptz not null default now(),
  unique (coupon_id, order_id)
);

create table public.wishlist_items (
  session_key_hash bytea not null check (octet_length(session_key_hash) = 32),
  product_id uuid not null references public.products(id) on update cascade on delete cascade,
  created_at timestamptz not null default now(),
  primary key (session_key_hash, product_id)
);

create table public.site_settings (
  key text primary key check (length(btrim(key)) between 1 and 80),
  value jsonb not null,
  updated_by uuid references auth.users(id) on update restrict on delete set null,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create index products_active_featured_idx on public.products(is_active, is_featured);
create index products_brand_active_idx on public.products(brand_id, is_active);
create index product_categories_category_idx on public.product_categories(category_id, product_id);
create index variants_product_active_idx on public.product_variants(product_id, is_active);
create index variants_concentration_idx on public.product_variants(concentration_id);
create index variants_size_idx on public.product_variants(size_id);
create index variants_stock_idx on public.product_variants(stock_quantity);
create index product_images_product_position_idx on public.product_images(product_id, position);
create index product_images_variant_idx on public.product_images(variant_id);
create index orders_status_created_idx on public.orders(status, created_at desc);
create index orders_customer_phone_idx on public.orders(customer_phone);
create index order_items_order_idx on public.order_items(order_id);
create index order_items_variant_idx on public.order_items(variant_id);
create index order_addresses_order_idx on public.order_addresses(order_id);
create index inventory_variant_created_idx on public.inventory_movements(variant_id, created_at desc);
create index inventory_created_by_idx on public.inventory_movements(created_by);
create index coupon_redemptions_order_idx on public.coupon_redemptions(order_id);
create index coupon_redemptions_coupon_idx on public.coupon_redemptions(coupon_id);
create index wishlist_product_idx on public.wishlist_items(product_id);

create or replace function public.is_admin()
returns boolean
language sql
stable
security definer
set search_path = pg_catalog, public, auth
as $$
  select exists (
    select 1
    from public.admin_profiles
    where id = auth.uid()
      and role in ('admin', 'owner')
  );
$$;

revoke all on function public.is_admin() from public;
grant execute on function public.is_admin() to anon, authenticated;

alter table public.admin_profiles enable row level security;
alter table public.brands enable row level security;
alter table public.categories enable row level security;
alter table public.concentrations enable row level security;
alter table public.sizes enable row level security;
alter table public.products enable row level security;
alter table public.product_categories enable row level security;
alter table public.product_variants enable row level security;
alter table public.product_images enable row level security;
alter table public.inventory_movements enable row level security;
alter table public.coupons enable row level security;
alter table public.orders enable row level security;
alter table public.order_items enable row level security;
alter table public.order_addresses enable row level security;
alter table public.coupon_redemptions enable row level security;
alter table public.wishlist_items enable row level security;
alter table public.site_settings enable row level security;

create policy "public active brands" on public.brands
  for select using (is_active);
create policy "public active categories" on public.categories
  for select using (is_active);
create policy "public concentrations" on public.concentrations
  for select using (true);
create policy "public sizes" on public.sizes
  for select using (true);
create policy "public active products" on public.products
  for select using (is_active and deleted_at is null);
create policy "public active variants" on public.product_variants
  for select using (
    is_active
    and deleted_at is null
    and exists (
      select 1 from public.products p
      where p.id = product_variants.product_id
        and p.is_active
        and p.deleted_at is null
    )
  );
create policy "public product images" on public.product_images
  for select using (
    exists (
      select 1 from public.products p
      where p.id = product_images.product_id
        and p.is_active
        and p.deleted_at is null
    )
    and (
      product_images.variant_id is null
      or exists (
        select 1 from public.product_variants pv
        where pv.id = product_images.variant_id
          and pv.is_active
          and pv.deleted_at is null
      )
    )
  );
create policy "public product categories" on public.product_categories
  for select using (
    exists (
      select 1 from public.products p
      where p.id = product_categories.product_id
        and p.is_active
        and p.deleted_at is null
    )
    and exists (
      select 1 from public.categories c
      where c.id = product_categories.category_id
        and c.is_active
    )
  );
create policy "public site settings" on public.site_settings
  for select using (
    key in (
      'storeName',
      'currency',
      'deliveryFeeCents',
      'freeDeliveryThresholdCents',
      'supportEmail',
      'supportPhone',
      'whatsappNumber'
    )
  );

create policy "admin manage brands" on public.brands
  for all using (public.is_admin()) with check (public.is_admin());
create policy "admin manage categories" on public.categories
  for all using (public.is_admin()) with check (public.is_admin());
create policy "admin manage concentrations" on public.concentrations
  for all using (public.is_admin()) with check (public.is_admin());
create policy "admin manage sizes" on public.sizes
  for all using (public.is_admin()) with check (public.is_admin());
create policy "admin manage products" on public.products
  for all using (public.is_admin()) with check (public.is_admin());
create policy "admin manage product categories" on public.product_categories
  for all using (public.is_admin()) with check (public.is_admin());
create policy "admin manage variants" on public.product_variants
  for all using (public.is_admin()) with check (public.is_admin());
create policy "admin manage images" on public.product_images
  for all using (public.is_admin()) with check (public.is_admin());
create policy "admin read inventory movements" on public.inventory_movements
  for select using (public.is_admin());
create policy "admin manage coupons" on public.coupons
  for all using (public.is_admin()) with check (public.is_admin());
create policy "admin read orders" on public.orders
  for select using (public.is_admin());
create policy "admin read order items" on public.order_items
  for select using (public.is_admin());
create policy "admin read order addresses" on public.order_addresses
  for select using (public.is_admin());
create policy "admin read coupon redemptions" on public.coupon_redemptions
  for select using (public.is_admin());
create policy "admin manage settings" on public.site_settings
  for all using (public.is_admin()) with check (public.is_admin());
create policy "admin read own profile" on public.admin_profiles
  for select using (id = auth.uid() or public.is_admin());

revoke all on all tables in schema public from anon, authenticated;
grant usage on schema public to anon, authenticated;
grant select on public.brands, public.categories, public.concentrations,
  public.sizes, public.products, public.product_categories,
  public.product_images, public.site_settings
  to anon, authenticated;
grant select (id, legacy_id, product_id, concentration_id, size_id, sku,
  regular_price, sale_price, is_active, created_at, updated_at, deleted_at)
  on public.product_variants to anon, authenticated;
grant select on public.admin_profiles, public.inventory_movements, public.orders,
  public.order_items, public.order_addresses, public.coupon_redemptions
  to authenticated;
grant select, insert, delete on public.brands, public.categories,
  public.concentrations, public.sizes, public.products,
  public.product_categories, public.product_images, public.coupons,
  public.site_settings to authenticated;
grant update on public.brands, public.categories, public.concentrations,
  public.sizes, public.products, public.product_categories,
  public.product_images, public.coupons, public.site_settings
  to authenticated;
grant insert (legacy_id, product_id, concentration_id, size_id, sku,
  regular_price, sale_price, is_active, deleted_at)
  on public.product_variants to authenticated;
grant update (legacy_id, product_id, concentration_id, size_id, sku,
  regular_price, sale_price, is_active, deleted_at)
  on public.product_variants to authenticated;
grant delete on public.product_variants to authenticated;

create or replace function public.create_cod_order(
  p_cart jsonb,
  p_customer jsonb,
  p_address jsonb,
  p_coupon_code text default null,
  p_idempotency_key text default null
)
returns uuid
language plpgsql
security definer
set search_path = pg_catalog, public, auth
as $$
declare
  v_item record;
  v_variant record;
  v_existing_order uuid;
  v_subtotal bigint := 0;
  v_discount bigint := 0;
  v_delivery integer := 3000;
  v_free_threshold integer;
  v_coupon public.coupons%rowtype;
  v_order_id uuid;
  v_reference text;
  v_unit_price integer;
  v_idempotency_key text := nullif(btrim(p_idempotency_key), '');
  v_customer_name text := btrim(coalesce(p_customer->>'name', ''));
  v_customer_phone text := regexp_replace(coalesce(p_customer->>'phone', ''), '[^0-9+]', '', 'g');
begin
  if jsonb_typeof(p_cart) is distinct from 'array' then
    raise exception 'Your cart is empty';
  end if;
  if jsonb_array_length(p_cart) = 0 then
    raise exception 'Your cart is empty';
  end if;
  if jsonb_array_length(p_cart) > 50 then
    raise exception 'A cart cannot contain more than 50 products';
  end if;
  if jsonb_typeof(p_customer) is distinct from 'object'
     or jsonb_typeof(p_address) is distinct from 'object' then
    raise exception 'Customer and address details are required';
  end if;
  if v_idempotency_key is null
     or length(v_idempotency_key) not between 16 and 200 then
    raise exception 'A valid idempotency key is required';
  end if;
  if length(v_customer_name) not between 1 and 160
     or length(v_customer_phone) not between 6 and 32
     or btrim(coalesce(p_address->>'city', '')) = ''
     or btrim(coalesce(p_address->>'region', '')) = ''
     or btrim(coalesce(p_address->>'address_line', '')) = '' then
    raise exception 'Customer and address details are required';
  end if;
  if length(btrim(coalesce(p_address->>'city', ''))) > 120
     or length(btrim(coalesce(p_address->>'region', ''))) > 120
     or length(btrim(coalesce(p_address->>'address_line', ''))) > 500
     or length(btrim(coalesce(p_address->>'instructions', ''))) > 1000
     or length(btrim(coalesce(p_customer->>'email', ''))) > 254 then
    raise exception 'Customer or address details are too long';
  end if;

  if exists (
    select 1
    from jsonb_to_recordset(p_cart) as item(variant_id uuid, quantity integer)
    where item.variant_id is null
       or item.quantity is null
       or item.quantity not between 1 and 99
  ) then
    raise exception 'Invalid product or quantity in cart';
  end if;
  if exists (
    select 1
    from jsonb_to_recordset(p_cart) as item(variant_id uuid, quantity integer)
    group by item.variant_id
    having sum(item.quantity) > 99
  ) then
    raise exception 'A product quantity cannot exceed 99';
  end if;

  perform pg_advisory_xact_lock(hashtextextended(v_idempotency_key, 0));
  select id into v_existing_order
  from public.orders
  where idempotency_key = v_idempotency_key;
  if found then
    return v_existing_order;
  end if;

  select (value->>'deliveryFeeCents')::integer into v_delivery
  from public.site_settings
  where key = 'deliveryFeeCents';
  v_delivery := coalesce(v_delivery, 3000);

  select (value->>'freeDeliveryThresholdCents')::integer into v_free_threshold
  from public.site_settings
  where key = 'freeDeliveryThresholdCents';

  for v_item in
    select item.variant_id, sum(item.quantity)::integer as quantity
    from jsonb_to_recordset(p_cart) as item(variant_id uuid, quantity integer)
    group by item.variant_id
    order by item.variant_id
  loop
    select pv.*, p.name as product_name
    into v_variant
    from public.product_variants pv
    join public.products p on p.id = pv.product_id
    where pv.id = v_item.variant_id
      and pv.is_active
      and pv.deleted_at is null
      and p.is_active
      and p.deleted_at is null
    for update of pv;

    if not found then
      raise exception 'A product is no longer available';
    end if;
    if v_variant.stock_quantity < v_item.quantity then
      raise exception 'A product no longer has enough stock';
    end if;

    v_unit_price := coalesce(v_variant.sale_price, v_variant.regular_price);
    v_subtotal := v_subtotal + v_unit_price::bigint * v_item.quantity;
  end loop;

  if p_coupon_code is not null and btrim(p_coupon_code) <> '' then
    if length(btrim(p_coupon_code)) > 40 then
      raise exception 'Coupon code is invalid or expired';
    end if;
    select *
    into v_coupon
    from public.coupons
    where code = upper(btrim(p_coupon_code))
      and is_active
      and (starts_at is null or starts_at <= now())
      and (ends_at is null or ends_at >= now())
      and minimum_amount <= v_subtotal;
    if found then
      if v_coupon.type = 'percentage' then
        v_discount := least(v_subtotal, v_subtotal * v_coupon.percentage_value / 100);
      else
        v_discount := least(v_subtotal, v_coupon.fixed_amount);
      end if;
    else
      raise exception 'Coupon code is invalid or expired';
    end if;
  end if;

  if v_free_threshold is not null and v_subtotal >= v_free_threshold then
    v_delivery := 0;
  end if;

  v_reference := 'PF-' || upper(replace(gen_random_uuid()::text, '-', ''));
  insert into public.orders (
    reference, customer_name, customer_phone, customer_email,
    status, payment_status, payment_method,
    subtotal_amount, discount_amount, delivery_fee, grand_total,
    coupon_code, idempotency_key
  ) values (
    v_reference,
    btrim(p_customer->>'name'),
    regexp_replace(p_customer->>'phone', '[^0-9+]', '', 'g'),
    nullif(btrim(p_customer->>'email'), ''),
    'pending_confirmation',
    'pending_collection',
    'cash_on_delivery',
    v_subtotal::integer,
    v_discount::integer,
    v_delivery,
    (v_subtotal - v_discount + v_delivery)::integer,
    case when v_coupon.id is not null then v_coupon.code else null end,
    v_idempotency_key
  ) returning id into v_order_id;

  insert into public.order_addresses (
    order_id, city, region, address_line, instructions
  ) values (
    v_order_id,
    btrim(p_address->>'city'),
    btrim(p_address->>'region'),
    btrim(p_address->>'address_line'),
    nullif(btrim(p_address->>'instructions'), '')
  );

  for v_item in
    select item.variant_id, sum(item.quantity)::integer as quantity
    from jsonb_to_recordset(p_cart) as item(variant_id uuid, quantity integer)
    group by item.variant_id
    order by item.variant_id
  loop
    select pv.*, c.name as concentration_name, s.volume_ml,
           p.name as product_name, b.name as brand_name
    into v_variant
    from public.product_variants pv
    join public.products p on p.id = pv.product_id
    join public.brands b on b.id = p.brand_id
    join public.concentrations c on c.id = pv.concentration_id
    join public.sizes s on s.id = pv.size_id
    where pv.id = v_item.variant_id
      and pv.is_active
      and pv.deleted_at is null
      and p.is_active
      and p.deleted_at is null
    for update of pv;

    if not found then
      raise exception 'A product is no longer available';
    end if;
    if v_variant.stock_quantity < v_item.quantity then
      raise exception 'A product no longer has enough stock';
    end if;

    v_unit_price := coalesce(v_variant.sale_price, v_variant.regular_price);

    update public.product_variants
    set stock_quantity = stock_quantity - v_item.quantity,
        updated_at = now()
    where id = v_item.variant_id;

    insert into public.inventory_movements (
      variant_id, quantity_change, reason, reference
    ) values (
      v_item.variant_id, -v_item.quantity, 'order_created', v_reference
    );

    insert into public.order_items (
      order_id, variant_id, product_name, brand_name, sku,
      concentration, size_ml, quantity, unit_price, regular_price, line_total
    ) values (
      v_order_id,
      v_item.variant_id,
      v_variant.product_name,
      v_variant.brand_name,
      v_variant.sku,
      v_variant.concentration_name,
      v_variant.volume_ml,
      v_item.quantity,
      v_unit_price,
      v_variant.regular_price,
      v_unit_price * v_item.quantity
    );
  end loop;

  if v_coupon.id is not null then
    insert into public.coupon_redemptions (
      coupon_id, order_id, discount_amount
    ) values (
      v_coupon.id, v_order_id, v_discount::integer
    );
  end if;

  return v_order_id;
end;
$$;

create or replace function public.admin_set_order_status(
  p_order_id uuid,
  p_status public.order_status,
  p_payment_status public.payment_status default null
)
returns void
language plpgsql
security definer
set search_path = pg_catalog, public, auth
as $$
declare
  v_order public.orders%rowtype;
  v_item record;
begin
  if not public.is_admin() then
    raise exception 'Administrator access is required';
  end if;

  select * into v_order
  from public.orders
  where id = p_order_id
  for update;
  if not found then
    raise exception 'Order not found';
  end if;
  if v_order.status in ('cancelled', 'returned')
     and p_status <> v_order.status then
    raise exception 'A cancelled or returned order cannot be reopened';
  end if;
  if p_status <> v_order.status and not (
    (v_order.status = 'pending_confirmation' and p_status in ('confirmed', 'cancelled'))
    or (v_order.status = 'confirmed' and p_status in ('processing', 'cancelled'))
    or (v_order.status = 'processing' and p_status in ('shipped', 'cancelled'))
    or (v_order.status = 'shipped' and p_status in ('delivered', 'returned'))
    or (v_order.status = 'delivered' and p_status = 'returned')
  ) then
    raise exception 'Invalid order status transition';
  end if;

  if p_status in ('cancelled', 'returned') and not v_order.restocked then
    for v_item in
      select oi.variant_id, sum(oi.quantity)::integer as quantity
      from public.order_items oi
      where oi.order_id = p_order_id
        and oi.variant_id is not null
      group by oi.variant_id
      order by oi.variant_id
    loop
      update public.product_variants
      set stock_quantity = stock_quantity + v_item.quantity,
          updated_at = now()
      where id = v_item.variant_id;

      insert into public.inventory_movements (
        variant_id, quantity_change, reason, reference
      ) values (
        v_item.variant_id, v_item.quantity, 'order_restocked', v_order.reference
      );
    end loop;
  end if;

  update public.orders
  set status = p_status,
      payment_status = coalesce(p_payment_status, payment_status),
      restocked = restocked or p_status in ('cancelled', 'returned'),
      updated_at = now()
  where id = p_order_id;
end;
$$;

create or replace function public.admin_adjust_inventory(
  p_variant_id uuid,
  p_quantity_change integer,
  p_note text
)
returns integer
language plpgsql
security definer
set search_path = pg_catalog, public, auth
as $$
declare
  v_stock integer;
begin
  if not public.is_admin() then
    raise exception 'Administrator access is required';
  end if;
  if p_quantity_change is null or p_quantity_change = 0
     or length(btrim(coalesce(p_note, ''))) not between 1 and 500 then
    raise exception 'A non-zero adjustment and a short reason are required';
  end if;

  update public.product_variants
  set stock_quantity = stock_quantity + p_quantity_change,
      updated_at = now()
  where id = p_variant_id
    and stock_quantity + p_quantity_change >= 0
  returning stock_quantity into v_stock;
  if not found then
    raise exception 'Variant not found or adjustment would make stock negative';
  end if;

  insert into public.inventory_movements (
    variant_id, quantity_change, reason, note, created_by
  ) values (
    p_variant_id, p_quantity_change, 'admin_adjustment',
    btrim(p_note), auth.uid()
  );
  return v_stock;
end;
$$;

create or replace function public.admin_list_inventory()
returns table (
  id uuid,
  product_id uuid,
  sku text,
  stock_quantity integer,
  is_active boolean
)
language plpgsql
stable
security definer
set search_path = pg_catalog, public, auth
as $$
begin
  if not public.is_admin() then
    raise exception 'Administrator access is required';
  end if;

  return query
  select pv.id, pv.product_id, pv.sku, pv.stock_quantity, pv.is_active
  from public.product_variants pv
  order by pv.stock_quantity asc, pv.sku asc;
end;
$$;

revoke all on function public.admin_set_order_status(uuid, public.order_status, public.payment_status) from public, anon;
grant execute on function public.admin_set_order_status(uuid, public.order_status, public.payment_status) to authenticated;
revoke all on function public.admin_adjust_inventory(uuid, integer, text) from public, anon;
grant execute on function public.admin_adjust_inventory(uuid, integer, text) to authenticated;
revoke all on function public.admin_list_inventory() from public, anon;
grant execute on function public.admin_list_inventory() to authenticated;

create or replace function public.set_updated_at()
returns trigger
language plpgsql
set search_path = pg_catalog, public
as $$
begin
  new.updated_at = now();
  return new;
end;
$$;

create trigger brands_set_updated_at before update on public.brands
  for each row execute function public.set_updated_at();
create trigger categories_set_updated_at before update on public.categories
  for each row execute function public.set_updated_at();
create trigger products_set_updated_at before update on public.products
  for each row execute function public.set_updated_at();
create trigger product_variants_set_updated_at before update on public.product_variants
  for each row execute function public.set_updated_at();
create trigger coupons_set_updated_at before update on public.coupons
  for each row execute function public.set_updated_at();
create trigger orders_set_updated_at before update on public.orders
  for each row execute function public.set_updated_at();
create trigger site_settings_set_updated_at before update on public.site_settings
  for each row execute function public.set_updated_at();

revoke all on function public.create_cod_order(jsonb, jsonb, jsonb, text, text) from public;
grant execute on function public.create_cod_order(jsonb, jsonb, jsonb, text, text) to anon, authenticated;

create or replace function public.track_cod_order(
  p_reference text,
  p_phone text
)
returns jsonb
language plpgsql
security definer
set search_path = pg_catalog, public
as $$
declare
  v_order public.orders;
  v_items jsonb;
begin
  if length(coalesce(p_phone, '')) > 64 then
    return null;
  end if;
  if length(btrim(coalesce(p_reference, ''))) not between 8 and 64
     or length(regexp_replace(coalesce(p_phone, ''), '[^0-9+]', '', 'g')) not between 6 and 32 then
    return null;
  end if;

  select *
  into v_order
  from public.orders
  where reference = upper(btrim(p_reference))
    and regexp_replace(customer_phone, '[^0-9+]', '', 'g') =
        regexp_replace(p_phone, '[^0-9+]', '', 'g');

  if not found then
    return null;
  end if;

  select coalesce(jsonb_agg(
    jsonb_build_object(
      'productName', oi.product_name,
      'brandName', oi.brand_name,
      'sku', oi.sku,
      'concentration', oi.concentration,
      'sizeMl', oi.size_ml,
      'quantity', oi.quantity,
      'lineTotal', oi.line_total
    )
  ), '[]'::jsonb)
  into v_items
  from public.order_items oi
  where oi.order_id = v_order.id;

  return jsonb_build_object(
    'reference', v_order.reference,
    'status', v_order.status,
    'paymentStatus', v_order.payment_status,
    'grandTotal', v_order.grand_total,
    'items', v_items
  );
end;
$$;

revoke all on function public.track_cod_order(text, text) from public;
grant execute on function public.track_cod_order(text, text) to anon, authenticated;

insert into storage.buckets (id, name, public, file_size_limit, allowed_mime_types)
values (
  'product-images',
  'product-images',
  true,
  5242880,
  array['image/jpeg', 'image/png', 'image/webp']
)
on conflict (id) do nothing;

create policy "Public can read product images"
  on storage.objects for select
  using (bucket_id = 'product-images');
create policy "Admins can upload product images"
  on storage.objects for insert to authenticated
  with check (bucket_id = 'product-images' and public.is_admin());
create policy "Admins can update product images"
  on storage.objects for update to authenticated
  using (bucket_id = 'product-images' and public.is_admin())
  with check (bucket_id = 'product-images' and public.is_admin());
create policy "Admins can delete product images"
  on storage.objects for delete to authenticated
  using (bucket_id = 'product-images' and public.is_admin());

commit;
