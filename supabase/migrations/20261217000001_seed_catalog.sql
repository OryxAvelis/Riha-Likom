insert into public.brands (id, name, slug, is_active) values
  ('dior', 'Dior', 'dior', false),
  ('chanel', 'Chanel', 'chanel', false),
  ('yves-saint-laurent', 'Yves Saint Laurent', 'yves-saint-laurent', false),
  ('versace', 'Versace', 'versace', false),
  ('lattafa', 'Lattafa', 'lattafa', false),
  ('giorgio-armani', 'Giorgio Armani', 'giorgio-armani', false),
  ('montblanc', 'Montblanc', 'montblanc', false),
  ('narciso-rodriguez', 'Narciso Rodriguez', 'narciso-rodriguez', false),
  ('calvin-klein', 'Calvin Klein', 'calvin-klein', false),
  ('itraa', 'Itraa', 'itraa', true),
  ('manasik', 'Manasik', 'manasik', true),
  ('al-fakhr', 'Al-Fakhr', 'al-fakhr', true),
  ('givenchy', 'Givenchy', 'givenchy', false)
on conflict (id) do update set
  name = excluded.name,
  slug = excluded.slug,
  is_active = excluded.is_active;

insert into public.categories (id, name, slug, gender, position, is_active) values
  ('homme', 'Parfums Homme', 'homme', 'men', 1, true),
  ('femme', 'Parfums Femme', 'femme', 'women', 2, true),
  ('unisexe', 'Parfums Unisexes', 'unisexe', 'unisex', 3, true),
  ('nouveautes', 'Nouveautés', 'nouveautes', null, 4, true)
on conflict (id) do update set
  name = excluded.name,
  slug = excluded.slug,
  gender = excluded.gender,
  position = excluded.position,
  is_active = excluded.is_active;

insert into public.concentrations (id, name, sort_order) values
  ('eau-de-parfum', 'Eau de Parfum', 1),
  ('eau-de-toilette', 'Eau de Toilette', 2)
on conflict (id) do update set name = excluded.name, sort_order = excluded.sort_order;

insert into public.sizes (id, name, volume_ml, sort_order) values
  ('size-50ml', '50 ml', 50, 1),
  ('size-60ml', '60 ml', 60, 2),
  ('size-80ml', '80 ml', 80, 3),
  ('size-90ml', '90 ml', 90, 4),
  ('size-100ml', '100 ml', 100, 5),
  ('size-200ml', '200 ml', 200, 6)
on conflict (id) do update set
  name = excluded.name,
  volume_ml = excluded.volume_ml,
  sort_order = excluded.sort_order;

insert into public.site_settings (key, value) values
  ('storeName', '"Riha Like"'::jsonb),
  ('currency', '"MAD"'::jsonb),
  ('deliveryFeeCents', '3000'::jsonb),
  ('freeDeliveryThresholdCents', 'null'::jsonb),
  ('lowStockThreshold', '5'::jsonb),
  ('supportEmail', '""'::jsonb),
  ('supportPhone', '""'::jsonb),
  ('whatsappNumber', '""'::jsonb)
on conflict (key) do update set
  value = excluded.value,
  updated_at = now();

insert into public.coupons (
  code, type, percentage_value, fixed_amount, minimum_amount, label, is_active
) values
  ('BIENVENUE10', 'percentage', 10, null, 50000, '10% de réduction dès 500 MAD', true),
  ('PARFUM50', 'fixed', null, 5000, 30000, '50 MAD de réduction dès 300 MAD', true)
on conflict (code) do update set
  type = excluded.type,
  percentage_value = excluded.percentage_value,
  fixed_amount = excluded.fixed_amount,
  minimum_amount = excluded.minimum_amount,
  label = excluded.label,
  is_active = excluded.is_active,
  updated_at = now();

insert into public.products (
  legacy_id, brand_id, name, slug, description, keywords, gender,
  image_path, image_tone, is_featured, is_new, popularity, is_active
) values
  ('ithra-mango', 'itraa', 'Ithra Mango', 'ithra-mango', 'Eau de Parfum en flacon de 100 ml.', '{}', 'unisex', 'products/ithra-mango.jpg', 'amber', true, true, 0, true),
  ('najdi', 'manasik', 'Najdi', 'najdi', 'Eau de Parfum en flacon de 100 ml.', '{}', 'men', 'products/najdi.jpg', 'black', true, true, 0, true),
  ('malikat-al-arab', 'manasik', 'Malikat Al Arab', 'malikat-al-arab', 'Eau de Parfum en flacon de 100 ml.', '{}', 'women', 'products/malikat-al-arab.jpg', 'amber', true, true, 0, true),
  ('qasas-only-one', 'manasik', 'Qasas Only One', 'qasas-only-one', 'Eau de Parfum en flacon de 100 ml.', '{}', 'unisex', 'products/qasas-only-one.jpg', 'red', true, true, 0, true),
  ('oud-amber-ameerat', 'manasik', 'Oud Amber Ameerat', 'oud-amber-ameerat', 'Eau de Parfum en flacon de 100 ml.', '{}', 'unisex', 'products/oud-amber-ameerat.jpg', 'amber', false, true, 0, true),
  ('qasas-imperial', 'manasik', 'Qasas Imperial', 'qasas-imperial', 'Eau de Parfum en flacon de 100 ml.', '{}', 'unisex', 'products/qasas-imperial.jpg', 'amber', false, true, 0, true),
  ('sheikh-zayed-oud', 'al-fakhr', 'Sheikh Zayed Oud', 'sheikh-zayed-oud', 'Eau de Parfum en flacon de 100 ml.', '{}', 'men', 'products/sheikh-zayed-oud.jpg', 'black', false, true, 0, true),
  ('qasas-hudson', 'manasik', 'Qasas Hudson', 'qasas-hudson', 'Eau de Parfum en flacon de 100 ml.', '{}', 'unisex', 'products/qasas-hudson.jpg', 'black', false, true, 0, true),
  ('oud-amber-noir', 'manasik', 'Oud Amber Noir', 'oud-amber-noir', 'Eau de Parfum en flacon de 100 ml.', '{}', 'unisex', 'products/oud-amber-noir.jpg', 'black', false, true, 0, true),
  ('sheikh-zayed-musk', 'al-fakhr', 'Sheikh Zayed Musk', 'sheikh-zayed-musk', 'Eau de Parfum en flacon de 100 ml.', '{}', 'unisex', 'products/sheikh-zayed-musk.jpg', 'pearl', false, true, 0, true),
  ('lailat-al-khamis', 'al-fakhr', 'Lailat Al Khamis', 'lailat-al-khamis', 'Eau de Parfum en flacon de 100 ml.', '{}', 'women', 'products/lailat-al-khamis.jpg', 'pearl', false, true, 0, true),
  ('ithra-white', 'itraa', 'Ithra White', 'ithra-white', 'Eau de Parfum en flacon de 100 ml.', '{}', 'unisex', 'products/ithra-white.jpg', 'pearl', false, true, 0, true),
  ('ameer-al-oud-original-white-oud', 'manasik', 'Ameer Al Oud Original White Oud', 'ameer-al-oud-original-white-oud', 'Eau de Parfum en flacon de 100 ml.', '{}', 'unisex', 'products/ameer-al-oud-original-white-oud.jpg', 'pearl', false, true, 0, true),
  ('oud-amber-bleu', 'manasik', 'Oud Amber Bleu', 'oud-amber-bleu', 'Eau de Parfum en flacon de 100 ml.', '{}', 'unisex', 'products/oud-amber-bleu.jpg', 'blue', false, true, 0, true),
  ('sheikh-zayed-ataa', 'al-fakhr', 'Sheikh Zayed Ataa', 'sheikh-zayed-ataa', 'Eau de Parfum en flacon de 100 ml.', '{}', 'men', 'products/sheikh-zayed-ataa.jpg', 'amber', false, true, 0, true)
on conflict (legacy_id) do update set
  brand_id = excluded.brand_id,
  name = excluded.name,
  slug = excluded.slug,
  description = excluded.description,
  keywords = excluded.keywords,
  gender = excluded.gender,
  image_path = excluded.image_path,
  image_tone = excluded.image_tone,
  is_featured = excluded.is_featured,
  is_new = excluded.is_new,
  popularity = excluded.popularity,
  is_active = excluded.is_active,
  updated_at = now();

insert into public.product_categories (product_id, category_id)
select p.id, c.category_id
from public.products p
join (
  values
    ('ithra-mango', 'unisexe'), ('ithra-mango', 'nouveautes'),
    ('najdi', 'homme'), ('najdi', 'nouveautes'),
    ('malikat-al-arab', 'femme'), ('malikat-al-arab', 'nouveautes'),
    ('qasas-only-one', 'unisexe'), ('qasas-only-one', 'nouveautes'),
    ('oud-amber-ameerat', 'unisexe'), ('oud-amber-ameerat', 'nouveautes'),
    ('qasas-imperial', 'unisexe'), ('qasas-imperial', 'nouveautes'),
    ('sheikh-zayed-oud', 'homme'), ('sheikh-zayed-oud', 'nouveautes'),
    ('qasas-hudson', 'unisexe'), ('qasas-hudson', 'nouveautes'),
    ('oud-amber-noir', 'unisexe'), ('oud-amber-noir', 'nouveautes'),
    ('sheikh-zayed-musk', 'unisexe'), ('sheikh-zayed-musk', 'nouveautes'),
    ('lailat-al-khamis', 'femme'), ('lailat-al-khamis', 'nouveautes'),
    ('ithra-white', 'unisexe'), ('ithra-white', 'nouveautes'),
    ('ameer-al-oud-original-white-oud', 'unisexe'), ('ameer-al-oud-original-white-oud', 'nouveautes'),
    ('oud-amber-bleu', 'unisexe'), ('oud-amber-bleu', 'nouveautes'),
    ('sheikh-zayed-ataa', 'homme'), ('sheikh-zayed-ataa', 'nouveautes')
) c(legacy_id, category_id) on c.legacy_id = p.legacy_id
on conflict do nothing;

insert into public.product_variants (
  legacy_id, product_id, concentration_id, size_id, sku,
  regular_price, sale_price, stock_quantity, is_active
)
select v.legacy_id, p.id, 'eau-de-parfum', 'size-100ml', v.sku,
       v.regular_price, v.sale_price, v.stock_quantity, true
from (
  values
    ('ithra-mango-edp-100', 'ithra-mango', 'ITR-ITH-MAN-EDP-100', 5900, 5900, 0),
    ('najdi-edp-100', 'najdi', 'MAN-NAJ-EDP-100', 13000, 13000, 0),
    ('malikat-al-arab-edp-100', 'malikat-al-arab', 'MAN-MAL-EDP-100', 16700, 16700, 0),
    ('qasas-only-one-edp-100', 'qasas-only-one', 'MAN-QON-EDP-100', 4900, 4900, 0),
    ('oud-amber-ameerat-edp-100', 'oud-amber-ameerat', 'MAN-OAA-EDP-100', 15000, 15000, 0),
    ('qasas-imperial-edp-100', 'qasas-imperial', 'MAN-QIM-EDP-100', 7900, 7900, 0),
    ('sheikh-zayed-oud-edp-100', 'sheikh-zayed-oud', 'FAK-SZO-EDP-100', 8900, 8900, 0),
    ('qasas-hudson-edp-100', 'qasas-hudson', 'MAN-QHU-EDP-100', 9900, 9900, 0),
    ('oud-amber-noir-edp-100', 'oud-amber-noir', 'MAN-OAN-EDP-100', 9900, 9900, 0),
    ('sheikh-zayed-musk-edp-100', 'sheikh-zayed-musk', 'FAK-SZM-EDP-100', 8900, 8900, 0),
    ('lailat-al-khamis-edp-100', 'lailat-al-khamis', 'FAK-LAK-EDP-100', 9900, 9900, 0),
    ('ithra-white-edp-100', 'ithra-white', 'ITR-ITH-WHI-EDP-100', 6000, 6000, 0),
    ('ameer-al-oud-original-white-oud-edp-100', 'ameer-al-oud-original-white-oud', 'MAN-AOW-EDP-100', 16200, 16200, 0),
    ('oud-amber-bleu-edp-100', 'oud-amber-bleu', 'MAN-OAB-EDP-100', 9900, 9900, 0),
    ('sheikh-zayed-ataa-edp-100', 'sheikh-zayed-ataa', 'FAK-SZA-EDP-100', 8900, 8900, 0)
) v(legacy_id, product_legacy_id, sku, regular_price, sale_price, stock_quantity)
join public.products p on p.legacy_id = v.product_legacy_id
on conflict (legacy_id) do update set
  sku = excluded.sku,
  regular_price = excluded.regular_price,
  sale_price = excluded.sale_price,
  stock_quantity = excluded.stock_quantity,
  is_active = excluded.is_active,
  updated_at = now();
