<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\Backlink;
use Illuminate\Http\Request;

class PingController extends Controller
{
    public function ping($encodedDomain)
    {
        try {
            $domain = base64_decode($encodedDomain);

            if (!$domain || !filter_var('http://' . $domain, FILTER_VALIDATE_URL)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid domain',
                ], 400);
            }

            $site = Site::firstOrCreate(
                ['domain' => $domain],
                ['status' => 'active', 'last_ping_at' => now()]
            );

            $site->updatePing();

            $activeBacklinks = $site->activeBacklinks()
                ->with('user')
                ->where('expires_at', '>', now())
                ->get()
                ->map(function ($backlink) {
                    return [
                        'id' => $backlink->id,
                        'target_url' => $backlink->target_url,
                        'anchor_text' => $backlink->anchor_text ?: parse_url($backlink->target_url, PHP_URL_HOST),
                    ];
                });

            return response()->json([
                'success' => true,
                'site' => [
                    'domain' => $site->domain,
                    'status' => $site->status,
                ],
                'backlinks' => $activeBacklinks,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred',
            ], 500);
        }
    }
}
