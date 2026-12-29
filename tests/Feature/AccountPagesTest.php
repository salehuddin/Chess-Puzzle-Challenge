<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\Enrollment;
use App\Models\Sticker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_pages_have_a_heading_and_title(): void
    {
        $pages = [
            '/login' => 'Log in',
            '/register' => 'Create account',
            '/forgot-password' => 'Reset your password',
            '/reset-password/token' => 'Choose a new password',
        ];

        foreach ($pages as $url => $heading) {
            $this->get($url)
                ->assertOk()
                ->assertSee("<title>{$heading} — Chess Puzzle Challenge</title>", false)
                ->assertSee('<h1', false);
        }

        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/verify-email')->assertOk()->assertSee('Verify your email');
        $this->actingAs($user)->get('/confirm-password')->assertOk()->assertSee('Confirm your password');
    }

    public function test_login_and_register_links_keep_redirect_to(): void
    {
        $query = ['redirect_to' => '/challenges/demo'];

        $this->get(route('login', $query))
            ->assertSee('href="'.e(route('register', $query)).'"', false)
            ->assertSee('name="redirect_to" value="/challenges/demo"', false);

        $this->get(route('register', $query))
            ->assertSee('href="'.e(route('login', $query)).'"', false)
            ->assertSee('name="redirect_to" value="/challenges/demo"', false);
    }

    public function test_shipping_address_form_can_be_saved(): void
    {
        $user = User::factory()->create();

        $html = $this->actingAs($user)->get('/profile')->assertOk()->getContent();

        // Submit exactly what the address form sends.
        preg_match_all('/<form[^>]*>.*?<\/form>/s', $html, $forms);
        $form = collect($forms[0])->first(fn (string $form) => str_contains($form, 'name="address_line1"'));
        preg_match_all('/<input[^>]*>/', $form, $inputs);

        $data = [];

        foreach ($inputs[0] as $input) {
            preg_match('/name="([^"]+)"/', $input, $name);
            preg_match('/value="([^"]*)"/', $input, $value);
            $data[$name[1]] = html_entity_decode($value[1] ?? '', ENT_QUOTES);
        }

        unset($data['_token'], $data['_method']);
        $data['address_line1'] = '1 Jalan Ampang';

        $this->patch('/profile', $data)->assertSessionHasNoErrors();

        $this->assertSame('1 Jalan Ampang', $user->refresh()->address_line1);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_a_stale_address_form_cannot_change_account_details(): void
    {
        $user = User::factory()->create(['name' => 'New Name', 'email' => 'new@example.com']);

        $this->actingAs($user)->patch('/profile', [
            '_form' => 'address',
            'name' => 'Old Name',
            'email' => 'old@example.com',
            'address_line1' => '2 Jalan Bukit',
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('new@example.com', $user->email);
        $this->assertSame('New Name', $user->name);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('2 Jalan Bukit', $user->address_line1);
    }

    public function test_public_profile_title_is_escaped_exactly_once(): void
    {
        foreach (['oconnor' => "Sean O'Brien & Co", 'hostile' => '"></title><script>alert(1)</script>'] as $username => $name) {
            User::factory()->create(['name' => $name, 'username' => $username, 'profile_is_public' => true]);
            $title = e($name.' — Chess Puzzle Challenge');

            $this->get('/u/'.$username)
                ->assertOk()
                ->assertSee("<title>{$title}</title>", false)
                ->assertSee('property="og:title" content="'.$title.'"', false)
                ->assertDontSee('<script>alert(1)', false)
                ->assertDontSee('&amp;#039;', false)
                ->assertDontSee('&amp;amp;', false);
        }
    }

    public function test_delete_account_dialog_has_an_accessible_name(): void
    {
        $this->actingAs(User::factory()->create())->get('/profile')
            ->assertSee('aria-labelledby="confirm-user-deletion-title"', false)
            ->assertSee('id="confirm-user-deletion-title"', false);
    }

    public function test_saved_appears_only_under_the_form_that_was_saved(): void
    {
        $user = User::factory()->create();
        $data = ['name' => $user->name, 'email' => $user->email];

        foreach (['profile' => $data, 'address' => ['_form' => 'address']] as $form => $payload) {
            $html = $this->actingAs($user)
                ->followingRedirects()
                ->patch('/profile', $payload)
                ->assertOk()
                ->getContent();

            $this->assertSame(1, substr_count($html, '>Saved.</p>'), "After saving the {$form} form");
            $this->assertSame($form === 'address', strpos($html, '>Saved.</p>') > strpos($html, 'Default shipping address'));
        }
    }

    public function test_named_error_bags_are_linked_to_their_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from('/profile')->followingRedirects()
            ->put('/password', ['current_password' => 'wrong', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertSee('aria-describedby="update_password_current_password-error"', false)
            ->assertSee('id="update_password_current_password-error"', false);

        $this->from('/profile')->followingRedirects()
            ->delete('/profile', ['password' => 'wrong'])
            ->assertSee('aria-describedby="delete_user_password-error"', false)
            ->assertSee('id="delete_user_password-error"', false);
    }

    public function test_public_profile_with_earned_items_and_without(): void
    {
        $user = User::factory()->create(['username' => 'collector', 'profile_is_public' => true]);

        $this->get('/u/collector')->assertOk()->assertSee('Nothing earned yet');

        $challenge = Challenge::factory()->create(['sticker_artwork' => 'artworks/stickers/thumb.png']);
        Sticker::factory()->create(['user_id' => $user->id, 'challenge_id' => $challenge->id, 'unlocked_at' => now()]);
        Enrollment::create(['user_id' => $user->id, 'challenge_id' => $challenge->id, 'status' => 'completed', 'completed_at' => now()]);

        $this->get('/u/collector')
            ->assertOk()
            ->assertSee('Earned stickers')
            ->assertSee('Completed challenges')
            ->assertSee('class="w-10 h-10 object-contain"', false)
            ->assertDontSee($user->email)
            ->assertDontSee('Nothing earned yet');
    }
}
