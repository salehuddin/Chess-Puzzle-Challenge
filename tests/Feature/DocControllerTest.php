<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesSeeder::class);
    }

    private function actingAsStaff(string $role = 'super_admin'): static
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $this->actingAs($user);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/docs')->assertRedirectToRoute('login');
        $this->get('/docs/ROADMAP.md')->assertRedirectToRoute('login');
    }

    public function test_player_is_denied(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/docs')->assertForbidden();
        $this->get('/docs/ROADMAP.md')->assertForbidden();
    }

    public function test_every_staff_role_can_read_docs(): void
    {
        foreach (['super_admin', 'editor', 'fulfillment'] as $role) {
            $this->actingAsStaff($role)->get('/docs')->assertOk();
            $this->actingAsStaff($role)->get('/docs/ROADMAP.md')->assertOk();
        }
    }

    public function test_mockup_page_is_gone(): void
    {
        $this->get('/mockups/single-challenge')->assertNotFound();
    }

    public function test_docs_index_page_is_displayed(): void
    {
        $this->actingAsStaff()->get('/docs')->assertOk()->assertSee('Documentation');
    }

    public function test_docs_index_lists_project_guides(): void
    {
        $this->actingAsStaff()->get('/docs')->assertSee('Deployment Guide')->assertSee('Roadmap');
    }

    public function test_root_doc_page_is_displayed(): void
    {
        $this->actingAsStaff()->get('/docs/ROADMAP.md')
            ->assertOk()
            ->assertSee('Back to Documentation');
    }

    public function test_feature_doc_page_is_displayed(): void
    {
        $this->actingAsStaff()->get('/docs/features/auth/login')
            ->assertOk()
            ->assertSee('Login');
    }

    public function test_missing_doc_returns_404(): void
    {
        $this->actingAsStaff()->get('/docs/nonexistent-page')->assertNotFound();
    }

    public function test_path_traversal_is_prevented(): void
    {
        $this->actingAsStaff()->get('/docs/../../../etc/passwd')->assertNotFound();
    }

    public function test_docs_link_appears_in_marketing_nav(): void
    {
        $this->actingAsStaff()->get('/challenges')->assertSee('Docs');
    }
}
