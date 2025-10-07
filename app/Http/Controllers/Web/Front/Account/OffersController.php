<?php

namespace App\Http\Controllers\Web\Front\Account;

use App\Http\Requests\Front\Post\UpdateOfferStatusRequest;
use App\Http\Requests\Front\Post\CounterOfferRequest;
use App\Models\PostOffer;
use App\Notifications\PostOfferStatusUpdated;
use App\Notifications\PostOfferCountered;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OffersController extends AccountBaseController
{
        public function __construct(UserService $userService)
        {
                parent::__construct($userService);
        }

        public function index(): View
        {
                $authUser = auth()->user();
                
                  $userId = $authUser?->getAuthIdentifier();


                $offers = PostOffer::query()
                      ->with(['post.user', 'buyer'])
                        ->where(function ($query) use ($userId) {
                                $query->whereHas('post', function ($postQuery) use ($userId) {
                                        $postQuery->where('user_id', $userId);
                                })->orWhere('buyer_id', $userId);
                        })
                        ->orderByDesc('created_at')
                        ->get();

                return view('front.account.offers.index', [
                        'offers'   => $offers,
                        'authUser' => $authUser,
                ]);
        }

        public function accept(UpdateOfferStatusRequest $request, PostOffer $offer): RedirectResponse
        {
                $request->validated();

                return $this->updateOfferStatus($request, $offer, PostOffer::STATUS_ACCEPTED);
        }

        public function reject(UpdateOfferStatusRequest $request, PostOffer $offer): RedirectResponse
        {
                $request->validated();

                return $this->updateOfferStatus($request, $offer, PostOffer::STATUS_REJECTED);
        }
        public function counter(CounterOfferRequest $request, PostOffer $offer): RedirectResponse
        {
                $validated = $request->validated();

                if (!$offer->isPending()) {
                        flash(t('offer_status_already_processed'))->warning();

                        return redirect()->route('account.offers.index');
                }

                $offer->fill([
                        'counter_amount'   => $validated['amount'],
                        'counter_message'  => $validated['message'] ?? null,
                        'counter_sent_at'  => now(),
                        'status_changed_by'=> $request->user()?->getAuthIdentifier(),
                ])->save();

                $offer->loadMissing(['buyer', 'post', 'post.currency', 'currency', 'seller']);

                if ($offer->buyer) {
                        $offer->buyer->notify(new PostOfferCountered($offer));
                }

                flash(t('offer_counter_sent'))->success();

                return redirect()->route('account.offers.index');
        }

        protected function updateOfferStatus(UpdateOfferStatusRequest $request, PostOffer $offer, string $status): RedirectResponse
        {
                if (!$offer->isPending()) {
                        flash(t('offer_status_already_processed'))->warning();

                        return redirect()->route('account.offers.index');
                }

                $offer->fill([
                        'status'             => $status,
                        'status_changed_by'  => $request->user()?->getAuthIdentifier(),
                ])->save();

                $offer->loadMissing(['buyer', 'post']);
                
                 if ($status === PostOffer::STATUS_ACCEPTED && $offer->post) {
                        $offer->post->forceFill([
                                'is_sold' => true,
                                'sold_at' => now(),
                        ])->save();
                }


                if ($offer->buyer) {
                        $offer->buyer->notify(new PostOfferStatusUpdated($offer));
                }

                flash(t('offer_status_updated'))->success();

                return redirect()->route('account.offers.index');
        }
}