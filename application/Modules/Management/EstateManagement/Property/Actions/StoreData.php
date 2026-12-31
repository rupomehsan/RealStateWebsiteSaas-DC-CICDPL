<?php

namespace Modules\Management\EstateManagement\Property\Actions;

class StoreData
{
    static $model = \Modules\Management\EstateManagement\Property\Database\Models\Model::class;

    public static function execute($request)
    {
        try {
            $requestData = array_filter($request->validated(), fn ($value) => $value !== null);   // an empty box takes the table's default

            // Process file uploads
                            if ($request->hasFile('cover_image')) {
                    $requestData['cover_image'] = uploader($request->file('cover_image'), 'uploads/EstateManagement/Property');
                }
                unset($requestData['gallery']);
                $gallery = \App\Support\Estate::galleryFrom($request, 'uploads/EstateManagement/Property', null);
                if ($gallery !== null) {
                    $requestData['gallery'] = $gallery;
                }

            // Normalise JSON fields: decode the JSON string from the form
            // so the model cast can re-encode it correctly into the json column.
            
            if ($data = self::$model::query()->create($requestData)) {
                return messageResponse('Item added successfully', $data, 201);
            }
        } catch (\Exception $e) {
            return messageResponse($e->getMessage(), [], 500, 'server_error');
        }
    }
}