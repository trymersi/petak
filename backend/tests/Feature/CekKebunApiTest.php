<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CekKebunApiTest extends TestCase
{
    use RefreshDatabase;

    /** Petak ±60 ha di Pekanbaru (dalam wilayah layanan Riau). */
    private const PARCEL = ['type' => 'Polygon', 'coordinates' => [[[101.440, 0.480], [101.448, 0.480], [101.448, 0.474], [101.440, 0.474], [101.440, 0.480]]]];

    /**
     * Palsukan ArcGIS Kemenhut: setiap `export` dibalas PNG penuh satu warna sesuai layanan.
     *
     * @param  array<string, array{int,int,int}|null>  $colors  potongan nama layanan → RGB (null = transparan)
     */
    private function fakeKemenhut(array $colors, array $failing = []): void
    {
        Http::fake(function (Request $req) use ($colors, $failing) {
            foreach ($failing as $f) {
                if (str_contains($req->url(), $f)) {
                    return Http::response('down', 503);
                }
            }
            if (str_contains($req->url(), 'getSamples')) {
                return Http::response(['samples' => [['value' => '0.2'], ['value' => '0.5']]]);
            }
            if (str_contains($req->url(), '/MapServer/0')) {
                return Http::response(['name' => 'LAYER_UJI']);
            }
            parse_str(parse_url($req->url(), PHP_URL_QUERY), $q);
            [$w, $h] = array_map('intval', explode(',', $q['size']));
            $img = imagecreatetruecolor($w, $h);
            imagesavealpha($img, true);
            $rgb = null;
            foreach ($colors as $needle => $c) {
                if (str_contains($req->url(), $needle)) {
                    $rgb = $c;
                }
            }
            imagefill($img, 0, 0, $rgb ? imagecolorallocate($img, ...$rgb) : imagecolorallocatealpha($img, 0, 0, 0, 127));
            ob_start();
            imagepng($img);

            return Http::response(ob_get_clean(), 200, ['Content-Type' => 'image/png']);
        });
    }

    private function seedHotspot(float $lon, float $lat): void
    {
        DB::insert("INSERT INTO hotspots (geom, acquired_on, source) VALUES (ST_SetSRID(ST_MakePoint(?, ?), 4326), current_date - 30, 'uji')", [$lon, $lat]);
    }

    private function createParcel(User $user, array $geometry = self::PARCEL)
    {
        return $this->actingAs($user)->postJson('/api/v1/parcels', ['source' => 'drawn', 'geometry' => $geometry]);
    }

    public function test_fonnte_driver_sends_whatsapp_and_cancels_code_on_failure(): void
    {
        config(['petak.otp.driver' => 'fonnte', 'petak.otp.fonnte_token' => 'tok']);
        Http::fake(['api.fonnte.com/*' => Http::sequence()->push(['status' => true])->push(['status' => false, 'reason' => 'invalid'], 200)]);

        $this->postJson('/api/v1/auth/otp', ['phone' => '081234500001'])->assertOk();
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'tok') && $r['target'] === '6281234500001' && preg_match('/\*\d{6}\*/', $r['message']));

        $this->postJson('/api/v1/auth/otp', ['phone' => '081234500002'])->assertStatus(503)->assertJsonPath('error.code', 'otp_send_failed');
        $this->assertFalse(Cache::has('otp:+6281234500002'));
    }

    public function test_otp_request_stores_hashed_code_without_leaking_it(): void
    {
        $this->postJson('/api/v1/auth/otp', ['phone' => '0812-3456-7890'])->assertOk()
            ->assertJsonPath('data.phone', '+6281234567890')
            ->assertJsonMissingPath('data.debug_code'); // hanya muncul di APP_ENV=local

        $this->assertSame(64, strlen(cache('otp:+6281234567890')['hash']));
        $this->postJson('/api/v1/auth/otp', ['phone' => '12345'])->assertStatus(422)->assertJsonPath('error.code', 'phone_invalid');
    }

    public function test_otp_verify_creates_user_and_token(): void
    {
        cache()->put('otp:+6281234567890', ['hash' => hash('sha256', '123456'), 'attempts' => 0], 300);

        $token = $this->postJson('/api/v1/auth/verify', ['phone' => '081234567890', 'code' => '123456', 'name' => 'Pak Rahman'])
            ->assertOk()->assertJsonPath('data.user.phone', '+6281234567890')->json('data.token');

        $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.name', 'Pak Rahman');
        // Kode sekali pakai
        $this->postJson('/api/v1/auth/verify', ['phone' => '081234567890', 'code' => '123456'])->assertJsonPath('error.code', 'otp_expired');
    }

    public function test_web_login_uses_session_cookie_instead_of_token(): void
    {
        cache()->put('otp:+6281234567890', ['hash' => hash('sha256', '123456'), 'attempts' => 0], 300);
        $web = ['Origin' => config('app.url'), 'Referer' => config('app.url').'/cek'];

        $res = $this->withHeaders($web)->postJson('/api/v1/auth/verify', ['phone' => '081234567890', 'code' => '123456'])->assertOk();
        $this->assertArrayNotHasKey('token', $res->json('data'));
        $this->assertAuthenticated('web');

        $this->withHeaders($web)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.phone', '+6281234567890');
        $this->withHeaders($web)->postJson('/api/v1/auth/logout')->assertNoContent();
    }

    public function test_otp_locks_after_five_wrong_codes(): void
    {
        cache()->put('otp:+6281234567890', ['hash' => hash('sha256', '123456'), 'attempts' => 0], 300);
        foreach (range(1, 4) as $_) {
            $this->postJson('/api/v1/auth/verify', ['phone' => '081234567890', 'code' => '999999'])->assertJsonPath('error.code', 'otp_invalid');
        }
        $this->postJson('/api/v1/auth/verify', ['phone' => '081234567890', 'code' => '999999'])->assertStatus(429)->assertJsonPath('error.code', 'otp_locked');
    }

    public function test_create_parcel_computes_area(): void
    {
        $res = $this->createParcel(User::factory()->create())->assertCreated();

        $this->assertEqualsWithDelta(59.08, $res->json('data.area_ha'), 0.05);
        $this->assertSame('MultiPolygon', $res->json('data.geometry.type'));
    }

    public function test_housing_plot_is_accepted(): void
    {
        // kapling ±10 × 15 m di Panam, Pekanbaru
        $kapling = ['type' => 'Polygon', 'coordinates' => [[[101.39400, 0.46400], [101.39409, 0.46400], [101.39409, 0.463865], [101.39400, 0.463865], [101.39400, 0.46400]]]];
        $id = $this->createParcel(User::factory()->create(), $kapling)->assertCreated()->json('data.id');
        $this->assertEqualsWithDelta(150, \App\Models\Parcel::find($id)->area_m2, 5);
    }

    public function test_place_search_is_limited_to_coverage_and_cached(): void
    {
        Http::fake(['photon.komoot.io/*' => Http::response(['features' => [
            ['geometry' => ['coordinates' => [101.3995, 0.4802]], 'properties' => ['name' => 'Perumahan Villa Melati Permai', 'city' => 'Pekanbaru', 'state' => 'Riau', 'osm_value' => 'residential', 'extent' => [101.398, 0.481, 101.401, 0.479]]],
        ]])]);

        $this->getJson('/api/v1/geocode?q=villa melati')->assertOk()
            ->assertJsonPath('data.0.name', 'Perumahan Villa Melati Permai')
            ->assertJsonPath('data.0.area', 'Pekanbaru, Riau')
            ->assertJsonPath('data.0.lat', 0.4802);
        $this->getJson('/api/v1/geocode?q=Villa Melati'); // sama, beda huruf besar → dari cache
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'bbox=100'));
        $this->getJson('/api/v1/geocode?q=ab')->assertStatus(422);
    }

    public function test_parcel_validation_errors(): void
    {
        $u = User::factory()->create();
        $bowtie = ['type' => 'Polygon', 'coordinates' => [[[101.440, 0.480], [101.448, 0.474], [101.448, 0.480], [101.440, 0.474], [101.440, 0.480]]]];
        $jakarta = ['type' => 'Polygon', 'coordinates' => [[[106.80, -6.20], [106.81, -6.20], [106.81, -6.21], [106.80, -6.21], [106.80, -6.20]]]];
        $tiny = ['type' => 'Polygon', 'coordinates' => [[[101.440, 0.480], [101.44005, 0.480], [101.44005, 0.47995], [101.440, 0.47995], [101.440, 0.480]]]]; // ±30 m²

        $this->createParcel($u, $bowtie)->assertStatus(422)->assertJsonPath('error.code', 'parcel_self_intersection');
        $this->createParcel($u, $jakarta)->assertStatus(422)->assertJsonPath('error.code', 'parcel_outside_coverage');
        $this->createParcel($u, $tiny)->assertStatus(422)->assertJsonPath('error.code', 'parcel_too_small');
        $this->createParcel($u, ['type' => 'Point', 'coordinates' => [101.44, 0.48]])->assertJsonPath('error.code', 'parcel_not_polygon');
    }

    public function test_other_users_cannot_see_parcel_or_check(): void
    {
        $this->fakeKemenhut(['KWSHUTAN' => [255, 255, 255]]);
        $owner = User::factory()->create();
        $id = $this->createParcel($owner)->json('data.id');
        $checkId = $this->actingAs($owner)->postJson("/api/v1/parcels/$id/checks")->json('data.id');

        $other = User::factory()->create();
        $this->actingAs($other)->getJson("/api/v1/parcels/$id")->assertNotFound()->assertJsonPath('error.code', 'not_found');
        $this->actingAs($other)->postJson("/api/v1/parcels/$id/checks")->assertNotFound();
        $this->actingAs($other)->getJson("/api/v1/checks/$checkId")->assertNotFound();
    }

    public function test_check_green_on_apl_without_findings(): void
    {
        $this->fakeKemenhut(['KWSHUTAN' => [255, 255, 255]]); // APL, PIPPIB & deforestasi transparan
        $this->seedHotspot(101.50, 0.60); // jauh dari petak
        $u = User::factory()->create();
        $id = $this->createParcel($u)->json('data.id');

        $checkId = $this->actingAs($u)->postJson("/api/v1/parcels/$id/checks")->assertStatus(202)->json('data.id');

        $this->actingAs($u)->getJson("/api/v1/checks/$checkId")->assertOk()
            ->assertJsonPath('data.status', 'done')
            ->assertJsonPath('data.label', 'green')
            ->assertJsonPath('data.findings.0.layer', 'kawasan_hutan')
            ->assertJsonPath('data.findings.0.detail.classes_pct.apl', 100);
    }

    public function test_check_red_inside_conservation_area(): void
    {
        $this->fakeKemenhut(['KWSHUTAN' => [173, 63, 255]]);
        $this->seedHotspot(101.444, 0.477); // di dalam petak
        $u = User::factory()->create();
        $id = $this->createParcel($u)->json('data.id');
        $checkId = $this->actingAs($u)->postJson("/api/v1/parcels/$id/checks")->json('data.id');

        $data = $this->actingAs($u)->getJson("/api/v1/checks/$checkId")->json('data');
        $this->assertSame('red', $data['label']);
        $this->assertSame('100% petak masuk kawasan hutan.', $data['headline']);
        $this->assertSame(1, collect($data['findings'])->firstWhere('layer', 'titik_api')['detail']['inside']);
    }

    public function test_failed_source_marks_partial_and_never_green(): void
    {
        $this->fakeKemenhut(['KWSHUTAN' => [255, 255, 255]], failing: ['PIPPIB']);
        $this->seedHotspot(101.50, 0.60);
        $u = User::factory()->create();
        $id = $this->createParcel($u)->json('data.id');
        $checkId = $this->actingAs($u)->postJson("/api/v1/parcels/$id/checks")->json('data.id');

        $this->actingAs($u)->getJson("/api/v1/checks/$checkId")
            ->assertJsonPath('data.status', 'partial')
            ->assertJsonPath('data.label', 'yellow')
            ->assertJsonPath('data.findings.1.status', 'unavailable')
            ->assertJsonPath('data.findings.1.detail', null);
    }

    public function test_requires_login(): void
    {
        $this->getJson('/api/v1/parcels')->assertUnauthorized()->assertJsonPath('error.code', 'unauthenticated');
    }
}
