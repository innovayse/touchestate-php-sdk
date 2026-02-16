<?php

declare(strict_types=1);

namespace TouchEstate\Sdk\Tests\Unit;

use TouchEstate\Sdk\ApiRequestor;
use TouchEstate\Sdk\Service\ReviewsService;
use TouchEstate\Sdk\Tests\TestCase;

class ReviewsServiceTest extends TestCase
{
    private ReviewsService $service;
    private ApiRequestor $requestor;

    protected function setUp(): void
    {
        $this->requestor = $this->createMock(ApiRequestor::class);
        $this->service = new ReviewsService($this->requestor);
    }

    public function test_list_sends_get_request_with_property_slug_and_params(): void
    {
        $slug = 'modern-villa-yerevan-123';
        $params = ['page' => 1, 'pageSize' => 10];
        $expectedResponse = [
            'items' => [],
            'pageNumber' => 1,
            'pageSize' => 10,
            'totalCount' => 0,
            'totalPages' => 0,
        ];

        $this->requestor
            ->expects($this->once())
            ->method('request')
            ->with('GET', "/api/external/properties/{$slug}/reviews", $params)
            ->willReturn($expectedResponse);

        $result = $this->service->list($slug, $params);

        $this->assertSame($expectedResponse, $result);
    }

    public function test_list_works_without_params(): void
    {
        $slug = 'modern-villa-yerevan-123';
        $expectedResponse = [
            'items' => [],
            'pageNumber' => 1,
            'pageSize' => 10,
            'totalCount' => 0,
            'totalPages' => 0,
        ];

        $this->requestor
            ->expects($this->once())
            ->method('request')
            ->with('GET', "/api/external/properties/{$slug}/reviews", [])
            ->willReturn($expectedResponse);

        $result = $this->service->list($slug);

        $this->assertSame($expectedResponse, $result);
    }

    public function test_statistics_sends_get_request_for_review_stats(): void
    {
        $slug = 'modern-villa-yerevan-123';
        $expectedResponse = [
            'totalReviews' => 25,
            'averageRating' => 4.5,
            'recommendationRate' => 85.5,
            'ratingDistribution' => [
                5 => 15,
                4 => 8,
                3 => 2,
                2 => 0,
                1 => 0,
            ],
        ];

        $this->requestor
            ->expects($this->once())
            ->method('request')
            ->with('GET', "/api/external/properties/{$slug}/reviews/statistics")
            ->willReturn($expectedResponse);

        $result = $this->service->statistics($slug);

        $this->assertSame($expectedResponse, $result);
    }
}
