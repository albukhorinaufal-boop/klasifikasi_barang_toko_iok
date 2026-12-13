<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ClusteringResult;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\OwnerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string}>
     */
    public static function operationalRoutesProvider(): array
    {
        return [
            'dashboard' => ['dashboard'],
            'products index' => ['products.index'],
            'products create' => ['products.create'],
            'sales index' => ['sales.index'],
            'sales create' => ['sales.create'],
            'stock entries index' => ['stock-entries.index'],
            'stocks index' => ['stocks.index'],
            'imports index' => ['imports.index'],
        ];
    }

    #[DataProvider('operationalRoutesProvider')]
    public function test_admin_can_access_operational_routes(string $routeName): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route($routeName))
            ->assertOk();
    }

    #[DataProvider('operationalRoutesProvider')]
    public function test_owner_can_access_operational_routes(string $routeName): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get(route($routeName))
            ->assertOk();
    }

    public function test_owner_can_access_clustering_and_report_routes(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get(route('clustering.index'))
            ->assertOk();

        $this->actingAs($owner)
            ->get(route('clustering.check-period'))
            ->assertOk();

        $this->actingAs($owner)
            ->get(route('reports.index'))
            ->assertOk();
    }

    public function test_owner_can_validate_clustering_result(): void
    {
        $owner = User::factory()->owner()->create();
        $result = ClusteringResult::factory()->create(['is_valid' => null]);

        $this->actingAs($owner)
            ->patch(route('clustering.results.validate', $result), ['is_valid' => true])
            ->assertRedirect();

        $this->assertTrue($result->fresh()->is_valid);
    }

    public function test_admin_is_forbidden_from_clustering_and_report_routes(): void
    {
        $admin = User::factory()->admin()->create();
        $result = ClusteringResult::factory()->create(['is_valid' => null]);

        $this->actingAs($admin)
            ->get(route('clustering.index'))
            ->assertForbidden()
            ->assertSee('Akses Ditolak')
            ->assertSee('Kembali ke Dashboard');

        $this->actingAs($admin)
            ->getJson(route('clustering.check-period'))
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak memiliki izin untuk mengakses halaman ini.');

        $this->actingAs($admin)
            ->post(route('clustering.run'), [
                'start_date' => '01/01/2026',
                'end_date' => '31/01/2026',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('clustering.results.validate', $result), ['is_valid' => true])
            ->assertForbidden();

        $this->assertNull($result->fresh()->is_valid);

        $this->actingAs($admin)
            ->get(route('reports.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('reports.export'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_on_owner_routes(): void
    {
        $this->get(route('clustering.index'))->assertRedirect(route('login'));
        $this->get(route('reports.index'))->assertRedirect(route('login'));
    }

    public function test_navigation_and_dashboard_reflect_user_role(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->admin()->create();
        $lowStockProduct = Product::factory()->create(['stock' => 2, 'minimum_stock' => 5]);
        ClusteringResult::factory()->create(['product_id' => $lowStockProduct->id]);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pemilik Toko')
            ->assertSee($lowStockProduct->name)
            ->assertSee(route('clustering.index'))
            ->assertSee(route('reports.index'))
            ->assertSee('Kelompok Barang Terakhir');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Admin')
            ->assertSee($lowStockProduct->name)
            ->assertDontSee(route('clustering.index'))
            ->assertDontSee(route('reports.index'))
            ->assertDontSee('Kelompok Barang Terakhir');
    }

    public function test_admin_logging_in_after_visiting_owner_route_redirects_to_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'password' => 'SecretPass123!',
        ]);

        $this->get(route('clustering.index'))->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_owner_logging_in_after_visiting_owner_route_redirects_to_intended_url(): void
    {
        $owner = User::factory()->owner()->create([
            'password' => 'SecretPass123!',
        ]);

        $this->get(route('clustering.index'))->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => $owner->email,
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('clustering.index'));
    }

    public function test_owner_and_admin_seeders_assign_expected_roles(): void
    {
        $existingUser = User::factory()->owner()->create([
            'name' => 'Existing Owner',
            'email' => 'existing@example.test',
        ]);

        config()->set('auth.seed_accounts', [
            'owner' => [
                'name' => 'Test Owner',
                'email' => 'owner@example.test',
                'password' => 'SecretPass123!',
            ],
            'admins' => [
                [
                    'name' => 'Moved Admin',
                    'email' => $existingUser->email,
                    'password' => 'SecretPass123!',
                ],
                [
                    'name' => 'Second Admin',
                    'email' => 'admin2@example.test',
                    'password' => 'SecretPass123!',
                ],
            ],
        ]);

        $this->seed(OwnerSeeder::class);
        $this->seed(AdminSeeder::class);

        $owner = User::query()->where('email', 'owner@example.test')->first();
        $movedAdmin = User::query()->where('email', $existingUser->email)->first();
        $secondAdmin = User::query()->where('email', 'admin2@example.test')->first();

        $this->assertNotNull($owner);
        $this->assertSame(UserRole::Owner, $owner->role);

        $this->assertNotNull($movedAdmin);
        $this->assertSame(UserRole::Admin, $movedAdmin->role);
        $this->assertSame('Moved Admin', $movedAdmin->name);

        $this->assertNotNull($secondAdmin);
        $this->assertSame(UserRole::Admin, $secondAdmin->role);
    }
}
