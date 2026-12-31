<?php

namespace Tests\Feature\Saas;

use Tests\TenancyTestCase;

/** Basic and Medium: name, optional picture, rating and comment are enough, and the review shows on the website. */
class SimpleReviewTest extends TenancyTestCase
{
    public function test_a_review_with_four_fields_is_shown(): void
    {
        $shop = $this->makeTenant('review-a', 'active', 'basic');
        $this->makeOwner($shop);
        $token = $this->loginToken($shop);
        $api   = fn (string $path, array $data) => $this->freshAuth()->withToken($token)->postJson($this->shopUrl($shop, 'api/v1/testimonials/' . $path), $data);
        $shown = fn () => $this->getJson($this->shopUrl($shop, 'api/v1/testimonials?status=active&limit=20'))->assertOk()->json('data.data');

        $review = ['customer_name' => 'Rahim', 'rating' => 4, 'testimonial_text' => 'Good'];
        $api('store', ['rating' => 6] + $review)->assertStatus(422);
        $slug = $api('store', $review)->assertCreated()->json('data.slug');
        $this->assertSame(['Rahim', 4, 'Good', 1], [$shown()[0]['customer_name'], (int) $shown()[0]['rating'], $shown()[0]['testimonial_text'], (int) $shown()[0]['is_published']]);

        $api("update/$slug", ['customer_image' => '', 'rating' => 5] + $review)->assertCreated();
        $this->assertSame([5, null], [(int) $shown()[0]['rating'], $shown()[0]['customer_image']]);
    }
}
