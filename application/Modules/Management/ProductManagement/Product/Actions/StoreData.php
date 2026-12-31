<?php

namespace Modules\Management\ProductManagement\Product\Actions;

class StoreData
{
    static $model = \Modules\Management\ProductManagement\Product\Database\Models\Model::class;

    public static function execute($request)
    {
        try {
            $requestData = $request->validated();

            $uploadedImages = [];
            if ($request->hasFile('image')) {
                $files = $request->file('image');
                $files = is_array($files) ? $files : [$files];
                foreach ($files as $file) {
                    $uploadedImages[] = uploader($file, 'uploads/product');
                }
            }
            $requestData['image'] = $uploadedImages;

            $variants = $requestData['variants'] ?? null;
            unset($requestData['attribute_option_ids'], $requestData['variants'], $requestData['quantity_was']);
            $requestData['has_variant'] = 0;            // set by the variants themselves

            if ($data = self::$model::query()->create($requestData)) {
                $optionIds = array_filter((array) $request->input('attribute_option_ids', []));
                if (!empty($optionIds)) {
                    $data->attributeOptions()->sync($optionIds);
                }
                if (\App\Support\Stock::on()) {
                    $variants !== null
                        ? \App\Support\Variants::save($data, json_decode($variants, true))
                        : ($data->quantity && \Modules\Management\InventoryManagement\Stock\Database\Models\MovementModel::create(['product_id' => $data->id, 'change' => $data->quantity, 'balance' => $data->quantity, 'reason' => 'opening', 'user_id' => auth('api')->id()]));
                }
                return messageResponse('Item added successfully', $data, 201);
            }
        } catch (\Exception $e) {
            return messageResponse($e->getMessage(), [], 500, 'server_error');
        }
    }
}
