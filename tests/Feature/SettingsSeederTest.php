<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\Settings;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_reseeding_leaves_existing_groups_untouched(): void
    {
        $this->seed(SettingsSeeder::class);

        Settings::set('smtp', ['driver' => 'smtp', 'host' => 'mail.example.test', 'password' => 'secret-pass']);
        Settings::set('stripe', ['enabled' => true, 'secret_key' => 'sk_test_example']);
        Settings::set('courier', ['provider' => 'easyparcel', 'api_key' => 'courier-key']);
        Settings::set('payments', ['sandbox_mode' => false]);
        Settings::set('hq_addresses', [['name' => 'Real HQ', 'is_default' => true]]);
        Settings::set('email_templates', ['welcome' => ['subject' => 'Custom subject']]);

        $before = Setting::orderBy('key')->pluck('value', 'key')->all();

        $this->seed(SettingsSeeder::class);

        $this->assertSame($before, Setting::orderBy('key')->pluck('value', 'key')->all());
        $this->assertSame('secret-pass', Settings::get('smtp.password'));
        $this->assertFalse(Settings::isPaymentSandbox());
    }

    public function test_reseeding_creates_missing_groups(): void
    {
        $this->seed(SettingsSeeder::class);

        Setting::where('key', 'seo')->delete();
        Settings::flush();

        $this->seed(SettingsSeeder::class);

        $this->assertDatabaseHas('settings', ['key' => 'seo']);
        $this->assertSame('index, follow', Settings::get('seo.robots'));
    }

    public function test_sandbox_mode_is_seeded_on_outside_production(): void
    {
        $this->seed(SettingsSeeder::class);

        $this->assertTrue(Settings::get('payments.sandbox_mode'));
    }

    public function test_sandbox_mode_is_seeded_off_in_production(): void
    {
        $originalEnv = $this->app['env'];

        try {
            $this->app['env'] = 'production';

            (new SettingsSeeder)->run();

            $this->assertFalse(Settings::get('payments.sandbox_mode'));
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
