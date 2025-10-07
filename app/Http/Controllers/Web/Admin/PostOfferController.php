<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Web\Admin\Panel\PanelController;
use App\Http\Requests\Admin\PostOfferRequest;
use App\Models\PostOffer;

class PostOfferController extends PanelController
{
        public function setup()
        {
                $this->xPanel->setModel(PostOffer::class);
                $this->xPanel->with(['post', 'buyer', 'seller', 'currency']);
                $this->xPanel->setRoute(urlGen()->adminUri('post-offers'));
                $this->xPanel->setEntityNameStrings(trans('admin.post_offer'), trans('admin.post_offers'));
                $this->xPanel->denyAccess(['create', 'delete']);
                $this->xPanel->allowAccess(['list', 'update', 'show']);

                if (!request()->input('order')) {
                        $this->xPanel->orderByDesc('created_at');
                }

                if ($this->onIndexPage) {
                        $this->xPanel->addColumn([
                                'name'          => 'post_id',
                                'label'         => trans('admin.Listing'),
                                'type'          => 'model_function',
                                'function_name' => 'crudListingColumn',
                                'limit'         => 120,
                        ]);

                        $this->xPanel->addColumn([
                                'name'          => 'buyer_id',
                                'label'         => trans('admin.Buyer'),
                                'type'          => 'model_function',
                                'function_name' => 'crudBuyerColumn',
                        ]);

                        $this->xPanel->addColumn([
                                'name'          => 'seller_id',
                                'label'         => trans('admin.Seller'),
                                'type'          => 'model_function',
                                'function_name' => 'crudSellerColumn',
                        ]);

                        $this->xPanel->addColumn([
                                'name'          => 'amount',
                                'label'         => trans('admin.amount'),
                                'type'          => 'model_function',
                                'function_name' => 'crudAmountColumn',
                        ]);

                        $this->xPanel->addColumn([
                                'name'          => 'status',
                                'label'         => trans('admin.Status'),
                                'type'          => 'model_function',
                                'function_name' => 'crudStatusColumn',
                                'orderable'     => true,
                        ]);

                        $this->xPanel->addColumn([
                                'name'  => 'created_at',
                                'label' => trans('admin.Date'),
                                'type'  => 'datetime',
                        ]);

                        $this->addFilters();
                }

                if ($this->onEditPage) {
                        $this->xPanel->addField([
                                'name'    => 'status',
                                'label'   => trans('admin.Status'),
                                'type'    => 'select_from_array',
                                'options' => PostOffer::statusOptions(),
                                'allows_null' => false,
                        ]);

                        $this->xPanel->addField([
                                'name'       => 'message',
                                'label'      => trans('admin.Message'),
                                'type'       => 'textarea',
                                'attributes' => ['readonly' => 'readonly'],
                        ]);
                }
        }

        protected function addFilters(): void
        {
                $this->xPanel->addFilter([
                        'name'  => 'status',
                        'type'  => 'dropdown',
                        'label' => trans('admin.Status'),
                ], PostOffer::statusOptions(), function ($value) {
                        $this->xPanel->addClause('where', 'status', $value);
                });

                $this->xPanel->addFilter([
                        'name'  => 'from_to',
                        'type'  => 'date_range',
                        'label' => trans('admin.Date range'),
                ], false, function ($value) {
                        $dates = json_decode($value);
                        if (!empty($dates->from)) {
                                $this->xPanel->addClause('where', 'created_at', '>=', $dates->from);
                        }
                        if (!empty($dates->to)) {
                                $this->xPanel->addClause('where', 'created_at', '<=', $dates->to);
                        }
                });
        }

        public function updateCrud(?PostOfferRequest $request = null)
        {
                if ($request) {
                        $request->validate((new PostOfferRequest())->rules());
                }

                return parent::updateCrud($request);
        }

        public function update(PostOfferRequest $request)
        {
                return $this->updateCrud($request);
        }
}