<?php

namespace Database\Seeders;

use App\Enums\ShippingMethodType;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use Illuminate\Database\Seeder;

/**
 * Starter delivery zones (Lagos, rest of Nigeria, international). Rates are
 * placeholders for the store to adjust in Admin → Shipping. Safe to re-run.
 */
class ShippingSeeder extends Seeder
{
    public function run(): void
    {
        $zones = [
            [
                'name' => 'Lagos', 'sort_order' => 1, 'rules' => [['NG', 'Lagos']],
                'methods' => [
                    ['code' => 'lagos-express', 'name' => 'Lagos same/next-day delivery', 'type' => ShippingMethodType::LocalDelivery, 'delivery_estimate' => '1–2 business days', 'base_rate' => 2500, 'per_kg_rate' => 200, 'free_shipping_threshold' => 100000],
                    ['code' => 'lagos-pickup', 'name' => 'Store pickup', 'type' => ShippingMethodType::Pickup, 'delivery_estimate' => 'Ready within 24 hours', 'base_rate' => 0, 'per_kg_rate' => 0, 'free_shipping_threshold' => null, 'description' => 'Collect from our store. We will call you when it is ready.'],
                ],
            ],
            [
                'name' => 'Rest of Nigeria', 'sort_order' => 2, 'rules' => [['NG', null]],
                'methods' => [
                    ['code' => 'ng-standard', 'name' => 'Nationwide courier', 'type' => ShippingMethodType::FlatRate, 'delivery_estimate' => '3–5 business days', 'base_rate' => 4500, 'per_kg_rate' => 500, 'free_shipping_threshold' => 250000],
                ],
            ],
            [
                'name' => 'International', 'sort_order' => 3, 'rules' => [[null, null]],
                'methods' => [
                    ['code' => 'intl-express', 'name' => 'International express', 'type' => ShippingMethodType::FlatRate, 'delivery_estimate' => '5–10 business days', 'base_rate' => 35000, 'per_kg_rate' => 9000, 'free_shipping_threshold' => null, 'description' => 'Customs duties and import taxes are paid by the recipient.'],
                ],
            ],
        ];

        foreach ($zones as $data) {
            $zone = ShippingZone::firstOrCreate(['name' => $data['name']], ['is_active' => true, 'sort_order' => $data['sort_order']]);

            foreach ($data['rules'] as [$country, $region]) {
                $zone->rules()->firstOrCreate(['country_code' => $country, 'region' => $region]);
            }

            foreach ($data['methods'] as $index => $method) {
                ShippingMethod::firstOrCreate(['code' => $method['code']], $method + [
                    'shipping_zone_id' => $zone->id,
                    'description' => null,
                    'is_active' => true,
                    'sort_order' => $index,
                ]);
            }
        }
    }
}
