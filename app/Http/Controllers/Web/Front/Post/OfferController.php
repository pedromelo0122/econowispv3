<?php

namespace App\Http\Controllers\Web\Front\Post;

use App\Enums\PostOfferStatus;
use App\Http\Controllers\Web\Front\FrontController;
use App\Http\Requests\Front\Post\StoreOfferRequest;
use App\Models\Post;
use App\Models\PostOffer;
use App\Notifications\PostOfferReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OfferController extends FrontController
{
        public function store(StoreOfferRequest $request, string $hashableId): RedirectResponse
        {
                $buyer = $request->user();

                $postId = hashId($hashableId, true) ?? $hashableId;
                $post = Post::query()
                        ->select(['id', 'user_id', 'price', 'currency_code', 'title'])
                        ->with('user')
                        ->find($postId);

                if (empty($post)) {
                        flash(t('post_not_found'))->error();

                        return redirect()->back();
                }

                if ($post->user_id === $buyer->getAuthIdentifier()) {
                        flash(t('offer_owner_error'))->warning();

                        return redirect()->back()->withInput($request->except('offerForm'))
                                ->with('openOfferModal', true);
                }

                $hasPending = PostOffer::query()
                        ->where('post_id', $post->getKey())
                        ->where('buyer_id', $buyer->getAuthIdentifier())
                        ->where('status', PostOfferStatus::Pending->value)
                        ->exists();

                if ($hasPending) {
                        flash(t('offer_exists'))->warning();

                        return redirect()->route('account.offers');
                }

                $currency = $post->currency_code ?: config('currency.code');

                try {
                        DB::transaction(function () use ($request, $post, $buyer, $currency) {
                                $offer = PostOffer::create([
                                        'post_id'       => $post->getKey(),
                                        'buyer_id'      => $buyer->getAuthIdentifier(),
                                        'seller_id'     => $post->user_id,
                                        'amount'        => $request->input('amount'),
                                        'currency_code' => $currency,
                                        'message'       => $request->input('message'),
                                        'status'        => PostOfferStatus::Pending->value,
                                ]);

                                if ($post->user) {
                                        $post->user->notify(new PostOfferReceived($offer));
                                }
                        });
                } catch (\Throwable $exception) {
                        Log::error('Failed to create offer', [
                                'post_id'  => $post->getKey(),
                                'buyer_id' => $buyer->getAuthIdentifier(),
                                'message'  => $exception->getMessage(),
                        ]);

                        flash(t('offer_error'))->error();

                        return redirect()->back()->withInput($request->except('offerForm'))
                                ->with('openOfferModal', true);
                }

                flash(t('offer_created'))->success();

                 return redirect()->route('account.offers.index');
        }
}