-- =====================================================================
-- GlassCart Seed Data (Furniture Catalog)
-- =====================================================================

-- Categories
insert into public.categories (id, name, slug, description, image_url, sort_order, is_active) values
  ('c2000000-0000-0000-0000-000000000001', 'Living Room', 'living-room', 'Handcrafted luxury sofas, L-shaped sectionals, velvet chesterfields, and solid wood coffee tables.', '/assets/img/cat-living-room.jpg', 1, true),
  ('c2000000-0000-0000-0000-000000000002', 'Bedroom', 'bedroom', 'Premium king-size beds, upholstered double beds, minimal platform beds, and handcrafted wooden headboards.', '/assets/img/cat-bedroom.jpg', 2, true),
  ('c2000000-0000-0000-0000-000000000003', 'Dining & Office', 'dining-office', 'Solid sheesham dining suites, ergonomic leather executive chairs, and architectural walnut office desks.', '/assets/img/cat-dining-office.jpg', 3, true),
  ('c2000000-0000-0000-0000-000000000004', 'Storage & Dressing', 'storage-dressing', 'Grand wardrobes, heritage wooden almirahs, vanity dressing tables with mirrors, and modular storage cabinets.', '/assets/img/cat-storage-dressing.jpg', 4, true)
on conflict (slug) do update set
  name = excluded.name,
  description = excluded.description,
  image_url = excluded.image_url,
  sort_order = excluded.sort_order,
  is_active = excluded.is_active;

-- Products (24 items)
insert into public.products (
  id, category_id, name, slug, short_description, description,
  price_cents, compare_at_cents, sku, stock, images, is_active, is_featured
) values
  (
    'b1000000-0000-0000-0000-000000000001',
    'c2000000-0000-0000-0000-000000000001',
    'Royal Velvet Chesterfield 3-Seater Sofa',
    'royal-velvet-chesterfield-sofa',
    'Handcrafted deep button-tufted Chesterfield sofa in emerald royal velvet with solid brass castors.',
    'The epitome of classic luxury and timeless grandeur. Handcrafted with kiln-dried solid teak framing, deep diamond button-tufting, high-resilience memory foam cushioning, and upholstered in plush stain-resistant royal velvet. Includes solid brass castor wheels and two matching bolster cushions.

• Dimensions: W: 225cm × D: 95cm × H: 78cm (Seat Height: 45cm)
• Materials: Solid Seasoned Teak Frame, High-Resilience Foam, Premium Dutch Velvet, Solid Brass Hardware
• Available Colors: Emerald Green, Midnight Navy, Warm Charcoal
• Assembly: Pre-assembled (Only brass feet require attachment)',
    14500000,
    16500000,
    'LIV-SOF-001',
    14,
    '{"/assets/img/products/royal-velvet-chesterfield-sofa.jpg"}',
    true,
    true
  ),
  (
    'b1000000-0000-0000-0000-000000000002',
    'c2000000-0000-0000-0000-000000000001',
    'Nordic L-Shaped Sectional Fabric Sofa',
    'nordic-l-shaped-sectional-sofa',
    'Expansive modular sectional sofa with reversible chaise and textured oat woven upholstery.',
    'Designed for expansive modern family living. The Nordic modular sectional features a reversible chaise lounge, feather-blend top layer over pocket-spring seat cushions, and removable easy-clean woven fabric covers resting on solid tapered oak legs.

• Dimensions: W: 280cm × D: 165cm (Chaise) / 92cm (Sofa) × H: 84cm
• Materials: Solid Kiln-Dried Pine & Oak, High-Density Foam + Duck Down Blend, Textured Poly-Linen Fabric
• Available Colors: Oat Beige, Warm Stone, Fog Grey
• Care: Removable dry-cleanable cushion covers',
    17500000,
    19500000,
    'LIV-SOF-002',
    10,
    '{"/assets/img/products/nordic-l-shaped-sectional-sofa.jpg"}',
    true,
    true
  ),
  (
    'b1000000-0000-0000-0000-000000000003',
    'c2000000-0000-0000-0000-000000000001',
    'Milano Luxury Italian Leather Recliner Sofa',
    'milano-luxury-leather-recliner-sofa',
    'Top-grain Italian leather 3-seater sofa with dual whisper-quiet power recliners and USB ports.',
    'Unrivaled relaxation meets Italian contemporary design. Hand-tailored in supple full-grain cognac leather, equipped with dual German-engineered electric power reclining mechanisms, adjustable articulating headrests, and integrated discreet USB-C charging ports.

• Dimensions: W: 215cm × D: 98cm (Reclined: 155cm) × H: 96cm
• Materials: Solid Steel Reclining Mechanism, Kiln-Dried Hardwood Frame, Full-Grain Italian Leather
• Available Colors: Cognac Tan, Espresso Brown, Onyx Black
• Features: Dual independent whisper-quiet electric motors, USB-C ports',
    19500000,
    null,
    'LIV-SOF-003',
    8,
    '{"/assets/img/products/milano-luxury-leather-recliner-sofa.jpg"}',
    true,
    true
  ),
  (
    'b1000000-0000-0000-0000-000000000004',
    'c2000000-0000-0000-0000-000000000001',
    'Solid Walnut Wood Mid-Century Coffee Table',
    'solid-walnut-mid-century-coffee-table',
    'Organic curved coffee table handcrafted from American black walnut with slatted magazine shelf.',
    'Inspired by 1950s Danish modernism. Features bevelled organic edges, soft rounded corners, and a lower slatted storage shelf for art books and magazines. Finished in protective natural matte lacquer that highlights deep walnut grain patterns.

• Dimensions: L: 120cm × W: 60cm × H: 44cm
• Materials: 100% Solid American Black Walnut Wood, Brass Joinery
• Finish: Natural Matte Protective Polyurethane Lacquer
• Warranty: 10-Year Craftsmanship Guarantee',
    4200000,
    4800000,
    'LIV-TAB-004',
    22,
    '{"/assets/img/products/solid-walnut-mid-century-coffee-table.jpg"}',
    true,
    false
  ),
  (
    'b1000000-0000-0000-0000-000000000005',
    'c2000000-0000-0000-0000-000000000001',
    'Marble-Top Geometric Nesting Coffee Tables',
    'marble-top-geometric-nesting-tables',
    'Set of two nesting round coffee tables featuring genuine Calacatta marble and brushed gold iron frames.',
    'Sculptural versatility for contemporary living rooms. Hand-cut natural white marble tops with subtle grey veining, sealed with stain-resistant coating and supported by interlocking geometric brushed brass-finished stainless steel bases.

• Dimensions: Large: Dia 80cm × H: 46cm | Small: Dia 60cm × H: 40cm
• Materials: Natural Calacatta White Marble, Brushed Brass Stainless Steel
• Features: Fully nesting design saves space when needed
• Weight: 34 kg total',
    5800000,
    null,
    'LIV-TAB-005',
    16,
    '{"/assets/img/products/marble-top-geometric-nesting-tables.jpg"}',
    true,
    false
  ),
  (
    'b1000000-0000-0000-0000-000000000006',
    'c2000000-0000-0000-0000-000000000001',
    'Contemporary Boucle Accent Lounge Chair',
    'contemporary-boucle-accent-chair',
    'Curvaceous cocoon armchair upholstered in tactile cream boucle fabric with dark walnut legs.',
    'A statement seating sculpture designed to cradle the body. Features generous high-density foam cushioning upholstered in textured off-white heavy boucle wool, balanced on slender splayed walnut legs with brushed brass caps.

• Dimensions: W: 82cm × D: 80cm × H: 76cm (Seat Height: 42cm)
• Materials: Heavy Curly Boucle Wool Fabric, Solid Walnut Legs, High-Density Moulded Foam
• Available Colors: Cream Ivory, Warm Sand, Charcoal Tweed
• Comfort: Ergonomic wrap-around backrest support',
    4800000,
    5500000,
    'LIV-CHR-006',
    18,
    '{"/assets/img/products/contemporary-boucle-accent-chair.jpg"}',
    true,
    true
  ),
  (
    'b1000000-0000-0000-0000-000000000007',
    'c2000000-0000-0000-0000-000000000002',
    'Sultan Solid Teak Wood King-Size Bed',
    'sultan-solid-teak-king-bed',
    'Grand king bed handcrafted from Pakistani seasoned teak with rattan headboard accents and solid slats.',
    'Master craftsman quality built to last generations. Features a towering architectural headboard inset with natural hand-woven Indonesian cane rattan, supported by reinforced solid teak center beams and noise-free acoustic wooden slats.

• Dimensions: L: 215cm × W: 195cm × H: 130cm (Mattress fit: 180×200cm King)
• Materials: 100% Solid Seasoned Teak Wood, Natural Handwoven Rattan, Solid Pine Slats
• Finish: Hand-rubbed organic wax and matte oil finish
• Support: Multi-beam heavy-duty center support legs',
    16500000,
    18500000,
    'BED-KNG-001',
    11,
    '{"/assets/img/products/sultan-solid-teak-king-bed.jpg"}',
    true,
    true
  ),
  (
    'b1000000-0000-0000-0000-000000000008',
    'c2000000-0000-0000-0000-000000000002',
    'Elegance Velvet Tufted Double Bed Frame',
    'elegance-velvet-tufted-double-bed',
    'Boutique hotel-style double bed with plush diamond-tufted tall headboard and champagne velvet.',
    'Transform your master bedroom into a 5-star sanctuary. Boasting an extra-tall 140cm headboard with hand-pulled deep button tufting, padded upholstered rails, and solid beechwood interior framing with acoustic soundproofing gasket tape.

• Dimensions: L: 210cm × W: 165cm × H: 140cm (Mattress fit: 150×200cm Queen/Double)
• Materials: Belgian Plush Velvet, Solid Beechwood Internal Frame, High-Resilience Foam
• Available Colors: Champagne Beige, Dove Grey, Royal Emerald
• Design: Deep diamond tufting with velvet covered buttons',
    12500000,
    14000000,
    'BED-DBL-002',
    15,
    '{"/assets/img/products/elegance-velvet-tufted-double-bed.jpg"}',
    true,
    false
  ),
  (
    'b1000000-0000-0000-0000-000000000009',
    'c2000000-0000-0000-0000-000000000002',
    'Minimalist Japanese Low Platform Bed',
    'minimalist-japanese-platform-bed',
    'Zen-inspired low-profile platform bed with floating cantilever side shelves in natural ash wood.',
    'Embrace tranquility and decluttered serenity. Designed with low-to-the-ground proportions, wide perimeter ledges that double as bedside ledges, and integrated floating nightstand shelves crafted from solid ash wood.

• Dimensions: L: 220cm × W: 200cm × H: 65cm (Platform Height: 20cm)
• Materials: Solid White Ash Wood, Natural Vegetable-Oil Matte Finish
• Design: Grounded Zen profile promotes calm sleeping environment
• Hardware: Hidden German steel assembly connectors',
    8800000,
    null,
    'BED-PLT-003',
    12,
    '{"/assets/img/products/minimalist-japanese-platform-bed.jpg"}',
    true,
    false
  ),
  (
    'b1000000-0000-0000-0000-000000000010',
    'c2000000-0000-0000-0000-000000000002',
    'Artisan Modern Oak Wood Double Bed with Storage',
    'artisan-oak-double-bed-with-storage',
    'European white oak double bed featuring 4 spacious soft-close underbed pull-out drawers.',
    'Beauty meets supreme functionality. Features a clean architectural slatted headboard and four expansive smooth-gliding solid wood drawers integrated seamlessly beneath the platform, offering massive concealed storage for linens and duvets.

• Dimensions: L: 210cm × W: 160cm × H: 110cm
• Materials: Solid European White Oak & Oak Veneer, Heavy-Duty Blum Soft-Close Runners
• Storage: 4 deep underbed drawers (2 on each side)
• Drawer capacity: 35 kg per drawer',
    13500000,
    null,
    'BED-STR-004',
    9,
    '{"/assets/img/products/artisan-oak-double-bed-with-storage.jpg"}',
    true,
    true
  ),
  (
    'b1000000-0000-0000-0000-000000000011',
    'c2000000-0000-0000-0000-000000000002',
    'Serenade Upholstered Wingback King Bed',
    'serenade-upholstered-wingback-bed',
    'Architectural wingback king bed frame upholstered in textured warm cream linen blend.',
    'Sheltered intimacy and refined silhouettes. The Serenade features sculptural tapered wingback returns on either side of the headboard, tailored welt piping, and sturdy recessed wooden legs that create a light, floating silhouette.

• Dimensions: L: 220cm × W: 205cm × H: 135cm (Mattress fit: 180×200cm King)
• Materials: Textured Heavy Linen-Cotton Blend, Kiln-Dried Solid Pine Frame
• Available Colors: Warm Cream, Textured Taupe, Slate Navy
• Features: Acoustic upholstered headboard dampens ambient bedroom noise',
    15500000,
    17500000,
    'BED-WNG-005',
    8,
    '{"/assets/img/products/serenade-upholstered-wingback-bed.jpg"}',
    true,
    false
  ),
  (
    'b1000000-0000-0000-0000-000000000012',
    'c2000000-0000-0000-0000-000000000002',
    'Classic Single Bed with Ergonomic Slats',
    'classic-single-bed-ergonomic-slats',
    'Compact minimalist solid wood single bed ideal for guest rooms, teen bedrooms, or studio living.',
    'Built with timeless Scandinavian proportions and solid pinewood construction. Features a gently slanted headboard for comfortable reading posture, reinforced joint hardware, and curved sprung birch slats for spine support.

• Dimensions: L: 205cm × W: 100cm × H: 85cm (Mattress fit: 90×200cm Single)
• Materials: Solid Scandinavian Pine Wood, Birch Sprung Slats
• Available Colors: Natural Pine, Warm White, Nordic Grey
• Assembly: Easy 20-minute setup with included precision hex tool',
    3800000,
    4400000,
    'BED-SNG-006',
    25,
    '{"/assets/img/products/classic-single-bed-ergonomic-slats.jpg"}',
    true,
    false
  ),
  (
    'b1000000-0000-0000-0000-000000000013',
    'c2000000-0000-0000-0000-000000000003',
    'Monarch 6-Seater Solid Sheesham Dining Table',
    'monarch-6-seater-sheesham-dining-table',
    'Heavy solid Indian rosewood (Sheesham) dining table with rich natural grain and live bevelled edges.',
    'The centerpiece of memorable dinner parties. Meticulously handcrafted from 100% seasoned Sheesham rosewood, celebrated for its interlocking golden-brown grain patterns. Treated with moisture-resistant and heat-resistant satin polyurethane topcoat.

• Dimensions: L: 190cm × W: 95cm × H: 76cm (Comfortably seats 6 to 8 people)
• Materials: 100% Solid Seasoned Sheesham Wood (Rosewood)
• Finish: Food-safe natural rosewood stain with satin protective coat
• Tabletop Thickness: 4.5cm solid timber',
    11500000,
    13000000,
    'DIN-TAB-001',
    14,
    '{"/assets/img/products/monarch-6-seater-sheesham-dining-table.jpg"}',
    true,
    true
  ),
  (
    'b1000000-0000-0000-0000-000000000014',
    'c2000000-0000-0000-0000-000000000003',
    'Scandi Minimalist 4-Seater Dining Set with Benches',
    'scandi-minimalist-4-seater-dining-set',
    'Complete dining suite comprising 1 solid oak dining table and 2 matching space-saving slide-in benches.',
    'Smart, convivial dining for contemporary apartments. Features rounded corners, sturdy trestle legs, and two matching benches that tuck completely beneath the table when not in use to maximize room flow.

• Dimensions: Table: L: 140cm × W: 80cm × H: 75cm | Bench: L: 120cm × W: 35cm × H: 45cm
• Materials: Solid White Oak & Oak Engineered Core, Non-Toxic Matte Poly Finish
• Set Includes: 1 Dining Table + 2 Full-Length Matching Benches
• Seating Capacity: 4 to 6 people',
    8500000,
    9500000,
    'DIN-SET-002',
    12,
    '{"/assets/img/products/scandi-minimalist-4-seater-dining-set.jpg"}',
    true,
    false
  ),
  (
    'b1000000-0000-0000-0000-000000000015',
    'c2000000-0000-0000-0000-000000000003',
    'Set of 4 Velvet Dining Chairs with Brass Legs',
    'velvet-dining-chairs-set-of-4',
    'Set of 4 curved ergonomic dining chairs upholstered in stain-resistant velvet with electroplated brass legs.',
    'Inject opulent sophistication into your dining area. Features curved ergonomic backrests, high-resilience foam padding, and sturdy tapered metal legs finished in polished gold brass with non-scratch silicone floor glides.

• Dimensions: W: 50cm × D: 54cm × H: 82cm (Seat Height: 47cm)
• Materials: Stain-Resistant Velour, Steel Core Legs with Brass Electroplating, High-Density Foam
• Available Colors: Forest Green, Midnight Blue, Warm Charcoal
• Quantity: Set of 4 Chairs included',
    5400000,
    6200000,
    'DIN-CHR-003',
    20,
    '{"/assets/img/products/velvet-dining-chairs-set-of-4.jpg"}',
    true,
    true
  ),
  (
    'b1000000-0000-0000-0000-000000000016',
    'c2000000-0000-0000-0000-000000000003',
    'Executive High-Back Ergonomic Leather Office Chair',
    'executive-high-back-leather-office-chair',
    'Premium top-grain leather executive chair with dynamic lumbar support, tilt-lock, and 4D armrests.',
    'Engineered for 12+ hour peak productivity and supreme comfort. Features butter-soft top-grain leather, multi-density segmented foam padding, Class 4 heavy-duty pneumatic gas lift, 3-position synchro-tilt mechanism, and polished aluminum alloy 5-star base.

• Dimensions: W: 68cm × D: 66cm × H: 118-126cm (Seat Height: 46-54cm)
• Materials: Genuine Top-Grain Nappa Leather, Die-Cast Aluminum Base, Class-4 Gas Cylinder
• Adjustments: Pneumatic height, 3-stage recline lock, adjustable dynamic lumbar pad
• Weight Capacity: 160 kg certified',
    4500000,
    5200000,
    'OFF-CHR-004',
    28,
    '{"/assets/img/products/executive-high-back-leather-office-chair.jpg"}',
    true,
    true
  ),
  (
    'b1000000-0000-0000-0000-000000000017',
    'c2000000-0000-0000-0000-000000000003',
    'Presidential Walnut Executive Office Desk',
    'presidential-walnut-executive-desk',
    'Commanding 180cm executive work desk with integrated cable raceways and locking document drawers.',
    'Designed for leaders and distinguished professionals. Handcrafted with solid American walnut borders, fluted modesty panel, integrated wire-management grommets with flip-top brushed aluminum covers, and lockable soft-close filing drawers.

• Dimensions: L: 180cm × W: 85cm × H: 76cm
• Materials: American Walnut Veneer, Solid Hardwood Core, Anodized Aluminum Grommets
• Features: 3 soft-close drawers with master key lock, concealed wire trough
• Assembly: White-glove assembly included upon delivery',
    9800000,
    11000000,
    'OFF-DSK-005',
    7,
    '{"/assets/img/products/presidential-walnut-executive-desk.jpg"}',
    true,
    false
  ),
  (
    'b1000000-0000-0000-0000-000000000018',
    'c2000000-0000-0000-0000-000000000003',
    'Urban Industrial Solid Wood Writing Study Table',
    'urban-industrial-writing-study-table',
    'Streamlined modern study desk with solid pine timber top and matte black powder-coated steel frame.',
    'Sleek, sturdy, and purposeful for laptops, dual monitors, and creative work. Features a 4cm-thick solid pine slab with natural knots and grain character, supported by heavy-gauge box-section steel legs with adjustable levelling feet.

• Dimensions: L: 130cm × W: 65cm × H: 75cm
• Materials: Solid Reclaimed Pine Wood Slab, Heavy Gauge Square Steel Tubing
• Weight Capacity: 120 kg distributed
• Footing: Non-scratch adjustable leveling feet for uneven flooring',
    3500000,
    4000000,
    'OFF-DSK-006',
    24,
    '{"/assets/img/products/urban-industrial-writing-study-table.jpg"}',
    true,
    false
  ),
  (
    'b1000000-0000-0000-0000-000000000019',
    'c2000000-0000-0000-0000-000000000004',
    'Grand 4-Door Solid Wood Wardrobe with Mirror',
    'grand-4-door-solid-wood-wardrobe',
    'Spacious 4-door wardrobe featuring full-length beveled mirror, hanging rails, and 4 internal drawers.',
    'The complete storage masterwork for luxurious master suites. Features four solid doors—two inset with full-length beveled glass mirrors—two heavy-duty aluminum hanging rods, eight adjustable shelving compartments, and interior jewellery organizer trays.

• Dimensions: W: 200cm × D: 60cm × H: 215cm
• Materials: Solid Seasoned Mahogany & High-Density Moisture-Resistant Core, Beveled Float Glass
• Interior Layout: 2 Long Coat Rails, 8 Storage Cubbies, 4 Solid Wood Drawers
• Hardware: Soft-closing German concealed hinges and magnetic catches',
    18500000,
    20000000,
    'STR-WRD-001',
    6,
    '{"/assets/img/products/grand-4-door-solid-wood-wardrobe.jpg"}',
    true,
    true
  ),
  (
    'b1000000-0000-0000-0000-000000000020',
    'c2000000-0000-0000-0000-000000000004',
    'Heritage Sheesham Wooden Cupboard (Almirah)',
    'heritage-sheesham-wooden-almirah',
    'Traditional handcrafted 2-door Pakistani Sheesham almirah with brass lattice work and secret compartment.',
    'A celebration of traditional subcontinental carpentry. Carved from seasoned Pakistani Sheesham rosewood with solid brass filigree handles, internal locker safe, tiered saree shelves, and a hidden bottom base compartment.

• Dimensions: W: 110cm × D: 55cm × H: 190cm
• Materials: 100% Solid Seasoned Sheesham Wood, Hand-Forged Brass Hardware
• Security: Integrated dual cylinder brass lock with 2 ornate master keys
• Craft: Hand-carved floral cornices and fluted door panels',
    12800000,
    null,
    'STR-ALM-002',
    10,
    '{"/assets/img/products/heritage-sheesham-wooden-almirah.jpg"}',
    true,
    true
  ),
  (
    'b1000000-0000-0000-0000-000000000021',
    'c2000000-0000-0000-0000-000000000004',
    'Luxe Vanity Dressing Table with LED Smart Mirror',
    'luxe-vanity-dressing-table-led-mirror',
    'Modern vanity desk with 3-tone touch-dimmable LED mirror, tempered glass top, and cushioned stool.',
    'Designed for morning rituals and beauty enthusiasts. Features a translucent fluted glass vanity countertop revealing velvet-lined cosmetic dividers, touch-sensor LED halo mirror with Warm, Natural, and Cool white light modes, and matching upholstered velvet stool.

• Dimensions: Table: L: 100cm × W: 45cm × H: 78cm | Mirror: Dia 50cm | Stool: Dia 36cm × H: 45cm
• Materials: Tempered Tinted Glass, Solid Beech Wood, High-Density Foam, Smart LED Electronics
• Mirror Lighting: 3 Color Temperatures (3000K, 4500K, 6000K) with stepless touch dimming
• Stool: Matching velvet upholstered round stool included',
    7800000,
    8800000,
    'STR-DRS-003',
    16,
    '{"/assets/img/products/luxe-vanity-dressing-table-led-mirror.jpg"}',
    true,
    true
  ),
  (
    'b1000000-0000-0000-0000-000000000022',
    'c2000000-0000-0000-0000-000000000004',
    'Minimalist 6-Drawer Bedroom Chest of Drawers',
    'minimalist-6-drawer-chest-of-drawers',
    'Wide horizontal double dresser with 6 smooth-glide drawers and recessed finger-pull channels.',
    'Clean Scandinavian lines meet abundant storage. Engineered with solid oak drawer fronts, dovetail corner joints, heavy-load ball-bearing runners, and an anti-tip safety bracket kit for total peace of mind.

• Dimensions: W: 140cm × D: 45cm × H: 82cm
• Materials: Solid White Oak & Oak Veneer, Dovetail Solid Pine Drawer Boxes
• Capacity: 6 deep drawers with 25 kg load capacity each
• Safety: Wall anchor anti-tip kit included',
    5200000,
    null,
    'STR-CHS-004',
    18,
    '{"/assets/img/products/minimalist-6-drawer-chest-of-drawers.jpg"}',
    true,
    false
  ),
  (
    'b1000000-0000-0000-0000-000000000023',
    'c2000000-0000-0000-0000-000000000004',
    'Modular Fluted Glass Storage Cabinet & Sideboard',
    'modular-fluted-glass-storage-cabinet',
    'Multipurpose dining and living room credenza with fluted moru glass doors and warm internal lighting.',
    'Elegant semi-transparent concealment. The fluted glass doors artfully blur dinnerware and prized bar collections while letting light dance across the surfaces. Features adjustable interior shelves and soft-close European hinges.

• Dimensions: W: 150cm × D: 42cm × H: 85cm
• Materials: Tempered Fluted Moru Glass, Solid Ash Wood Frame, Satin Brass Handles
• Illumination: Built-in warm LED warm strip light with concealed cord routing
• Shelving: 3-position height-adjustable internal wooden shelves',
    6800000,
    7600000,
    'STR-CAB-005',
    14,
    '{"/assets/img/products/modular-fluted-glass-storage-cabinet.jpg"}',
    true,
    false
  ),
  (
    'b1000000-0000-0000-0000-000000000024',
    'c2000000-0000-0000-0000-000000000004',
    'Scandinavian Shoe Cabinet & Entryway Organizer',
    'scandinavian-shoe-cabinet-entryway-organizer',
    'Ultra-slim 3-tier tilt-out shoe storage cabinet holding up to 18 pairs with top key tray.',
    'Keep hallways and entry foyers effortlessly clutter-free. Its space-saving 24cm depth fits comfortably even in narrow entryways, featuring three double-layer drop-down compartments and a top catch-all tray for keys, sunglasses, and mail.

• Dimensions: W: 80cm × D: 24cm × H: 125cm
• Materials: High-Grade Moisture-Resistant E1 Engineered Wood, Solid Pine Legs
• Shoe Capacity: Holds 15 to 18 pairs of shoes
• Top Surface: Rimmed lip prevents keys, mail, and accessories from falling',
    3200000,
    3600000,
    'STR-SHU-006',
    22,
    '{"/assets/img/products/scandinavian-shoe-cabinet-entryway-organizer.jpg"}',
    true,
    false
  )
on conflict (slug) do update set
  name = excluded.name,
  short_description = excluded.short_description,
  description = excluded.description,
  price_cents = excluded.price_cents,
  compare_at_cents = excluded.compare_at_cents,
  sku = excluded.sku,
  stock = excluded.stock,
  images = excluded.images,
  is_active = excluded.is_active,
  is_featured = excluded.is_featured;
