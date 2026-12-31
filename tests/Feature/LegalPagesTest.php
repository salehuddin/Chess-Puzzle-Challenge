<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\Settings;
use App\Support\Legal;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Whatever the local .env holds, start from nothing filled in.
        config(['legal' => ['published' => false]]);
    }

    public function test_unpublished_pages_are_hidden_from_the_public_and_drafts_for_staff(): void
    {
        $this->assertNoLinks();

        foreach (array_keys(Legal::PAGES) as $page) {
            $this->get("/{$page}")->assertNotFound();
        }

        $this->actingAs(User::factory()->create());

        foreach (array_keys(Legal::PAGES) as $page) {
            $this->get("/{$page}")->assertNotFound();
        }

        $this->seed(RolesSeeder::class);
        $staff = User::factory()->create();
        $staff->assignRole('editor');

        foreach (array_keys(Legal::PAGES) as $page) {
            $this->actingAs($staff)->get("/{$page}")->assertOk()
                ->assertSee('Draft, not public')
                ->assertSee('[TO FILL IN: Business name]');
        }

        $this->actingAs($staff)->get('/refund')
            ->assertSee('Optional, will be left out if empty: Business registration number, Phone number.')
            ->assertDontSee('Please confirm');
        $this->actingAs($staff)->get('/terms')
            ->assertSee('Please confirm')
            ->assertSee('the terms are governed by the law of Malaysia');
    }

    public function test_the_approved_rules_are_the_defaults_shown_to_staff_and_hidden_from_guests(): void
    {
        // Only the values the code ships with, plus the publish switch.
        $defaults = require config_path('legal.php');
        config(['legal' => ['published' => true] + $defaults]);

        foreach (['business_name', 'address', 'contact_email', 'effective_date', 'hosting_location'] as $key) {
            config(["legal.{$key}" => null]);
        }

        foreach (array_keys(Legal::PAGES) as $page) {
            $this->get("/{$page}")->assertNotFound();
        }

        $this->seed(RolesSeeder::class);
        $staff = User::factory()->create();
        $staff->assignRole('fulfillment');
        $this->actingAs($staff);

        $this->get('/refund')->assertOk()
            ->assertSee('full refund within 7 days of paying, as long as no puzzle')
            ->assertSee('This does not limit the rights the law gives buyers.')
            ->assertSee('we replace it free while stock lasts')
            ->assertSee('within 7 working days of your request')
            ->assertDontSee('[TO FILL IN: Refund window]')
            ->assertDontSee('TO DECIDE');
        $this->get('/terms')->assertSee('You must be at least 13');
        $this->get('/privacy')
            ->assertSee('removed within 30 days of you asking us by email')
            ->assertSee('lang="ms"', false)
            ->assertSee('href="#ms"', false)
            ->assertSee('Dasar Privasi')
            ->assertSee('sekurang-kurangnya 13 tahun')
            ->assertSee('dalam tempoh 30 hari');
    }

    public function test_placeholders_and_a_bad_email_count_as_missing(): void
    {
        $cases = [
            'business_name' => ['TBD', 'todo', 'Acme [to fill in]', '[TO DECIDE: x]'],
            'address' => ['Todo', 'tbd'],
            'contact_email' => ['hello', 'a@b', 'TBD'],
        ];

        foreach ($cases as $field => $values) {
            foreach ($values as $value) {
                $this->fill();
                config(["legal.{$field}" => $value]);

                $this->assertFalse(Legal::isPublic('contact'), "{$field}: {$value}");
                $this->get('/contact')->assertNotFound();
            }
        }

        $this->fill();
        config(['legal.phone' => 'TBD']);
        $this->get('/contact')->assertOk()->assertDontSee('TBD')->assertDontSee('Phone');
    }

    public function test_the_privacy_page_stays_hidden_without_its_malay_sentences(): void
    {
        foreach (['minimum_age_ms', 'data_retention_ms'] as $field) {
            $this->fill();
            config(["legal.{$field}" => null]);

            $this->get('/privacy')->assertNotFound();
            $this->get('/terms')->assertOk();
        }
    }

    public function test_published_and_complete_pages_are_public_marked_nowhere_and_linked(): void
    {
        $this->fill();

        foreach (array_keys(Legal::PAGES) as $page) {
            $this->get("/{$page}")->assertOk()
                ->assertSee('Example Trading')
                ->assertDontSee('[TO ')
                ->assertDontSee('Draft, not public');
        }

        $footer = $this->get(route('challenges.index'))->assertOk();
        $register = $this->get(route('register'))->assertOk();

        foreach (['privacy', 'terms', 'refund', 'contact'] as $page) {
            $footer->assertSee(route("legal.{$page}"), false);
        }

        $register->assertSee(route('legal.terms'), false)->assertSee(route('legal.privacy'), false);

        Settings::set('payments', ['sandbox_mode' => true]);
        $player = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $player->id, 'status' => 'pending', 'total_amount' => 10]);

        $this->actingAs($player)->get(route('checkout.show', $order))->assertOk()
            ->assertSee(route('legal.terms'), false)->assertSee(route('legal.refund'), false);
    }

    public function test_optional_details_are_left_out_when_empty(): void
    {
        $this->fill();

        $this->get('/contact')->assertOk()->assertDontSee('Registration number')->assertDontSee('Phone');
    }

    public function test_published_without_a_required_detail_stays_hidden(): void
    {
        foreach (['business_name', 'address', 'contact_email'] as $field) {
            $this->fill();
            config(["legal.{$field}" => '  ']);

            foreach (array_keys(Legal::PAGES) as $page) {
                $this->get("/{$page}")->assertNotFound();
            }

            $this->assertNoLinks();
        }
    }

    public function test_an_open_mark_hides_only_the_pages_that_would_show_it(): void
    {
        $this->fill();
        config(['legal.refund_window' => null]);

        $this->get('/refund')->assertNotFound();
        $this->get('/terms')->assertOk()->assertDontSee(route('legal.refund'), false)->assertDontSee('[TO ');
        $this->get(route('challenges.index'))
            ->assertSee(route('legal.terms'), false)
            ->assertDontSee(route('legal.refund'), false);
    }

    public function test_every_page_names_every_value_it_shows(): void
    {
        foreach (array_keys(Legal::PAGES) as $page) {
            foreach (array_keys(Legal::FIELDS) as $field) {
                $this->fill();
                config(["legal.{$field}" => null]);

                if (Legal::isPublic($page)) {
                    $this->get("/{$page}")->assertOk()->assertDontSee('[TO ');
                }
            }
        }
    }

    public function test_the_text_follows_whether_payments_are_open(): void
    {
        $this->fill();

        Settings::set('payments', ['sandbox_mode' => false]);
        $this->get('/terms')->assertSee('Online payment is not open yet');

        Settings::set('payments', ['sandbox_mode' => true]);
        $this->get('/terms')->assertDontSee('Online payment is not open yet');
    }

    private function assertNoLinks(): void
    {
        $pages = [
            $this->get(route('challenges.index')),
            $this->get(route('register')),
        ];

        foreach ($pages as $response) {
            foreach (array_keys(Legal::PAGES) as $page) {
                $response->assertDontSee('href="'.route("legal.{$page}").'"', false);
            }
        }
    }

    /**
     * Everything a public page needs; registration number and phone stay empty.
     */
    private function fill(): void
    {
        $values = ['published' => true, 'business_name' => 'Example Trading'];

        foreach (array_keys(Legal::FIELDS) as $field) {
            $values[$field] ??= "Filled {$field}.";
        }

        $values['contact_email'] = 'hello@example.test';

        unset($values['registration_number'], $values['phone']);

        config(['legal' => $values]);
    }
}
