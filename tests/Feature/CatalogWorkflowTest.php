<?php

namespace Tests\Feature;

use App\Models\LicenseApplication;
use App\Models\Product;
use App\Models\ProductRestorationRequest;
use App\Models\User;
use App\Models\UserReport;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use RuntimeException;
use Tests\TestCase;

class CatalogWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_website_opens_at_login_for_guests(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke akunmu')
            ->assertSee('UMKM-KU')
            ->assertDontSee('Katalog TEFA')
            ->assertDontSee('catalog-nav-link');
    }

    public function test_https_proxy_generates_secure_asset_urls(): void
    {
        URL::forceScheme(null);

        $this->withServerVariables([
            'REMOTE_ADDR' => '10.0.0.5',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ])->get('/login')
            ->assertOk()
            ->assertSee('https://localhost:8000/build/assets/app-', false);
    }

    public function test_registration_page_does_not_show_the_catalog_navigation_item(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Buat akun UMKM-KU')
            ->assertDontSee('catalog-nav-link');
    }

    public function test_registration_page_can_reveal_password_confirmation(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('id="auth-password-confirmation"', false)
            ->assertSee('aria-controls="auth-password-confirmation"', false);
    }

    public function test_logout_invalidates_session_and_prevents_dashboard_from_being_cached(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertHeaderContains('Cache-Control', 'no-store');

        $this->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Anda berhasil keluar dari akun.');

        $this->assertGuest();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_catalog_only_shows_published_products(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $otherSeller = User::factory()->create(['role' => 'seller']);
        $unverifiedSeller = User::factory()->create(['role' => 'seller']);
        LicenseApplication::create([
            'user_id' => $seller->id,
            'business_name' => 'TEFA Bakery',
            'categories' => 'Makanan',
            'description' => 'Usaha bakery TEFA.',
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-2026-CATALOG',
        ]);
        Product::create([
            'user_id' => $seller->id,
            'name' => 'Roti TEFA',
            'category' => 'Makanan',
            'description' => 'Roti sourdough buatan siswa.',
            'availability' => 'Tersedia',
            'images' => [],
            'status' => 'published',
        ]);
        Product::create([
            'user_id' => $otherSeller->id,
            'name' => 'Produk tersembunyi',
            'category' => 'Lainnya',
            'description' => 'Tidak boleh terlihat publik.',
            'availability' => 'Tersedia',
            'images' => [],
            'status' => 'hidden',
        ]);
        $unverifiedProduct = Product::create([
            'user_id' => $unverifiedSeller->id,
            'name' => 'Produk penjual belum diverifikasi',
            'category' => 'Lainnya',
            'description' => 'Produk tanpa lisensi aktif.',
            'images' => [],
            'status' => 'published',
        ]);

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertDontSee('catalog-nav-link')
            ->assertSee('Roti TEFA')
            ->assertDontSee('Produk tersembunyi')
            ->assertDontSee('Produk penjual belum diverifikasi');

        $this->get(route('catalog.show', $unverifiedProduct))->assertNotFound();

        $this->actingAs(User::factory()->create(['role' => 'visitor']))
            ->post(route('products.report', $unverifiedProduct), [
                'reason' => 'Informasi tidak akurat',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('user_reports', ['product_id' => $unverifiedProduct->id]);
    }

    public function test_catalog_call_to_action_sends_visitors_to_license_application(): void
    {
        $visitor = User::factory()->create(['role' => 'visitor']);

        $this->actingAs($visitor)->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('href="'.route('licenses.index').'"', false);
    }

    public function test_visitor_must_receive_license_approval_before_publishing(): void
    {
        $visitor = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($visitor)->post(route('licenses.store'), [
            'business_name' => 'TEFA Bakery',
            'categories' => 'Makanan & Minuman',
            'phone' => '08123456789',
            'address' => 'Gedung praktik',
            'description' => 'Produk roti buatan siswa TEFA.',
        ])->assertRedirect(route('licenses.index'));

        $application = LicenseApplication::firstOrFail();
        $this->actingAs($visitor)->get(route('licenses.index'))
            ->assertOk()
            ->assertSee('Pengajuan sedang ditinjau.')
            ->assertSee('TEFA Bakery');

        $productData = [
            'store_name' => 'Toko TEFA Bakery',
            'name' => 'Roti Gandum',
            'category' => 'Makanan & Minuman',
            'description' => 'Roti gandum segar.',
            'availability' => 'Tersedia',
            'address' => 'Bengkel TEFA lantai 1',
        ];

        $this->actingAs($visitor)->post(route('products.store'), $productData)->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.licenses.approve', $application))
            ->assertRedirect();

        $visitor = $visitor->fresh();
        $this->assertSame('seller', $visitor->role);
        $this->assertNotEmpty($application->fresh()->license_number);

        $this->actingAs($visitor)
            ->post(route('products.store'), $productData)
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('products', ['name' => 'Roti Gandum', 'user_id' => $visitor->id, 'status' => 'published']);
    }

    public function test_visitor_with_an_approved_application_cannot_create_catalog_products(): void
    {
        $visitor = User::factory()->create(['role' => 'visitor']);
        LicenseApplication::create([
            'user_id' => $visitor->id,
            'business_name' => 'Usaha Belum Diverifikasi',
            'categories' => 'Kerajinan',
            'description' => 'Pengajuan belum mengubah peran akun.',
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-2026-VISITOR',
        ]);

        $this->actingAs($visitor)
            ->post(route('products.store'), [
                'name' => 'Produk Visitor',
                'category' => 'Kerajinan',
                'description' => 'Produk dari akun yang bukan penjual.',
                'availability' => 'Tersedia',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('products', ['name' => 'Produk Visitor']);

        $this->actingAs($visitor)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('data-user-panel-target="katalog-saya"', false)
            ->assertDontSee('action="'.route('products.store').'"', false);
    }

    public function test_license_application_has_a_separate_page_for_visitors_and_sellers(): void
    {
        $visitor = User::factory()->create();

        $this->get(route('licenses.index'))->assertRedirect(route('login'));

        $this->actingAs($visitor)->get(route('licenses.index'))
            ->assertOk()
            ->assertSee('Lisensi Pedagang TEFA')
            ->assertSee('Kirim permohonan lisensi')
            ->assertSee('data-location-button', false)
            ->assertSee('data-location-address', false)
            ->assertSee('Gunakan lokasi terkini');

        $this->actingAs($visitor)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('licenses.index').'"', false)
            ->assertDontSee('id="lisensi"', false)
            ->assertDontSee('action="'.route('licenses.store').'"', false);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('licenses.index'))
            ->assertForbidden();
    }

    public function test_non_admin_cannot_review_license_applications(): void
    {
        $applicant = User::factory()->create();
        $application = LicenseApplication::create([
            'user_id' => $applicant->id,
            'business_name' => 'Usaha TEFA',
            'categories' => 'Kerajinan',
            'description' => 'Produk kerajinan.',
            'status' => 'pending',
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('admin.licenses.approve', $application))
            ->assertForbidden();

        $this->assertSame('pending', $application->fresh()->status);
    }

    public function test_registration_always_creates_a_visitor_account(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Akun Baru',
            'email' => 'akun@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'akun@example.com', 'role' => 'visitor']);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Jelajahi produk TEFA')
            ->assertDontSee('nav-highlight')
            ->assertSee('Jelajahi katalog')
            ->assertSee('Ringkasan akun')
            ->assertSee('Ajukan lisensi')
            ->assertSee('Laporan saya')
            ->assertDontSee('Katalog saya')
            ->assertSee('class="visitor-menu-panel"', false)
            ->assertSee('Menu Pengunjung')
            ->assertDontSee('class="dashboard-sidebar', false)
            ->assertSee('data-user-panel-target="katalog"', false)
            ->assertSee('href="'.route('licenses.index').'"', false)
            ->assertSee('data-default-panel="katalog"', false)
            ->assertSee('id="katalog"', false)
            ->assertSee('id="ringkasan" class="panel-card" data-user-panel hidden', false)
            ->assertDontSee('id="lisensi"', false);
    }

    public function test_admin_and_visitor_dashboards_render_for_their_roles(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard admin')
            ->assertSee('Laporan pengguna')
            ->assertSee('<button class="tab-link active" type="button" role="tab" aria-selected="true" data-admin-tab="katalog-admin">Katalog</button>', false)
            ->assertSee('data-admin-tab="lisensi-admin"', false)
            ->assertSee('data-admin-tab="laporan-admin"', false)
            ->assertSee('data-admin-tab="pemulihan-admin"', false)
            ->assertSee('data-admin-tab="akun-admin"', false)
            ->assertSee('data-admin-tab="katalog-admin"', false)
            ->assertSee('data-admin-tab="aktivitas-admin"', false)
            ->assertSee('id="katalog-admin" class="panel-card admin-section" data-admin-panel>', false)
            ->assertSee('id="lisensi-admin" class="panel-card admin-section" data-admin-panel hidden', false);
    }

    public function test_admin_dashboard_has_ordered_sections_and_admin_can_log_in_with_env_credentials(): void
    {
        $staleAdmin = User::factory()->create([
            'name' => 'Admin lama',
            'email' => config('services.tefa_admin.email'),
            'password' => Hash::make('kata-sandi-lama'),
            'role' => 'visitor',
        ]);

        $this->seed(DatabaseSeeder::class);

        $admin = $staleAdmin->fresh();
        $this->assertSame('admin', $admin->role);
        $this->assertDatabaseMissing('users', ['email' => 'pedagang@tefa.local']);
        $this->assertDatabaseMissing('users', ['email' => 'pengunjung@tefa.local']);

        $this->post(route('login.store'), [
            'email' => config('services.tefa_admin.email'),
            'password' => config('services.tefa_admin.password'),
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_database_seeder_requires_admin_credentials(): void
    {
        config(['services.tefa_admin.password' => null]);

        $this->expectException(RuntimeException::class);

        $this->seed(DatabaseSeeder::class);
    }

    public function test_licensed_seller_dashboard_opens_on_product_catalog_not_license_verification(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        LicenseApplication::create([
            'user_id' => $seller->id,
            'business_name' => 'TEFA Bakery',
            'categories' => 'Makanan',
            'description' => 'Usaha bakery TEFA.',
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-2026-SELLER',
        ]);

        $this->actingAs($seller)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('nav-highlight')
            ->assertSee('data-default-panel="katalog-saya"', false)
            ->assertSee('id="katalog"', false)
            ->assertSee('id="ringkasan" class="panel-card" data-user-panel hidden', false)
            ->assertSee('id="katalog-saya" class="panel-card promotion-panel" data-user-panel="katalog-saya"', false)
            ->assertSee('data-user-panel-target="katalog-saya"', false)
            ->assertSee('Promosikan produk')
            ->assertSee('Jelajahi katalog')
            ->assertSee('Promosikan produk Anda')
            ->assertSee('Lisensi pedagang')
            ->assertSee('Riwayat laporan')
            ->assertSee('class="dashboard-sidebar seller-dashboard-sidebar"', false)
            ->assertDontSee('visitor-menu-panel', false)
            ->assertSee('Isi jika ingin menampilkan harga; kosongkan jika tidak ingin menampilkannya.')
            ->assertSee('name="price"', false)
            ->assertDontSee('name="price" required', false)
            ->assertDontSee('Status ketersediaan')
            ->assertDontSee('name="availability"', false)
            ->assertDontSee('availability-tag', false);

        $this->actingAs($seller)->get(route('licenses.index'))
            ->assertOk()
            ->assertSee('Lisensi aktif · TEFA-LIC-2026-SELLER')
            ->assertDontSee('action="'.route('licenses.store').'"', false);
    }

    public function test_user_dashboard_catalog_only_lists_published_products(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $visitor = User::factory()->create();
        LicenseApplication::create([
            'user_id' => $seller->id,
            'business_name' => 'TEFA Bakery',
            'categories' => 'Makanan',
            'description' => 'Usaha bakery TEFA.',
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-2026-DASHBOARD',
        ]);

        Product::create([
            'user_id' => $seller->id,
            'name' => 'Produk Katalog Aktif',
            'category' => 'Kerajinan',
            'description' => 'Produk yang sudah dipublikasikan.',
            'availability' => 'Tersedia',
            'images' => [],
            'status' => 'published',
        ]);
        $hiddenSeller = User::factory()->create(['role' => 'seller']);
        LicenseApplication::create([
            'user_id' => $hiddenSeller->id,
            'business_name' => 'TEFA Hidden',
            'categories' => 'Kerajinan',
            'description' => 'Usaha yang produknya disembunyikan.',
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-2026-HIDDEN',
        ]);
        Product::create([
            'user_id' => $hiddenSeller->id,
            'name' => 'Produk Katalog Tersembunyi',
            'category' => 'Kerajinan',
            'description' => 'Produk yang tidak boleh tampil.',
            'availability' => 'Tersedia',
            'images' => [],
            'status' => 'hidden',
        ]);

        $this->actingAs($visitor)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('catalog-nav-link')
            ->assertSee('Produk Katalog Aktif')
            ->assertDontSee('Produk Katalog Tersembunyi')
            ->assertSee('href="'.route('licenses.index').'"', false)
            ->assertDontSee('action="'.route('licenses.store').'"', false);
    }

    public function test_registered_user_can_sign_in(): void
    {
        $user = User::factory()->create(['password' => Hash::make('rahasia123')]);
        $this->withSession(['url.intended' => route('catalog.index')]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_licensed_seller_can_publish_a_product_with_photos(): void
    {
        Storage::fake('public');
        $seller = User::factory()->create(['role' => 'seller']);
        LicenseApplication::create([
            'user_id' => $seller->id,
            'business_name' => 'TEFA Bakery',
            'categories' => 'Makanan',
            'description' => 'Roti buatan TEFA.',
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-2026-ABC123',
        ]);

        $this->actingAs($seller)->post(route('products.store'), [
            'store_name' => 'Toko TEFA Bakery',
            'name' => 'Roti Gandum',
            'category' => 'Makanan',
            'description' => 'Roti gandum segar.',
            'address' => 'Bengkel TEFA lantai 1',
            'latitude' => '-6.2000000',
            'longitude' => '106.8166660',
            'phone' => '08123456789',
            'images' => [UploadedFile::fake()->image('roti.png')],
        ])->assertRedirect(route('dashboard'));

        $product = Product::where('name', 'Roti Gandum')->firstOrFail();
        $this->assertSame('Toko TEFA Bakery', $product->store_name);
        $this->assertSame('Bengkel TEFA lantai 1', $product->address);
        $this->assertSame('106.8166660', $product->longitude);
        $this->assertNull($product->phone);
        $product->update(['phone' => '08123456789']);
        $this->assertNull($product->price);
        $this->assertNull($product->price_unit);
        $this->assertCount(1, $product->images);
        Storage::disk('public')->assertExists($product->images[0]);
        Storage::disk('public')->delete($product->images[0]);

        $this->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('Kembali ke dashboard')
            ->assertSee('href="'.route('dashboard').'"', false)
            ->assertSee('Toko TEFA Bakery')
            ->assertSee('Bengkel TEFA lantai 1')
            ->assertSee('Buka lokasi di Google Maps')
            ->assertSee('query=-6.2000000%2C106.8166660', false)
            ->assertDontSee('08123456789')
            ->assertDontSee('wa.me')
            ->assertDontSee('Penjual TEFA berlisensi resmi · '.$seller->name)
            ->assertSee('Harga tidak dicantumkan')
            ->assertDontSee('availability-tag', false)
            ->assertDontSee('Tersedia');
        $this->actingAs(User::factory()->create(['role' => 'visitor']))->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('Kembali ke dashboard')
            ->assertSee('href="'.route('dashboard').'"', false);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('Kembali ke dashboard')
            ->assertSee('href="'.route('dashboard').'"', false);
        $this->get(route('catalog.index', ['q' => 'Toko TEFA Bakery']))
            ->assertOk()
            ->assertSee('Roti Gandum')
            ->assertDontSee('availability-tag', false)
            ->assertDontSee('Tersedia');

        $this->actingAs($seller)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Toko TEFA Bakery')
            ->assertSee('Produk Anda sudah dipromosikan');
    }

    public function test_verified_seller_can_edit_catalog_and_keep_current_photos(): void
    {
        Storage::fake('public');
        $seller = User::factory()->create(['role' => 'seller']);
        LicenseApplication::create([
            'user_id' => $seller->id,
            'business_name' => 'TEFA Bakery',
            'categories' => 'Makanan',
            'description' => 'Usaha bakery TEFA.',
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-2026-EDIT',
        ]);
        Storage::disk('public')->put('products/current.jpg', 'current photo');
        $product = Product::create([
            'user_id' => $seller->id,
            'store_name' => 'Toko Lama',
            'name' => 'Nama produk salah',
            'category' => 'Makanan',
            'description' => 'Deskripsi lama.',
            'price' => '1000',
            'price_unit' => 'pcs',
            'address' => 'Alamat lama',
            'images' => ['products/current.jpg'],
            'status' => 'published',
        ]);

        $this->actingAs($seller)->get(route('products.edit', $product))
            ->assertOk()
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertSee('Edit katalog produk')
            ->assertSee('value="Nama produk salah"', false)
            ->assertSee('Foto saat ini');

        $this->actingAs($seller)->put(route('products.update', $product), [
            'store_name' => 'Toko Baru',
            'name' => 'Nama produk sudah benar',
            'category' => 'Makanan & Minuman',
            'description' => 'Deskripsi yang sudah diperbaiki.',
            'price' => '2500',
            'price_unit' => 'kotak',
            'address' => 'Alamat baru',
        ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success', 'Perubahan katalog berhasil disimpan.');

        $product->refresh();
        $this->assertSame('Toko Baru', $product->store_name);
        $this->assertSame('Nama produk sudah benar', $product->name);
        $this->assertSame('Deskripsi yang sudah diperbaiki.', $product->description);
        $this->assertSame('2500.00', $product->price);
        $this->assertSame('Alamat baru', $product->address);
        $this->assertSame(['products/current.jpg'], $product->images);
        Storage::disk('public')->assertExists('products/current.jpg');

        $this->assertDatabaseHas('activity_entries', [
            'user_id' => $seller->id,
            'message' => 'Pedagang memperbarui katalog produk "Nama produk sudah benar".',
            'type' => 'info',
        ]);

        $this->actingAs($seller)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Edit katalog')
            ->assertSee('href="'.route('products.edit', $product).'"', false);
    }

    public function test_verified_seller_can_replace_catalog_photos(): void
    {
        Storage::fake('public');
        $seller = User::factory()->create(['role' => 'seller']);
        LicenseApplication::create([
            'user_id' => $seller->id,
            'business_name' => 'TEFA Bakery',
            'categories' => 'Makanan',
            'description' => 'Usaha bakery TEFA.',
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-2026-REPLACE',
        ]);
        Storage::disk('public')->put('products/old.jpg', 'old photo');
        $product = Product::create([
            'user_id' => $seller->id,
            'store_name' => 'Toko TEFA',
            'name' => 'Produk TEFA',
            'category' => 'Makanan',
            'description' => 'Produk TEFA.',
            'address' => 'Bengkel TEFA',
            'images' => ['products/old.jpg'],
            'status' => 'published',
        ]);

        $this->actingAs($seller)->put(route('products.update', $product), [
            'store_name' => 'Toko TEFA',
            'name' => 'Produk TEFA',
            'category' => 'Makanan',
            'description' => 'Produk TEFA.',
            'address' => 'Bengkel TEFA',
            'images' => [UploadedFile::fake()->image('new-photo.jpg')],
        ])->assertRedirect(route('dashboard'));

        $product->refresh();
        $this->assertCount(1, $product->images);
        $this->assertNotSame(['products/old.jpg'], $product->images);
        Storage::disk('public')->assertExists($product->images[0]);
        Storage::disk('public')->assertMissing('products/old.jpg');
    }

    public function test_seller_cannot_edit_another_sellers_catalog(): void
    {
        $owner = User::factory()->create(['role' => 'seller']);
        $otherSeller = User::factory()->create(['role' => 'seller']);
        foreach ([$owner, $otherSeller] as $seller) {
            LicenseApplication::create([
                'user_id' => $seller->id,
                'business_name' => 'Usaha TEFA',
                'categories' => 'Makanan',
                'description' => 'Usaha terverifikasi.',
                'status' => 'approved',
                'license_number' => 'TEFA-LIC-'.strtoupper(fake()->unique()->bothify('####??')),
            ]);
        }
        $product = Product::create([
            'user_id' => $owner->id,
            'store_name' => 'Toko Pemilik',
            'name' => 'Katalog milik pemilik',
            'category' => 'Makanan',
            'description' => 'Deskripsi produk.',
            'address' => 'Bengkel TEFA',
            'images' => [],
            'status' => 'published',
        ]);

        $this->actingAs($otherSeller)->get(route('products.edit', $product))->assertNotFound();
        $this->actingAs($otherSeller)->put(route('products.update', $product), [
            'store_name' => 'Toko lain',
            'name' => 'Nama diubah',
            'category' => 'Makanan',
            'description' => 'Perubahan tidak boleh tersimpan.',
            'address' => 'Alamat lain',
        ])->assertNotFound();

        $this->assertSame('Katalog milik pemilik', $product->fresh()->name);
    }

    public function test_seller_cannot_edit_catalog_while_restoration_request_is_pending(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        LicenseApplication::create([
            'user_id' => $seller->id,
            'business_name' => 'TEFA Bakery',
            'categories' => 'Makanan',
            'description' => 'Usaha bakery TEFA.',
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-2026-PENDING-EDIT',
        ]);
        $product = Product::create([
            'user_id' => $seller->id,
            'store_name' => 'Toko TEFA',
            'name' => 'Produk tersembunyi',
            'category' => 'Makanan',
            'description' => 'Menunggu pemulihan.',
            'address' => 'Bengkel TEFA',
            'images' => [],
            'status' => 'hidden',
        ]);
        ProductRestorationRequest::create([
            'product_id' => $product->id,
            'request_letter' => 'Saya sudah memperbaiki produk.',
            'restoration_terms' => 'Perbaiki deskripsi produk.',
            'status' => 'pending',
        ]);

        $this->actingAs($seller)->get(route('products.edit', $product))->assertStatus(422);
        $this->actingAs($seller)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Menunggu tinjauan admin')
            ->assertDontSee('href="'.route('products.edit', $product).'"', false);
    }

    public function test_verified_seller_cannot_publish_a_second_catalog(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        LicenseApplication::create([
            'user_id' => $seller->id,
            'business_name' => 'TEFA Bakery',
            'categories' => 'Makanan',
            'description' => 'Usaha bakery TEFA.',
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-2026-ONCE',
        ]);
        Product::create([
            'user_id' => $seller->id,
            'store_name' => 'Toko Lama',
            'name' => 'Produk Pertama',
            'category' => 'Makanan',
            'description' => 'Katalog pertama pedagang.',
            'availability' => 'Tersedia',
            'images' => [],
            'status' => 'hidden',
        ]);

        $this->actingAs($seller)->post(route('products.store'), [
            'store_name' => 'Toko Baru',
            'name' => 'Produk Kedua',
            'category' => 'Makanan',
            'description' => 'Katalog kedua yang tidak boleh dibuat.',
            'availability' => 'Tersedia',
            'address' => 'Bengkel TEFA',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('catalog');

        $this->assertDatabaseMissing('products', ['name' => 'Produk Kedua']);
    }

    public function test_verified_seller_must_provide_shop_name_and_place(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        LicenseApplication::create([
            'user_id' => $seller->id,
            'business_name' => 'TEFA Bakery',
            'categories' => 'Makanan',
            'description' => 'Usaha bakery TEFA.',
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-2026-REQUIRED',
        ]);

        $this->actingAs($seller)->post(route('products.store'), [
            'name' => 'Roti Gandum',
            'category' => 'Makanan',
            'description' => 'Roti gandum segar.',
            'availability' => 'Tersedia',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors(['store_name', 'address']);

        $this->assertDatabaseMissing('products', ['name' => 'Roti Gandum']);
    }

    public function test_admin_can_moderate_a_user_report_and_hide_the_product(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        LicenseApplication::create([
            'user_id' => $seller->id,
            'business_name' => 'TEFA Seller',
            'categories' => 'Lainnya',
            'description' => 'Penjual terverifikasi untuk uji moderasi.',
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-2026-REPORT',
        ]);
        $product = Product::create([
            'user_id' => $seller->id,
            'name' => 'Produk Bermasalah',
            'category' => 'Lainnya',
            'description' => 'Produk untuk uji moderasi.',
            'availability' => 'Tersedia',
            'images' => [],
            'status' => 'published',
        ]);
        $reporter = User::factory()->create(['role' => 'visitor']);

        $this->actingAs($reporter)->get(route('catalog.show', $product))
            ->assertOk()
            ->assertSee('<option>Produk ilegal atau berbahaya</option>', false);

        $this->actingAs($reporter)->post(route('products.report', $product), [
            'reason' => 'Produk ilegal atau berbahaya',
            'details' => 'Produk ini berpotensi membahayakan pengunjung.',
        ])->assertRedirect();

        $report = UserReport::firstOrFail();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->post(route('admin.reports.remove-product', $report))
            ->assertRedirect();

        $this->assertSame('hidden', $product->fresh()->status);
        $this->assertSame('reviewed', $report->fresh()->status);
        $this->get(route('catalog.index'))->assertDontSee('Produk Bermasalah');
    }

    public function test_admin_can_remove_a_product_directly_from_catalog_management(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        LicenseApplication::create([
            'user_id' => $seller->id,
            'business_name' => 'TEFA Seller',
            'categories' => 'Lainnya',
            'description' => 'Penjual terverifikasi untuk uji moderasi.',
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-2026-REMOVE',
        ]);
        $product = Product::create([
            'user_id' => $seller->id,
            'name' => 'Produk Tidak Aman',
            'category' => 'Lainnya',
            'description' => 'Produk yang perlu dihapus dari katalog publik.',
            'availability' => 'Tersedia',
            'images' => [],
            'status' => 'published',
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs(User::factory()->create(['role' => 'visitor']))
            ->post(route('admin.products.remove', $product))
            ->assertForbidden();

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Hapus dari katalog')
            ->assertSee('action="'.route('admin.products.remove', $product).'"', false);

        $this->actingAs($admin)
            ->post(route('admin.products.remove', $product))
            ->assertRedirect()
            ->assertSessionHas('success', 'Produk dihapus dari katalog publik.');

        $this->assertSame('hidden', $product->fresh()->status);
        $this->assertModelExists($product);
        $this->assertDatabaseHas('activity_entries', [
            'user_id' => $admin->id,
            'message' => 'Produk "Produk Tidak Aman" dihapus dari katalog publik oleh admin.',
            'type' => 'important',
        ]);
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Syarat untuk mengaktifkan kembali Produk Tidak Aman');

        $this->actingAs(User::factory()->create(['role' => 'visitor']))
            ->post(route('admin.products.restoration-terms', $product), [
                'restoration_terms' => 'Perbaiki informasi produk ini.',
            ])
            ->assertForbidden();

        $this->get(route('catalog.index'))->assertDontSee('Produk Tidak Aman');
    }

    public function test_seller_submits_restoration_request_and_admin_approval_restores_the_product(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        LicenseApplication::create([
            'user_id' => $seller->id,
            'business_name' => 'TEFA Bakery',
            'categories' => 'Makanan',
            'description' => 'Usaha bakery TEFA.',
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-2026-RESTORE',
        ]);
        $product = Product::create([
            'user_id' => $seller->id,
            'name' => 'Roti yang perlu diperbaiki',
            'category' => 'Makanan',
            'description' => 'Produk yang menunggu syarat admin.',
            'images' => [],
            'status' => 'hidden',
        ]);
        $admin = User::factory()->create(['role' => 'admin']);
        $terms = 'Cantumkan daftar bahan dan informasi alergi pada deskripsi produk.';

        $this->actingAs($seller)
            ->post(route('products.restoration-requests.store', $product), [
                'request_letter' => 'Saya sudah memperbarui informasi bahan dan alergi.',
            ])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->post(route('admin.products.restoration-terms', $product), ['restoration_terms' => ''])
            ->assertRedirect()
            ->assertSessionHasErrors('restoration_terms');

        $this->actingAs($admin)
            ->post(route('admin.products.restoration-terms', $product), ['restoration_terms' => $terms])
            ->assertRedirect()
            ->assertSessionHas('success', 'Syarat pemulihan berhasil dikirim kepada pedagang.');

        $product->refresh();
        $this->assertSame($admin->id, $product->restoration_terms_updated_by);
        $this->assertNotNull($product->restoration_terms_updated_at);

        $this->actingAs($seller)
            ->post(route('products.restoration-requests.store', $product), ['request_letter' => ''])
            ->assertRedirect()
            ->assertSessionHasErrors('request_letter');

        $this->actingAs($seller)
            ->post(route('products.restoration-requests.store', $product), [
                'request_letter' => 'Saya sudah memperbarui informasi bahan dan alergi.',
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success', 'Surat pengajuan pemulihan berhasil dikirim. Produk tetap tersembunyi sampai admin memutuskan.');

        $restorationRequest = ProductRestorationRequest::firstOrFail();
        $this->assertSame('pending', $restorationRequest->status);
        $this->assertSame($terms, $restorationRequest->restoration_terms);
        $this->assertSame('hidden', $product->fresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.products.restoration-terms', $product), ['restoration_terms' => 'Syarat berbeda.'])
            ->assertStatus(422);

        $this->assertSame($terms, $product->fresh()->restoration_terms);
        $this->assertDatabaseHas('activity_entries', [
            'user_id' => $seller->id,
            'message' => 'Pedagang mengajukan pemulihan katalog untuk produk "Roti yang perlu diperbaiki".',
            'type' => 'info',
        ]);

        $this->actingAs($seller)->get(route('dashboard'))
            ->assertOk()
            ->assertSee($terms)
            ->assertSee('Pengajuan terkirim.')
            ->assertDontSee('name="request_letter"', false);

        $this->get(route('catalog.index'))->assertDontSee('Roti yang perlu diperbaiki');

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-admin-tab="pemulihan-admin"', false)
            ->assertSee('Surat pengajuan pedagang')
            ->assertSee('Saya sudah memperbarui informasi bahan dan alergi.')
            ->assertSee('Tolak pemulihan katalog')
            ->assertSee('href="'.route('dashboard').'#pemulihan-admin"', false)
            ->assertSee('action="'.route('admin.restoration-requests.reject', $restorationRequest).'"', false);

        $this->actingAs($admin)
            ->post(route('admin.restoration-requests.approve', $restorationRequest), [
                'admin_note' => 'Perbaikan sudah sesuai.',
            ])
            ->assertRedirect(route('dashboard').'#katalog-admin')
            ->assertSessionHas('success', 'Pengajuan disetujui dan produk kembali ditayangkan.');

        $this->assertSame('published', $product->fresh()->status);
        $this->assertSame('approved', $restorationRequest->fresh()->status);
        $this->assertSame($admin->id, $restorationRequest->fresh()->reviewed_by);
        $this->assertSame('Perbaikan sudah sesuai.', $restorationRequest->fresh()->admin_note);
        $this->get(route('catalog.index'))->assertSee('Roti yang perlu diperbaiki');

        $this->actingAs($seller)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Roti yang perlu diperbaiki')
            ->assertSee('Tayang di katalog');

        $this->actingAs(User::factory()->create(['role' => 'visitor']))->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Roti yang perlu diperbaiki');

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Roti yang perlu diperbaiki')
            ->assertSee('Tayang');
    }

    public function test_rejected_restoration_request_keeps_product_hidden_and_seller_can_resubmit(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        LicenseApplication::create([
            'user_id' => $seller->id,
            'business_name' => 'TEFA Bakery',
            'categories' => 'Makanan',
            'description' => 'Usaha bakery TEFA.',
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-2026-REJECT',
        ]);
        $product = Product::create([
            'user_id' => $seller->id,
            'name' => 'Produk menunggu pemulihan',
            'category' => 'Makanan',
            'description' => 'Produk yang masih disembunyikan.',
            'images' => [],
            'status' => 'hidden',
            'restoration_terms' => 'Perbaiki deskripsi produk.',
        ]);
        $restorationRequest = ProductRestorationRequest::create([
            'product_id' => $product->id,
            'request_letter' => 'Saya sudah memperbaiki deskripsi.',
            'restoration_terms' => $product->restoration_terms,
            'status' => 'pending',
        ]);

        $this->actingAs($seller)
            ->post(route('products.restoration-requests.store', $product), ['request_letter' => 'Pengajuan kedua'])
            ->assertStatus(422);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('admin.restoration-requests.reject', $restorationRequest), [])
            ->assertRedirect()
            ->assertSessionHasErrors('admin_note');

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('admin.restoration-requests.reject', $restorationRequest), [
                'admin_note' => 'Mohon lengkapi bukti perbaikan.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Pengajuan pemulihan ditolak. Produk tetap tersembunyi.');

        $this->assertSame('hidden', $product->fresh()->status);
        $this->assertSame('rejected', $restorationRequest->fresh()->status);
        $this->assertSame('Mohon lengkapi bukti perbaikan.', $restorationRequest->fresh()->admin_note);

        $this->actingAs(User::factory()->create(['role' => 'visitor']))
            ->post(route('products.restoration-requests.store', $product), ['request_letter' => 'Surat pemulihan'])
            ->assertForbidden();

        $this->actingAs($seller)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pengajuan sebelumnya ditolak.')
            ->assertSee('Mohon lengkapi bukti perbaikan.')
            ->assertSee('name="request_letter"', false);

        $this->actingAs($seller)
            ->post(route('products.restoration-requests.store', $product), [
                'request_letter' => 'Saya sudah melengkapi bukti perbaikan.',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertSame(2, ProductRestorationRequest::where('product_id', $product->id)->count());
    }

    public function test_only_the_verified_product_owner_can_request_restoration_and_only_admin_can_decide(): void
    {
        $owner = User::factory()->create(['role' => 'seller']);
        LicenseApplication::create([
            'user_id' => $owner->id,
            'business_name' => 'TEFA Owner',
            'categories' => 'Makanan',
            'description' => 'Pemilik produk.',
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-2026-OWNER',
        ]);
        $otherSeller = User::factory()->create(['role' => 'seller']);
        LicenseApplication::create([
            'user_id' => $otherSeller->id,
            'business_name' => 'TEFA Other',
            'categories' => 'Makanan',
            'description' => 'Pedagang lain.',
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-2026-OTHER',
        ]);
        $product = Product::create([
            'user_id' => $owner->id,
            'name' => 'Produk milik pemilik',
            'category' => 'Makanan',
            'description' => 'Produk yang disembunyikan.',
            'images' => [],
            'status' => 'hidden',
            'restoration_terms' => 'Perbaiki informasi produk.',
        ]);

        $this->actingAs($otherSeller)
            ->post(route('products.restoration-requests.store', $product), ['request_letter' => 'Mohon pulihkan produk saya.'])
            ->assertNotFound();

        $this->assertDatabaseCount('product_restoration_requests', 0);

        $restorationRequest = ProductRestorationRequest::create([
            'product_id' => $product->id,
            'request_letter' => 'Surat pemulihan.',
            'restoration_terms' => $product->restoration_terms,
            'status' => 'pending',
        ]);

        $this->actingAs($owner)
            ->post(route('admin.restoration-requests.approve', $restorationRequest))
            ->assertForbidden();

        $this->assertSame('pending', $restorationRequest->fresh()->status);
        $this->assertSame('hidden', $product->fresh()->status);
    }

    public function test_admin_revoking_a_license_hides_products_and_removes_public_access(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $license = LicenseApplication::create([
            'user_id' => $seller->id,
            'business_name' => 'TEFA Bakery',
            'categories' => 'Makanan',
            'description' => 'Usaha bakery TEFA.',
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-2026-REVOKE',
        ]);
        $product = Product::create([
            'user_id' => $seller->id,
            'name' => 'Produk lisensi dicabut',
            'category' => 'Makanan',
            'description' => 'Produk tidak boleh lagi terlihat.',
            'images' => [],
            'status' => 'published',
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.licenses.revoke', $license))
            ->assertRedirect()
            ->assertSessionHas('success', 'Lisensi dicabut dan katalog pedagang dinonaktifkan.');

        $this->assertSame('revoked', $license->fresh()->status);
        $this->assertSame('visitor', $seller->fresh()->role);
        $this->assertSame('hidden', $product->fresh()->status);

        $this->actingAs(User::factory()->create(['role' => 'visitor']))
            ->get(route('catalog.show', $product))
            ->assertNotFound();
    }
}
