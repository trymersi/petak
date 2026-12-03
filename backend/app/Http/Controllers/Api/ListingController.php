<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\AbuseReport;
use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Models\Parcel;
use App\Services\ParcelOverlaps;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ListingController extends Controller
{
    // ---------- Penjual ----------

    public function mine(Request $request)
    {
        $listings = $request->user()->listings()->with('parcel', 'photos')->latest()->get();

        return response()->json(['data' => $listings->map(fn ($l) => self::present($l, $request))]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(self::rules() + ['parcel_id' => 'required|string|size:26']);
        $parcel = Parcel::findOrFail($data['parcel_id']);
        if ($parcel->owner_id !== $request->user()->id) {
            throw new ApiException('not_found', 'Data tidak ditemukan.', 404);
        }
        if ($parcel->listings()->whereIn('status', Listing::ACTIVE)->exists()) {
            throw new ApiException('listing_exists', 'Petak ini sudah punya iklan aktif.', 409);
        }

        $listing = Listing::create(self::fill($data, $parcel) + [
            'parcel_id' => $parcel->id,
            'seller_id' => $request->user()->id,
            'slug' => Str::slug(Str::limit($data['title'], 80, '')).'-'.strtolower(Str::random(6)),
            'share_code' => self::shareCode(),
            'status' => 'draft',
        ]);
        Audit::log('listing.created', $listing);

        return response()->json(['data' => self::present($listing->fresh(), $request)], 201);
    }

    public function update(Request $request, Listing $listing)
    {
        $this->owner($request, $listing);
        if (! in_array($listing->status, ['draft', 'in_review', 'live'], true)) {
            throw new ApiException('listing_closed', 'Iklan yang sudah terjual atau diturunkan tidak bisa diubah.', 409);
        }
        $data = $request->validate(collect(self::rules())->map(fn ($r) => str_replace('required|', 'sometimes|', $r))->all());
        $listing->update(self::fill($data + $listing->only(array_keys(self::rules())), $listing->parcel));
        Audit::log('listing.updated', $listing, array_keys($data));

        return response()->json(['data' => self::present($listing->fresh(), $request)]);
    }

    /** Draf → Tayang (akun tepercaya) atau Ditinjau. docs/04 "Status dan transisi". */
    public function publish(Request $request, Listing $listing)
    {
        $this->owner($request, $listing);
        if (! in_array($listing->status, ['draft', 'expired'], true)) {
            throw new ApiException('listing_not_draft', 'Iklan ini sudah diterbitkan.', 409);
        }
        $user = $request->user();
        if (in_array($user->status, ['limited', 'banned'], true)) {
            throw new ApiException('account_limited', 'Akun Anda sedang dibatasi dan tidak bisa memasang iklan.', 403);
        }
        $active = $user->listings()->whereIn('status', ['in_review', 'live'])->count();
        if (! $user->hasRole('agent', 'admin') && $active >= config('petak.listing.max_active_seller')) {
            throw new ApiException('listing_quota', 'Iklan gratis maksimal '.config('petak.listing.max_active_seller').' yang aktif. Tandai terjual atau turunkan iklan lain dulu.', 409);
        }

        $trusted = $user->created_at->lte(now()->subDays(config('petak.listing.trusted_days')))
            && ! AbuseReport::whereIn('listing_id', $user->listings()->select('id'))->where('status', 'resolved')->exists()
            && ! ParcelOverlaps::needsReview($listing->parcel_id);
        $status = $trusted || $user->hasRole('admin') ? 'live' : 'in_review';

        $listing->update(['status' => $status] + ($status === 'live' ? self::liveDates() : []));
        if (! $user->hasRole('seller')) {
            $user->forceFill(['roles' => array_values(array_unique([...($user->roles ?? []), 'seller']))])->save();
        }
        Audit::log('listing.'.$status, $listing);

        return response()->json(['data' => self::present($listing->fresh(), $request)]);
    }

    public function markSold(Request $request, Listing $listing)
    {
        $this->owner($request, $listing);
        if ($listing->status !== 'live') {
            throw new ApiException('listing_not_live', 'Hanya iklan yang tayang yang bisa ditandai terjual.', 409);
        }
        $listing->update(['status' => 'sold']);
        Audit::log('listing.sold', $listing);

        return response()->json(['data' => self::present($listing->fresh(), $request)]);
    }

    public function destroy(Request $request, Listing $listing)
    {
        $this->owner($request, $listing);
        if (in_array($listing->status, ['sold', 'removed'], true)) {
            throw new ApiException('listing_closed', 'Iklan ini sudah ditutup.', 409);
        }
        $listing->update(['status' => 'removed', 'removed_reason' => 'Diturunkan penjual']);
        Audit::log('listing.removed', $listing, ['by' => 'seller']);

        return response()->noContent();
    }

    public function uploadPhoto(Request $request, Listing $listing)
    {
        $this->owner($request, $listing);
        $request->validate(['photo' => 'required|file|mimetypes:image/jpeg,image/png|max:25600']);
        if ($listing->photos()->count() >= config('petak.listing.max_photos')) {
            throw new ApiException('photo_limit', 'Maksimal '.config('petak.listing.max_photos').' foto per iklan.', 422);
        }

        $file = $request->file('photo');
        // Baca lokasi dan waktu dari EXIF sebelum gambar di-encode ulang (yang membuang semua metadata).
        $exif = $file->getMimeType() === 'image/jpeg' ? (@exif_read_data($file->getRealPath()) ?: []) : [];
        [$lat, $lon] = self::exifLatLon($exif);

        $img = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if (! $img) {
            throw new ApiException('photo_invalid', 'File bukan gambar yang bisa dibaca.', 422);
        }
        $img = self::orient($img, (int) ($exif['Orientation'] ?? 1));
        if (imagesx($img) > 1600) {
            $img = imagescale($img, 1600);
        }
        $path = "listings/{$listing->id}/".Str::ulid().'.jpg';
        ob_start();
        imagejpeg($img, null, 82);
        Storage::disk('public')->put($path, ob_get_clean());

        $inside = null;
        if ($lat !== null) {
            $inside = (bool) DB::scalar('SELECT ST_Intersects(geom, ST_SetSRID(ST_MakePoint(?, ?), 4326)) FROM parcels WHERE id = ?', [$lon, $lat, $listing->parcel_id]);
        }
        $photo = $listing->photos()->create([
            'id' => (string) Str::ulid(),
            'path' => $path,
            'position' => (int) $listing->photos()->max('position') + 1,
            'geom' => $lat !== null ? DB::raw(sprintf('ST_SetSRID(ST_MakePoint(%F, %F), 4326)', $lon, $lat)) : null,
            'inside_parcel' => $inside,
            'taken_at' => isset($exif['DateTimeOriginal']) ? date_create_from_format('Y:m:d H:i:s', $exif['DateTimeOriginal']) ?: null : null,
        ]);

        return response()->json(['data' => self::photo($photo)], 201);
    }

    public function deletePhoto(Request $request, Listing $listing, ListingPhoto $photo)
    {
        $this->owner($request, $listing);
        abort_unless($photo->listing_id === $listing->id, 404);
        Storage::disk('public')->delete($photo->path);
        $photo->delete();

        return response()->noContent();
    }

    // ---------- Publik ----------

    public function show(Request $request, string $slug)
    {
        $listing = Listing::where('slug', $slug)->orWhere('id', $slug)->firstOrFail();
        if (! $listing->isPublic() && $listing->seller_id !== $request->user()?->id && ! $request->user()?->hasRole('admin', 'moderator')) {
            throw new ApiException('not_found', 'Data tidak ditemukan.', 404);
        }

        return response()->json(['data' => self::present($listing, $request, full: true)]);
    }

    /** Nomor WhatsApp penjual hanya untuk pengguna yang sudah masuk (docs/04). Setiap permintaan dihitung sebagai klik WA. */
    public function contact(Request $request, Listing $listing)
    {
        if ($listing->status !== 'live') {
            throw new ApiException('listing_not_live', 'Iklan ini tidak lagi tayang.', 409);
        }
        $listing->increment('wa_clicks_count');
        $phone = ltrim($listing->seller->phone_e164, '+');
        $text = "Halo, saya tertarik dengan petak \"{$listing->title}\" di Petak: ".url('/p/'.$listing->share_code);

        return response()->json(['data' => ['phone' => '+'.$phone, 'wa_url' => "https://wa.me/$phone?text=".rawurlencode($text)]]);
    }

    public function report(Request $request, Listing $listing)
    {
        $data = $request->validate(['reason' => ['required', Rule::in(array_keys(AbuseReport::REASONS))], 'note' => 'nullable|string|max:1000']);
        if (AbuseReport::where('listing_id', $listing->id)->where('reporter_id', $request->user()->id)->where('status', 'open')->exists()) {
            throw new ApiException('already_reported', 'Anda sudah melaporkan iklan ini. Laporan sedang ditinjau.', 409);
        }
        $r = AbuseReport::create(['listing_id' => $listing->id, 'reporter_id' => $request->user()->id] + $data);
        Audit::log('report.created', $r);

        return response()->json(['data' => ['id' => $r->id, 'status' => 'open']], 201);
    }

    /** GET /map/listings?bbox=minLon,minLat,maxLon,maxLat&zoom=&land_use=&label=&min_ha=&max_ha=&max_price_ha= */
    public function map(Request $request)
    {
        $q = $request->validate([
            'bbox' => ['required', 'regex:/^-?[\d.]+,-?[\d.]+,-?[\d.]+,-?[\d.]+$/'],
            'zoom' => 'nullable|numeric|between:0,22',
            'land_use' => ['nullable', Rule::in(array_keys(Listing::LAND_USES))],
            'label' => 'nullable|in:green,yellow,red,none',
            'min_ha' => 'nullable|numeric|min:0',
            'max_ha' => 'nullable|numeric|min:0',
            'max_price_ha' => 'nullable|integer|min:0',
            'doc_type' => ['nullable', Rule::in(array_keys(Listing::DOC_TYPES))],
        ]);
        [$x1, $y1, $x2, $y2] = array_map('floatval', explode(',', $q['bbox']));
        // Toleransi penyederhanaan ±1 piksel layar pada zoom ini.
        $tol = 360 / (256 * 2 ** (float) ($q['zoom'] ?? 12));

        $where = ["l.status = 'live'", 'p.geom && ST_MakeEnvelope(?, ?, ?, ?, 4326)'];
        $bind = [$tol, $x1, $y1, $x2, $y2];
        foreach (['land_use' => 'l.land_use = ?', 'doc_type' => 'l.doc_type = ?', 'max_price_ha' => 'l.price_per_ha <= ?'] as $k => $sql) {
            if (isset($q[$k])) {
                $where[] = $sql;
                $bind[] = $q[$k];
            }
        }
        if (isset($q['min_ha'])) {
            $where[] = 'p.area_m2 >= ?';
            $bind[] = $q['min_ha'] * 10_000;
        }
        if (isset($q['max_ha'])) {
            $where[] = 'p.area_m2 <= ?';
            $bind[] = $q['max_ha'] * 10_000;
        }
        $label = $q['label'] ?? null;

        $rows = DB::select('
            SELECT l.id, l.slug, l.title, l.location_text, l.price_idr, l.price_per_ha, l.land_use, l.doc_type, l.published_at,
                   p.area_m2, p.verification_level, c.label,
                   ST_AsGeoJSON(ST_SimplifyPreserveTopology(p.geom, ?), 6) AS geom,
                   (SELECT path FROM listing_photos f WHERE f.listing_id = l.id ORDER BY position LIMIT 1) AS photo
            FROM listings l
            JOIN parcels p ON p.id = l.parcel_id
            LEFT JOIN LATERAL (SELECT label FROM risk_checks rc WHERE rc.parcel_id = p.id AND rc.status IN (\'done\',\'partial\')
                               ORDER BY finished_at DESC LIMIT 1) c ON true
            WHERE '.implode(' AND ', $where).'
            ORDER BY l.published_at DESC LIMIT 500', $bind);

        $features = collect($rows)
            ->filter(fn ($r) => ! $label || ($label === 'none' ? $r->label === null : $r->label === $label))
            ->map(fn ($r) => [
                'type' => 'Feature',
                'geometry' => json_decode($r->geom),
                'properties' => [
                    'id' => $r->id, 'slug' => $r->slug, 'title' => $r->title, 'location' => $r->location_text,
                    'price_idr' => (int) $r->price_idr, 'price_per_ha' => (int) $r->price_per_ha,
                    'area_ha' => round($r->area_m2 / 10_000, 2), 'land_use' => $r->land_use, 'doc_type' => $r->doc_type,
                    'label' => $r->label, 'verification_level' => (int) $r->verification_level,
                    'photo' => $r->photo ? Storage::disk('public')->url($r->photo) : null,
                ],
            ])->values();

        return response()->json(['type' => 'FeatureCollection', 'features' => $features]);
    }

    // ---------- Bantuan ----------

    private static function rules(): array
    {
        return [
            'title' => 'required|string|min:10|max:160',
            'description' => 'nullable|string|max:5000',
            'location_text' => 'required|string|max:120',
            'price_idr' => 'required|integer|min:1000000|max:1000000000000',
            'negotiable' => 'boolean',
            'land_use' => 'required|in:'.implode(',', array_keys(Listing::LAND_USES)),
            'plant_year' => 'nullable|integer|min:1950|max:'.now()->year,
            'trees_count' => 'nullable|integer|min:0|max:10000000',
            'yield_kg_month' => 'nullable|integer|min:0|max:100000000',
            'doc_type' => 'required|in:'.implode(',', array_keys(Listing::DOC_TYPES)),
            'road_access' => 'nullable|in:'.implode(',', array_keys(Listing::ROADS)),
        ];
    }

    private static function fill(array $data, Parcel $parcel): array
    {
        $out = collect($data)->only(array_keys(self::rules()))->all();
        if (isset($out['description'])) {
            $out['description'] = strip_tags($out['description']); // teks biasa, tanpa HTML
        }
        if (isset($out['price_idr'])) {
            $out['price_per_ha'] = (int) round($out['price_idr'] / max(0.01, $parcel->area_m2 / 10_000));
        }

        return $out;
    }

    public static function liveDates(): array
    {
        return ['published_at' => now(), 'expires_at' => now()->addDays(config('petak.listing.expire_days'))];
    }

    private static function shareCode(): string
    {
        do {
            $code = strtolower(Str::random(7));
        } while (Listing::where('share_code', $code)->exists());

        return $code;
    }

    private function owner(Request $request, Listing $listing): void
    {
        if ($listing->seller_id !== $request->user()->id) {
            throw new ApiException('not_found', 'Data tidak ditemukan.', 404);
        }
    }

    private static function exifLatLon(array $exif): array
    {
        if (empty($exif['GPSLatitude']) || empty($exif['GPSLongitude'])) {
            return [null, null];
        }
        $dms = fn ($v) => array_sum(array_map(fn ($part, $i) => (function ($p) {
            [$a, $b] = array_pad(explode('/', (string) $p), 2, 1);

            return $b ? $a / $b : 0;
        })($part) / (60 ** $i), $v, array_keys($v)));
        $lat = $dms($exif['GPSLatitude']) * (($exif['GPSLatitudeRef'] ?? 'N') === 'S' ? -1 : 1);
        $lon = $dms($exif['GPSLongitude']) * (($exif['GPSLongitudeRef'] ?? 'E') === 'W' ? -1 : 1);

        return abs($lat) <= 90 && abs($lon) <= 180 ? [$lat, $lon] : [null, null];
    }

    private static function orient(\GdImage $img, int $o): \GdImage
    {
        return match ($o) {
            3 => imagerotate($img, 180, 0),
            6 => imagerotate($img, -90, 0),
            8 => imagerotate($img, 90, 0),
            default => $img,
        };
    }

    private static function photo(ListingPhoto $p): array
    {
        return ['id' => $p->id, 'url' => $p->url(), 'inside_parcel' => $p->inside_parcel, 'taken_at' => $p->taken_at?->toIso8601ZuluString()];
    }

    public static function present(Listing $l, Request $request, bool $full = false): array
    {
        $check = $l->latestCheck();
        $parcel = $l->parcel;
        $isOwner = $request->user()?->id === $l->seller_id;

        $out = [
            'id' => $l->id,
            'slug' => $l->slug,
            'share_url' => url('/p/'.$l->share_code),
            'url' => url('/petak/'.$l->slug),
            'status' => $l->status,
            'title' => $l->title,
            'description' => $l->description,
            'location_text' => $l->location_text,
            'price_idr' => $l->price_idr,
            'price_per_ha' => $l->price_per_ha,
            'negotiable' => $l->negotiable,
            'land_use' => $l->land_use,
            'plant_year' => $l->plant_year,
            'trees_count' => $l->trees_count,
            'yield_kg_month' => $l->yield_kg_month,
            'doc_type' => $l->doc_type,
            'road_access' => $l->road_access,
            'parcel' => ['id' => $parcel->id, 'area_ha' => round($parcel->area_m2 / 10_000, 2), 'verification_level' => $parcel->verification_level],
            'check' => $check ? ['id' => $check->id, 'label' => $check->label, 'headline' => $check->headline, 'finished_at' => $check->finished_at?->toIso8601ZuluString()] : null,
            'photos' => $l->photos->map(fn ($p) => self::photo($p))->all(),
            'published_at' => $l->published_at?->toIso8601ZuluString(),
            'expires_at' => $l->expires_at?->toIso8601ZuluString(),
        ];
        if ($full) {
            $out['geometry'] = $parcel->geojson();
            $out['seller'] = ['name' => $l->seller->name ?: 'Penjual', 'since' => $l->seller->created_at?->toDateString()];
        }
        if ($isOwner) {
            $out['stats'] = ['views' => $l->views_count, 'wa_clicks' => $l->wa_clicks_count];
            $out['removed_reason'] = $l->removed_reason;
        }

        return $out;
    }
}
