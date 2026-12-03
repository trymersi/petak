<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ListingApiTest extends TestCase
{
    use RefreshDatabase;

    private static function box(float $x, float $y, float $s = 0.006): array
    {
        return ['type' => 'Polygon', 'coordinates' => [[[$x, $y], [$x + $s, $y], [$x + $s, $y - $s], [$x, $y - $s], [$x, $y]]]];
    }

    private function parcel(User $u, ?array $g = null): string
    {
        return $this->actingAs($u)->postJson('/api/v1/parcels', ['source' => 'drawn', 'geometry' => $g ?? self::box(101.44, 0.48)])->assertCreated()->json('data.id');
    }

    private function listing(User $u, ?string $parcelId = null, array $extra = []): array
    {
        return $this->actingAs($u)->postJson('/api/v1/listings', [
            'parcel_id' => $parcelId ?? $this->parcel($u),
            'title' => 'Kebun sawit produktif 44 ha',
            'location_text' => 'Tapung, Kampar',
            'price_idr' => 2_200_000_000,
            'land_use' => 'sawit',
            'doc_type' => 'SHM',
            'plant_year' => 2015,
        ] + $extra)->assertCreated()->json('data');
    }

    private function trusted(): User
    {
        return User::factory()->create(['created_at' => now()->subDays(60)]);
    }

    public function test_create_listing_computes_price_per_ha(): void
    {
        $l = $this->listing($this->trusted());

        $this->assertSame('draft', $l['status']);
        $this->assertEqualsWithDelta(2_200_000_000 / 44.3, $l['price_per_ha'], 1_000_000);
        $this->assertStringContainsString('/p/', $l['share_url']);
    }

    public function test_new_account_goes_to_review_and_trusted_account_goes_live(): void
    {
        $new = User::factory()->create();
        $l = $this->listing($new);
        $this->actingAs($new)->postJson("/api/v1/listings/{$l['id']}/publish")->assertOk()->assertJsonPath('data.status', 'in_review');

        $old = $this->trusted();
        $l2 = $this->listing($old, $this->parcel($old, self::box(101.30, 0.60)));
        $this->actingAs($old)->postJson("/api/v1/listings/{$l2['id']}/publish")->assertOk()->assertJsonPath('data.status', 'live');
        $this->assertContains('seller', $old->fresh()->roles);
    }

    public function test_draft_is_private_live_is_public(): void
    {
        $u = $this->trusted();
        $l = $this->listing($u);
        auth()->forgetGuards();
        $this->getJson("/api/v1/listings/{$l['slug']}")->assertNotFound();

        $this->actingAs($u)->postJson("/api/v1/listings/{$l['id']}/publish");
        auth()->forgetGuards();
        $this->getJson("/api/v1/listings/{$l['slug']}")->assertOk()
            ->assertJsonPath('data.geometry.type', 'MultiPolygon')
            ->assertJsonMissingPath('data.stats'); // statistik hanya untuk pemilik
    }

    public function test_free_quota_is_three_active_listings(): void
    {
        $u = $this->trusted();
        foreach ([0.60, 0.70, 0.80] as $y) {
            $l = $this->listing($u, $this->parcel($u, self::box(101.30, $y)));
            $this->actingAs($u)->postJson("/api/v1/listings/{$l['id']}/publish")->assertOk();
        }
        $l = $this->listing($u, $this->parcel($u, self::box(101.30, 0.90)));
        $this->actingAs($u)->postJson("/api/v1/listings/{$l['id']}/publish")->assertStatus(409)->assertJsonPath('error.code', 'listing_quota');
    }

    public function test_one_active_listing_per_parcel(): void
    {
        $u = $this->trusted();
        $pid = $this->parcel($u);
        $this->listing($u, $pid);
        $this->actingAs($u)->postJson('/api/v1/listings', ['parcel_id' => $pid, 'title' => 'Iklan kedua petak sama', 'location_text' => 'x', 'price_idr' => 5_000_000, 'land_use' => 'sawit', 'doc_type' => 'SHM'])
            ->assertStatus(409)->assertJsonPath('error.code', 'listing_exists');
    }

    public function test_cannot_list_someone_elses_parcel(): void
    {
        $pid = $this->parcel($this->trusted());
        $this->actingAs($this->trusted())->postJson('/api/v1/listings', ['parcel_id' => $pid, 'title' => 'Bukan petak saya ya', 'location_text' => 'x', 'price_idr' => 5_000_000, 'land_use' => 'sawit', 'doc_type' => 'SHM'])
            ->assertNotFound();
    }

    public function test_overlapping_parcel_of_other_owner_forces_review(): void
    {
        $a = $this->trusted();
        $this->parcel($a, self::box(101.44, 0.48));
        $b = $this->trusted();
        $pid = $this->actingAs($b)->postJson('/api/v1/parcels', ['source' => 'drawn', 'geometry' => self::box(101.442, 0.478)])
            ->assertCreated()->assertJsonPath('data.overlaps.0.overlap_pct', fn ($p) => $p > 20)->json('data.id');

        $l = $this->listing($b, $pid);
        $this->actingAs($b)->postJson("/api/v1/listings/{$l['id']}/publish")->assertJsonPath('data.status', 'in_review');
    }

    public function test_map_search_returns_live_listings_in_bbox_with_filters(): void
    {
        $u = $this->trusted();
        $l = $this->listing($u);
        $this->actingAs($u)->postJson("/api/v1/listings/{$l['id']}/publish");
        auth()->forgetGuards();

        $this->getJson('/api/v1/map/listings?bbox=101.3,0.4,101.6,0.6&zoom=12')->assertOk()
            ->assertJsonPath('type', 'FeatureCollection')
            ->assertJsonPath('features.0.properties.slug', $l['slug'])
            ->assertJsonPath('features.0.properties.label', null);
        $this->getJson('/api/v1/map/listings?bbox=101.3,0.4,101.6,0.6&land_use=karet')->assertJsonCount(0, 'features');
        $this->getJson('/api/v1/map/listings?bbox=101.3,0.4,101.6,0.6&min_ha=100')->assertJsonCount(0, 'features');
        $this->getJson('/api/v1/map/listings?bbox=102.0,1.0,102.1,1.1')->assertJsonCount(0, 'features');
        $this->getJson('/api/v1/map/listings?bbox=bukan')->assertStatus(422);
    }

    public function test_contact_requires_login_and_counts_clicks(): void
    {
        $u = $this->trusted();
        $l = $this->listing($u);
        $this->actingAs($u)->postJson("/api/v1/listings/{$l['id']}/publish");
        auth()->forgetGuards();

        $this->postJson("/api/v1/listings/{$l['id']}/contact")->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson("/api/v1/listings/{$l['id']}/contact")->assertOk()
            ->assertJsonPath('data.wa_url', fn ($url) => str_starts_with($url, 'https://wa.me/'.ltrim($u->phone_e164, '+')));
        $this->assertSame(1, Listing::find($l['id'])->wa_clicks_count);
    }

    public function test_sold_and_remove_flow(): void
    {
        $u = $this->trusted();
        $l = $this->listing($u);
        $this->actingAs($u)->postJson("/api/v1/listings/{$l['id']}/sold")->assertStatus(409); // draf belum bisa terjual
        $this->actingAs($u)->postJson("/api/v1/listings/{$l['id']}/publish");
        $this->actingAs($u)->postJson("/api/v1/listings/{$l['id']}/sold")->assertJsonPath('data.status', 'sold');
        $this->actingAs($u)->patchJson("/api/v1/listings/{$l['id']}", ['price_idr' => 1_000_000_000])->assertStatus(409);
        $this->actingAs($u)->deleteJson("/api/v1/listings/{$l['id']}")->assertStatus(409);
    }

    public function test_photo_upload_reencodes_and_flags_missing_gps(): void
    {
        Storage::fake('public');
        $u = $this->trusted();
        $l = $this->listing($u);

        $p = $this->actingAs($u)->post("/api/v1/listings/{$l['id']}/photos", ['photo' => UploadedFile::fake()->image('kebun.jpg', 2400, 1800)], ['Accept' => 'application/json'])
            ->assertCreated()->json('data');
        $this->assertNull($p['inside_parcel']); // tanpa GPS
        $stored = Storage::disk('public')->files("listings/{$l['id']}");
        $this->assertCount(1, $stored);
        $this->assertSame(1600, getimagesizefromstring(Storage::disk('public')->get($stored[0]))[0]);

        $this->actingAs($u)->post("/api/v1/listings/{$l['id']}/photos", ['photo' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertStatus(422);
    }

    public function test_moderation_flow_and_permissions(): void
    {
        $seller = User::factory()->create();
        $l = $this->listing($seller);
        $this->actingAs($seller)->postJson("/api/v1/listings/{$l['id']}/publish");

        $this->actingAs($seller)->getJson('/api/v1/admin/queue')->assertForbidden();

        $mod = User::factory()->create(['roles' => ['buyer', 'moderator']]);
        $this->actingAs($mod)->getJson('/api/v1/admin/queue')->assertOk()->assertJsonPath('data.in_review.0.id', $l['id']);
        $this->actingAs($mod)->postJson("/api/v1/admin/listings/{$l['id']}/approve")->assertJsonPath('data.status', 'live');
        $this->assertNotNull(Listing::find($l['id'])->expires_at);

        // Laporan dari pembeli → moderator turunkan iklan → moderator tidak boleh blokir akun
        $buyer = User::factory()->create();
        $rid = $this->actingAs($buyer)->postJson("/api/v1/listings/{$l['id']}/report", ['reason' => 'penipuan'])->assertCreated()->json('data.id');
        $this->actingAs($buyer)->postJson("/api/v1/listings/{$l['id']}/report", ['reason' => 'penipuan'])->assertStatus(409);
        $this->actingAs($mod)->postJson("/api/v1/admin/listings/{$l['id']}/remove", ['reason' => 'Penjual bukan pemilik'])->assertOk();
        $this->actingAs($mod)->postJson("/api/v1/admin/reports/$rid", ['status' => 'resolved'])->assertOk();
        $this->actingAs($mod)->postJson("/api/v1/admin/users/{$seller->id}/status", ['status' => 'banned'])->assertForbidden();

        $admin = User::factory()->create(['roles' => ['admin']]);
        $this->actingAs($admin)->postJson("/api/v1/admin/users/{$seller->id}/status", ['status' => 'banned'])->assertOk();
        $this->actingAs($seller->fresh())->getJson('/api/v1/me')->assertForbidden()->assertJsonPath('error.code', 'account_banned');
    }

    public function test_expire_command(): void
    {
        $u = $this->trusted();
        $l = $this->listing($u);
        $this->actingAs($u)->postJson("/api/v1/listings/{$l['id']}/publish");
        Listing::whereKey($l['id'])->update(['expires_at' => now()->subDay()]);

        $this->artisan('listings:expire')->assertSuccessful();
        $this->assertSame('expired', Listing::find($l['id'])->status);
        // Penjual bisa menayangkan ulang
        $this->actingAs($u)->postJson("/api/v1/listings/{$l['id']}/publish")->assertJsonPath('data.status', 'live');
    }
}
