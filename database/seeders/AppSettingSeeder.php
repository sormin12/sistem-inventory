<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use Illuminate\Database\Seeder;

class AppSettingSeeder extends Seeder
{
    /**
     * Seed default application settings from PRD Bab 2C, 2D, and 6.
     */
    public function run(): void
    {
        $settings = [
            ['key' => 'organization_name', 'value' => 'Sistem Inventory', 'group' => 'organization'],
            ['key' => 'organization_address', 'value' => '', 'group' => 'organization'],
            ['key' => 'organization_logo', 'value' => '', 'group' => 'organization'],
            ['key' => 'timezone', 'value' => 'Asia/Jakarta', 'group' => 'localization'],
            ['key' => 'date_format', 'value' => 'd/m/Y', 'group' => 'localization'],
            ['key' => 'currency_symbol', 'value' => 'Rp', 'group' => 'localization'],
            ['key' => 'allow_negative_stock', 'value' => '0', 'group' => 'inventory'],
            ['key' => 'inbound_number_format', 'value' => 'IN/{YYYY}{MM}/{SEQ}', 'group' => 'numbering'],
            ['key' => 'outbound_number_format', 'value' => 'OUT/{YYYY}{MM}/{SEQ}', 'group' => 'numbering'],
            ['key' => 'opname_number_format', 'value' => 'OPN/{YYYY}{MM}/{SEQ}', 'group' => 'numbering'],
            ['key' => 'transfer_number_format', 'value' => 'TRF/{YYYY}{MM}/{SEQ}', 'group' => 'numbering'],
            ['key' => 'backup_retention_days', 'value' => '30', 'group' => 'backup'],
        ];

        foreach ($settings as $setting) {
            AppSetting::query()->updateOrCreate(
                ['key' => $setting['key']],
                [
                    'value' => $setting['value'],
                    'group' => $setting['group'],
                ]
            );
        }
    }
}
