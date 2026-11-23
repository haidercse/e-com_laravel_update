<?php

namespace Database\Seeders;

use Database\Seeders\Support\DemoData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * php artisan migrate:fresh --seed
 *
 * 1. Reference data kept from the original install (languages, currencies,
 *    countries/states/cities, colours, translations, business settings).
 * 2. One consistent demo store from Support/DemoData, with images generated
 *    into public/uploads/all/seed.
 *
 * Demo logins (password for all: 123456):
 *   admin@example.com     admin          manager@example.com / accountant@example.com  staff
 *   seller@example.com    seller (Gadget Haat), also fashion@ / home@ / organic@example.com
 *   customer@example.com  customer with orders, wallet, cart, wishlist, tickets
 *   delivery@example.com  delivery boy
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Reference data.
        $this->call([
            LanguagesTableSeeder::class,
            CurrenciesTableSeeder::class,
            CountriesTableSeeder::class,
            StatesTableSeeder::class,
            CitiesTableSeeder::class,
            CityTranslationsTableSeeder::class,
            LocationsDemoSeeder::class,
            ColorsTableSeeder::class,
            TranslationsTableSeeder::class,
            AppTranslationsTableSeeder::class,
            BusinessSettingsTableSeeder::class,
        ]);

        // Demo store, in dependency order.
        $this->call([
            UploadsTableSeeder::class,
            UsersTableSeeder::class,
            RolesTableSeeder::class,
            RoleTranslationsTableSeeder::class,
            StaffTableSeeder::class,
            CustomersTableSeeder::class,
            AddressesTableSeeder::class,
            SellersTableSeeder::class,
            ShopsTableSeeder::class,
            PickupPointsTableSeeder::class,
            PickupPointTranslationsTableSeeder::class,

            CategoriesTableSeeder::class,
            CategoryTranslationsTableSeeder::class,
            HomeCategoriesTableSeeder::class,
            BrandsTableSeeder::class,
            BrandTranslationsTableSeeder::class,
            TaxesTableSeeder::class,
            AttributesTableSeeder::class,
            AttributeTranslationsTableSeeder::class,
            AttributeValuesTableSeeder::class,
            AttributeCategoryTableSeeder::class,

            ProductsTableSeeder::class,
            ProductStocksTableSeeder::class,
            ProductTranslationsTableSeeder::class,
            ProductTaxesTableSeeder::class,
            FlashDealsTableSeeder::class,
            FlashDealTranslationsTableSeeder::class,
            FlashDealProductsTableSeeder::class,
            CouponsTableSeeder::class,

            CombinedOrdersTableSeeder::class,
            OrdersTableSeeder::class,
            OrderDetailsTableSeeder::class,
            CouponUsagesTableSeeder::class,
            CommissionHistoriesTableSeeder::class,
            NotificationsTableSeeder::class,
            FirebaseNotificationsTableSeeder::class,
            ReviewsTableSeeder::class,

            WalletsTableSeeder::class,
            PaymentsTableSeeder::class,
            SellerWithdrawRequestsTableSeeder::class,
            WishlistsTableSeeder::class,
            CartsTableSeeder::class,
            SearchesTableSeeder::class,
            SubscribersTableSeeder::class,
            ConversationsTableSeeder::class,
            MessagesTableSeeder::class,
            TicketsTableSeeder::class,
            TicketRepliesTableSeeder::class,

            BlogCategoriesTableSeeder::class,
            BlogsTableSeeder::class,
            PagesTableSeeder::class,
            PageTranslationsTableSeeder::class,
            CustomerPackagesTableSeeder::class,
            CustomerPackageTranslationsTableSeeder::class,
            CustomerPackagePaymentsTableSeeder::class,
            CustomerProductsTableSeeder::class,
            CustomerProductTranslationsTableSeeder::class,
            SlidersTableSeeder::class,
            HomebannersTableSeeder::class,
            AddbannersTableSeeder::class,
            BusinessSettingsDemoSeeder::class,
        ]);

        // Left empty on purpose (see each seeder for the reason).
        $this->call([
            AddonsTableSeeder::class,
            PasswordResetsTableSeeder::class,
            PersonalAccessTokensTableSeeder::class,
            PaykuPaymentsTableSeeder::class,
            PaykuTransactionsTableSeeder::class,
            ProxypayPaymentsTableSeeder::class,
            TransactionsTableSeeder::class,
        ]);

        // Settings and product lists (today's deal, best sellers...) are cached.
        Cache::flush();

        $this->command?->info('Demo store ready. Every demo account uses the password ' . DemoData::PASSWORD . '.');
    }
}
