<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Cache;
use App\Supabase\Client;

final class ProductRepository
{
    private const CACHE_FEATURED = 'products_featured';
    private const CACHE_NEWEST = 'products_newest';
    private const TTL = 60;

    /**
     * Complete seed fallback catalog for resilience when remote database is unreachable.
     */
    public static function defaults(): array
    {
        return [
  0 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000001',
    'category_id' => 'c2000000-0000-0000-0000-000000000001',
    'name' => 'Royal Velvet Chesterfield 3-Seater Sofa',
    'slug' => 'royal-velvet-chesterfield-sofa',
    'short_description' => 'Handcrafted deep button-tufted Chesterfield sofa in emerald royal velvet with solid brass castors.',
    'description' => 'The epitome of classic luxury and timeless grandeur. Handcrafted with kiln-dried solid teak framing, deep diamond button-tufting, high-resilience memory foam cushioning, and upholstered in plush stain-resistant royal velvet. Includes solid brass castor wheels and two matching bolster cushions.

• Dimensions: W: 225cm × D: 95cm × H: 78cm (Seat Height: 45cm]
• Materials: Solid Seasoned Teak Frame, High-Resilience Foam, Premium Dutch Velvet, Solid Brass Hardware
• Available Colors: Emerald Green, Midnight Navy, Warm Charcoal
• Assembly: Pre-assembled (Only brass feet require attachment]',
    'price_cents' => 14500000,
    'compare_at_cents' => 16500000,
    'sku' => 'LIV-SOF-001',
    'stock' => 14,
    'images' => 
    [
      0 => '/assets/img/products/royal-velvet-chesterfield-sofa.jpg',
    ],
    'is_active' => true,
    'is_featured' => true,
    'created_at' => '2026-11-01T10:00:00Z',
    'category' => 
    [
      'name' => 'Living Room',
      'slug' => 'living-room',
    ],
  ],
  1 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000002',
    'category_id' => 'c2000000-0000-0000-0000-000000000001',
    'name' => 'Nordic L-Shaped Sectional Fabric Sofa',
    'slug' => 'nordic-l-shaped-sectional-sofa',
    'short_description' => 'Expansive modular sectional sofa with reversible chaise and textured oat woven upholstery.',
    'description' => 'Designed for expansive modern family living. The Nordic modular sectional features a reversible chaise lounge, feather-blend top layer over pocket-spring seat cushions, and removable easy-clean woven fabric covers resting on solid tapered oak legs.

• Dimensions: W: 280cm × D: 165cm (Chaise] / 92cm (Sofa] × H: 84cm
• Materials: Solid Kiln-Dried Pine & Oak, High-Density Foam + Duck Down Blend, Textured Poly-Linen Fabric
• Available Colors: Oat Beige, Warm Stone, Fog Grey
• Care: Removable dry-cleanable cushion covers',
    'price_cents' => 17500000,
    'compare_at_cents' => 19500000,
    'sku' => 'LIV-SOF-002',
    'stock' => 10,
    'images' => 
    [
      0 => '/assets/img/products/nordic-l-shaped-sectional-sofa.jpg',
    ],
    'is_active' => true,
    'is_featured' => true,
    'created_at' => '2026-11-01T11:00:00Z',
    'category' => 
    [
      'name' => 'Living Room',
      'slug' => 'living-room',
    ],
  ],
  2 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000003',
    'category_id' => 'c2000000-0000-0000-0000-000000000001',
    'name' => 'Milano Luxury Italian Leather Recliner Sofa',
    'slug' => 'milano-luxury-leather-recliner-sofa',
    'short_description' => 'Top-grain Italian leather 3-seater sofa with dual whisper-quiet power recliners and USB ports.',
    'description' => 'Unrivaled relaxation meets Italian contemporary design. Hand-tailored in supple full-grain cognac leather, equipped with dual German-engineered electric power reclining mechanisms, adjustable articulating headrests, and integrated discreet USB-C charging ports.

• Dimensions: W: 215cm × D: 98cm (Reclined: 155cm] × H: 96cm
• Materials: Solid Steel Reclining Mechanism, Kiln-Dried Hardwood Frame, Full-Grain Italian Leather
• Available Colors: Cognac Tan, Espresso Brown, Onyx Black
• Features: Dual independent whisper-quiet electric motors, USB-C ports',
    'price_cents' => 19500000,
    'compare_at_cents' => NULL,
    'sku' => 'LIV-SOF-003',
    'stock' => 8,
    'images' => 
    [
      0 => '/assets/img/products/milano-luxury-leather-recliner-sofa.jpg',
    ],
    'is_active' => true,
    'is_featured' => true,
    'created_at' => '2026-11-01T12:00:00Z',
    'category' => 
    [
      'name' => 'Living Room',
      'slug' => 'living-room',
    ],
  ],
  3 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000004',
    'category_id' => 'c2000000-0000-0000-0000-000000000001',
    'name' => 'Solid Walnut Wood Mid-Century Coffee Table',
    'slug' => 'solid-walnut-mid-century-coffee-table',
    'short_description' => 'Organic curved coffee table handcrafted from American black walnut with slatted magazine shelf.',
    'description' => 'Inspired by 1950s Danish modernism. Features bevelled organic edges, soft rounded corners, and a lower slatted storage shelf for art books and magazines. Finished in protective natural matte lacquer that highlights deep walnut grain patterns.

• Dimensions: L: 120cm × W: 60cm × H: 44cm
• Materials: 100% Solid American Black Walnut Wood, Brass Joinery
• Finish: Natural Matte Protective Polyurethane Lacquer
• Warranty: 10-Year Craftsmanship Guarantee',
    'price_cents' => 4200000,
    'compare_at_cents' => 4800000,
    'sku' => 'LIV-TAB-004',
    'stock' => 22,
    'images' => 
    [
      0 => '/assets/img/products/solid-walnut-mid-century-coffee-table.jpg',
    ],
    'is_active' => true,
    'is_featured' => false,
    'created_at' => '2026-11-01T13:00:00Z',
    'category' => 
    [
      'name' => 'Living Room',
      'slug' => 'living-room',
    ],
  ],
  4 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000005',
    'category_id' => 'c2000000-0000-0000-0000-000000000001',
    'name' => 'Marble-Top Geometric Nesting Coffee Tables',
    'slug' => 'marble-top-geometric-nesting-tables',
    'short_description' => 'Set of two nesting round coffee tables featuring genuine Calacatta marble and brushed gold iron frames.',
    'description' => 'Sculptural versatility for contemporary living rooms. Hand-cut natural white marble tops with subtle grey veining, sealed with stain-resistant coating and supported by interlocking geometric brushed brass-finished stainless steel bases.

• Dimensions: Large: Dia 80cm × H: 46cm | Small: Dia 60cm × H: 40cm
• Materials: Natural Calacatta White Marble, Brushed Brass Stainless Steel
• Features: Fully nesting design saves space when needed
• Weight: 34 kg total',
    'price_cents' => 5800000,
    'compare_at_cents' => NULL,
    'sku' => 'LIV-TAB-005',
    'stock' => 16,
    'images' => 
    [
      0 => '/assets/img/products/marble-top-geometric-nesting-tables.jpg',
    ],
    'is_active' => true,
    'is_featured' => false,
    'created_at' => '2026-11-01T14:00:00Z',
    'category' => 
    [
      'name' => 'Living Room',
      'slug' => 'living-room',
    ],
  ],
  5 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000006',
    'category_id' => 'c2000000-0000-0000-0000-000000000001',
    'name' => 'Contemporary Boucle Accent Lounge Chair',
    'slug' => 'contemporary-boucle-accent-chair',
    'short_description' => 'Curvaceous cocoon armchair upholstered in tactile cream boucle fabric with dark walnut legs.',
    'description' => 'A statement seating sculpture designed to cradle the body. Features generous high-density foam cushioning upholstered in textured off-white heavy boucle wool, balanced on slender splayed walnut legs with brushed brass caps.

• Dimensions: W: 82cm × D: 80cm × H: 76cm (Seat Height: 42cm]
• Materials: Heavy Curly Boucle Wool Fabric, Solid Walnut Legs, High-Density Moulded Foam
• Available Colors: Cream Ivory, Warm Sand, Charcoal Tweed
• Comfort: Ergonomic wrap-around backrest support',
    'price_cents' => 4800000,
    'compare_at_cents' => 5500000,
    'sku' => 'LIV-CHR-006',
    'stock' => 18,
    'images' => 
    [
      0 => '/assets/img/products/contemporary-boucle-accent-chair.jpg',
    ],
    'is_active' => true,
    'is_featured' => true,
    'created_at' => '2026-11-01T15:00:00Z',
    'category' => 
    [
      'name' => 'Living Room',
      'slug' => 'living-room',
    ],
  ],
  6 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000007',
    'category_id' => 'c2000000-0000-0000-0000-000000000002',
    'name' => 'Sultan Solid Teak Wood King-Size Bed',
    'slug' => 'sultan-solid-teak-king-bed',
    'short_description' => 'Grand king bed handcrafted from Pakistani seasoned teak with rattan headboard accents and solid slats.',
    'description' => 'Master craftsman quality built to last generations. Features a towering architectural headboard inset with natural hand-woven Indonesian cane rattan, supported by reinforced solid teak center beams and noise-free acoustic wooden slats.

• Dimensions: L: 215cm × W: 195cm × H: 130cm (Mattress fit: 180×200cm King]
• Materials: 100% Solid Seasoned Teak Wood, Natural Handwoven Rattan, Solid Pine Slats
• Finish: Hand-rubbed organic wax and matte oil finish
• Support: Multi-beam heavy-duty center support legs',
    'price_cents' => 16500000,
    'compare_at_cents' => 18500000,
    'sku' => 'BED-KNG-001',
    'stock' => 11,
    'images' => 
    [
      0 => '/assets/img/products/sultan-solid-teak-king-bed.jpg',
    ],
    'is_active' => true,
    'is_featured' => true,
    'created_at' => '2026-11-01T16:00:00Z',
    'category' => 
    [
      'name' => 'Bedroom',
      'slug' => 'bedroom',
    ],
  ],
  7 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000008',
    'category_id' => 'c2000000-0000-0000-0000-000000000002',
    'name' => 'Elegance Velvet Tufted Double Bed Frame',
    'slug' => 'elegance-velvet-tufted-double-bed',
    'short_description' => 'Boutique hotel-style double bed with plush diamond-tufted tall headboard and champagne velvet.',
    'description' => 'Transform your master bedroom into a 5-star sanctuary. Boasting an extra-tall 140cm headboard with hand-pulled deep button tufting, padded upholstered rails, and solid beechwood interior framing with acoustic soundproofing gasket tape.

• Dimensions: L: 210cm × W: 165cm × H: 140cm (Mattress fit: 150×200cm Queen/Double]
• Materials: Belgian Plush Velvet, Solid Beechwood Internal Frame, High-Resilience Foam
• Available Colors: Champagne Beige, Dove Grey, Royal Emerald
• Design: Deep diamond tufting with velvet covered buttons',
    'price_cents' => 12500000,
    'compare_at_cents' => 14000000,
    'sku' => 'BED-DBL-002',
    'stock' => 15,
    'images' => 
    [
      0 => '/assets/img/products/elegance-velvet-tufted-double-bed.jpg',
    ],
    'is_active' => true,
    'is_featured' => false,
    'created_at' => '2026-11-01T17:00:00Z',
    'category' => 
    [
      'name' => 'Bedroom',
      'slug' => 'bedroom',
    ],
  ],
  8 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000009',
    'category_id' => 'c2000000-0000-0000-0000-000000000002',
    'name' => 'Minimalist Japanese Low Platform Bed',
    'slug' => 'minimalist-japanese-platform-bed',
    'short_description' => 'Zen-inspired low-profile platform bed with floating cantilever side shelves in natural ash wood.',
    'description' => 'Embrace tranquility and decluttered serenity. Designed with low-to-the-ground proportions, wide perimeter ledges that double as bedside ledges, and integrated floating nightstand shelves crafted from solid ash wood.

• Dimensions: L: 220cm × W: 200cm × H: 65cm (Platform Height: 20cm]
• Materials: Solid White Ash Wood, Natural Vegetable-Oil Matte Finish
• Design: Grounded Zen profile promotes calm sleeping environment
• Hardware: Hidden German steel assembly connectors',
    'price_cents' => 8800000,
    'compare_at_cents' => NULL,
    'sku' => 'BED-PLT-003',
    'stock' => 12,
    'images' => 
    [
      0 => '/assets/img/products/minimalist-japanese-platform-bed.jpg',
    ],
    'is_active' => true,
    'is_featured' => false,
    'created_at' => '2026-11-01T18:00:00Z',
    'category' => 
    [
      'name' => 'Bedroom',
      'slug' => 'bedroom',
    ],
  ],
  9 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000010',
    'category_id' => 'c2000000-0000-0000-0000-000000000002',
    'name' => 'Artisan Modern Oak Wood Double Bed with Storage',
    'slug' => 'artisan-oak-double-bed-with-storage',
    'short_description' => 'European white oak double bed featuring 4 spacious soft-close underbed pull-out drawers.',
    'description' => 'Beauty meets supreme functionality. Features a clean architectural slatted headboard and four expansive smooth-gliding solid wood drawers integrated seamlessly beneath the platform, offering massive concealed storage for linens and duvets.

• Dimensions: L: 210cm × W: 160cm × H: 110cm
• Materials: Solid European White Oak & Oak Veneer, Heavy-Duty Blum Soft-Close Runners
• Storage: 4 deep underbed drawers (2 on each side]
• Drawer capacity: 35 kg per drawer',
    'price_cents' => 13500000,
    'compare_at_cents' => NULL,
    'sku' => 'BED-STR-004',
    'stock' => 9,
    'images' => 
    [
      0 => '/assets/img/products/artisan-oak-double-bed-with-storage.jpg',
    ],
    'is_active' => true,
    'is_featured' => true,
    'created_at' => '2026-11-01T19:00:00Z',
    'category' => 
    [
      'name' => 'Bedroom',
      'slug' => 'bedroom',
    ],
  ],
  10 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000011',
    'category_id' => 'c2000000-0000-0000-0000-000000000002',
    'name' => 'Serenade Upholstered Wingback King Bed',
    'slug' => 'serenade-upholstered-wingback-bed',
    'short_description' => 'Architectural wingback king bed frame upholstered in textured warm cream linen blend.',
    'description' => 'Sheltered intimacy and refined silhouettes. The Serenade features sculptural tapered wingback returns on either side of the headboard, tailored welt piping, and sturdy recessed wooden legs that create a light, floating silhouette.

• Dimensions: L: 220cm × W: 205cm × H: 135cm (Mattress fit: 180×200cm King]
• Materials: Textured Heavy Linen-Cotton Blend, Kiln-Dried Solid Pine Frame
• Available Colors: Warm Cream, Textured Taupe, Slate Navy
• Features: Acoustic upholstered headboard dampens ambient bedroom noise',
    'price_cents' => 15500000,
    'compare_at_cents' => 17500000,
    'sku' => 'BED-WNG-005',
    'stock' => 8,
    'images' => 
    [
      0 => '/assets/img/products/serenade-upholstered-wingback-bed.jpg',
    ],
    'is_active' => true,
    'is_featured' => false,
    'created_at' => '2026-11-01T20:00:00Z',
    'category' => 
    [
      'name' => 'Bedroom',
      'slug' => 'bedroom',
    ],
  ],
  11 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000012',
    'category_id' => 'c2000000-0000-0000-0000-000000000002',
    'name' => 'Classic Single Bed with Ergonomic Slats',
    'slug' => 'classic-single-bed-ergonomic-slats',
    'short_description' => 'Compact minimalist solid wood single bed ideal for guest rooms, teen bedrooms, or studio living.',
    'description' => 'Built with timeless Scandinavian proportions and solid pinewood construction. Features a gently slanted headboard for comfortable reading posture, reinforced joint hardware, and curved sprung birch slats for spine support.

• Dimensions: L: 205cm × W: 100cm × H: 85cm (Mattress fit: 90×200cm Single]
• Materials: Solid Scandinavian Pine Wood, Birch Sprung Slats
• Available Colors: Natural Pine, Warm White, Nordic Grey
• Assembly: Easy 20-minute setup with included precision hex tool',
    'price_cents' => 3800000,
    'compare_at_cents' => 4400000,
    'sku' => 'BED-SNG-006',
    'stock' => 25,
    'images' => 
    [
      0 => '/assets/img/products/classic-single-bed-ergonomic-slats.jpg',
    ],
    'is_active' => true,
    'is_featured' => false,
    'created_at' => '2026-11-01T21:00:00Z',
    'category' => 
    [
      'name' => 'Bedroom',
      'slug' => 'bedroom',
    ],
  ],
  12 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000013',
    'category_id' => 'c2000000-0000-0000-0000-000000000003',
    'name' => 'Monarch 6-Seater Solid Sheesham Dining Table',
    'slug' => 'monarch-6-seater-sheesham-dining-table',
    'short_description' => 'Heavy solid Indian rosewood (Sheesham] dining table with rich natural grain and live bevelled edges.',
    'description' => 'The centerpiece of memorable dinner parties. Meticulously handcrafted from 100% seasoned Sheesham rosewood, celebrated for its interlocking golden-brown grain patterns. Treated with moisture-resistant and heat-resistant satin polyurethane topcoat.

• Dimensions: L: 190cm × W: 95cm × H: 76cm (Comfortably seats 6 to 8 people]
• Materials: 100% Solid Seasoned Sheesham Wood (Rosewood]
• Finish: Food-safe natural rosewood stain with satin protective coat
• Tabletop Thickness: 4.5cm solid timber',
    'price_cents' => 11500000,
    'compare_at_cents' => 13000000,
    'sku' => 'DIN-TAB-001',
    'stock' => 14,
    'images' => 
    [
      0 => '/assets/img/products/monarch-6-seater-sheesham-dining-table.jpg',
    ],
    'is_active' => true,
    'is_featured' => true,
    'created_at' => '2026-11-01T22:00:00Z',
    'category' => 
    [
      'name' => 'Dining & Office',
      'slug' => 'dining-office',
    ],
  ],
  13 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000014',
    'category_id' => 'c2000000-0000-0000-0000-000000000003',
    'name' => 'Scandi Minimalist 4-Seater Dining Set with Benches',
    'slug' => 'scandi-minimalist-4-seater-dining-set',
    'short_description' => 'Complete dining suite comprising 1 solid oak dining table and 2 matching space-saving slide-in benches.',
    'description' => 'Smart, convivial dining for contemporary apartments. Features rounded corners, sturdy trestle legs, and two matching benches that tuck completely beneath the table when not in use to maximize room flow.

• Dimensions: Table: L: 140cm × W: 80cm × H: 75cm | Bench: L: 120cm × W: 35cm × H: 45cm
• Materials: Solid White Oak & Oak Engineered Core, Non-Toxic Matte Poly Finish
• Set Includes: 1 Dining Table + 2 Full-Length Matching Benches
• Seating Capacity: 4 to 6 people',
    'price_cents' => 8500000,
    'compare_at_cents' => 9500000,
    'sku' => 'DIN-SET-002',
    'stock' => 12,
    'images' => 
    [
      0 => '/assets/img/products/scandi-minimalist-4-seater-dining-set.jpg',
    ],
    'is_active' => true,
    'is_featured' => false,
    'created_at' => '2026-11-01T23:00:00Z',
    'category' => 
    [
      'name' => 'Dining & Office',
      'slug' => 'dining-office',
    ],
  ],
  14 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000015',
    'category_id' => 'c2000000-0000-0000-0000-000000000003',
    'name' => 'Set of 4 Velvet Dining Chairs with Brass Legs',
    'slug' => 'velvet-dining-chairs-set-of-4',
    'short_description' => 'Set of 4 curved ergonomic dining chairs upholstered in stain-resistant velvet with electroplated brass legs.',
    'description' => 'Inject opulent sophistication into your dining area. Features curved ergonomic backrests, high-resilience foam padding, and sturdy tapered metal legs finished in polished gold brass with non-scratch silicone floor glides.

• Dimensions: W: 50cm × D: 54cm × H: 82cm (Seat Height: 47cm]
• Materials: Stain-Resistant Velour, Steel Core Legs with Brass Electroplating, High-Density Foam
• Available Colors: Forest Green, Midnight Blue, Warm Charcoal
• Quantity: Set of 4 Chairs included',
    'price_cents' => 5400000,
    'compare_at_cents' => 6200000,
    'sku' => 'DIN-CHR-003',
    'stock' => 20,
    'images' => 
    [
      0 => '/assets/img/products/velvet-dining-chairs-set-of-4.jpg',
    ],
    'is_active' => true,
    'is_featured' => true,
    'created_at' => '2026-11-02T00:00:00Z',
    'category' => 
    [
      'name' => 'Dining & Office',
      'slug' => 'dining-office',
    ],
  ],
  15 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000016',
    'category_id' => 'c2000000-0000-0000-0000-000000000003',
    'name' => 'Executive High-Back Ergonomic Leather Office Chair',
    'slug' => 'executive-high-back-leather-office-chair',
    'short_description' => 'Premium top-grain leather executive chair with dynamic lumbar support, tilt-lock, and 4D armrests.',
    'description' => 'Engineered for 12+ hour peak productivity and supreme comfort. Features butter-soft top-grain leather, multi-density segmented foam padding, Class 4 heavy-duty pneumatic gas lift, 3-position synchro-tilt mechanism, and polished aluminum alloy 5-star base.

• Dimensions: W: 68cm × D: 66cm × H: 118-126cm (Seat Height: 46-54cm]
• Materials: Genuine Top-Grain Nappa Leather, Die-Cast Aluminum Base, Class-4 Gas Cylinder
• Adjustments: Pneumatic height, 3-stage recline lock, adjustable dynamic lumbar pad
• Weight Capacity: 160 kg certified',
    'price_cents' => 4500000,
    'compare_at_cents' => 5200000,
    'sku' => 'OFF-CHR-004',
    'stock' => 28,
    'images' => 
    [
      0 => '/assets/img/products/executive-high-back-leather-office-chair.jpg',
    ],
    'is_active' => true,
    'is_featured' => true,
    'created_at' => '2026-11-02T01:00:00Z',
    'category' => 
    [
      'name' => 'Dining & Office',
      'slug' => 'dining-office',
    ],
  ],
  16 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000017',
    'category_id' => 'c2000000-0000-0000-0000-000000000003',
    'name' => 'Presidential Walnut Executive Office Desk',
    'slug' => 'presidential-walnut-executive-desk',
    'short_description' => 'Commanding 180cm executive work desk with integrated cable raceways and locking document drawers.',
    'description' => 'Designed for leaders and distinguished professionals. Handcrafted with solid American walnut borders, fluted modesty panel, integrated wire-management grommets with flip-top brushed aluminum covers, and lockable soft-close filing drawers.

• Dimensions: L: 180cm × W: 85cm × H: 76cm
• Materials: American Walnut Veneer, Solid Hardwood Core, Anodized Aluminum Grommets
• Features: 3 soft-close drawers with master key lock, concealed wire trough
• Assembly: White-glove assembly included upon delivery',
    'price_cents' => 9800000,
    'compare_at_cents' => 11000000,
    'sku' => 'OFF-DSK-005',
    'stock' => 7,
    'images' => 
    [
      0 => '/assets/img/products/presidential-walnut-executive-desk.jpg',
    ],
    'is_active' => true,
    'is_featured' => false,
    'created_at' => '2026-11-02T02:00:00Z',
    'category' => 
    [
      'name' => 'Dining & Office',
      'slug' => 'dining-office',
    ],
  ],
  17 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000018',
    'category_id' => 'c2000000-0000-0000-0000-000000000003',
    'name' => 'Urban Industrial Solid Wood Writing Study Table',
    'slug' => 'urban-industrial-writing-study-table',
    'short_description' => 'Streamlined modern study desk with solid pine timber top and matte black powder-coated steel frame.',
    'description' => 'Sleek, sturdy, and purposeful for laptops, dual monitors, and creative work. Features a 4cm-thick solid pine slab with natural knots and grain character, supported by heavy-gauge box-section steel legs with adjustable levelling feet.

• Dimensions: L: 130cm × W: 65cm × H: 75cm
• Materials: Solid Reclaimed Pine Wood Slab, Heavy Gauge Square Steel Tubing
• Weight Capacity: 120 kg distributed
• Footing: Non-scratch adjustable leveling feet for uneven flooring',
    'price_cents' => 3500000,
    'compare_at_cents' => 4000000,
    'sku' => 'OFF-DSK-006',
    'stock' => 24,
    'images' => 
    [
      0 => '/assets/img/products/urban-industrial-writing-study-table.jpg',
    ],
    'is_active' => true,
    'is_featured' => false,
    'created_at' => '2026-11-02T03:00:00Z',
    'category' => 
    [
      'name' => 'Dining & Office',
      'slug' => 'dining-office',
    ],
  ],
  18 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000019',
    'category_id' => 'c2000000-0000-0000-0000-000000000004',
    'name' => 'Grand 4-Door Solid Wood Wardrobe with Mirror',
    'slug' => 'grand-4-door-solid-wood-wardrobe',
    'short_description' => 'Spacious 4-door wardrobe featuring full-length beveled mirror, hanging rails, and 4 internal drawers.',
    'description' => 'The complete storage masterwork for luxurious master suites. Features four solid doors—two inset with full-length beveled glass mirrors—two heavy-duty aluminum hanging rods, eight adjustable shelving compartments, and interior jewellery organizer trays.

• Dimensions: W: 200cm × D: 60cm × H: 215cm
• Materials: Solid Seasoned Mahogany & High-Density Moisture-Resistant Core, Beveled Float Glass
• Interior Layout: 2 Long Coat Rails, 8 Storage Cubbies, 4 Solid Wood Drawers
• Hardware: Soft-closing German concealed hinges and magnetic catches',
    'price_cents' => 18500000,
    'compare_at_cents' => 20000000,
    'sku' => 'STR-WRD-001',
    'stock' => 6,
    'images' => 
    [
      0 => '/assets/img/products/grand-4-door-solid-wood-wardrobe.jpg',
    ],
    'is_active' => true,
    'is_featured' => true,
    'created_at' => '2026-11-02T04:00:00Z',
    'category' => 
    [
      'name' => 'Storage & Dressing',
      'slug' => 'storage-dressing',
    ],
  ],
  19 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000020',
    'category_id' => 'c2000000-0000-0000-0000-000000000004',
    'name' => 'Heritage Sheesham Wooden Cupboard (Almirah]',
    'slug' => 'heritage-sheesham-wooden-almirah',
    'short_description' => 'Traditional handcrafted 2-door Pakistani Sheesham almirah with brass lattice work and secret compartment.',
    'description' => 'A celebration of traditional subcontinental carpentry. Carved from seasoned Pakistani Sheesham rosewood with solid brass filigree handles, internal locker safe, tiered saree shelves, and a hidden bottom base compartment.

• Dimensions: W: 110cm × D: 55cm × H: 190cm
• Materials: 100% Solid Seasoned Sheesham Wood, Hand-Forged Brass Hardware
• Security: Integrated dual cylinder brass lock with 2 ornate master keys
• Craft: Hand-carved floral cornices and fluted door panels',
    'price_cents' => 12800000,
    'compare_at_cents' => NULL,
    'sku' => 'STR-ALM-002',
    'stock' => 10,
    'images' => 
    [
      0 => '/assets/img/products/heritage-sheesham-wooden-almirah.jpg',
    ],
    'is_active' => true,
    'is_featured' => true,
    'created_at' => '2026-11-02T05:00:00Z',
    'category' => 
    [
      'name' => 'Storage & Dressing',
      'slug' => 'storage-dressing',
    ],
  ],
  20 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000021',
    'category_id' => 'c2000000-0000-0000-0000-000000000004',
    'name' => 'Luxe Vanity Dressing Table with LED Smart Mirror',
    'slug' => 'luxe-vanity-dressing-table-led-mirror',
    'short_description' => 'Modern vanity desk with 3-tone touch-dimmable LED mirror, tempered glass top, and cushioned stool.',
    'description' => 'Designed for morning rituals and beauty enthusiasts. Features a translucent fluted glass vanity countertop revealing velvet-lined cosmetic dividers, touch-sensor LED halo mirror with Warm, Natural, and Cool white light modes, and matching upholstered velvet stool.

• Dimensions: Table: L: 100cm × W: 45cm × H: 78cm | Mirror: Dia 50cm | Stool: Dia 36cm × H: 45cm
• Materials: Tempered Tinted Glass, Solid Beech Wood, High-Density Foam, Smart LED Electronics
• Mirror Lighting: 3 Color Temperatures (3000K, 4500K, 6000K] with stepless touch dimming
• Stool: Matching velvet upholstered round stool included',
    'price_cents' => 7800000,
    'compare_at_cents' => 8800000,
    'sku' => 'STR-DRS-003',
    'stock' => 16,
    'images' => 
    [
      0 => '/assets/img/products/luxe-vanity-dressing-table-led-mirror.jpg',
    ],
    'is_active' => true,
    'is_featured' => true,
    'created_at' => '2026-11-02T06:00:00Z',
    'category' => 
    [
      'name' => 'Storage & Dressing',
      'slug' => 'storage-dressing',
    ],
  ],
  21 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000022',
    'category_id' => 'c2000000-0000-0000-0000-000000000004',
    'name' => 'Minimalist 6-Drawer Bedroom Chest of Drawers',
    'slug' => 'minimalist-6-drawer-chest-of-drawers',
    'short_description' => 'Wide horizontal double dresser with 6 smooth-glide drawers and recessed finger-pull channels.',
    'description' => 'Clean Scandinavian lines meet abundant storage. Engineered with solid oak drawer fronts, dovetail corner joints, heavy-load ball-bearing runners, and an anti-tip safety bracket kit for total peace of mind.

• Dimensions: W: 140cm × D: 45cm × H: 82cm
• Materials: Solid White Oak & Oak Veneer, Dovetail Solid Pine Drawer Boxes
• Capacity: 6 deep drawers with 25 kg load capacity each
• Safety: Wall anchor anti-tip kit included',
    'price_cents' => 5200000,
    'compare_at_cents' => NULL,
    'sku' => 'STR-CHS-004',
    'stock' => 18,
    'images' => 
    [
      0 => '/assets/img/products/minimalist-6-drawer-chest-of-drawers.jpg',
    ],
    'is_active' => true,
    'is_featured' => false,
    'created_at' => '2026-11-02T07:00:00Z',
    'category' => 
    [
      'name' => 'Storage & Dressing',
      'slug' => 'storage-dressing',
    ],
  ],
  22 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000023',
    'category_id' => 'c2000000-0000-0000-0000-000000000004',
    'name' => 'Modular Fluted Glass Storage Cabinet & Sideboard',
    'slug' => 'modular-fluted-glass-storage-cabinet',
    'short_description' => 'Multipurpose dining and living room credenza with fluted moru glass doors and warm internal lighting.',
    'description' => 'Elegant semi-transparent concealment. The fluted glass doors artfully blur dinnerware and prized bar collections while letting light dance across the surfaces. Features adjustable interior shelves and soft-close European hinges.

• Dimensions: W: 150cm × D: 42cm × H: 85cm
• Materials: Tempered Fluted Moru Glass, Solid Ash Wood Frame, Satin Brass Handles
• Illumination: Built-in warm LED warm strip light with concealed cord routing
• Shelving: 3-position height-adjustable internal wooden shelves',
    'price_cents' => 6800000,
    'compare_at_cents' => 7600000,
    'sku' => 'STR-CAB-005',
    'stock' => 14,
    'images' => 
    [
      0 => '/assets/img/products/modular-fluted-glass-storage-cabinet.jpg',
    ],
    'is_active' => true,
    'is_featured' => false,
    'created_at' => '2026-11-02T08:00:00Z',
    'category' => 
    [
      'name' => 'Storage & Dressing',
      'slug' => 'storage-dressing',
    ],
  ],
  23 => 
  [
    'id' => 'b1000000-0000-0000-0000-000000000024',
    'category_id' => 'c2000000-0000-0000-0000-000000000004',
    'name' => 'Scandinavian Shoe Cabinet & Entryway Organizer',
    'slug' => 'scandinavian-shoe-cabinet-entryway-organizer',
    'short_description' => 'Ultra-slim 3-tier tilt-out shoe storage cabinet holding up to 18 pairs with top key tray.',
    'description' => 'Keep hallways and entry foyers effortlessly clutter-free. Its space-saving 24cm depth fits comfortably even in narrow entryways, featuring three double-layer drop-down compartments and a top catch-all tray for keys, sunglasses, and mail.

• Dimensions: W: 80cm × D: 24cm × H: 125cm
• Materials: High-Grade Moisture-Resistant E1 Engineered Wood, Solid Pine Legs
• Shoe Capacity: Holds 15 to 18 pairs of shoes
• Top Surface: Rimmed lip prevents keys, mail, and accessories from falling',
    'price_cents' => 3200000,
    'compare_at_cents' => 3600000,
    'sku' => 'STR-SHU-006',
    'stock' => 22,
    'images' => 
    [
      0 => '/assets/img/products/scandinavian-shoe-cabinet-entryway-organizer.jpg',
    ],
    'is_active' => true,
    'is_featured' => false,
    'created_at' => '2026-11-02T09:00:00Z',
    'category' => 
    [
      'name' => 'Storage & Dressing',
      'slug' => 'storage-dressing',
    ],
  ],
];
    }

    /**
     * Ensures product has valid image array, falling back to local asset if available.
     */
    public static function normalize(array $product): array
    {
        $images = $product['images'] ?? [];
        if ((!is_array($images) || empty($images)) && !empty($product['slug'])) {
            $localRel = 'assets/img/products/' . $product['slug'] . '.jpg';
            $fullPath = dirname(__DIR__, 2) . '/public/' . $localRel;
            if (is_file($fullPath)) {
                $product['images'] = ['/' . $localRel];
            }
        }
        return $product;
    }

    /**
     * In-memory filtering and sorting for fallback catalog.
     */
    public static function filterDefaults(array $params = [], int $page = 1, int $perPage = 12): array
    {
        $items = self::defaults();

        // Category filter
        if (!empty($params['category_id'])) {
            $items = array_filter($items, static fn($p) => ($p['category_id'] ?? '') === $params['category_id']);
        }

        // Min price
        if (isset($params['min_price']) && is_numeric($params['min_price'])) {
            $minCents = (int)$params['min_price'] * 100;
            $items = array_filter($items, static fn($p) => (int)($p['price_cents'] ?? 0) >= $minCents);
        }

        // Max price
        if (isset($params['max_price']) && is_numeric($params['max_price'])) {
            $maxCents = (int)$params['max_price'] * 100;
            $items = array_filter($items, static fn($p) => (int)($p['price_cents'] ?? 0) <= $maxCents);
        }

        // Search term
        if (!empty($params['q'])) {
            $q = mb_strtolower(trim((string)$params['q']));
            $items = array_filter($items, static function ($p) use ($q) {
                $name = mb_strtolower((string)($p['name'] ?? ''));
                $short = mb_strtolower((string)($p['short_description'] ?? ''));
                return str_contains($name, $q) || str_contains($short, $q);
            });
        }

        // Sorting
        $sort = $params['sort'] ?? 'newest';
        usort($items, static function ($a, $b) use ($sort) {
            return match ($sort) {
                'price_asc'  => ((int)$a['price_cents']) <=> ((int)$b['price_cents']),
                'price_desc' => ((int)$b['price_cents']) <=> ((int)$a['price_cents']),
                'name'       => strcmp((string)$a['name'], (string)$b['name']),
                default      => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')),
            };
        });

        $total = count($items);
        $offset = ($page - 1) * $perPage;
        $paged = array_slice(array_values($items), $offset, $perPage);

        return [
            'products' => array_map([self::class, 'normalize'], $paged),
            'total'    => $total,
            'page'     => $page,
            'pages'    => max(1, (int)ceil($total / $perPage)),
        ];
    }

    public static function list(array $params = [], int $page = 1, int $perPage = 12): array
    {
        $client = new Client();
        $query = [
            'select'    => 'id,name,slug,short_description,price_cents,compare_at_cents,images,stock,is_featured,category_id,category:categories(name,slug)',
            'is_active' => 'eq.true',
            'limit'     => (string)$perPage,
            'offset'    => (string)(($page - 1) * $perPage),
        ];

        // Category filter
        if (!empty($params['category_id'])) {
            $query['category_id'] = 'eq.' . $params['category_id'];
        }

        // Min price
        if (isset($params['min_price']) && is_numeric($params['min_price'])) {
            $query['price_cents'] = 'gte.' . ((int)$params['min_price'] * 100);
        }

        // Max price
        if (isset($params['max_price']) && is_numeric($params['max_price'])) {
            $maxCents = (int)$params['max_price'] * 100;
            if (isset($query['price_cents'])) {
                $minCents = (int)$params['min_price'] * 100;
                unset($query['price_cents']);
                $query['and'] = "(price_cents.gte.{$minCents},price_cents.lte.{$maxCents})";
            } else {
                $query['price_cents'] = 'lte.' . $maxCents;
            }
        }

        // Search term
        if (!empty($params['q'])) {
            $clean = preg_replace('/[,()*%\\\\:]/', '', (string)$params['q']);
            $clean = mb_substr(trim($clean ?? ''), 0, 60);
            if ($clean !== '') {
                $query['or'] = "(name.ilike.*{$clean}*,short_description.ilike.*{$clean}*)";
            }
        }

        // Sorting whitelist
        $sort = $params['sort'] ?? 'newest';
        $orderMap = [
            'newest'     => 'created_at.desc',
            'price_asc'  => 'price_cents.asc',
            'price_desc' => 'price_cents.desc',
            'name'       => 'name.asc',
        ];
        $query['order'] = $orderMap[$sort] ?? 'created_at.desc';

        $res = $client->get('products', $query, ['count' => true]);

        if ($res->ok && is_array($res->data) && !empty($res->data)) {
            $products = array_map([self::class, 'normalize'], $res->data);
            $total = $res->count ?? count($products);
            $pages = (int)ceil($total / $perPage);

            return [
                'products' => $products,
                'total'    => $total,
                'page'     => $page,
                'pages'    => max(1, $pages),
            ];
        }

        // Fallback to local catalog when database unreachable
        return self::filterDefaults($params, $page, $perPage);
    }

    public static function featured(int $limit = 3): array
    {
        return Cache::remember(self::CACHE_FEATURED, self::TTL, static function () use ($limit): array {
            $client = new Client();
            $res = $client->get('products', [
                'is_active'   => 'eq.true',
                'is_featured' => 'eq.true',
                'select'      => 'id,name,slug,short_description,price_cents,compare_at_cents,images,stock,category:categories(name,slug)',
                'order'       => 'created_at.desc',
                'limit'       => (string)$limit,
            ]);
            if ($res->ok && is_array($res->data) && !empty($res->data)) {
                return array_map([self::class, 'normalize'], $res->data);
            }

            // Fallback featured items
            $featured = array_filter(self::defaults(), static fn($p) => !empty($p['is_featured']));
            return array_map([self::class, 'normalize'], array_slice(array_values($featured), 0, $limit));
        });
    }

    public static function newest(int $limit = 4): array
    {
        return Cache::remember(self::CACHE_NEWEST, self::TTL, static function () use ($limit): array {
            $client = new Client();
            $res = $client->get('products', [
                'is_active' => 'eq.true',
                'select'    => 'id,name,slug,short_description,price_cents,compare_at_cents,images,stock,category:categories(name,slug)',
                'order'     => 'created_at.desc',
                'limit'     => (string)$limit,
            ]);
            if ($res->ok && is_array($res->data) && !empty($res->data)) {
                return array_map([self::class, 'normalize'], $res->data);
            }

            // Fallback newest items
            return array_map([self::class, 'normalize'], array_slice(self::defaults(), 0, $limit));
        });
    }

    public static function findBySlug(string $slug): ?array
    {
        $client = new Client();
        $res = $client->get('products', [
            'slug'      => 'eq.' . $slug,
            'is_active' => 'eq.true',
            'select'    => 'id,category_id,name,slug,short_description,description,price_cents,compare_at_cents,sku,stock,images,is_active,is_featured,created_at,category:categories(id,name,slug)',
            'limit'     => '1',
        ], ['single' => true]);

        if ($res->ok && is_array($res->data) && !empty($res->data)) {
            return self::normalize($res->data);
        }

        foreach (self::defaults() as $p) {
            if ($p['slug'] === $slug) {
                return self::normalize($p);
            }
        }

        return null;
    }

    public static function findById(string $id): ?array
    {
        $client = new Client();
        $res = $client->get('products', [
            'id'     => 'eq.' . $id,
            'select' => 'id,category_id,name,slug,short_description,description,price_cents,compare_at_cents,sku,stock,images,is_active,is_featured,created_at,updated_at,category:categories(id,name,slug)',
            'limit'  => '1',
        ], ['single' => true]);

        if ($res->ok && is_array($res->data) && !empty($res->data)) {
            return self::normalize($res->data);
        }

        foreach (self::defaults() as $p) {
            if ($p['id'] === $id) {
                return self::normalize($p);
            }
        }

        return null;
    }

    public static function findByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $uuidRegex = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
        $validIds = array_filter($ids, static fn($id) => is_string($id) && preg_match($uuidRegex, $id));
        if (empty($validIds)) {
            return [];
        }

        $client = new Client();
        $res = $client->get('products', [
            'id'        => 'in.(' . implode(',', $validIds) . ')',
            'is_active' => 'eq.true',
            'select'    => 'id,name,slug,price_cents,compare_at_cents,images,stock,category_id',
        ]);

        if ($res->ok && is_array($res->data) && !empty($res->data)) {
            return array_map([self::class, 'normalize'], $res->data);
        }

        $matched = array_filter(self::defaults(), static fn($p) => in_array($p['id'], $validIds, true));
        return array_map([self::class, 'normalize'], array_values($matched));
    }

    public static function related(string $categoryId, string $excludeId, int $limit = 4): array
    {
        $client = new Client();
        $res = $client->get('products', [
            'category_id' => 'eq.' . $categoryId,
            'id'          => 'neq.' . $excludeId,
            'is_active'   => 'eq.true',
            'select'      => 'id,name,slug,price_cents,compare_at_cents,images,stock,category:categories(name,slug)',
            'order'       => 'created_at.desc',
            'limit'       => (string)$limit,
        ]);

        if ($res->ok && is_array($res->data) && !empty($res->data)) {
            return array_map([self::class, 'normalize'], $res->data);
        }

        $rel = array_filter(self::defaults(), static fn($p) =>
            ($p['category_id'] ?? '') === $categoryId &&
            ($p['id'] ?? '') !== $excludeId &&
            !empty($p['is_active'])
        );
        return array_map([self::class, 'normalize'], array_slice(array_values($rel), 0, $limit));
    }

    public static function adminList(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $client = new Client();
        $query = [
            'select' => 'id,category_id,name,slug,price_cents,sku,stock,images,is_active,is_featured,created_at,category:categories(name,slug)',
            'order'  => 'created_at.desc',
            'limit'  => (string)$perPage,
            'offset' => (string)(($page - 1) * $perPage),
        ];

        if (!empty($filters['category_id'])) {
            $query['category_id'] = 'eq.' . $filters['category_id'];
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $query['is_active'] = 'eq.' . ($filters['is_active'] ? 'true' : 'false');
        }

        if (!empty($filters['q'])) {
            $clean = preg_replace('/[,()*%\\\\]/', '', (string)$filters['q']);
            $clean = mb_substr(trim($clean ?? ''), 0, 60);
            if ($clean !== '') {
                $query['or'] = "(name.ilike.*{$clean}*,sku.ilike.*{$clean}*)";
            }
        }

        $res = $client->get('products', $query, ['count' => true]);
        if ($res->ok && is_array($res->data) && !empty($res->data)) {
            $products = array_map([self::class, 'normalize'], $res->data);
            $total = $res->count ?? count($products);

            return [
                'products' => $products,
                'total'    => $total,
                'page'     => $page,
                'pages'    => max(1, (int)ceil($total / $perPage)),
            ];
        }

        // Fallback admin catalog
        return self::filterDefaults($filters, $page, $perPage);
    }

    public static function create(array $data): ?array
    {
        $client = new Client();
        $res = $client->insert('products', $data, true);
        self::forgetCache();
        return ($res->ok && is_array($res->data)) ? ($res->data[0] ?? $res->data) : null;
    }

    public static function update(string $id, array $patch): bool
    {
        $client = new Client();
        $res = $client->update('products', ['id' => 'eq.' . $id], $patch);
        self::forgetCache();
        return $res->ok;
    }

    public static function delete(string $id): bool
    {
        $client = new Client();
        $res = $client->delete('products', ['id' => 'eq.' . $id]);
        self::forgetCache();
        return $res->ok;
    }

    public static function toggle(string $id, string $field): bool
    {
        if (!in_array($field, ['is_active', 'is_featured'], true)) {
            return false;
        }

        $prod = self::findById($id);
        if (!$prod) {
            return false;
        }

        $newVal = !($prod[$field] ?? false);
        return self::update($id, [$field => $newVal]);
    }

    public static function lowStock(int $threshold = 5): array
    {
        $client = new Client();
        $res = $client->get('products', [
            'is_active' => 'eq.true',
            'stock'     => 'lte.' . $threshold,
            'select'    => 'id,name,slug,sku,stock,price_cents',
            'order'     => 'stock.asc',
            'limit'     => '10',
        ]);
        if ($res->ok && is_array($res->data) && !empty($res->data)) {
            return array_map([self::class, 'normalize'], $res->data);
        }

        $low = array_filter(self::defaults(), static fn($p) => (int)($p['stock'] ?? 0) <= $threshold);
        return array_map([self::class, 'normalize'], array_slice(array_values($low), 0, 10));
    }

    private static function forgetCache(): void
    {
        Cache::forget(self::CACHE_FEATURED);
        Cache::forget(self::CACHE_NEWEST);
    }
}
