<?php

namespace Modules\Management\ProductManagement\Product\Actions;

class UpdateData
{
    static $model = \Modules\Management\ProductManagement\Product\Database\Models\Model::class;

    public static function execute($request, $slug)
    {
        try {
            if (!$data = self::$model::query()->where('slug', $slug)->first()) {
                return messageResponse('Data not found...', $data, 404, 'error');
            }

            $requestData = $request->validated();

            $keptImages = array_values(array_filter((array) $request->input('image_kept', [])));
            $uploadedImages = $keptImages;

            if ($request->hasFile('image')) {
                $files = $request->file('image');
                $files = is_array($files) ? $files : [$files];
                foreach ($files as $file) {
                    $uploadedImages[] = uploader($file, 'uploads/product');
                }
            }

            if ($request->has('image_present')) {
                $requestData['image'] = $uploadedImages;
            } elseif ($request->hasFile('image')) {
                $requestData['image'] = $uploadedImages;
            }

            $variants = $requestData['variants'] ?? null;
            $counted  = \App\Support\Stock::on();
            if ($counted && array_key_exists('quantity', $requestData)) {
                // the stock has its own history (App\Support\Stock); a number nobody changed must not undo a sale made meanwhile
                $asked   = $requestData['quantity'] === null || $requestData['quantity'] === '' ? null : (int) $requestData['quantity'];
                $was     = ($requestData['quantity_was'] ?? '') === '' ? null : (int) $requestData['quantity_was'];
                $recount = $variants === null && !($request->has('quantity_was') && $asked === $was);
                unset($requestData['quantity']);
            }
            unset($requestData['attribute_option_ids'], $requestData['variants'], $requestData['quantity_was'], $requestData['has_variant']);
            $data->update($requestData);

            // Always sync: if none checked, detach all; honour the submitted state
            if ($request->has('_has_attribute_options')) {
                $optionIds = array_filter((array) $request->input('attribute_option_ids', []));
                $data->attributeOptions()->sync($optionIds);
            }

            if ($counted && $variants !== null) {
                \App\Support\Variants::save($data, json_decode($variants, true));
            } elseif ($counted && $request->has('has_variant') && !$request->boolean('has_variant') && $data->has_variant) {
                \App\Support\Variants::save($data, []);
            }
            if (!empty($recount) && !$data->has_variant) {
                \App\Support\Stock::set($data->id, null, $asked, 'count');
            }

            return messageResponse('Item updated successfully', $data, 201);
        } catch (\Exception $e) {
            return messageResponse($e->getMessage(), [], 500, 'server_error');
        }
    }
}
