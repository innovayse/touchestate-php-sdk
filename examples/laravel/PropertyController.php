<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use TouchEstate\Sdk\Facades\TouchEstate;
use TouchEstate\Sdk\TouchEstateClient;
use TouchEstate\Sdk\Exception\AuthenticationException;
use TouchEstate\Sdk\Exception\RateLimitException;
use TouchEstate\Sdk\Exception\InvalidRequestException;
use TouchEstate\Sdk\Exception\ServerException;

/**
 * Property Controller Example
 *
 * Shows how to use TouchEstate SDK for properties in Laravel
 */
class PropertyController extends Controller
{
    /**
     * Display paginated list of properties
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        try {
            $properties = TouchEstate::properties()->list([
                'page' => request('page', 1),
                'pageSize' => 20,
            ]);

            return view('properties.index', compact('properties'));

        } catch (AuthenticationException $e) {
            Log::error('TouchEstate auth failed', ['error' => $e->getMessage()]);
            return back()->with('error', 'Service unavailable');

        } catch (RateLimitException $e) {
            Log::warning('TouchEstate rate limited');
            return back()->with('error', 'Too many requests, try later');

        } catch (ServerException $e) {
            Log::error('TouchEstate server error', ['error' => $e->getMessage()]);
            return back()->with('error', 'Service temporarily unavailable');

        } catch (\Exception $e) {
            Log::error('TouchEstate error', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to fetch properties');
        }
    }

    /**
     * Constructor with dependency injection
     *
     * @param TouchEstateClient $client
     */
    public function __construct(private TouchEstateClient $client) {}

    /**
     * Display property details by slug
     *
     * @param string $slug Property slug (e.g., 'modern-villa-yerevan-123')
     * @return \Illuminate\View\View
     */
    public function show(string $slug)
    {
        try {
            $property = $this->client->properties()->retrieve($slug);

            return view('properties.show', compact('property'));

        } catch (InvalidRequestException $e) {
            abort(404, 'Property not found');
        }
    }

    /**
     * Get properties as JSON (API endpoint)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function api(Request $request)
    {
        try {
            $properties = TouchEstate::properties()->list([
                'page' => $request->input('page', 1),
                'pageSize' => $request->input('pageSize', 20),
            ]);

            return response()->json($properties);

        } catch (AuthenticationException $e) {
            return response()->json(['error' => 'Authentication failed'], 401);

        } catch (RateLimitException $e) {
            return response()->json(['error' => 'Rate limit exceeded'], 429);

        } catch (ServerException $e) {
            return response()->json(['error' => 'Service unavailable'], 503);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Internal error'], 500);
        }
    }

    /**
     * Display platform statistics
     *
     * @return \Illuminate\View\View
     */
    public function stats()
    {
        try {
            $stats = TouchEstate::properties()->stats();

            return view('dashboard.stats', compact('stats'));

        } catch (\Exception $e) {
            Log::error('TouchEstate stats error', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to fetch statistics');
        }
    }

    /**
     * Display similar properties
     *
     * @param string $slug Property slug
     * @return \Illuminate\View\View
     */
    public function similar(string $slug)
    {
        try {
            $similar = TouchEstate::properties()->similar($slug, 6);

            return view('properties.similar', compact('similar'));

        } catch (InvalidRequestException $e) {
            abort(404, 'Property not found');
        } catch (\Exception $e) {
            Log::error('TouchEstate similar error', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to fetch similar properties');
        }
    }

    /**
     * Get similar properties as JSON (API endpoint)
     *
     * @param string $slug Property slug
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function apiSimilar(string $slug, Request $request)
    {
        try {
            $limit = $request->input('limit', 6);
            $similar = TouchEstate::properties()->similar($slug, $limit);

            return response()->json($similar);

        } catch (InvalidRequestException $e) {
            return response()->json(['error' => 'Property not found'], 404);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Internal error'], 500);
        }
    }
}
