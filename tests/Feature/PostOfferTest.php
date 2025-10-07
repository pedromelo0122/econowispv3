<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostOffer;
use App\Models\User;
use App\Notifications\PostOfferCountered;
use App\Notifications\PostOfferStatusUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class PostOfferTest extends TestCase
{
        use RefreshDatabase;

        public function testSellerCanAcceptOffer(): void
        {
                Notification::fake();

                $seller = $this->createUser(['email' => 'seller@example.com']);
                $buyer = $this->createUser(['email' => 'buyer@example.com']);
                $post = $this->createPost($seller);
                $offer = $this->createOffer($post, $buyer);

                $response = $this->actingAs($seller)
                        ->from(route('account.offers.index'))
                        ->patch(route('account.offers.accept', $offer), [
                                'status' => PostOffer::STATUS_ACCEPTED,
                        ]);

                $response->assertRedirect(route('account.offers.index'));
                $response->assertSessionHas('flash_notification.0.message', trans('global.offer_status_updated'));

                $offer->refresh();

                $this->assertSame(PostOffer::STATUS_ACCEPTED, $offer->status);
                $this->assertSame($seller->id, $offer->status_changed_by);
$this->assertTrue($offer->post->fresh()->is_sold);
                $this->assertNotNull($offer->post->fresh()->sold_at);
                Notification::assertSentTo($buyer, PostOfferStatusUpdated::class);
        }

        public function testSellerCanRejectOffer(): void
        {
                Notification::fake();

                $seller = $this->createUser(['email' => 'seller@example.com']);
                $buyer = $this->createUser(['email' => 'buyer@example.com']);
                $post = $this->createPost($seller);
                $offer = $this->createOffer($post, $buyer);

                $response = $this->actingAs($seller)
                        ->from(route('account.offers.index'))
                        ->delete(route('account.offers.reject', $offer), [
                                'status' => PostOffer::STATUS_REJECTED,
                        ]);

                $response->assertRedirect(route('account.offers.index'));
                $response->assertSessionHas('flash_notification.0.message', trans('global.offer_status_updated'));

                $offer->refresh();

                $this->assertSame(PostOffer::STATUS_REJECTED, $offer->status);
                $this->assertSame($seller->id, $offer->status_changed_by);

                Notification::assertSentTo($buyer, PostOfferStatusUpdated::class);
        }

public function testSellerCanSendCounterOffer(): void
        {
                Notification::fake();

                $seller = $this->createUser(['email' => 'seller@example.com']);
                $buyer = $this->createUser(['email' => 'buyer@example.com']);
                $post = $this->createPost($seller);
                $offer = $this->createOffer($post, $buyer);

                $response = $this->actingAs($seller)
                        ->from(route('account.offers.index'))
                        ->patch(route('account.offers.counter', $offer), [
                                'amount' => 150.25,
                                'message' => 'Podemos cerrar el trato en 150.25.',
                                'counter_offer_id' => $offer->id,
                        ]);

                $response->assertRedirect(route('account.offers.index'));
                $response->assertSessionHas('flash_notification.0.message', trans('global.offer_counter_sent'));

                $offer->refresh();

                $this->assertSame(150.25, (float)$offer->counter_amount);
                $this->assertSame('Podemos cerrar el trato en 150.25.', $offer->counter_message);
                $this->assertNotNull($offer->counter_sent_at);

                Notification::assertSentTo($buyer, PostOfferCountered::class);
        }

        public function testOtherUsersCannotUpdateOffer(): void
        {
                $seller = $this->createUser(['email' => 'seller@example.com']);
                $otherUser = $this->createUser(['email' => 'other@example.com']);
                $post = $this->createPost($seller);
                $offer = $this->createOffer($post, $otherUser);

                $response = $this->actingAs($otherUser)
                        ->patch(route('account.offers.accept', $offer), [
                                'status' => PostOffer::STATUS_ACCEPTED,
                        ]);

                $response->assertForbidden();
                $this->assertSame(PostOffer::STATUS_PENDING, $offer->fresh()->status);
        }

        public function testInvalidStatusFailsValidation(): void
        {
                $seller = $this->createUser(['email' => 'seller@example.com']);
                $buyer = $this->createUser(['email' => 'buyer@example.com']);
                $post = $this->createPost($seller);
                $offer = $this->createOffer($post, $buyer);

                $response = $this->actingAs($seller)
                        ->from(route('account.offers.index'))
                        ->patch(route('account.offers.accept', $offer), [
                                'status' => 'invalid-status',
                        ]);

                $response->assertSessionHasErrors('status');
                $this->assertSame(PostOffer::STATUS_PENDING, $offer->fresh()->status);
        }

        public function testCannotUpdateProcessedOffer(): void
        {
                $seller = $this->createUser(['email' => 'seller@example.com']);
                $buyer = $this->createUser(['email' => 'buyer@example.com']);
                $post = $this->createPost($seller);
                $offer = $this->createOffer($post, $buyer, [
                        'status' => PostOffer::STATUS_ACCEPTED,
                        'status_changed_by' => $seller->id,
                ]);

                $response = $this->actingAs($seller)
                        ->patch(route('account.offers.reject', $offer), [
                                'status' => PostOffer::STATUS_REJECTED,
                        ]);

                $response->assertForbidden();
                $this->assertSame(PostOffer::STATUS_ACCEPTED, $offer->fresh()->status);
        }

        protected function createUser(array $attributes = []): User
        {
                $defaults = [
                        'name' => 'User ' . Str::random(5),
                        'email' => Str::random(5) . '@example.com',
                        'password' => bcrypt('password'),
                ];

                return User::create(array_merge($defaults, $attributes));
        }

        protected function createPost(User $seller, array $overrides = []): Post
        {
                $defaults = [
                        'country_code' => 'US',
                        'user_id' => $seller->id,
                        'category_id' => null,
                        'post_type_id' => null,
                        'title' => 'Sample Listing',
                        'description' => 'Sample description',
                        'price' => 100,
                        'currency_code' => 'USD',
                        'contact_name' => $seller->name,
                        'email' => $seller->email,
                        'accept_terms' => true,
                        'is_sold' => false,
                ];

                return Post::create(array_merge($defaults, $overrides));
        }

        protected function createOffer(Post $post, User $buyer, array $overrides = []): PostOffer
        {
                $defaults = [
                        'post_id' => $post->id,
                        'buyer_id' => $buyer->id,
                        'seller_id' => $post->user_id,
                        'amount' => 100,
                        'currency_code' => $post->currency_code,
                        'status' => PostOffer::STATUS_PENDING,
                ];

                return PostOffer::create(array_merge($defaults, $overrides));
        }
}