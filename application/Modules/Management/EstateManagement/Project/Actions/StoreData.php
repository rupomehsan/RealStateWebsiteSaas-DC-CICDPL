<?php

namespace Modules\Management\EstateManagement\Project\Actions;

class StoreData
{
    static $model = \Modules\Management\EstateManagement\Project\Database\Models\Model::class;

    public static function execute($request)
    {
        try {
            $requestData = array_filter($request->validated(), fn ($value) => $value !== null);   // an empty box takes the table's default

            // Process file uploads
                            if ($request->hasFile('cover_image')) {
                    $requestData['cover_image'] = uploader($request->file('cover_image'), 'uploads/EstateManagement/Project');
                }
                if ($request->hasFile('brochure')) {
                    $requestData['brochure'] = uploader($request->file('brochure'), 'uploads/EstateManagement/Project');
                }
                unset($requestData['gallery']);
                $gallery = \App\Support\Estate::galleryFrom($request, 'uploads/EstateManagement/Project', null);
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