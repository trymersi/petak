<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\AbuseReport;
use App\Models\Listing;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Moderasi: moderator dan admin. Blokir akun hanya admin (docs/04 "Peran dan hak akses"). */
class AdminController extends Controller
{
    public function queue(Request $request)
    {
        $this->staff($request);

        $review = Listing::with('seller', 'parcel')->where('status', 'in_review')->oldest('updated_at')->limit(100)->get();
        $reports = AbuseReport::with('listing')->where('status', 'open')->oldest()->limit(100)->get();
        $overlaps = DB::select(<<<'SQL'
            SELECT o.parcel_a, o.parcel_b, o.overlap_pct, o.detected_at,
                   la.slug AS listing_a, lb.slug AS listing_b
            FROM parcel_overlaps o
            LEFT JOIN listings la ON la.parcel_id = o.parcel_a AND la.status IN ('in_review','live')
            LEFT JOIN listings lb ON lb.parcel_id = o.parcel_b AND lb.status IN ('in_review','live')
            WHERE o.status = 'open' AND o.overlap_pct > 20
            ORDER BY o.detected_at LIMIT 100
            SQL);

        return response()->json(['data' => [
            'in_review' => $review->map(fn ($l) => ListingController::present($l, $request) + [
                'seller' => ['id' => $l->seller->id, 'name' => $l->seller->name, 'phone' => $l->seller->phone_e164, 'since' => $l->seller->created_at?->toDateString(), 'status' => $l->seller->status],
            ]),
            'reports' => $reports->map(fn ($r) => [
                'id' => $r->id, 'reason' => $r->reason, 'reason_text' => AbuseReport::REASONS[$r->reason] ?? $r->reason, 'note' => $r->note,
                'created_at' => $r->created_at?->toIso8601ZuluString(),
                'listing' => ['id' => $r->listing->id, 'slug' => $r->listing->slug, 'title' => $r->listing->title, 'status' => $r->listing->status, 'seller_id' => $r->listing->seller_id],
            ]),
            'overlaps' => $overlaps,
            'counts' => [
                'live' => Listing::where('status', 'live')->count(),
                'users' => User::count(),
                'checks_today' => DB::table('risk_checks')->where('created_at', '>=', today())->count(),
            ],
        ]]);
    }

    public function approve(Request $request, Listing $listing)
    {
        $this->staff($request);
        if ($listing->status !== 'in_review') {
            throw new ApiException('listing_not_in_review', 'Iklan ini tidak sedang ditinjau.', 409);
        }
        $listing->update(['status' => 'live'] + ListingController::liveDates());
        Audit::log('listing.approved', $listing);

        return response()->json(['data' => ['status' => 'live']]);
    }

    /** Moderator bisa menurunkan iklan dari status apa pun. */
    public function remove(Request $request, Listing $listing)
    {
        $this->staff($request);
        $data = $request->validate(['reason' => 'required|string|max:500']);
        $listing->update(['status' => 'removed', 'removed_reason' => $data['reason']]);
        Audit::log('listing.removed', $listing, ['by' => 'moderator', 'reason' => $data['reason']]);

        return response()->json(['data' => ['status' => 'removed']]);
    }

    public function resolveReport(Request $request, AbuseReport $report)
    {
        $this->staff($request);
        $data = $request->validate(['status' => 'required|in:resolved,rejected']);
        $report->update(['status' => $data['status'], 'handled_by' => $request->user()->id]);
        Audit::log('report.'.$data['status'], $report);

        return response()->json(['data' => ['status' => $data['status']]]);
    }

    public function resolveOverlap(Request $request)
    {
        $this->staff($request);
        $data = $request->validate(['parcel_a' => 'required|string', 'parcel_b' => 'required|string', 'status' => 'required|in:benign,actioned']);
        DB::table('parcel_overlaps')->where(['parcel_a' => $data['parcel_a'], 'parcel_b' => $data['parcel_b']])->update(['status' => $data['status']]);
        Audit::log('overlap.'.$data['status'], null, $data);

        return response()->json(['data' => ['status' => $data['status']]]);
    }

    public function setUserStatus(Request $request, User $user)
    {
        $this->staff($request);
        $data = $request->validate(['status' => 'required|in:active,limited,banned']);
        if ($data['status'] === 'banned' && ! $request->user()->hasRole('admin')) {
            throw new ApiException('forbidden', 'Hanya admin yang bisa memblokir akun.', 403);
        }
        $user->forceFill(['status' => $data['status']])->save();
        if ($data['status'] === 'banned') {
            $user->tokens()->delete();
            Listing::where('seller_id', $user->id)->whereIn('status', Listing::ACTIVE)->update(['status' => 'removed', 'removed_reason' => 'Akun diblokir']);
        }
        Audit::log('user.'.$data['status'], $user);

        return response()->json(['data' => ['status' => $data['status']]]);
    }

    private function staff(Request $request): void
    {
        if (! $request->user()->hasRole('admin', 'moderator')) {
            throw new ApiException('forbidden', 'Halaman ini khusus moderator.', 403);
        }
    }
}
