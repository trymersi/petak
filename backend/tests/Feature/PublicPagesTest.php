<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    private function liveListing(): Listing
    {
        $u = User::factory()->create(['created_at' => now()->subDays(60), 'name' => 'Pak Budi']);
        $pid = $this->actingAs($u)->postJson('/api/v1/parcels', ['source' => 'drawn', 'geometry' => ['type' => 'Polygon', 'coordinates' => [[[101.44, 0.48], [101.446, 0.48], [101.446, 0.474], [101.44, 0.474], [101.44, 0.48]]]]])->json('data.id');
        $id = $this->actingAs($u)->postJson('/api/v1/listings', ['parcel_id' => $pid, 'title' => 'Kebun sawit <b>Tapung</b> 44 ha', 'location_text' => 'Tapung, Kampar', 'price_idr' => 2_200_000_000, 'land_use' => 'sawit', 'doc_type' => 'SHM'])->json('data.id');
        $this->actingAs($u)->postJson("/api/v1/listings/$id/publish")->assertJsonPath('data.status', 'live');
        auth()->forgetGuards();

        return Listing::find($id);
    }

    public function test_detail_page_has_og_meta_escapes_text_and_counts_views(): void
    {
        $l = $this->liveListing();
        $this->get('/petak/'.$l->slug)->assertOk()
            ->assertSee('og:image', false)
            ->assertSee(url('/og/'.$l->share_code.'.jpg'), false)
            ->assertSee('Rp2,2 M')
            ->assertDontSee('<b>Tapung</b>', false);
        $this->assertSame(1, $l->fresh()->views_count);
        $this->get('/p/'.$l->share_code)->assertRedirect('/petak/'.$l->slug);
    }

    public function test_draft_page_is_hidden(): void
    {
        $l = $this->liveListing();
        $l->update(['status' => 'draft']);
        $this->get('/petak/'.$l->slug)->assertNotFound();
        $this->get('/og/'.$l->share_code.'.jpg')->assertNotFound();
    }

    public function test_og_image_renders_without_imagery(): void
    {
        Http::fake(['*' => Http::response('', 500)]); // citra gagal → latar polos, tetap jadi gambar
        $l = $this->liveListing();
        $res = $this->get('/og/'.$l->share_code.'.jpg')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertSame([1200, 630], array_slice(getimagesizefromstring($res->getContent()), 0, 2));
    }

    public function test_sitemap_lists_live_listings_only(): void
    {
        $l = $this->liveListing();
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')->assertSee('/petak/'.$l->slug, false);
    }

    public function test_pages_render(): void
    {
        $this->liveListing();
        foreach (['/cari', '/akun', '/akun/iklan/baru', '/admin', '/cek'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
