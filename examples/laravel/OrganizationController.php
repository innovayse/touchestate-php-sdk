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
 * Organization Controller Example
 *
 * Shows how to use TouchEstate SDK for organization info in Laravel
 */
class OrganizationController extends Controller
{
    /**
     * Display organization information
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        try {
            // Cache organization info for 1 hour (it rarely changes)
            $organization = Cache::remember('touchestate_org_info', 3600, function () {
                return TouchEstate::organizations()->retrieve();
            });

            return view('organization.index', compact('organization'));

        } catch (AuthenticationException $e) {
            Log::error('TouchEstate auth failed', ['error' => $e->getMessage()]);
            return back()->with('error', 'Service unavailable');

        } catch (InvalidRequestException $e) {
            Log::error('Organization not found', ['error' => $e->getMessage()]);
            return back()->with('error', 'Organization information unavailable');

        } catch (ServerException $e) {
            Log::error('TouchEstate server error', ['error' => $e->getMessage()]);
            return back()->with('error', 'Service temporarily unavailable');

        } catch (\Exception $e) {
            Log::error('TouchEstate error', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to fetch organization information');
        }
    }

    /**
     * Constructor with dependency injection
     *
     * @param TouchEstateClient $client
     */
    public function __construct(private TouchEstateClient $client) {}

    /**
     * Get organization info as JSON (API endpoint)
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function api()
    {
        try {
            // Cache organization info for 1 hour
            $organization = Cache::remember('touchestate_org_info', 3600, function () {
                return $this->client->organizations()->retrieve();
            });

            return response()->json($organization);

        } catch (AuthenticationException $e) {
            return response()->json(['error' => 'Authentication failed'], 401);

        } catch (InvalidRequestException $e) {
            return response()->json(['error' => 'Organization not found'], 404);

        } catch (ServerException $e) {
            return response()->json(['error' => 'Service unavailable'], 503);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Internal error'], 500);
        }
    }

    /**
     * Display organization branding (logo, name)
     * Useful for headers/footers
     *
     * @return \Illuminate\View\View
     */
    public function branding()
    {
        try {
            // Cache branding for 24 hours (it very rarely changes)
            $branding = Cache::remember('touchestate_org_branding', 86400, function () {
                $org = TouchEstate::organizations()->info();

                return [
                    'name' => $org['name'],
                    'logoUrl' => $org['logoUrl'] ?? null,
                    'slug' => $org['slug'] ?? null,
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
     * Refresh cached organization information
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function refresh()
    {
        try {
            // Clear cache
            Cache::forget('touchestate_org_info');
            Cache::forget('touchestate_org_branding');

            // Fetch fresh data
            $organization = TouchEstate::organizations()->retrieve();

            // Re-cache
            Cache::put('touchestate_org_info', $organization, 3600);

            return redirect()
                ->route('organization.index')
                ->with('success', 'Organization information refreshed successfully');

        } catch (\Exception $e) {
            Log::error('Failed to refresh org info', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to refresh organization information');
        }
    }

    /**
     * Display organization settings
     *
     * @return \Illuminate\View\View
     */
    public function settings()
    {
        try {
            $organization = Cache::remember('touchestate_org_info', 3600, function () {
                return TouchEstate::organizations()->retrieve();
            });

            // Extract settings
            $settings = [
                'timezone' => $organization['timezone'],
                'defaultCommissionPercent' => $organization['defaultCommissionPercent'] ?? null,
                'isActive' => $organization['isActive'],
            ];

            return view('organization.settings', compact('organization', 'settings'));

        } catch (\Exception $e) {
            Log::error('Failed to fetch settings', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to fetch organization settings');
        }
    }

    /**
     * Middleware: Ensure organization is active
     * Use this in routes that require active organization
     */
    public function ensureActive(Request $request, \Closure $next)
    {
        try {
            $organization = Cache::remember('touchestate_org_info', 3600, function () {
                return TouchEstate::organizations()->retrieve();
            });

            if (!$organization['isActive']) {
                abort(403, 'Organization is not active');
            }

            // Store org info in request for later use
            $request->attributes->set('organization', $organization);

            return $next($request);

        } catch (\Exception $e) {
            Log::error('Organization check failed', ['error' => $e->getMessage()]);
            abort(503, 'Service unavailable');
        }
    }
}
