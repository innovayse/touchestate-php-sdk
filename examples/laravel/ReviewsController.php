<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use TouchEstate\Sdk\Facades\TouchEstate;
use TouchEstate\Sdk\Exception\AuthenticationException;
use TouchEstate\Sdk\Exception\RateLimitException;
use TouchEstate\Sdk\Exception\InvalidRequestException;
use TouchEstate\Sdk\Exception\ServerException;

/**
 * Reviews Controller Example
 *
 * Shows how to work with property reviews in Laravel
 */
class ReviewsController extends Controller
{
    /**
     * Display reviews for a property by slug
     *
     * @param string $slug Property slug (e.g., 'modern-villa-yerevan-123')
     * @return \Illuminate\View\View
     */
    public function index(string $slug)
    {
        try {
            // Get review statistics
            $statistics = TouchEstate::reviews()->statistics($slug);

            // Get paginated reviews
            $reviews = TouchEstate::reviews()->list($slug, [
                'page' => request('page', 1),
                'pageSize' => 10,
                'sortBy' => request('sort', 'recent'), // recent, helpful, rating
            ]);

            return view('reviews.index', [
                'propertySlug' => $slug,
                'statistics' => $statistics,
                'reviews' => $reviews,
            ]);

        } catch (AuthenticationException $e) {
            Log::error('TouchEstate auth failed', ['error' => $e->getMessage()]);
            return back()->with('error', 'Service unavailable');

        } catch (RateLimitException $e) {
            Log::warning('TouchEstate rate limited');
            return back()->with('error', 'Too many requests, try later');

        } catch (InvalidRequestException $e) {
            Log::warning('Reviews not found', [
                'property_slug' => $slug,
                'error' => $e->getMessage()
            ]);
            return back()->with('info', 'No reviews found for this property');

        } catch (ServerException $e) {
            Log::error('TouchEstate server error', ['error' => $e->getMessage()]);
            return back()->with('error', 'Service temporarily unavailable');

        } catch (\Exception $e) {
            Log::error('Failed to fetch reviews', [
                'property_slug' => $slug,
                'error' => $e->getMessage()
            ]);
            return back()->with('error', 'Failed to load reviews');
        }
    }

    /**
     * Get review statistics as JSON (API endpoint)
     *
     * @param string $slug Property slug
     * @return \Illuminate\Http\JsonResponse
     */
    public function statistics(string $slug)
    {
        try {
            $statistics = TouchEstate::reviews()->statistics($slug);

            return response()->json([
                'success' => true,
                'data' => $statistics,
            ]);

        } catch (AuthenticationException $e) {
            return response()->json(['error' => 'Authentication failed'], 401);

        } catch (RateLimitException $e) {
            return response()->json(['error' => 'Rate limit exceeded'], 429);

        } catch (InvalidRequestException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Property not found or has no reviews',
            ], 404);

        } catch (ServerException $e) {
            return response()->json(['error' => 'Service unavailable'], 503);

        } catch (\Exception $e) {
            Log::error('Failed to fetch review statistics', [
                'property_slug' => $slug,
                'error' => $e->getMessage()
            ]);
            return response()->json([
                'success' => false,
                'error' => 'Failed to fetch statistics',
            ], 500);
        }
    }

    /**
     * Get reviews as JSON with pagination (API endpoint)
     *
     * @param Request $request
     * @param string $slug Property slug
     * @return \Illuminate\Http\JsonResponse
     */
    public function api(Request $request, string $slug)
    {
        try {
            $reviews = TouchEstate::reviews()->list($slug, [
                'page' => $request->input('page', 1),
                'pageSize' => $request->input('pageSize', 10),
                'minRating' => $request->input('minRating'),
                'sortBy' => $request->input('sortBy', 'recent'),
            ]);

            return response()->json([
                'success' => true,
                'data' => $reviews,
            ]);

        } catch (AuthenticationException $e) {
            return response()->json(['error' => 'Authentication failed'], 401);

        } catch (RateLimitException $e) {
            return response()->json(['error' => 'Rate limit exceeded'], 429);

        } catch (InvalidRequestException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Property not found',
            ], 404);

        } catch (ServerException $e) {
            return response()->json(['error' => 'Service unavailable'], 503);

        } catch (\Exception $e) {
            Log::error('Failed to fetch reviews', [
                'property_slug' => $slug,
                'error' => $e->getMessage()
            ]);
            return response()->json([
                'success' => false,
                'error' => 'Failed to fetch reviews',
            ], 500);
        }
    }
}
