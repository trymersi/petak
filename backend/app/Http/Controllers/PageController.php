<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Services\ReportPdf;
use App\Services\StaticMap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Halaman publik iklan: detail (SEO), link pendek, gambar pratinjau Open Graph, PDF laporan publik. */
class PageController extends Controller
{
    public function listing(Request $request, string $slug)
    {
        $listing = Listing::with('photos', 'parcel', 'seller')->where('slug', $slug)->firstOrFail();
        $viewer = $request->user();
        $canSee = $listing->isPublic() || $viewer?->id === $listing->seller_id || $viewer?->hasRole('admin', 'moderator');
        abort_unless($canSee, 404);

        if ($listing->status === 'live' && $viewer?->id !== $listing->seller_id) {
            // ponytail: dihitung per muat halaman; dedup per pengunjung kalau angka ini dipakai untuk penagihan
            Listing::whereKey($listing->id)->increment('views_count');
        }

        return view('petak', [
            'l' => $listing,
            'check' => $listing->latestCheck(),
            'geometry' => $listing->parcel->geojson(),
            'isOwner' => $viewer?->id === $listing->seller_id,
        ]);
    }

    public function share(string $code)
    {
        $listing = Listing::where('share_code', $code)->firstOrFail();

        return redirect('/petak/'.$listing->slug, 301);
    }

    /** Gambar 1200×630 untuk WhatsApp/Facebook: petak di atas citra satelit + harga, luas, label. Di-cache per versi iklan. */
    public function og(string $code, StaticMap $map)
    {
        $listing = Listing::with('parcel')->where('share_code', $code)->firstOrFail();
        abort_unless($listing->isPublic(), 404);
        $check = $listing->latestCheck();
        $path = "og/v3-{$listing->id}-".$listing->updated_at->timestamp.'-'.($check?->id ?? 'none').'.jpg';
        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            $geom = json_decode(DB::scalar('SELECT ST_AsGeoJSON(geom, 6) FROM parcels WHERE id = ?', [$listing->parcel_id]), true);
            $img = $map->render($geom['coordinates'], $check?->label, 1200, 630, bottomPad: 150);
            $this->ogCaption($img, $listing, $check?->label);
            ob_start();
            imagejpeg($img, null, 84);
            $disk->put($path, ob_get_clean());
        }

        return response($disk->get($path), 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'public, max-age=86400']);
    }

    public function publicPdf(string $slug, ReportPdf $pdf)
    {
        $listing = Listing::where('slug', $slug)->firstOrFail();
        abort_unless($listing->isPublic(), 404);
        $check = $listing->latestCheck();
        abort_unless($check, 404);

        return $pdf->make($check)->download('cek-lokasi-'.$listing->slug.'.pdf');
    }

    private function ogCaption(\GdImage $img, Listing $l, ?string $label): void
    {
        $bold = resource_path('fonts/Inter-Bold.ttf');
        $med = resource_path('fonts/Inter-Medium.ttf');
        $w = imagesx($img);
        $h = imagesy($img);

        imagefilledrectangle($img, 0, $h - 150, $w, $h, imagecolorallocatealpha($img, 17, 24, 39, 25));
        $white = imagecolorallocate($img, 255, 255, 255);
        $grey = imagecolorallocate($img, 209, 213, 219);
        imagettftext($img, 40, 0, 48, $h - 82, $white, $bold, self::rupiah($l->price_idr));
        imagettftext($img, 22, 0, 48, $h - 40, $grey, $med, sprintf('%s · %s · %s', self::unitPrice($l), self::area($l->parcel->area_m2), mb_strimwidth($l->location_text, 0, 40, '…')));

        // Chip label di kanan bawah
        [$text, $bg, $fg] = match ($label) {
            'green' => ['Risiko rendah', [220, 252, 231], [21, 128, 61]],
            'yellow' => ['Perlu dicek', [254, 249, 195], [133, 77, 14]],
            'red' => ['Risiko tinggi', [254, 226, 226], [185, 28, 28]],
            default => ['Belum dicek', [243, 244, 246], [75, 85, 99]],
        };
        $box = imagettfbbox(22, 0, $bold, $text);
        $tw = $box[2] - $box[0];
        $x = $w - 48 - $tw - 44;
        $y = $h - 108;
        imagefilledrectangle($img, $x + 22, $y, $x + $tw + 22, $y + 52, imagecolorallocate($img, ...$bg));
        imagefilledellipse($img, $x + 22, $y + 26, 52, 52, imagecolorallocate($img, ...$bg));
        imagefilledellipse($img, $x + $tw + 22, $y + 26, 52, 52, imagecolorallocate($img, ...$bg));
        imagettftext($img, 22, 0, $x + 22, $y + 36, imagecolorallocate($img, ...$fg), $bold, $text);

        imagettftext($img, 20, 0, $w - 140, 52, $white, $bold, 'Petak');
    }

    /** 450 m² untuk kapling, 1,25 ha untuk kebun. */
    public static function area(float $m2): string
    {
        return $m2 < 10_000 ? number_format($m2, 0, ',', '.').' m²' : number_format($m2 / 10_000, 2, ',', '.').' ha';
    }

    /** Harga satuan: per m² untuk petak di bawah 1 ha (kapling), per ha untuk kebun. */
    public static function unitPrice(Listing $l): string
    {
        $m2 = $l->parcel->area_m2;

        return $m2 < 10_000 ? self::rupiah((int) round($l->price_idr / max(1, $m2))).'/m²' : self::rupiah($l->price_per_ha).'/ha';
    }

    public static function rupiah(int $n): string
    {
        return match (true) {
            $n >= 1_000_000_000 => 'Rp'.rtrim(rtrim(number_format($n / 1e9, 2, ',', '.'), '0'), ',').' M',
            $n >= 1_000_000 => 'Rp'.rtrim(rtrim(number_format($n / 1e6, 1, ',', '.'), '0'), ',').' jt',
            default => 'Rp'.number_format($n, 0, ',', '.'),
        };
    }
}
