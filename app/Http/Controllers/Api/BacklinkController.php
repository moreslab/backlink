<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Backlink;
use App\Models\Site;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BacklinkController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $backlinks = $user->backlinks()
            ->with('site')
            ->latest()
            ->paginate(20);

        return response()->json($backlinks);
    }

    public function store(Request $request)
    {
        $request->validate([
            'site_id' => 'required|exists:sites,id',
            'target_url' => 'required|url',
            'anchor_text' => 'nullable|string|max:255',
        ]);

        $user = $request->user();
        $site = Site::findOrFail($request->site_id);

        if (!$site->isActive()) {
            return response()->json([
                'success' => false,
                'message' => 'Site is not active',
            ], 400);
        }

        $monthlyPrice = Setting::get('backlink_price', 10);

        if ($user->balance < $monthlyPrice) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient balance',
            ], 400);
        }

        DB::beginTransaction();
        try {
            $backlink = Backlink::create([
                'user_id' => $user->id,
                'site_id' => $request->site_id,
                'target_url' => $request->target_url,
                'anchor_text' => $request->anchor_text,
                'status' => 'active',
                'price' => $monthlyPrice,
                'started_at' => now(),
                'expires_at' => now()->addMonth(),
                'auto_renew' => $request->auto_renew ?? false,
            ]);

            $user->decrement('balance', $monthlyPrice);

            Transaction::createDebit(
                $user->id,
                $monthlyPrice,
                "Backlink created for {$request->target_url} on {$site->domain}",
                $backlink->id
            );

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Backlink created successfully',
                'backlink' => $backlink->load('site'),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to create backlink',
            ], 500);
        }
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $backlink = Backlink::where('user_id', $user->id)->findOrFail($id);

        if ($backlink->status === 'passive') {
            return response()->json([
                'success' => false,
                'message' => 'Backlink already inactive',
            ], 400);
        }

        DB::beginTransaction();
        try {
            $refundAmount = $backlink->calculateRefund();

            $backlink->update([
                'status' => 'passive',
            ]);

            if ($refundAmount > 0) {
                $user->increment('balance', $refundAmount);

                Transaction::createCredit(
                    $user->id,
                    $refundAmount,
                    "Refund for backlink removal ({$backlink->getDaysUsed()} days used)",
                    $backlink->id
                );
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Backlink removed successfully',
                'refund_amount' => $refundAmount,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to remove backlink',
            ], 500);
        }
    }

    public function sites()
    {
        $sites = Site::where('status', 'active')
            ->where('last_ping_at', '>', now()->subDays(2))
            ->get();

        return response()->json($sites);
    }
}
