<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class SharedLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function header(string $url): string
    {
        $html = $this->get($url)->assertOk()->getContent();

        $this->assertSame(1, preg_match('/<header\s[^>]*data-site-header.*?<\/header>/s', $html, $match));

        return $match[0];
    }

    public function test_signed_in_player_keeps_the_bell_and_account_menu_on_public_pages(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['/challenges', '/'] as $page) {
            $header = $this->header($page);

            $this->assertStringContainsString('aria-label="Notifications"', $header);
            $this->assertStringContainsString('Signed in as', $header);
            $this->assertStringContainsString('Log out', $header);
            $this->assertStringContainsString('Hall of Fame', $header);
            $this->assertStringNotContainsString('Get started', $header);
        }
    }

    public function test_guest_header_has_no_hall_of_fame_or_account_menu(): void
    {
        $header = $this->header('/challenges');

        $this->assertSame(1, substr_count($header, 'Get started'));
        $this->assertStringContainsString('Log in', $header);
        $this->assertStringContainsString('aria-current="page"', $header);
        $this->assertStringNotContainsString('Hall of Fame', $header);
        $this->assertStringNotContainsString('aria-label="Notifications', $header);
    }

    public function test_public_layout_has_share_tags_and_favicon(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('rel="canonical"', false)
            ->assertSee('property="og:image" content="'.url('images/og-default.png').'"', false)
            ->assertSee('favicon.svg', false);
    }

    public function test_missing_page_shows_the_brand_404(): void
    {
        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Back to home')
            ->assertSee('#B7FF00', false);
    }

    public function test_server_error_pages_render_without_the_database(): void
    {
        $connection = config('database.default');
        config([
            'database.default' => 'broken',
            'database.connections.broken' => ['driver' => 'sqlite', 'database' => storage_path('no-such/database.sqlite')],
        ]);

        try {
            // Prove the guard works: any query now throws.
            $this->assertThrows(fn () => User::count());

            foreach (['500', '503', '403', '419'] as $code) {
                $this->assertStringContainsString('Back to home', view("errors.$code")->render());
            }
        } finally {
            config(['database.default' => $connection]);
        }
    }

    public function test_login_inputs_use_the_input_class(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        foreach (['email', 'password'] as $id) {
            $this->assertMatchesRegularExpression('/<input[^>]*class="input [^"]*"[^>]*id="'.$id.'"/', $html);
        }
    }

    public function test_invalid_input_is_linked_to_its_error_message(): void
    {
        $html = $this->from('/login')
            ->followingRedirects()
            ->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])
            ->getContent();

        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="email-error"', $html);
        $this->assertStringContainsString('id="email-error"', $html);
    }

    public function test_price_formatting(): void
    {
        $price = fn (mixed $myr, mixed $usd): string => preg_replace('/\s+/', ' ', trim(strip_tags(
            Blade::render('<x-ui.price :myr="$myr" :usd="$usd" />', compact('myr', 'usd'))
        )));

        $this->assertSame('RM 79.90', $price('79.90', null));
        $this->assertSame('USD 19.99', $price(null, 19.99));
        $this->assertSame('RM 1,079.90 or USD 19.99', $price(1079.9, '19.99'));
        $this->assertSame('Free', $price(0, 0));
        $this->assertSame('Free', $price('0.00', null));
        $this->assertSame('', $price(null, null));
    }

    public function test_level_badge_makes_no_level_claim_for_other_names(): void
    {
        $badge = fn (string $name): string => trim(strip_tags(Blade::render(
            '<x-ui.level-badge :challenge="$challenge" />',
            ['challenge' => (object) ['name' => $name]]
        )));

        $this->assertStringContainsString('Beginner', $badge('Winter BEGINNER Forks'));
        $this->assertStringContainsString('Advanced', $badge('Advanced Endgames'));
        $this->assertStringContainsString('Challenge', $badge('Pin Mastery'));
    }
}
