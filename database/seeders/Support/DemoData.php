<?php

namespace Database\Seeders\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * One consistent demo store for every table: users, sellers, catalogue,
 * orders, reviews, wallets, chats, tickets, blog... Ids are fixed and the
 * random choices use a fixed seed, so each run produces the same data and
 * every foreign key points at a real row.
 *
 * Each *TableSeeder asks for its own rows with DemoData::rows('table').
 * Every demo account uses the password 123456.
 */
class DemoData
{
    public const PASSWORD = '123456';

    private static ?array $tables = null;

    private array $t = [];
    private Carbon $now;
    private string $passwordHash;

    // Lookups shared between the builders.
    private array $users = [];        // id => row
    private array $sellerIdByUser = [];
    private array $shopIdByUser = [];
    private array $categoryIds = [];  // slug => id
    private array $brandIds = [];     // slug => id
    private array $products = [];     // id => row (+ '_stocks')
    private array $addressByUser = [];

    public static function rows(string $table): array
    {
        self::$tables ??= (new self())->build();
        return self::$tables[$table] ?? [];
    }

    private function build(): array
    {
        mt_srand(20261122);
        $this->now = Carbon::now()->startOfMinute();
        $this->passwordHash = Hash::make(self::PASSWORD);

        $this->buildUsers();
        $this->buildCatalogueStructure();
        $this->buildProducts();
        $this->buildFlashDeals();
        $this->buildCoupons();
        $this->buildOrders();
        $this->buildReviews();
        $this->buildWallets();
        $this->buildSellerPayouts();
        $this->buildShoppingActivity();
        $this->buildConversations();
        $this->buildTickets();
        $this->buildBlog();
        $this->buildPages();
        $this->buildPickupPointsAndStaff();
        $this->buildCustomerPackagesAndClassifieds();
        $this->buildStorefrontMedia();

        return $this->t;
    }

    // ---------------------------------------------------------------- helpers

    private function add(string $table, array $row): array
    {
        $this->t[$table][] = $row;
        return $row;
    }

    private function nextId(string $table): int
    {
        return count($this->t[$table] ?? []) + 1;
    }

    private function at(float $daysAgo, int $hour = 11): string
    {
        return $this->now->copy()->subMinutes((int) round($daysAgo * 1440))->setTime($hour, mt_rand(0, 59))->format('Y-m-d H:i:s');
    }

    private function pick(array $items)
    {
        return $items[mt_rand(0, count($items) - 1)];
    }

    private function chance(int $percent): bool
    {
        return mt_rand(1, 100) <= $percent;
    }

    /** Registers an image to generate; returns its uploads.id. */
    private function image(string $slug, int $width, int $height, string $label, string $caption = '', int $userId = 1, string $ext = 'jpg', bool $withText = true): int
    {
        $id = $this->nextId('uploads');
        $stamp = $this->at(120);
        $this->add('uploads', [
            'id' => $id,
            'file_original_name' => $slug,
            'file_name' => SeedImage::DIRECTORY . "/{$slug}.{$ext}",
            'user_id' => $userId,
            'file_size' => 0,
            'extension' => $ext,
            'type' => 'image',
            'created_at' => $stamp,
            'updated_at' => $stamp,
            // Read by UploadsTableSeeder to draw the file, then removed.
            '_render' => [$width, $height, $label, $caption, $withText],
        ]);
        return $id;
    }

    private function uuid(string $seed): string
    {
        $h = md5($seed);
        return sprintf('%s-%s-4%s-a%s-%s', substr($h, 0, 8), substr($h, 8, 4), substr($h, 13, 3), substr($h, 17, 3), substr($h, 20, 12));
    }

    // ---------------------------------------------------------------- users

    private const LOCATIONS = [
        ['Dhaka', 348, 7291, '1205', 'House 12, Road 7, Dhanmondi'],
        ['Dhaka', 348, 7291, '1230', 'House 34, Sector 11, Uttara'],
        ['Dhaka', 348, 7291, '1212', 'Flat 5B, Road 27, Gulshan 1'],
        ['Dhaka', 348, 7291, '1216', 'House 9, Block C, Mirpur 10'],
        ['Gazipur', 353, 7304, '1700', 'Holding 45, Joydebpur Road'],
        ['Narayanganj', 378, 7356, '1400', '22 Bangabandhu Road, Chashara'],
        ['Chattogram', 4122, 48357, '4000', 'House 3, CDA Avenue, GEC'],
        ['Sylhet', 397, 7395, '3100', 'Zindabazar Point, Lane 2'],
        ['Rajshahi', 391, 7385, '6000', '15 Shaheb Bazar Road'],
        ['Khulna', 362, 7324, '9100', '8 KDA Avenue, Sonadanga'],
    ];

    private function buildUsers(): void
    {
        // [id, type, name, email, location index]
        $people = [
            [1, 'admin', 'Administrator', 'admin@example.com', 2],
            [2, 'staff', 'Kamal Hossain', 'manager@example.com', 0],
            [3, 'seller', 'Mr. Seller', 'seller@example.com', 3],
            [4, 'staff', 'Ruma Akter', 'accountant@example.com', 1],
            [5, 'seller', 'Farzana Rahman', 'fashion@example.com', 0],
            [6, 'seller', 'Habibur Rahman', 'home@example.com', 4],
            [7, 'seller', 'Selina Parvin', 'organic@example.com', 7],
            [8, 'customer', 'Mr. Customer', 'customer@example.com', 0],
            [9, 'delivery_boy', 'Jamal Mia', 'delivery@example.com', 3],
            [10, 'customer', 'Nusrat Jahan', 'nusrat@example.com', 1],
            [11, 'customer', 'Tanvir Ahmed', 'tanvir@example.com', 2],
            [12, 'customer', 'Farhana Akter', 'farhana@example.com', 3],
            [13, 'customer', 'Sabbir Hossain', 'sabbir@example.com', 4],
            [14, 'customer', 'Mehedi Hasan', 'mehedi@example.com', 5],
            [15, 'customer', 'Sadia Islam', 'sadia@example.com', 6],
            [16, 'customer', 'Arif Chowdhury', 'arif@example.com', 6],
            [17, 'customer', 'Jannatul Ferdous', 'jannatul@example.com', 7],
            [18, 'customer', 'Rakib Hasan', 'rakib@example.com', 8],
            [19, 'customer', 'Tasnim Rahman', 'tasnim@example.com', 9],
            [20, 'customer', 'Imran Kabir', 'imran@example.com', 0],
            [21, 'customer', 'Sharmin Sultana', 'sharmin@example.com', 1],
            [22, 'customer', 'Nayeem Islam', 'nayeem@example.com', 2],
            [23, 'customer', 'Lamia Haque', 'lamia@example.com', 5],
            [24, 'customer', 'Shakil Ahmed', 'shakil@example.com', 8],
        ];

        foreach ($people as [$id, $type, $name, $email, $loc]) {
            [$city, , , $postal, $street] = self::LOCATIONS[$loc];
            $created = $this->at(180 - $id * 3);
            $avatar = $this->image("avatar-{$id}", 90, 90, $name, '', $id);
            $user = $this->add('users', [
                'id' => $id,
                'referred_by' => null,
                'provider_id' => null,
                'user_type' => $type,
                'name' => $name,
                'email' => $email,
                'email_verified_at' => $created,
                'verification_code' => null,
                'new_email_verificiation_code' => null,
                'password' => $this->passwordHash,
                'remember_token' => null,
                'device_token' => null,
                'avatar' => null,
                'avatar_original' => (string) $avatar,
                'address' => $street,
                'country' => 'Bangladesh',
                'state' => $city,
                'city' => $city,
                'postal_code' => $postal,
                'phone' => '+8801' . (7 + $id % 3) . str_pad((string) (31000000 + $id * 7919), 8, '0', STR_PAD_LEFT),
                'balance' => 0,
                'banned' => 0,
                'referral_code' => strtoupper(Str::substr(md5($email), 0, 8)),
                'customer_package_id' => null,
                'remaining_uploads' => 0,
                'created_at' => $created,
                'updated_at' => $created,
            ]);
            $this->users[$id] = $user;

            if ($type === 'customer') {
                $this->add('customers', ['id' => $this->nextId('customers'), 'user_id' => $id, 'created_at' => $created, 'updated_at' => $created]);
                $this->buildAddresses($id, $loc);
            }
        }

        // [user id, shop name, slug, verified, location index, bank]
        $sellers = [
            [3, 'Gadget Haat', 'gadget-haat', 1, 3, 'Dutch-Bangla Bank'],
            [5, 'Deshi Fashion House', 'deshi-fashion-house', 1, 0, 'BRAC Bank'],
            [6, 'Ghar Shaja', 'ghar-shaja', 1, 4, 'City Bank'],
            [7, 'Organic Bazaar Sylhet', 'organic-bazaar-sylhet', 1, 7, 'Islami Bank'],
        ];
        foreach ($sellers as [$userId, $shopName, $slug, $verified, $loc, $bank]) {
            $user = $this->users[$userId];
            $sellerId = $this->nextId('sellers');
            $this->sellerIdByUser[$userId] = $sellerId;
            $this->add('sellers', [
                'id' => $sellerId,
                'user_id' => $userId,
                'rating' => 0,
                'num_of_reviews' => 0,
                'num_of_sale' => 0,
                'verification_status' => $verified,
                'verification_info' => json_encode([
                    ['type' => 'text', 'label' => 'Name', 'value' => $user['name']],
                    ['type' => 'text', 'label' => 'Shop name', 'value' => $shopName],
                    ['type' => 'text', 'label' => 'Trade licence', 'value' => 'TRAD/DNCC/' . (40000 + $userId * 137) . '/2025'],
                ]),
                'cash_on_delivery_status' => 1,
                'admin_to_pay' => 0,
                'bank_name' => $bank,
                'bank_acc_name' => $user['name'],
                'bank_acc_no' => '1' . str_pad((string) ($userId * 104729), 12, '0', STR_PAD_LEFT),
                'bank_routing_no' => (string) (90000000 + $userId * 1031),
                'bank_payment_status' => 1,
                'created_at' => $user['created_at'],
                'updated_at' => $user['created_at'],
            ]);

            $logo = $this->image("shop-{$slug}-logo", 200, 200, $shopName, '', $userId);
            $banners = [
                $this->image("shop-{$slug}-banner-1", 1500, 450, $shopName, 'Welcome to our shop', $userId),
                $this->image("shop-{$slug}-banner-2", 1500, 450, $shopName, 'New arrivals every week', $userId),
            ];
            [$city, , , , $street] = self::LOCATIONS[$loc];
            $shopId = $this->nextId('shops');
            $this->shopIdByUser[$userId] = $shopId;
            $this->add('shops', [
                'id' => $shopId,
                'user_id' => $userId,
                'name' => $shopName,
                'logo' => (string) $logo,
                'sliders' => implode(',', $banners),
                'phone' => $user['phone'],
                'address' => "{$street}, {$city}",
                'facebook' => "https://facebook.com/{$slug}",
                'google' => null,
                'twitter' => null,
                'youtube' => null,
                'slug' => $slug,
                'meta_title' => $shopName,
                'meta_description' => "{$shopName} on FlixShop: genuine products with fast delivery across Bangladesh.",
                'pick_up_point_id' => null,
                'shipping_cost' => 60,
                'delivery_pickup_latitude' => null,
                'delivery_pickup_longitude' => null,
                'created_at' => $user['created_at'],
                'updated_at' => $user['created_at'],
            ]);
        }
    }

    private function buildAddresses(int $userId, int $loc): void
    {
        $locations = [$loc];
        if ($userId % 3 === 0) {
            $locations[] = ($loc + 4) % count(self::LOCATIONS); // a second address for some customers
        }
        foreach ($locations as $index => $l) {
            [, $stateId, $cityId, $postal, $street] = self::LOCATIONS[$l];
            $id = $this->nextId('addresses');
            $row = $this->add('addresses', [
                'id' => $id,
                'user_id' => $userId,
                'address' => $street,
                'country_id' => 18,
                'state_id' => $stateId,
                'city_id' => $cityId,
                'longitude' => null,
                'latitude' => null,
                'postal_code' => $postal,
                'phone' => $this->users[$userId]['phone'],
                'set_default' => $index === 0 ? 1 : 0,
                'created_at' => $this->users[$userId]['created_at'],
                'updated_at' => $this->users[$userId]['created_at'],
            ]);
            if ($index === 0) {
                $this->addressByUser[$userId] = $row + ['_location' => $l];
            }
        }
    }

    // ---------------------------------------------------------------- catalogue

    private const CATEGORIES = [
        'mobile-phones' => ['Mobile Phones', ['smartphones' => 'Smartphones', 'feature-phones' => 'Feature Phones', 'phone-accessories' => 'Phone Accessories']],
        'computers-laptops' => ['Computers & Laptops', ['laptops' => 'Laptops', 'monitors' => 'Monitors', 'keyboards-mice' => 'Keyboards & Mice']],
        'electronics-audio' => ['Electronics & Audio', ['headphones' => 'Headphones', 'speakers' => 'Speakers', 'smart-watches' => 'Smart Watches']],
        'home-appliances' => ['Home Appliances', ['kitchen-appliances' => 'Kitchen Appliances', 'fans-coolers' => 'Fans & Coolers', 'irons' => 'Irons']],
        'mens-fashion' => ["Men's Fashion", ['shirts' => 'Shirts', 'panjabi' => 'Panjabi', 'shoes' => 'Shoes']],
        'womens-fashion' => ["Women's Fashion", ['sarees' => 'Sarees', 'salwar-kameez' => 'Salwar Kameez', 'handbags' => 'Handbags']],
        'beauty-personal-care' => ['Beauty & Personal Care', ['skin-care' => 'Skin Care', 'hair-care' => 'Hair Care']],
        'grocery-food' => ['Grocery & Food', ['rice-oil' => 'Rice & Oil', 'spices' => 'Spices', 'snacks' => 'Snacks']],
        'home-living' => ['Home & Living', ['bedding' => 'Bedding', 'kitchenware' => 'Kitchenware', 'decor' => 'Home Decor']],
        'sports-outdoor' => ['Sports & Outdoor', ['cricket' => 'Cricket', 'fitness' => 'Fitness']],
        'baby-kids' => ['Baby & Kids', ['toys' => 'Toys', 'baby-care' => 'Baby Care']],
        'ebooks-software' => ['E-books & Software', ['ebooks' => 'E-books', 'software' => 'Software']],
    ];

    // Third level (sub-sub categories), keyed by their sub category.
    private const SUB_SUB_CATEGORIES = [
        'smartphones' => ['android-phones' => 'Android Phones', 'iphones' => 'iPhones'],
        'phone-accessories' => ['power-banks' => 'Power Banks', 'chargers-adapters' => 'Chargers & Adapters'],
        'laptops' => ['windows-laptops' => 'Windows Laptops', 'macbooks' => 'MacBooks'],
        'headphones' => ['over-ear-headphones' => 'Over-ear Headphones', 'earbuds' => 'Wireless Earbuds'],
        'kitchen-appliances' => ['air-fryers' => 'Air Fryers', 'kettles-blenders' => 'Kettles & Blenders', 'rice-cookers' => 'Rice Cookers'],
        'shirts' => ['formal-shirts' => 'Formal Shirts', 'casual-shirts' => 'Casual Shirts'],
        'shoes' => ['formal-shoes' => 'Formal Shoes', 'sneakers' => 'Sneakers'],
        'sarees' => ['jamdani-sarees' => 'Jamdani Sarees', 'cotton-sarees' => 'Cotton Sarees'],
        'skin-care' => ['face-wash' => 'Face Wash', 'moisturisers-sunscreen' => 'Moisturisers & Sunscreen'],
        'bedding' => ['bed-sheets' => 'Bed Sheets', 'pillows' => 'Pillows'],
    ];

    // Products that sit in a sub-sub category (by product slug).
    private const PRODUCT_LEAF_CATEGORY = [
        'samsung-galaxy-a55-5g' => 'android-phones', 'xiaomi-redmi-note-13-pro' => 'android-phones', 'apple-iphone-15' => 'iphones',
        'walton-primo-r10' => 'android-phones', 'realme-12-pro-5g' => 'android-phones', 'oppo-reno-11-f-5g' => 'android-phones',
        'anker-powercore-10000mah-power-bank' => 'power-banks', 'baseus-65w-gan-fast-charger' => 'chargers-adapters', 'samsung-25w-usb-c-adapter' => 'chargers-adapters',
        'hp-15s-ryzen-5-laptop' => 'windows-laptops', 'lenovo-ideapad-slim-3-core-i5' => 'windows-laptops', 'asus-vivobook-15-core-i3' => 'windows-laptops', 'apple-macbook-air-m2' => 'macbooks',
        'sony-wh-1000xm5-headphones' => 'over-ear-headphones', 'jbl-tune-520bt-headphones' => 'over-ear-headphones', 'xiaomi-redmi-buds-5' => 'earbuds',
        'philips-air-fryer-hd9200' => 'air-fryers', 'miyako-electric-kettle-18l' => 'kettles-blenders', 'walton-blender-wbl-15' => 'kettles-blenders', 'vision-rice-cooker-28l' => 'rice-cookers',
        'yellow-slim-fit-oxford-shirt' => 'formal-shirts', 'cats-eye-casual-check-shirt' => 'casual-shirts', 'aarong-cotton-formal-shirt' => 'formal-shirts',
        'bata-leather-formal-shoe' => 'formal-shoes', 'apex-running-sneaker' => 'sneakers', 'adidas-runfalcon-30' => 'sneakers',
        'aarong-dhakai-jamdani-saree' => 'jamdani-sarees', 'tangail-handloom-saree' => 'cotton-sarees',
        'ponds-bright-beauty-face-wash-100g' => 'face-wash', 'nivea-soft-moisturising-cream-200ml' => 'moisturisers-sunscreen', 'lakme-sun-expert-spf-50-lotion' => 'moisturisers-sunscreen',
        'cotton-bed-sheet-set-king-size' => 'bed-sheets', 'soft-fibre-pillow-pair' => 'pillows',
    ];

    private const BRANDS = [
        'samsung' => 'Samsung', 'xiaomi' => 'Xiaomi', 'apple' => 'Apple', 'walton' => 'Walton', 'realme' => 'realme',
        'oppo' => 'OPPO', 'anker' => 'Anker', 'baseus' => 'Baseus', 'hp' => 'HP', 'lenovo' => 'Lenovo', 'asus' => 'ASUS',
        'logitech' => 'Logitech', 'sony' => 'Sony', 'jbl' => 'JBL', 'miyako' => 'Miyako', 'philips' => 'Philips',
        'vision' => 'Vision', 'singer' => 'Singer', 'yellow' => 'Yellow', 'aarong' => 'Aarong', 'cats-eye' => "Cat's Eye",
        'bata' => 'Bata', 'apex' => 'Apex', 'adidas' => 'Adidas', 'nivea' => 'Nivea', 'ponds' => "Pond's", 'lakme' => 'Lakme',
        'sunsilk' => 'Sunsilk', 'dove' => 'Dove', 'teer' => 'Teer', 'pran' => 'Pran', 'radhuni' => 'Radhuni', 'aci' => 'ACI',
        'olympic' => 'Olympic', 'rfl' => 'RFL', 'kiam' => 'Kiam', 'lego' => 'LEGO', 'johnsons' => "Johnson's", 'fisher-price' => 'Fisher-Price',
    ];

    private function buildCatalogueStructure(): void
    {
        $stamp = $this->at(170);
        $order = 0;
        foreach (self::CATEGORIES as $slug => [$name, $children]) {
            $this->addCategory($slug, $name, 0, 0, $order++, $stamp, $slug === 'ebooks-software');
        }
        foreach (self::CATEGORIES as $slug => [, $children]) {
            foreach ($children as $childSlug => $childName) {
                $this->addCategory($childSlug, $childName, $this->categoryIds[$slug], 1, 0, $stamp, $slug === 'ebooks-software');
            }
        }
        foreach (self::SUB_SUB_CATEGORIES as $parentSlug => $children) {
            foreach ($children as $childSlug => $childName) {
                $this->addCategory($childSlug, $childName, $this->categoryIds[$parentSlug], 2, 0, $stamp, false);
            }
        }

        $top = ['samsung', 'xiaomi', 'apple', 'walton', 'hp', 'jbl', 'philips', 'aarong', 'bata', 'nivea', 'pran', 'lego'];
        foreach (self::BRANDS as $slug => $name) {
            $id = $this->nextId('brands');
            $this->brandIds[$slug] = $id;
            $this->add('brands', [
                'id' => $id, 'name' => $name, 'logo' => (string) $this->image("brand-{$slug}", 120, 80, $name),
                'top' => in_array($slug, $top) ? 1 : 0, 'slug' => $slug,
                'meta_title' => "{$name} products in Bangladesh", 'meta_description' => "Shop genuine {$name} products on FlixShop.",
                'created_at' => $stamp, 'updated_at' => $stamp,
            ]);
            $this->add('brand_translations', ['id' => $id, 'brand_id' => $id, 'name' => $name, 'lang' => 'en', 'created_at' => $stamp, 'updated_at' => $stamp]);
        }

        $this->add('taxes', ['id' => 1, 'name' => 'VAT', 'tax_status' => 1, 'created_at' => $stamp, 'updated_at' => $stamp]);

        $attributes = [1 => 'Size', 2 => 'Fabric', 3 => 'Storage'];
        foreach ($attributes as $id => $name) {
            $this->add('attributes', ['id' => $id, 'name' => $name, 'created_at' => $stamp, 'updated_at' => $stamp]);
            $this->add('attribute_translations', ['id' => $id, 'attribute_id' => $id, 'name' => $name, 'lang' => 'en', 'created_at' => $stamp, 'updated_at' => $stamp]);
        }
        $values = [1 => ['S', 'M', 'L', 'XL', '39', '40', '41', '42'], 2 => ['Cotton', 'HalfSilk'], 3 => ['128GB', '256GB']];
        foreach ($values as $attributeId => $list) {
            foreach ($list as $value) {
                $this->add('attribute_values', ['id' => $this->nextId('attribute_values'), 'attribute_id' => $attributeId, 'value' => $value, 'color_code' => null, 'created_at' => $stamp, 'updated_at' => $stamp]);
            }
        }
        $attributeCategories = [1 => ['mens-fashion', 'womens-fashion', 'shirts', 'panjabi', 'shoes', 'salwar-kameez'], 2 => ['womens-fashion', 'sarees'], 3 => ['mobile-phones', 'smartphones']];
        foreach ($attributeCategories as $attributeId => $slugs) {
            foreach ($slugs as $slug) {
                $this->add('attribute_category', ['id' => $this->nextId('attribute_category'), 'category_id' => $this->categoryIds[$slug], 'attribute_id' => $attributeId, 'created_at' => $stamp, 'updated_at' => $stamp]);
            }
        }
    }

    private function addCategory(string $slug, string $name, int $parentId, int $level, int $order, string $stamp, bool $digital): void
    {
        $id = $this->nextId('categories');
        $this->categoryIds[$slug] = $id;
        $this->add('categories', [
            // Higher order_level is listed first, so the first category gets the highest.
            'id' => $id, 'parent_id' => $parentId, 'level' => $level, 'name' => $name, 'order_level' => $level === 0 ? 100 - $order : 0,
            'commision_rate' => 0, 'banner' => (string) $this->image("category-{$slug}", 200, 200, $name),
            'icon' => (string) $this->image("category-{$slug}-icon", 32, 32, $name, '', 1, 'png'),
            'featured' => $level === 0 ? 1 : 0, 'top' => $level === 0 && $order < 10 ? 1 : 0, 'digital' => $digital ? 1 : 0,
            'slug' => $slug, 'meta_title' => $name, 'meta_description' => "Buy {$name} online in Bangladesh at the best price.",
            'created_at' => $stamp, 'updated_at' => $stamp,
        ]);
        $this->add('category_translations', ['id' => $id, 'category_id' => $id, 'name' => $name, 'lang' => 'en', 'created_at' => $stamp, 'updated_at' => $stamp]);
        if ($level === 0 && !$digital) {
            $this->add('home_categories', ['id' => $this->nextId('home_categories'), 'category_id' => $id, 'subsubcategories' => null, 'status' => 1, 'created_at' => $stamp, 'updated_at' => $stamp]);
        }
    }

    // Colours used in variants; the names must match the colors table exactly.
    private const COLORS = ['Black' => '#000000', 'White' => '#FFFFFF', 'Navy' => '#000080', 'Maroon' => '#800000', 'Blue' => '#0000FF', 'Gray' => '#808080'];

    // [category slug, name, brand slug|null, price, owner user id, variant kind|null]
    private const PRODUCTS = [
        ['smartphones', 'Samsung Galaxy A55 5G', 'samsung', 52999, 3, 'storage'],
        ['smartphones', 'Xiaomi Redmi Note 13 Pro', 'xiaomi', 32999, 1, 'storage'],
        ['smartphones', 'Apple iPhone 15', 'apple', 139999, 1, 'storage'],
        ['smartphones', 'Walton Primo R10', 'walton', 13499, 1, null],
        ['smartphones', 'realme 12 Pro+ 5G', 'realme', 42999, 3, 'storage'],
        ['smartphones', 'OPPO Reno 11 F 5G', 'oppo', 36990, 3, null],
        ['feature-phones', 'Walton Olvio MM28', 'walton', 1450, 1, null],
        ['feature-phones', 'Samsung Guru Music 2', 'samsung', 2350, 3, null],
        ['phone-accessories', 'Anker PowerCore 10000mAh Power Bank', 'anker', 2650, 3, 'color'],
        ['phone-accessories', 'Baseus 65W GaN Fast Charger', 'baseus', 3450, 3, null],
        ['phone-accessories', 'Samsung 25W USB-C Adapter', 'samsung', 1490, 1, null],
        ['laptops', 'HP 15s Ryzen 5 Laptop', 'hp', 62500, 1, null],
        ['laptops', 'Lenovo IdeaPad Slim 3 Core i5', 'lenovo', 68990, 3, null],
        ['laptops', 'ASUS VivoBook 15 Core i3', 'asus', 51500, 1, null],
        ['laptops', 'Apple MacBook Air M2', 'apple', 134999, 1, null],
        ['monitors', 'ASUS 24 inch Full HD IPS Monitor', 'asus', 14500, 1, null],
        ['monitors', 'Samsung 27 inch Curved Monitor', 'samsung', 24990, 3, null],
        ['keyboards-mice', 'Logitech MK270 Wireless Combo', 'logitech', 2850, 3, null],
        ['keyboards-mice', 'Logitech M331 Silent Mouse', 'logitech', 1550, 1, 'color'],
        ['headphones', 'Sony WH-1000XM5 Headphones', 'sony', 38500, 1, 'color'],
        ['headphones', 'JBL Tune 520BT Headphones', 'jbl', 5490, 3, 'color'],
        ['headphones', 'Xiaomi Redmi Buds 5', 'xiaomi', 2799, 3, null],
        ['speakers', 'JBL Flip 6 Bluetooth Speaker', 'jbl', 13990, 1, 'color'],
        ['speakers', 'Anker Soundcore 2 Speaker', 'anker', 3990, 3, null],
        ['smart-watches', 'Xiaomi Smart Band 8', 'xiaomi', 3990, 3, null],
        ['smart-watches', 'Samsung Galaxy Watch6', 'samsung', 28999, 1, null],
        ['kitchen-appliances', 'Miyako Electric Kettle 1.8L', 'miyako', 1250, 6, null],
        ['kitchen-appliances', 'Philips Air Fryer HD9200', 'philips', 11500, 1, null],
        ['kitchen-appliances', 'Walton Blender WBL-15', 'walton', 3290, 6, null],
        ['kitchen-appliances', 'Vision Rice Cooker 2.8L', 'vision', 2890, 6, null],
        ['fans-coolers', 'Walton Ceiling Fan 56 inch', 'walton', 4290, 1, null],
        ['fans-coolers', 'Vision Rechargeable Table Fan', 'vision', 3150, 6, null],
        ['irons', 'Philips Dry Iron GC1903', 'philips', 2190, 1, null],
        ['irons', 'Singer Steam Iron', 'singer', 2650, 6, null],
        ['shirts', 'Yellow Slim Fit Oxford Shirt', 'yellow', 1890, 5, 'size_color'],
        ['shirts', "Cat's Eye Casual Check Shirt", 'cats-eye', 1750, 5, 'size'],
        ['shirts', 'Aarong Cotton Formal Shirt', 'aarong', 2150, 5, 'size'],
        ['panjabi', 'Aarong Embroidered Cotton Panjabi', 'aarong', 3450, 5, 'size'],
        ['panjabi', 'Yellow Silk Blend Panjabi', 'yellow', 4290, 5, 'size_color'],
        ['shoes', 'Bata Leather Formal Shoe', 'bata', 3499, 1, 'shoe'],
        ['shoes', 'Apex Running Sneaker', 'apex', 2990, 5, 'shoe'],
        ['shoes', 'Adidas Runfalcon 3.0', 'adidas', 6500, 1, 'shoe'],
        ['sarees', 'Aarong Dhakai Jamdani Saree', 'aarong', 9850, 5, 'fabric'],
        ['sarees', 'Tangail Handloom Saree', null, 3250, 5, 'fabric'],
        ['salwar-kameez', 'Lawn Three Piece Salwar Kameez', null, 2450, 5, 'size'],
        ['handbags', 'Apex Ladies Leather Handbag', 'apex', 3250, 5, 'color'],
        ['skin-care', 'Nivea Soft Moisturising Cream 200ml', 'nivea', 650, 1, null],
        ['skin-care', "Pond's Bright Beauty Face Wash 100g", 'ponds', 290, 1, null],
        ['skin-care', 'Lakme Sun Expert SPF 50 Lotion', 'lakme', 720, 1, null],
        ['hair-care', 'Sunsilk Thick and Long Shampoo 375ml', 'sunsilk', 520, 1, null],
        ['hair-care', 'Dove Hair Fall Rescue Conditioner', 'dove', 480, 1, null],
        ['rice-oil', 'Teer Soybean Oil 5L', 'teer', 920, 7, null],
        ['rice-oil', 'Pran Chinigura Aromatic Rice 2kg', 'pran', 330, 7, null],
        ['spices', 'Radhuni Turmeric Powder 200g', 'radhuni', 140, 7, null],
        ['spices', 'ACI Pure Chilli Powder 200g', 'aci', 150, 7, null],
        ['snacks', 'Pran Potato Crackers 12 Pack', 'pran', 240, 1, null],
        ['snacks', 'Olympic Energy Plus Biscuit', 'olympic', 60, 1, null],
        ['bedding', 'Cotton Bed Sheet Set King Size', null, 2450, 6, 'color'],
        ['bedding', 'Soft Fibre Pillow Pair', null, 1150, 6, null],
        ['kitchenware', 'RFL Non-stick Fry Pan 24cm', 'rfl', 1350, 6, null],
        ['kitchenware', 'Kiam Pressure Cooker 5L', 'kiam', 2950, 6, null],
        ['decor', 'Handmade Jute Wall Hanging', null, 890, 6, null],
        ['decor', 'Bamboo Table Lamp', null, 1750, 6, null],
        ['cricket', 'English Willow Cricket Bat', null, 7500, 1, null],
        ['cricket', 'Leather Cricket Ball Red', null, 650, 1, null],
        ['fitness', 'Adjustable Dumbbell Set 20kg', null, 4850, 1, null],
        ['fitness', 'Adidas Yoga Mat 6mm', 'adidas', 1650, 1, 'color'],
        ['toys', 'LEGO Classic Creative Brick Box', 'lego', 4990, 1, null],
        ['toys', 'Remote Control Racing Car', null, 1850, 1, null],
        ['baby-care', "Johnson's Baby Lotion 200ml", 'johnsons', 520, 1, null],
        ['baby-care', 'Fisher-Price Baby Rocker', 'fisher-price', 8990, 1, null],
        ['ebooks', 'The Complete Bangla Cookbook eBook', null, 350, 1, 'digital'],
        ['software', 'Antivirus Standard 1 Device 1 Year', null, 1250, 1, 'digital'],
    ];

    private function buildProducts(): void
    {
        $units = ['smartphones' => 'Pc', 'rice-oil' => 'Bottle', 'spices' => 'Pack', 'snacks' => 'Pack', 'skin-care' => 'Pc'];

        foreach (self::PRODUCTS as $index => [$categorySlug, $name, $brandSlug, $price, $ownerId, $kind]) {
            $id = $index + 1;
            $slug = Str::slug($name);
            $created = $this->at(160 - $index * 2);
            // $categorySlug stays the sub category for the tax/unit rules below;
            // the product itself may sit one level deeper.
            $leafSlug = self::PRODUCT_LEAF_CATEGORY[$slug] ?? $categorySlug;
            $categoryName = $this->categoryName($leafSlug);

            $thumb = $this->image("product-{$slug}-thumb", 300, 300, $name, $categoryName, $ownerId);
            $photos = [
                $this->image("product-{$slug}-1", 600, 600, $name, $categoryName, $ownerId),
                $this->image("product-{$slug}-2", 600, 600, $name, 'Detail view', $ownerId),
            ];

            [$attributes, $choiceOptions, $colors, $stocks] = $this->variantsFor($kind, $slug, $price);

            $hasDiscount = $this->chance(45);
            $discountType = $hasDiscount ? ($this->chance(70) ? 'percent' : 'amount') : 'amount';
            $discount = $hasDiscount ? ($discountType === 'percent' ? $this->pick([5, 8, 10, 12, 15, 20]) : round($price * 0.07 / 10) * 10) : 0;
            $tax = in_array($categorySlug, ['laptops', 'monitors', 'smartphones']) ? 5 : 0;
            $free = $price >= 5000;
            $digital = $kind === 'digital';

            $product = [
                'id' => $id,
                'name' => $name,
                'added_by' => $ownerId === 1 ? 'admin' : 'seller',
                'user_id' => $ownerId,
                'category_id' => $this->categoryIds[$leafSlug],
                'brand_id' => $brandSlug ? $this->brandIds[$brandSlug] : null,
                'photos' => implode(',', $photos),
                'thumbnail_img' => (string) $thumb,
                'video_provider' => 'youtube',
                'video_link' => null,
                'tags' => implode(',', array_filter([strtolower($categoryName), $brandSlug, strtolower(explode(' ', $name)[0])])),
                'description' => $this->describe($name, $categoryName),
                'shortdescription' => "Genuine {$name} with official warranty and fast delivery across Bangladesh.",
                'unit_price' => $price,
                'purchase_price' => round($price * 0.8),
                'variant_product' => count($stocks) > 1 ? 1 : 0,
                'attributes' => json_encode($attributes),
                'choice_options' => json_encode($choiceOptions, JSON_UNESCAPED_UNICODE),
                'colors' => json_encode($colors),
                'variations' => '[]',
                'todays_deal' => $hasDiscount && $this->chance(35) ? 1 : 0,
                'published' => 1,
                'approved' => 1,
                'stock_visibility_state' => 'quantity',
                'cash_on_delivery' => $digital ? 0 : 1,
                'featured' => $this->chance(30) ? 1 : 0,
                'seller_featured' => $ownerId !== 1 && $this->chance(40) ? 1 : 0,
                'current_stock' => array_sum(array_column($stocks, 'qty')),
                'unit' => $units[$categorySlug] ?? 'Pc',
                'min_qty' => 1,
                'low_stock_quantity' => 5,
                'discount' => $discount,
                'discount_type' => $discountType,
                'discount_start_date' => $hasDiscount ? $this->now->copy()->subDays(10)->timestamp : null,
                'discount_end_date' => $hasDiscount ? $this->now->copy()->addDays(30)->timestamp : null,
                'tax' => $tax,
                'tax_type' => 'percent',
                'shipping_type' => $free || $digital ? 'free' : 'flat_rate',
                'shipping_cost' => $free || $digital ? 0 : ($price > 2000 ? 120 : 60),
                'is_quantity_multiplied' => 0,
                'est_shipping_days' => $digital ? 0 : mt_rand(2, 5),
                'num_of_sale' => 0,
                'meta_title' => $name,
                'meta_description' => "Buy {$name} at the best price in Bangladesh on FlixShop.",
                'meta_img' => (string) $thumb,
                'pdf' => null,
                'slug' => $slug,
                'rating' => 0,
                'barcode' => (string) (8901000000000 + $id * 7),
                'digital' => $digital ? 1 : 0,
                'auction_product' => 0,
                'file_name' => $digital ? (string) $this->image("digital-{$slug}-file", 600, 800, $name, 'Download copy', $ownerId) : null,
                'file_path' => $digital ? SeedImage::DIRECTORY . "/digital-{$slug}-file.jpg" : null,
                'external_link' => null,
                'external_link_btn' => null,
                'wholesale_product' => 0,
                'created_at' => $created,
                'updated_at' => $created,
            ];

            // One product waiting for admin approval and one unpublished, to test those screens.
            if ($slug === 'bamboo-table-lamp') {
                $product['approved'] = 0;
            }
            if ($slug === 'soft-fibre-pillow-pair') {
                $product['published'] = 0;
            }

            $this->add('products', $product);
            $this->products[$id] = $product + ['_stocks' => $stocks];

            foreach ($stocks as $stock) {
                $this->add('product_stocks', [
                    'id' => $this->nextId('product_stocks'), 'product_id' => $id, 'variant' => $stock['variant'],
                    'sku' => $stock['sku'], 'price' => $stock['price'], 'qty' => $stock['qty'], 'image' => null,
                    'created_at' => $created, 'updated_at' => $created,
                ]);
            }
            $this->add('product_translations', [
                'id' => $id, 'product_id' => $id, 'name' => $name, 'unit' => $product['unit'],
                'description' => $product['description'], 'lang' => 'en', 'created_at' => $created, 'updated_at' => $created,
            ]);
            if ($tax) {
                $this->add('product_taxes', [
                    'id' => $this->nextId('product_taxes'), 'product_id' => $id, 'tax_id' => 1, 'tax' => $tax, 'tax_type' => 'percent',
                    'created_at' => $created, 'updated_at' => $created,
                ]);
            }
        }
    }

    /** Returns [attribute ids, choice_options, colour codes, stock rows] in the format ProductController writes. */
    private function variantsFor(?string $kind, string $slug, int $price): array
    {
        $sizes = ['size' => [1, ['S', 'M', 'L', 'XL']], 'size_color' => [1, ['M', 'L', 'XL']], 'shoe' => [1, ['39', '40', '41', '42']], 'fabric' => [2, ['Cotton', 'HalfSilk']], 'storage' => [3, ['128GB', '256GB']]];
        $colorSets = ['color' => ['Black', 'White'], 'size_color' => ['White', 'Navy']];

        $attributes = [];
        $choiceOptions = [];
        $colorNames = $colorSets[$kind] ?? [];
        $values = [];
        if (isset($sizes[$kind])) {
            [$attributeId, $values] = $sizes[$kind];
            $attributes = [(string) $attributeId];
            $choiceOptions = [['attribute_id' => (string) $attributeId, 'values' => $values]];
        }

        $stocks = [];
        $skuBase = strtoupper(Str::substr(str_replace('-', '', $slug), 0, 6));
        if (!$colorNames && !$values) {
            $stocks[] = ['variant' => '', 'sku' => $skuBase, 'price' => $price, 'qty' => $kind === 'digital' ? 999 : $this->stockQty()];
        }
        foreach ($colorNames ?: [null] as $color) {
            foreach ($values ?: [null] as $i => $value) {
                if ($color === null && $value === null) {
                    continue;
                }
                $variant = implode('-', array_filter([$color, $value], fn ($part) => $part !== null));
                // Larger storage costs more; other options share the base price.
                $variantPrice = $kind === 'storage' && $i > 0 ? (int) round($price * 1.12 / 100) * 100 : $price;
                $stocks[] = ['variant' => $variant, 'sku' => $skuBase . '-' . strtoupper($variant), 'price' => $variantPrice, 'qty' => $this->stockQty()];
            }
        }

        return [$attributes, $choiceOptions, array_map(fn ($name) => self::COLORS[$name], $colorNames), $stocks];
    }

    private function stockQty(): int
    {
        return $this->chance(8) ? 0 : mt_rand(3, 60); // a few variants out of stock
    }

    private function categoryName(string $slug): string
    {
        foreach (self::CATEGORIES as $rootSlug => [$name, $children]) {
            if ($rootSlug === $slug) {
                return $name;
            }
            if (isset($children[$slug])) {
                return $children[$slug];
            }
        }
        foreach (self::SUB_SUB_CATEGORIES as $children) {
            if (isset($children[$slug])) {
                return $children[$slug];
            }
        }
        return '';
    }

    /** The category and every category below it (for "products in this category" rules). */
    private function categoryWithDescendants(string $slug): array
    {
        $ids = [$this->categoryIds[$slug]];
        foreach (self::SUB_SUB_CATEGORIES[$slug] ?? [] as $childSlug => $name) {
            $ids[] = $this->categoryIds[$childSlug];
        }
        return $ids;
    }

    private function describe(string $name, string $category): string
    {
        $points = [
            '100% genuine product sourced from the authorised distributor',
            'Official warranty and easy 7-day return',
            'Cash on delivery available all over Bangladesh',
            'Carefully packed and shipped within 24 hours',
        ];
        return "<p><strong>{$name}</strong> is one of our most popular picks in {$category}. "
            . 'Built for everyday use with dependable quality, it is a great choice for you or as a gift.</p>'
            . '<ul><li>' . implode('</li><li>', $points) . '</li></ul>'
            . '<p>Have a question? Message the seller from the product page and get a reply within a few hours.</p>';
    }

    /** Unit price after the product discount, as home_discounted_base_price() calculates it. */
    private function unitPrice(array $product, float $base): float
    {
        if ($product['discount'] && $product['discount_start_date'] <= $this->now->timestamp && $product['discount_end_date'] >= $this->now->timestamp) {
            $base -= $product['discount_type'] === 'percent' ? $base * $product['discount'] / 100 : $product['discount'];
        }
        return round($base, 2);
    }

    // ---------------------------------------------------------------- marketing

    private function buildFlashDeals(): void
    {
        $deals = [
            ['Mega Electronics Week', 'mega-electronics-week', -2, 5, 1, '#fff1f2', 'dark', ['smartphones', 'headphones', 'speakers', 'smart-watches', 'laptops']],
            ['Fashion Fiesta', 'fashion-fiesta', -1, 12, 0, '#eef2ff', 'dark', ['shirts', 'panjabi', 'shoes', 'sarees', 'handbags']],
            ['Eid Grocery Sale', 'eid-grocery-sale', -40, -25, 0, '#ecfdf5', 'dark', ['rice-oil', 'spices', 'snacks']],
        ];
        foreach ($deals as $index => [$title, $slug, $startDays, $endDays, $featured, $bg, $text, $categories]) {
            $id = $index + 1;
            $stamp = $this->at(abs($startDays) + 1);
            $this->add('flash_deals', [
                'id' => $id, 'title' => $title,
                'start_date' => $this->now->copy()->addDays($startDays)->startOfDay()->timestamp,
                'end_date' => $this->now->copy()->addDays($endDays)->endOfDay()->timestamp,
                'status' => 1, 'featured' => $featured, 'background_color' => $bg, 'text_color' => $text,
                'banner' => (string) $this->image("flash-deal-{$slug}", 1920, 500, $title, 'Limited time offers'),
                'slug' => $slug, 'created_at' => $stamp, 'updated_at' => $stamp,
            ]);
            $this->add('flash_deal_translations', ['id' => $id, 'flash_deal_id' => $id, 'title' => $title, 'lang' => 'en', 'created_at' => $stamp, 'updated_at' => $stamp]);

            $categoryIds = array_merge(...array_map(fn ($slug) => $this->categoryWithDescendants($slug), $categories));
            foreach ($this->products as $productId => $product) {
                if (in_array($product['category_id'], $categoryIds) && $product['published'] && $product['approved']) {
                    $this->add('flash_deal_products', [
                        'id' => $this->nextId('flash_deal_products'), 'flash_deal_id' => $id, 'product_id' => $productId,
                        'discount' => $this->pick([10, 12, 15, 20]), 'discount_type' => 'percent', 'created_at' => $stamp, 'updated_at' => $stamp,
                    ]);
                }
            }
        }
    }

    private array $coupons = [];

    private function buildCoupons(): void
    {
        $stamp = $this->at(60);
        $active = [$this->now->copy()->subDays(60)->startOfDay()->timestamp, $this->now->copy()->addDays(60)->endOfDay()->timestamp];
        $gadgetProducts = array_keys(array_filter($this->products, fn ($p) => $p['user_id'] === 3));
        $list = [
            [1, 'cart_base', 'WELCOME100', ['min_buy' => '1000', 'max_discount' => '100'], 100, 'amount', $active],
            [1, 'cart_base', 'SAVE10', ['min_buy' => '2000', 'max_discount' => '500'], 10, 'percent', $active],
            [3, 'product_base', 'GADGET15', array_map(fn ($id) => ['product_id' => (string) $id], $gadgetProducts), 15, 'percent', $active],
            [5, 'cart_base', 'FASHION200', ['min_buy' => '3000', 'max_discount' => '200'], 200, 'amount', $active],
            [1, 'cart_base', 'EID2025', ['min_buy' => '500', 'max_discount' => '300'], 15, 'percent', [$this->now->copy()->subDays(200)->timestamp, $this->now->copy()->subDays(150)->timestamp]],
        ];
        foreach ($list as $index => [$userId, $type, $code, $details, $discount, $discountType, [$start, $end]]) {
            $this->coupons[$code] = $this->add('coupons', [
                'id' => $index + 1, 'user_id' => $userId, 'type' => $type, 'code' => $code, 'details' => json_encode($details),
                'discount' => $discount, 'discount_type' => $discountType, 'start_date' => $start, 'end_date' => $end,
                'created_at' => $stamp, 'updated_at' => $stamp,
            ]);
        }
    }

    // ---------------------------------------------------------------- orders

    private array $deliveredItems = []; // [user id, product id, order detail date]
    private array $walletSpent = [];

    private function buildOrders(): void
    {
        $customerIds = array_keys(array_filter($this->users, fn ($u) => $u['user_type'] === 'customer'));
        $sellable = array_values(array_filter($this->products, fn ($p) => $p['published'] && $p['approved'] && !$p['digital']));
        $sequence = 0;

        foreach ($customerIds as $customerId) {
            $orderCount = $customerId === 8 ? 5 : mt_rand(1, 4);
            for ($n = 0; $n < $orderCount; $n++) {
                // About 40% recent orders (still in progress), the rest older and mostly delivered.
                $daysAgo = ($this->chance(40) ? mt_rand(0, 13) : mt_rand(15, 110)) + mt_rand(1, 23) / 24;
                $this->createCombinedOrder($customerId, $sellable, $daysAgo, ++$sequence, $n === 0);
            }
        }

        // Seller totals from their order lines.
        foreach ($this->t['order_details'] ?? [] as $detail) {
            if ($detail['delivery_status'] !== 'cancelled') {
                $this->products[$detail['product_id']]['num_of_sale'] += $detail['quantity'];
            }
        }
        foreach ($this->t['products'] as &$product) {
            $product['num_of_sale'] = $this->products[$product['id']]['num_of_sale'];
        }
        unset($product);
        foreach ($this->t['sellers'] as &$seller) {
            $seller['num_of_sale'] = array_sum(array_map(fn ($p) => $p['user_id'] === $seller['user_id'] ? $p['num_of_sale'] : 0, $this->products));
        }
        unset($seller);
    }

    private function createCombinedOrder(int $customerId, array $sellable, float $daysAgo, int $sequence, bool $firstOrder): void
    {
        $created = $this->at($daysAgo, mt_rand(9, 22));
        $timestamp = strtotime($created);
        $address = $this->addressByUser[$customerId];
        [$city, , , $postal, $street] = self::LOCATIONS[$address['_location']];
        $user = $this->users[$customerId];
        $shippingAddress = json_encode([
            'name' => $user['name'], 'email' => $user['email'], 'address' => $street, 'country' => 'Bangladesh',
            'state' => $city, 'city' => $city, 'postal_code' => $postal, 'phone' => $user['phone'],
        ]);

        // Status by age: older orders are mostly delivered, recent ones still moving.
        if ($this->chance(9)) {
            $status = 'cancelled';
        } elseif ($daysAgo > 14) {
            $status = 'delivered';
        } else {
            $status = $this->pick(['pending', 'confirmed', 'picked_up', 'on_the_way', 'delivered']);
        }
        $paymentType = $this->pick(['cash_on_delivery', 'cash_on_delivery', 'cash_on_delivery', 'bkash', 'stripe', 'wallet']);
        if ($paymentType === 'wallet' && !in_array($customerId, [8, 10, 11])) {
            $paymentType = 'cash_on_delivery'; // only these customers keep a wallet balance
        }
        // Online and wallet payments are taken at checkout; cash only on delivery.
        $paid = $paymentType === 'cash_on_delivery' ? $status === 'delivered' : true;

        // 1-3 lines, grouped into one order per seller like the checkout does.
        // array_rand() returns a bare key for one item, hence the (array) cast.
        $lines = [];
        foreach ((array) array_rand($sellable, mt_rand(1, 3)) as $i) {
            $product = $sellable[$i];
            $available = array_values(array_filter($this->products[$product['id']]['_stocks'], fn ($s) => $s['qty'] > 0)) ?: $this->products[$product['id']]['_stocks'];
            $stock = $this->pick($available);
            $quantity = $product['unit_price'] < 1000 ? mt_rand(1, 3) : 1;
            $unit = $this->unitPrice($product, $stock['price']);
            $lines[$product['user_id']][] = [
                'product' => $product, 'variant' => $stock['variant'], 'quantity' => $quantity,
                'price' => round($unit * $quantity, 2),
                'tax' => round($unit * $quantity * $product['tax'] / 100, 2),
                'shipping' => (float) $product['shipping_cost'],
            ];
        }
        $combinedId = $this->nextId('combined_orders');
        $combinedTotal = 0;
        $coupon = $firstOrder && $customerId % 2 === 0 ? $this->coupons['WELCOME100'] : null;

        foreach ($lines as $sellerUserId => $items) {
            $orderId = $this->nextId('orders');
            $subtotal = array_sum(array_map(fn ($l) => $l['price'] + $l['tax'] + $l['shipping'], $items));
            $discount = $coupon && $subtotal >= 1000 ? 100 : 0;
            if ($discount) {
                $this->add('coupon_usages', ['id' => $this->nextId('coupon_usages'), 'user_id' => $customerId, 'coupon_id' => $coupon['id'], 'created_at' => $created, 'updated_at' => $created]);
                $coupon = null; // used once
            }
            $grandTotal = round($subtotal - $discount, 2);
            $combinedTotal += $grandTotal;
            $paymentStatus = $paid ? 'paid' : 'unpaid';
            $isSellerOrder = $sellerUserId !== 1;
            $commissionCalculated = $isSellerOrder && $paid && $status === 'delivered';

            $this->add('orders', [
                'id' => $orderId, 'combined_order_id' => $combinedId, 'user_id' => $customerId, 'guest_id' => null,
                'seller_id' => $sellerUserId, 'shipping_address' => $shippingAddress, 'delivery_status' => $status,
                'payment_type' => $paymentType, 'payment_status' => $paymentStatus,
                'payment_details' => $paid && $paymentType !== 'cash_on_delivery' ? json_encode(['status' => 'Success', 'trx_id' => strtoupper(Str::substr(md5("pay{$orderId}"), 0, 10))]) : null,
                'grand_total' => $grandTotal, 'coupon_discount' => $discount,
                'code' => date('Ymd-His', $timestamp) . str_pad((string) ($sequence % 100), 2, '0', STR_PAD_LEFT) . $orderId,
                'tracking_code' => in_array($status, ['on_the_way', 'delivered']) ? 'PATHAO-' . (700000 + $orderId * 31) : null,
                'date' => $timestamp, 'viewed' => $daysAgo > 3 ? 1 : 0, 'delivery_viewed' => 1, 'payment_status_viewed' => 1,
                'commission_calculated' => $commissionCalculated ? 1 : 0, 'created_at' => $created, 'updated_at' => $created,
            ]);

            foreach ($items as $line) {
                $detailId = $this->nextId('order_details');
                $this->add('order_details', [
                    'id' => $detailId, 'order_id' => $orderId, 'seller_id' => $sellerUserId, 'product_id' => $line['product']['id'],
                    'variation' => $line['variant'], 'price' => $line['price'], 'tax' => $line['tax'], 'shipping_cost' => $line['shipping'],
                    'quantity' => $line['quantity'], 'payment_status' => $paymentStatus, 'delivery_status' => $status,
                    'shipping_type' => 'home_delivery', 'pickup_point_id' => null, 'product_referral_code' => null,
                    'created_at' => $created, 'updated_at' => $created,
                ]);
                if ($status === 'delivered') {
                    $this->deliveredItems[] = [$customerId, $line['product']['id'], $daysAgo];
                }
                if ($commissionCalculated) {
                    $commission = round($line['price'] * 0.20, 2); // vendor_commission = 20
                    $earning = round($line['price'] + $line['tax'] + $line['shipping'] - $commission, 2);
                    $this->add('commission_histories', [
                        'id' => $this->nextId('commission_histories'), 'order_id' => $orderId, 'order_detail_id' => $detailId,
                        'seller_id' => $sellerUserId, 'admin_commission' => $commission, 'seller_earning' => $earning,
                        'created_at' => $created, 'updated_at' => $created,
                    ]);
                    // Online payments are collected by the admin, who owes the seller; with cash
                    // on delivery the seller collected the money and owes the commission.
                    $sellerIndex = $this->sellerIdByUser[$sellerUserId] - 1;
                    $this->t['sellers'][$sellerIndex]['admin_to_pay'] += $paymentType === 'cash_on_delivery' ? -$commission : $earning;
                }
            }

            if ($paymentType === 'wallet' && $paid) {
                $this->walletSpent[$customerId] = ($this->walletSpent[$customerId] ?? 0) + $grandTotal;
            }

            $this->notifyOrder($orderId, $customerId, $sellerUserId, $status, $created, $daysAgo);
        }

        $this->add('combined_orders', [
            'id' => $combinedId, 'user_id' => $customerId, 'shipping_address' => $shippingAddress,
            'grand_total' => round($combinedTotal, 2), 'created_at' => $created, 'updated_at' => $created,
        ]);
    }

    private function notifyOrder(int $orderId, int $customerId, int $sellerUserId, string $status, string $created, float $daysAgo): void
    {
        $order = end($this->t['orders']);
        foreach (array_unique([$customerId, $sellerUserId]) as $notifiable) {
            foreach (array_unique(['placed', $status]) as $step) {
                $this->add('notifications', [
                    'id' => $this->uuid("order-{$orderId}-{$notifiable}-{$step}"),
                    'type' => 'App\\Notifications\\OrderNotification',
                    'notifiable_type' => 'App\\Models\\User',
                    'notifiable_id' => $notifiable,
                    'data' => json_encode(['order_id' => $orderId, 'order_code' => $order['code'], 'user_id' => $customerId, 'seller_id' => $sellerUserId, 'status' => $step]),
                    'read_at' => $daysAgo > 5 ? $created : null,
                    'created_at' => $created,
                    'updated_at' => $created,
                ]);
            }
        }
        if ($status !== 'pending') {
            $this->add('firebase_notifications', [
                'id' => $this->nextId('firebase_notifications'), 'title' => 'Order ' . str_replace('_', ' ', $status),
                'text' => "Your order {$order['code']} is " . str_replace('_', ' ', $status) . '.',
                'item_type' => 'order', 'item_type_id' => $orderId, 'receiver_id' => $customerId, 'is_read' => $daysAgo > 5 ? 1 : 0,
                'created_at' => $created, 'updated_at' => $created,
            ]);
        }
    }

    private function buildReviews(): void
    {
        $comments = [
            5 => ['Excellent product, exactly as described. Delivery was quick.', 'Original product and very well packed. Highly recommended!', 'Best price I found online. Will buy again.'],
            4 => ['Good quality for the price. Packaging could be better.', 'Works well so far. Delivery took one extra day.', 'Nice product, the seller replied to my questions quickly.'],
            3 => ['Average. It does the job but expected a bit more.', 'Okay product, colour is slightly different from the photo.'],
        ];
        $seen = [];
        foreach ($this->deliveredItems as [$userId, $productId, $daysAgo]) {
            if (isset($seen["{$userId}-{$productId}"]) || !$this->chance(70)) {
                continue;
            }
            $seen["{$userId}-{$productId}"] = true;
            $rating = $this->pick([5, 5, 5, 4, 4, 3]);
            $when = $this->at(max(0.5, $daysAgo - mt_rand(2, 6)));
            $this->add('reviews', [
                'id' => $this->nextId('reviews'), 'product_id' => $productId, 'user_id' => $userId, 'rating' => $rating,
                'comment' => $this->pick($comments[$rating]), 'status' => 1, 'viewed' => 1, 'created_at' => $when, 'updated_at' => $when,
            ]);
        }

        // Product and seller ratings from the published reviews.
        $byProduct = [];
        foreach ($this->t['reviews'] ?? [] as $review) {
            $byProduct[$review['product_id']][] = $review['rating'];
        }
        foreach ($this->t['products'] as &$product) {
            if (isset($byProduct[$product['id']])) {
                $product['rating'] = round(array_sum($byProduct[$product['id']]) / count($byProduct[$product['id']]), 2);
            }
        }
        unset($product);
        foreach ($this->t['sellers'] as &$seller) {
            $ratings = [];
            foreach ($byProduct as $productId => $list) {
                if ($this->products[$productId]['user_id'] === $seller['user_id']) {
                    $ratings = array_merge($ratings, $list);
                }
            }
            $seller['num_of_reviews'] = count($ratings);
            $seller['rating'] = $ratings ? round(array_sum($ratings) / count($ratings), 2) : 0;
            $seller['admin_to_pay'] = round($seller['admin_to_pay'], 2);
        }
        unset($seller);
    }

    // ---------------------------------------------------------------- money

    private function buildWallets(): void
    {
        foreach ([8 => 5000, 10 => 3000, 11 => 2500, 12 => 1500] as $userId => $leftover) {
            $total = ($this->walletSpent[$userId] ?? 0) + $leftover;
            // Two or three top-ups that add up to what was spent plus the remaining balance.
            $parts = $total > 20000 ? [0.5, 0.3, 0.2] : [0.6, 0.4];
            $sum = 0;
            foreach ($parts as $i => $share) {
                $amount = $i === count($parts) - 1 ? round($total - $sum, 2) : round($total * $share, -1);
                $sum += $amount;
                $when = $this->at(115 - $i * 20);
                $method = $this->pick(['bKash', 'Stripe', 'Nagad']);
                $this->add('wallets', [
                    'id' => $this->nextId('wallets'), 'user_id' => $userId, 'amount' => $amount, 'payment_method' => $method,
                    'payment_details' => json_encode(['status' => 'Success', 'trx_id' => strtoupper(Str::substr(md5("wallet{$userId}{$i}"), 0, 10))]),
                    'created_at' => $when, 'updated_at' => $when,
                ]);
            }
            $this->setUser($userId, ['balance' => $leftover]);
        }
    }

    private function buildSellerPayouts(): void
    {
        foreach ($this->t['sellers'] as $seller) {
            $sellerId = $seller['id'];
            $when = $this->at(30 + $sellerId * 3);
            $this->add('payments', [
                'id' => $this->nextId('payments'), 'seller_id' => $sellerId, 'amount' => 5000 + $sellerId * 1500,
                'payment_details' => null, 'payment_method' => $this->pick(['bank_payment', 'bKash']),
                'txn_code' => 'PAY' . (880000 + $sellerId * 77), 'created_at' => $when, 'updated_at' => $when,
            ]);
            // One paid-out request (status 1) and one waiting for the admin (status 0).
            // seller_withdraw_requests.user_id holds the sellers.id, as the controller reads it.
            $requests = [[1, 4000, "Please send this week's earnings to my bank account.", 25], [0, 2500, 'Withdrawal for stock purchase.', 8]];
            foreach ($requests as [$approved, $amount, $message, $days]) {
                $when = $this->at($days + $sellerId);
                $this->add('seller_withdraw_requests', [
                    'id' => $this->nextId('seller_withdraw_requests'), 'user_id' => $sellerId, 'amount' => $amount + $sellerId * 250,
                    'message' => $message, 'status' => $approved, 'viewed' => $approved,
                    'created_at' => $when, 'updated_at' => $when,
                ]);
            }
        }
    }

    // ---------------------------------------------------------------- activity

    private function buildShoppingActivity(): void
    {
        $customerIds = array_keys(array_filter($this->users, fn ($u) => $u['user_type'] === 'customer'));
        $visible = array_keys(array_filter($this->products, fn ($p) => $p['published'] && $p['approved']));

        foreach ($customerIds as $userId) {
            $picks = (array) array_rand(array_flip($visible), mt_rand(2, 5));
            foreach ($picks as $productId) {
                $when = $this->at(mt_rand(1, 60));
                $this->add('wishlists', ['id' => $this->nextId('wishlists'), 'user_id' => $userId, 'product_id' => $productId, 'created_at' => $when, 'updated_at' => $when]);
            }
        }

        foreach ([8, 10, 11] as $userId) {
            $picks = (array) array_rand(array_flip(array_filter($visible, fn ($id) => !$this->products[$id]['digital'])), mt_rand(1, 3));
            foreach ($picks as $productId) {
                $product = $this->products[$productId];
                $stock = $this->pick(array_values(array_filter($product['_stocks'], fn ($s) => $s['qty'] > 0)) ?: $product['_stocks']);
                $unit = $this->unitPrice($product, $stock['price']);
                $when = $this->at(mt_rand(0, 3));
                $this->add('carts', [
                    'id' => $this->nextId('carts'), 'owner_id' => $product['user_id'], 'user_id' => $userId, 'temp_user_id' => null,
                    'address_id' => $this->addressByUser[$userId]['id'], 'product_id' => $productId, 'variation' => $stock['variant'],
                    'price' => $unit, 'tax' => round($unit * $product['tax'] / 100, 2), 'shipping_cost' => $product['shipping_cost'],
                    'shipping_type' => 'home_delivery', 'pickup_point' => null, 'discount' => 0, 'product_referral_code' => null,
                    'coupon_code' => null, 'coupon_applied' => 0, 'quantity' => 1, 'created_at' => $when, 'updated_at' => $when,
                ]);
            }
        }

        $queries = ['iphone' => 48, 'samsung' => 41, 'laptop' => 37, 'panjabi' => 33, 'saree' => 29, 'headphone' => 26, 'air fryer' => 19, 'rice' => 17, 'power bank' => 15, 'smart watch' => 14, 'shoe' => 12, 'lego' => 6];
        foreach ($queries as $query => $count) {
            $when = $this->at(mt_rand(0, 30));
            $this->add('searches', ['id' => $this->nextId('searches'), 'query' => $query, 'count' => $count, 'created_at' => $when, 'updated_at' => $when]);
        }

        foreach (['rafiq.bd', 'mitu.design', 'shuvo91', 'anika.r', 'tahsin.k', 'promi.s', 'nabil.dev', 'raisa.m', 'fahim.h', 'oishee', 'zubair.a', 'mim.shop'] as $i => $name) {
            $when = $this->at(90 - $i * 6);
            $this->add('subscribers', ['id' => $i + 1, 'email' => "{$name}@example.com", 'created_at' => $when, 'updated_at' => $when]);
        }
    }

    private function buildConversations(): void
    {
        $threads = [
            [8, 1, 'Is the 256GB version in stock?', ['Assalamu alaikum, is the 256GB variant available now?', 'Walaikum salam! Yes, we have 256GB in stock. Order today and get it in 2 days inside Dhaka.', 'Great, does it come with the official warranty?', 'Yes, 1 year official warranty from the brand.']],
            [10, 35, 'Size guide for the Oxford shirt', ['Hi, I usually wear 40 collar. Which size should I pick?', 'Hello! Please choose L for a 40 collar. It is a slim fit.']],
            [11, 13, 'Bulk order for office laptops', ['We need 5 units for our office. Is a corporate discount possible?', 'Yes, for 5 units we can give 4% off and free delivery. Shall I send a quotation?', 'Please send it to my email.']],
            [12, 27, 'Kettle delivery to Mirpur', ['Can you deliver the kettle to Mirpur tomorrow?', 'Yes, order before 6 pm and we will deliver tomorrow.']],
            [15, 53, 'Is the rice new crop?', ['Is the Chinigura rice from this season?', 'Yes, it is this season\'s Aman crop from Dinajpur.']],
            [16, 43, 'Jamdani saree colour', ['Does the saree come in maroon?', 'We have maroon in the half silk fabric. I can share real photos here.', 'Please do, thanks!']],
        ];
        foreach ($threads as $index => [$customerId, $productId, $title, $messages]) {
            $product = $this->products[$productId];
            $id = $index + 1;
            $start = 20 - $index * 3;
            $created = $this->at($start);
            $this->add('conversations', [
                'id' => $id, 'sender_id' => $customerId, 'receiver_id' => $product['user_id'], 'title' => $title,
                'sender_viewed' => 1, 'receiver_viewed' => $index % 2, 'created_at' => $created, 'updated_at' => $created,
            ]);
            foreach ($messages as $m => $message) {
                $when = $this->at($start - $m * 0.1);
                $this->add('messages', [
                    'id' => $this->nextId('messages'), 'conversation_id' => $id,
                    'user_id' => $m % 2 === 0 ? $customerId : $product['user_id'], 'message' => $message,
                    'created_at' => $when, 'updated_at' => $when,
                ]);
            }
        }
    }

    private function buildTickets(): void
    {
        $tickets = [
            [8, 'Wrong colour delivered', 'I ordered the black power bank but received white. Please help me exchange it.', 'solved', [[1, 'Sorry for the trouble! A replacement has been sent and the courier will collect the white one.'], [8, 'Received the black one today. Thank you!']]],
            [10, 'Refund not received yet', 'My cancelled order was paid by bKash. When will I get the refund?', 'open', [[1, 'Refunds to bKash take 3-5 working days. We have escalated your case.']]],
            [11, 'Cannot apply coupon SAVE10', 'The coupon says invalid even though my cart is above 2000 taka.', 'pending', []],
            [13, 'Change delivery address', 'Please change my delivery address to my office in Gazipur.', 'solved', [[1, 'Done. The new address is updated for your order.']]],
            [3, 'Payout schedule for sellers', 'When are seller payouts processed each month?', 'open', [[1, 'Payouts are processed every Sunday for approved withdraw requests.']]],
            [17, 'Product arrived damaged', 'The fan blade was bent on arrival. I have photos.', 'pending', []],
        ];
        foreach ($tickets as $index => [$userId, $subject, $details, $status, $replies]) {
            $id = $index + 1;
            $start = 40 - $index * 6;
            $created = $this->at($start);
            $this->add('tickets', [
                'id' => $id, 'code' => 100000 + $id, 'user_id' => $userId, 'subject' => $subject, 'details' => $details, 'files' => null,
                'status' => $status, 'viewed' => $replies ? 1 : 0, 'client_viewed' => 1, 'created_at' => $created, 'updated_at' => $created,
            ]);
            foreach ($replies as $r => [$replyUser, $reply]) {
                $when = $this->at($start - 0.5 - $r);
                $this->add('ticket_replies', ['id' => $this->nextId('ticket_replies'), 'ticket_id' => $id, 'user_id' => $replyUser, 'reply' => $reply, 'files' => null, 'created_at' => $when, 'updated_at' => $when]);
            }
        }
    }

    // ---------------------------------------------------------------- content

    private function buildBlog(): void
    {
        $categories = ['buying-guides' => 'Buying Guides', 'tech-tips' => 'Tech Tips', 'fashion' => 'Fashion & Style', 'recipes' => 'Recipes'];
        $categoryIds = [];
        foreach (array_keys($categories) as $i => $slug) {
            $stamp = $this->at(100);
            $categoryIds[$slug] = $i + 1;
            $this->add('blog_categories', ['id' => $i + 1, 'category_name' => $categories[$slug], 'slug' => $slug, 'created_at' => $stamp, 'updated_at' => $stamp, 'deleted_at' => null]);
        }
        $posts = [
            ['buying-guides', 'How to Choose the Right Smartphone in 2025', 'Battery, camera, storage and budget: what matters most when you buy your next phone.'],
            ['buying-guides', 'Air Fryer or Oven? A Simple Guide for Bangladeshi Kitchens', 'We compare cooking time, electricity use and taste for everyday Bangladeshi dishes.'],
            ['tech-tips', '7 Ways to Make Your Laptop Battery Last Longer', 'Small settings changes that add hours to your laptop battery life.'],
            ['tech-tips', 'Keep Your Phone Safe: Simple Security Habits', 'Lock screens, backups and app permissions explained without the jargon.'],
            ['fashion', 'Eid Panjabi Trends This Season', 'Colours, fabrics and fits that are popular for Eid this year.'],
            ['fashion', 'Caring for Your Jamdani Saree', 'How to wash, store and keep your Jamdani looking new for years.'],
            ['recipes', 'Perfect Chicken Biryani with Chinigura Rice', 'A step-by-step home recipe for fragrant, restaurant-style biryani.'],
            ['recipes', 'Five Quick Snacks for Iftar', 'Easy, crunchy snacks you can prepare in under 20 minutes. (Draft)'],
        ];
        foreach ($posts as $i => [$category, $title, $short]) {
            $slug = Str::slug($title);
            $when = $this->at(90 - $i * 9);
            $this->add('blogs', [
                'id' => $i + 1, 'category_id' => $categoryIds[$category], 'title' => $title, 'slug' => $slug, 'short_description' => $short,
                'description' => "<p>{$short}</p><h3>Why it matters</h3><p>Our team tested and compared the options so you can decide quickly and spend wisely.</p>"
                    . '<h3>Our tips</h3><ul><li>Set a clear budget before you start.</li><li>Read verified buyer reviews.</li><li>Check warranty and return terms.</li></ul>'
                    . '<p>Have questions? Contact our support team any time from your account.</p>',
                'banner' => (string) $this->image("blog-{$slug}", 1300, 650, $title, $categories[$category]),
                'meta_title' => $title, 'meta_img' => (string) $this->image("blog-{$slug}-meta", 200, 200, $title), 'meta_description' => $short,
                'meta_keywords' => str_replace('-', ',', $slug), 'status' => $i === 7 ? 0 : 1,
                'created_at' => $when, 'updated_at' => $when, 'deleted_at' => null,
            ]);
        }
    }

    private function buildPages(): void
    {
        $pages = [
            ['home_page', 'Home Page', 'home', '<p>Welcome to FlixShop.</p>'],
            ['seller_policy_page', 'Seller Policy', 'sellerpolicy', '<h3>Selling on FlixShop</h3><p>Sellers must list only genuine products, ship within 48 hours and answer customer messages within one working day.</p><ul><li>Commission: 20% of the product price.</li><li>Payouts every Sunday for approved withdraw requests.</li><li>Counterfeit products lead to permanent suspension.</li></ul>'],
            ['return_policy_page', 'Return Policy', 'returnpolicy', '<h3>7-day easy returns</h3><p>You can return most items within 7 days of delivery if they are unused and in the original packaging.</p><ul><li>Damaged or wrong items: free pickup and full refund.</li><li>Change of mind: return shipping is paid by the customer.</li><li>Refunds reach bKash, Nagad or card within 3-5 working days.</li></ul>'],
            ['support_policy_page', 'Support Policy', 'supportpolicy', '<h3>We are here to help</h3><p>Our support team is available from 9 am to 9 pm, seven days a week.</p><ul><li>Open a support ticket from your account.</li><li>Call 16xxx for urgent delivery issues.</li><li>Average first reply: under 4 hours.</li></ul>'],
            ['terms_conditions_page', 'Terms & Conditions', 'terms', '<h3>Using FlixShop</h3><p>By placing an order you agree to provide correct delivery information and to pay for the order on delivery or online.</p><p>Prices include VAT where shown. Offers and coupons cannot be combined unless stated.</p>'],
            ['privacy_policy_page', 'Privacy Policy', 'privacypolicy', '<h3>Your data</h3><p>We collect your name, phone, email and address only to process orders and support. We never sell your personal data.</p><p>You can ask us to delete your account at any time from the support page.</p>'],
            ['custom_page', 'About Us', 'about-us', '<h3>About FlixShop</h3><p>FlixShop is a Bangladeshi online marketplace connecting trusted local sellers with customers across all 64 districts.</p>'],
            ['custom_page', 'FAQ', 'faq', '<h3>Frequently asked questions</h3><p><strong>How long does delivery take?</strong> 1-2 days inside Dhaka, 3-5 days outside Dhaka.</p><p><strong>Can I pay cash on delivery?</strong> Yes, for most products.</p>'],
        ];
        foreach ($pages as $i => [$type, $title, $slug, $content]) {
            $stamp = $this->at(150);
            $id = $i + 1;
            $this->add('pages', [
                'id' => $id, 'type' => $type, 'title' => $title, 'slug' => $slug, 'content' => $content, 'meta_title' => "{$title} - FlixShop",
                'meta_description' => strip_tags($content) === '' ? null : Str::limit(strip_tags($content), 150), 'keywords' => null, 'meta_image' => null,
                'created_at' => $stamp, 'updated_at' => $stamp,
            ]);
            $this->add('page_translations', ['id' => $id, 'page_id' => $id, 'title' => $title, 'content' => $content, 'lang' => 'en', 'created_at' => $stamp, 'updated_at' => $stamp]);
        }
    }

    private function buildPickupPointsAndStaff(): void
    {
        $stamp = $this->at(150);
        $this->add('roles', ['id' => 1, 'name' => 'Manager', 'permissions' => json_encode(['1', '2', '3', '4', '5', '6', '7', '8']), 'created_at' => $stamp, 'updated_at' => $stamp]);
        $this->add('roles', ['id' => 2, 'name' => 'Accountant', 'permissions' => json_encode(['2', '3', '9']), 'created_at' => $stamp, 'updated_at' => $stamp]);
        foreach ([1 => 'Manager', 2 => 'Accountant'] as $roleId => $name) {
            $this->add('role_translations', ['id' => $roleId, 'role_id' => $roleId, 'name' => $name, 'lang' => 'en', 'created_at' => $stamp, 'updated_at' => $stamp]);
        }
        $this->add('staff', ['id' => 1, 'user_id' => 2, 'role_id' => 1, 'created_at' => $stamp, 'updated_at' => $stamp]);
        $this->add('staff', ['id' => 2, 'user_id' => 4, 'role_id' => 2, 'created_at' => $stamp, 'updated_at' => $stamp]);

        $points = [
            [1, 'Dhanmondi Pickup Point', 'House 21, Road 8/A, Dhanmondi, Dhaka', '+8801711000101'],
            [1, 'Uttara Pickup Point', 'House 5, Sector 7, Uttara, Dhaka', '+8801711000102'],
            [2, 'Chattogram GEC Pickup Point', '12 CDA Avenue, GEC Circle, Chattogram', '+8801811000103'],
        ];
        foreach ($points as $i => [$staffId, $name, $address, $phone]) {
            $this->add('pickup_points', ['id' => $i + 1, 'staff_id' => $staffId, 'name' => $name, 'address' => $address, 'phone' => $phone, 'pick_up_status' => 1, 'cash_on_pickup_status' => 1, 'created_at' => $stamp, 'updated_at' => $stamp]);
            $this->add('pickup_point_translations', ['id' => $i + 1, 'pickup_point_id' => $i + 1, 'name' => $name, 'address' => $address, 'lang' => 'en', 'created_at' => $stamp, 'updated_at' => $stamp]);
        }
    }

    private function buildCustomerPackagesAndClassifieds(): void
    {
        $stamp = $this->at(140);
        foreach ([[1, 'Basic', 0, 3], [2, 'Standard', 499, 15], [3, 'Premium', 999, 40]] as [$id, $name, $amount, $uploads]) {
            $this->add('customer_packages', ['id' => $id, 'name' => $name, 'amount' => $amount, 'product_upload' => $uploads, 'logo' => (string) $this->image('package-' . strtolower($name), 200, 200, $name, 'Package'), 'created_at' => $stamp, 'updated_at' => $stamp]);
            $this->add('customer_package_translations', ['id' => $id, 'customer_package_id' => $id, 'name' => $name, 'lang' => 'en', 'created_at' => $stamp, 'updated_at' => $stamp]);
        }
        foreach ([[10, 2, 'bKash'], [11, 3, 'Stripe']] as $i => [$userId, $packageId, $method]) {
            $when = $this->at(70 - $i * 10);
            $this->add('customer_package_payments', [
                'id' => $i + 1, 'user_id' => $userId, 'customer_package_id' => $packageId, 'payment_method' => $method,
                'payment_details' => json_encode(['status' => 'Success']), 'approval' => 1, 'offline_payment' => 2, 'reciept' => '',
                'created_at' => $when, 'updated_at' => $when,
            ]);
            $this->setUser($userId, ['customer_package_id' => $packageId, 'remaining_uploads' => $packageId === 2 ? 13 : 38]);
        }

        $classifieds = [
            [10, 'smartphones', 'samsung', 'Used Samsung Galaxy S21, 8/128GB', 38000, 'used', 'Mirpur, Dhaka'],
            [10, 'laptops', 'hp', 'HP Pavilion i5 Laptop, 2 years old', 42000, 'used', 'Uttara, Dhaka'],
            [11, 'fitness', null, 'Treadmill for Home Use, barely used', 25000, 'used', 'Gulshan, Dhaka'],
            [11, 'toys', 'lego', 'LEGO City Set, sealed box', 3500, 'new', 'Chattogram'],
        ];
        foreach ($classifieds as $i => [$userId, $categorySlug, $brandSlug, $name, $price, $condition, $location]) {
            $id = $i + 1;
            $slug = Str::slug($name);
            $when = $this->at(50 - $i * 7);
            $thumb = $this->image("classified-{$slug}-thumb", 300, 300, $name, 'Classified', $userId);
            $photo = $this->image("classified-{$slug}-1", 600, 600, $name, 'Classified', $userId);
            $description = "<p>{$name}. Selling because I upgraded. Contact me for details or to see it in person.</p>";
            $this->add('customer_products', [
                'id' => $id, 'name' => $name, 'published' => 1, 'status' => 1, 'added_by' => 'customer', 'user_id' => $userId,
                'category_id' => $this->categoryIds[$categorySlug], 'subcategory_id' => null, 'subsubcategory_id' => null,
                'brand_id' => $brandSlug ? $this->brandIds[$brandSlug] : null, 'photos' => (string) $photo, 'thumbnail_img' => (string) $thumb,
                'conditon' => $condition, 'location' => $location, 'video_provider' => 'youtube', 'video_link' => null, 'unit' => 'Pc',
                'tags' => $categorySlug, 'description' => $description, 'unit_price' => $price, 'meta_title' => $name,
                'meta_description' => Str::limit(strip_tags($description), 150), 'meta_img' => (string) $thumb, 'pdf' => null,
                'slug' => $slug . '-' . $id, 'created_at' => $when, 'updated_at' => $when,
            ]);
            $this->add('customer_product_translations', ['id' => $id, 'customer_product_id' => $id, 'name' => $name, 'unit' => 'Pc', 'description' => $description, 'lang' => 'en', 'created_at' => $when, 'updated_at' => $when]);
        }
    }

    private function buildStorefrontMedia(): void
    {
        $stamp = $this->at(100);
        // Slider images carry no text: the storefront hero draws its own headline over them.
        $slides = [
            $this->image('home-slider-1', 1500, 450, 'Mega Electronics Week', '', 1, 'jpg', false),
            $this->image('home-slider-2', 1500, 450, 'New Season Fashion', '', 1, 'jpg', false),
            $this->image('home-slider-3', 1500, 450, 'Fresh Groceries Delivered', '', 1, 'jpg', false),
        ];
        $banners1 = [
            $this->image('home-banner-1-1', 800, 400, 'Smartphones', 'Latest models with warranty'),
            $this->image('home-banner-1-2', 800, 400, 'Home Appliances', 'Make cooking easier'),
        ];
        $banners2 = [
            $this->image('home-banner-2-1', 600, 300, 'Free Delivery', 'On orders over 5000 taka'),
            $this->image('home-banner-2-2', 600, 300, 'Cash on Delivery', 'Pay when it arrives'),
            $this->image('home-banner-2-3', 600, 300, 'Easy Returns', '7 days, no questions asked'),
        ];
        foreach ($slides as $i => $upload) {
            $this->add('sliders', ['id' => $i + 1, 'image' => (string) $upload, 'created_at' => $stamp, 'updated_at' => $stamp]);
        }
        foreach ($banners1 as $i => $upload) {
            $this->add('homebanners', ['id' => $i + 1, 'image' => (string) $upload, 'created_at' => $stamp, 'updated_at' => $stamp]);
        }
        foreach ($banners2 as $i => $upload) {
            $this->add('addbanners', ['id' => $i + 1, 'name' => ['Free Delivery', 'Cash on Delivery', 'Easy Returns'][$i], 'image' => (string) $upload, 'created_at' => $stamp, 'updated_at' => $stamp]);
        }

        $headerLogo = $this->image('logo-header', 300, 80, 'FlixShop', '', 1, 'png');
        $settings = [
            'header_logo' => (string) $headerLogo,
            'footer_logo' => (string) $this->image('logo-footer', 300, 80, 'FlixShop', '', 1, 'png'),
            'system_logo_white' => (string) $headerLogo,
            'system_logo_black' => (string) $headerLogo,
            'site_icon' => (string) $this->image('site-icon', 32, 32, 'FlixShop', '', 1, 'png'),
            'home_slider_images' => json_encode(array_map('strval', $slides)),
            'home_slider_links' => json_encode(['/flash-deal/mega-electronics-week', '/category/mens-fashion', '/category/grocery-food']),
            'home_banner1_images' => json_encode(array_map('strval', $banners1)),
            'home_banner1_links' => json_encode(['/category/smartphones', '/category/home-appliances']),
            'home_banner2_images' => json_encode(array_map('strval', $banners2)),
            'home_banner2_links' => json_encode(['/policies/support', '/policies/support', '/returnpolicy']),
            'home_categories' => json_encode(array_map('strval', array_slice(array_values($this->categoryIds), 0, 6))),
            'top10_categories' => json_encode(array_map('strval', array_slice(array_values($this->categoryIds), 0, 10))),
            'top10_brands' => json_encode(array_map('strval', array_slice(array_values($this->brandIds), 0, 10))),
            // Prices are in taka: currency 27 is BDT (৳) in CurrenciesTableSeeder.
            'system_default_currency' => '27',
            'home_default_currency' => '27',
            'site_name' => 'FlixShop Bangladesh',
            'website_name' => 'FlixShop',
            'site_motto' => 'Everyday finds, delivered across Bangladesh',
            'contact_address' => 'Level 5, House 12, Road 7, Dhanmondi, Dhaka 1205',
            'contact_phone' => '+8809610000000',
            'contact_email' => 'support@example.com',
            'about_us_description' => 'FlixShop connects trusted Bangladeshi sellers with customers in all 64 districts.',
            'facebook_link' => 'https://facebook.com/example',
            'youtube_link' => 'https://youtube.com/@example',
            'instagram_link' => 'https://instagram.com/example',
        ];
        foreach ($settings as $type => $value) {
            $this->add('business_settings_demo', ['type' => $type, 'value' => $value]);
        }
    }

    private function setUser(int $userId, array $changes): void
    {
        foreach ($this->t['users'] as &$user) {
            if ($user['id'] === $userId) {
                $user = array_merge($user, $changes);
            }
        }
        unset($user);
        $this->users[$userId] = array_merge($this->users[$userId], $changes);
    }
}
