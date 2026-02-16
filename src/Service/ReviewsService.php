<?php

namespace TouchEstate\Sdk\Service;

/**
 * ReviewsService
 *
 * Handles property reviews operations
 */
class ReviewsService extends AbstractService
{
    /**
     * List reviews for a property by slug
     *
     * Query parameters:
     * - page: Page number (default: 1)
     * - pageSize: Items per page (default: 10, max: 100)
     * - minRating: Minimum rating filter (1-5)
     * - sortBy: Sort order - 'recent', 'helpful', or 'rating' (default: 'recent')
     *
     * @param string $slug Property slug (e.g., 'modern-villa-yerevan-123')
     * @param array<string, mixed> $params Query parameters for pagination and filtering
     * @return array<string, mixed> Paginated list of reviews with items and metadata
     * @throws \TouchEstate\Sdk\Exception\AuthenticationException For authentication failures (401)
     * @throws \TouchEstate\Sdk\Exception\InvalidRequestException If property not found (404)
     * @throws \TouchEstate\Sdk\Exception\RateLimitException When rate limit is exceeded (429)
     * @throws \TouchEstate\Sdk\Exception\ServerException For server errors (5xx)
     */
    public function list(string $slug, array $params = []): array
    {
        return $this->get(
            "/api/external/properties/{$slug}/reviews",
            $params
        );
    }

    /**
     * Get review statistics for a property by slug
     *
     * Returns aggregate statistics including:
     * - Total review count
     * - Average ratings (overall, location, value, condition, service)
     * - Rating distribution (1-5 stars breakdown)
     * - Verified purchase count
     * - Recommendation percentage
     *
     * @param string $slug Property slug (e.g., 'modern-villa-yerevan-123')
     * @return array<string, mixed> Review statistics with averages, distribution, and counts
     * @throws \TouchEstate\Sdk\Exception\AuthenticationException For authentication failures (401)
     * @throws \TouchEstate\Sdk\Exception\InvalidRequestException If property not found (404)
     * @throws \TouchEstate\Sdk\Exception\RateLimitException When rate limit is exceeded (429)
     * @throws \TouchEstate\Sdk\Exception\ServerException For server errors (5xx)
     */
    public function statistics(string $slug): array
    {
        return $this->get(
            "/api/external/properties/{$slug}/reviews/statistics"
        );
    }
}
