<?php

namespace Modules\Management\EstateManagement\Project\Actions;

class UpdateData
{
    static $model = \Modules\Management\EstateManagement\Project\Database\Models\Model::class;

    public static function execute($request, $slug)
    {
        try {
            if (!$data = self::$model::query()->where('slug', $slug)->first()) {
                return messageResponse('Data not found...', $data, 404, 'error');
            }
            $requestData = $request->validated();

            // Process file uploads
                            if ($request->hasFile('cover_image')) {
                    $requestData['cover_image'] = uploader($request->file('cover_image'), 'uploads/EstateManagement/Project');
                }
                if ($request->hasFile('brochure')) {
                    $requestData['brochure'] = uploader($request->file('brochure'), 'uploads/EstateManagement/Project');
                }
                unset($requestData['gallery']);
                $gallery = \App\Support\Estate::galleryFrom($request, 'uploads/EstateManagement/Project', $data->gallery);
                if ($gallery !== null) {
                    $requestData['gallery'] = $gallery;
                }

            // Normalise JSON fields: decode the JSON string from the form
            // so the model cast can re-encode it correctly into the json column.
            
            $data->update($requestData);
            return messageResponse('Item updated successfully', $data, 201);
        } catch (\Exception $e) {
            return messageResponse($e->getMessage(), [], 500, 'server_error');
        }
    }
}