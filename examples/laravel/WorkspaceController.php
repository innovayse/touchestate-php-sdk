<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use TouchEstate\Sdk\Facades\TouchEstate;
use TouchEstate\Sdk\TouchEstateClient;
use TouchEstate\Sdk\Exception\AuthenticationException;
use TouchEstate\Sdk\Exception\InvalidRequestException;
use TouchEstate\Sdk\Exception\ServerException;

/**
 * Workspace Controller Example
 *
 * Shows how to use TouchEstate SDK for workspace info in Laravel
 */
class WorkspaceController extends Controller
{
    /**
     * Display workspace information
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        try {
            // Cache workspace info for 1 hour (it rarely changes)
            $workspace = Cache::remember('touchestate_workspace_info', 3600, function () {
                return TouchEstate::workspace()->retrieve();
            });

            return view('workspace.index', compact('workspace'));

        } catch (AuthenticationException $e) {
            Log::error('TouchEstate auth failed', ['error' => $e->getMessage()]);
            return back()->with('error', 'Service unavailable');

        } catch (InvalidRequestException $e) {
            Log::error('Workspace not found', ['error' => $e->getMessage()]);
            return back()->with('error', 'Workspace information unavailable');

        } catch (ServerException $e) {
            Log::error('TouchEstate server error', ['error' => $e->getMessage()]);
            return back()->with('error', 'Service temporarily unavailable');

        } catch (\Exception $e) {
            Log::error('TouchEstate error', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to fetch workspace information');
        }
    }

    /**
     * Constructor with dependency injection
     *
     * @param TouchEstateClient $client
     */
    public function __construct(private TouchEstateClient $client) {}

    /**
     * Get workspace info as JSON (API endpoint)
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function api()
    {
        try {
            // Cache workspace info for 1 hour
            $workspace = Cache::remember('touchestate_workspace_info', 3600, function () {
                return $this->client->workspace()->retrieve();
            });

            return response()->json($workspace);

        } catch (AuthenticationException $e) {
            return response()->json(['error' => 'Authentication failed'], 401);

        } catch (InvalidRequestException $e) {
            return response()->json(['error' => 'Workspace not found'], 404);

        } catch (ServerException $e) {
            return response()->json(['error' => 'Service unavailable'], 503);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Internal error'], 500);
        }
    }

    /**
     * Display workspace branding (logo, name)
     * Useful for headers/footers
     *
     * @return \Illuminate\View\View
     */
    public function branding()
    {
        try {
            // Cache branding for 24 hours (it very rarely changes)
            $branding = Cache::remember('touchestate_workspace_branding', 86400, function () {
                $ws = TouchEstate::workspace()->info();

                return [
                    'name' => $ws['name'],
                    'logoUrl' => $ws['logoUrl'] ?? null,
                    'slug' => $ws['slug'] ?? null,
                ];
            });

            return view('components.branding', compact('branding'));

        } catch (\Exception $e) {
            Log::error('Failed to fetch branding', ['error' => $e->getMessage()]);

            // Return default branding
            return view('components.branding', [
                'branding' => [
                    'name' => config('app.name'),
                    'logoUrl' => null,
                    'slug' => null,
                ],
            ]);
        }
    }

    /**
     * Refresh cached workspace information
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function refresh()
    {
        try {
            // Clear cache
            Cache::forget('touchestate_workspace_info');
            Cache::forget('touchestate_workspace_branding');

            // Fetch fresh data
            $workspace = TouchEstate::workspace()->retrieve();

            // Re-cache
            Cache::put('touchestate_workspace_info', $workspace, 3600);

            return redirect()
                ->route('workspace.index')
                ->with('success', 'Workspace information refreshed successfully');

        } catch (\Exception $e) {
            Log::error('Failed to refresh workspace info', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to refresh workspace information');
        }
    }

    /**
     * Display workspace settings
     *
     * @return \Illuminate\View\View
     */
    public function settings()
    {
        try {
            $workspace = Cache::remember('touchestate_workspace_info', 3600, function () {
                return TouchEstate::workspace()->retrieve();
            });

            // Extract settings
            $settings = [
                'timezone' => $workspace['timezone'],
                'defaultCommissionPercent' => $workspace['defaultCommissionPercent'] ?? null,
                'isActive' => $workspace['isActive'],
            ];

            return view('workspace.settings', compact('workspace', 'settings'));

        } catch (\Exception $e) {
            Log::error('Failed to fetch settings', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to fetch workspace settings');
        }
    }

    /**
     * Middleware: Ensure workspace is active
     * Use this in routes that require active workspace
     */
    public function ensureActive(Request $request, \Closure $next)
    {
        try {
            $workspace = Cache::remember('touchestate_workspace_info', 3600, function () {
                return TouchEstate::workspace()->retrieve();
            });

            if (!$workspace['isActive']) {
                abort(403, 'Workspace is not active');
            }

            // Store workspace info in request for later use
            $request->attributes->set('workspace', $workspace);

            return $next($request);

        } catch (\Exception $e) {
            Log::error('Workspace check failed', ['error' => $e->getMessage()]);
            abort(503, 'Service unavailable');
        }
    }
}
