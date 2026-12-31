<?php
/*
|--------------------------------------------------------------------------
| entityResponse
|--------------------------------------------------------------------------
*/
if (!function_exists('entityResponse')) {
    function entityResponse($data = null, $statusCode = 200, $status = 'success', $message = null)
    {
        $payload = ['status' => $status, 'statusCode' => $statusCode, 'data' => $data];

        if ($message) {
            $payload['message'] = $message;
        }

        return response($payload, $statusCode);
    }
}
/*
|--------------------------------------------------------------------------
| messageResponse
|--------------------------------------------------------------------------
*/
if (!function_exists('messageResponse')) {
    function messageResponse($message = '', $data = [], $statusCode = 200, $status = 'success')
    {
        // What the database says names tables and holds data: it goes to the log and to us, never to the screen
        if (is_string($message) && str_contains($message, 'SQLSTATE')) {
            \Illuminate\Support\Facades\Log::error($message);
            app()->isProduction() && \App\Support\Alert::send('Error on the site', 'Database: ' . mb_strimwidth(strtok($message, '('), 0, 200, '…') . "\nPage: " . request()->method() . ' /' . request()->path(), 'db ' . request()->path());
            $message = 'Something went wrong. Please try again.';
        }

        // a Bangla sentence is the key of its English in lang/en.json
        if (is_string($message) && preg_match('/[\x{0980}-\x{09F1}]/u', $message)) {
            $message = __($message);
        }

        return response(['status' => $status, 'statusCode' => $statusCode, 'message' => $message, 'data' => $data], $statusCode);
    }
}
/*
|--------------------------------------------------------------------------
| additionalValidation
|--------------------------------------------------------------------------
*/
if (!function_exists('additionalValidation')) {
    function additionalValidation($data)
    {
        $errorPayload = [];
        if ($data && count($data) > 0) {
            foreach ($data as $key => $value) {
                $errorPayload[$value] = [
                    $value . ' is required'
                ];
            }
        }
        return response()->json([
            'status' => 'validation_error',
            'errors' => $errorPayload
        ], 422);
    }
}
