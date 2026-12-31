<?php

namespace Modules\Management\SaaSManagement\PlatformAdmin\Controller;

use App\Http\Controllers\Controller as BaseController;
use Illuminate\Http\Request;
use Modules\Management\SaaSManagement\PlatformAdmin\Database\Models\AuditLogModel as Audit;
use Modules\Management\SaaSManagement\PlatformReview\Database\Models\Model as Review;

/** Platform admin: customer reviews on the package pages. */
class ReviewAdminController extends BaseController
{
    public function index(Request $request)
    {
        $reviews = Review::with('plan:id,name')->orderBy('sort_order')->orderByDesc('id')
            ->when($request->input('search'), fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('business', 'like', "%{$s}%")))
            ->when(in_array($request->input('status'), ['published', 'hidden'], true), fn ($q) => $q->where('is_published', $request->input('status') === 'published'));

        return entityResponse($reviews->paginate(min(100, max(1, (int) $request->input('limit', 10))))->toArray() + [
            'counts' => ['published' => Review::where('is_published', true)->count(), 'hidden' => Review::where('is_published', false)->count()],
        ]);
    }

    public function show(int $id)
    {
        return entityResponse(Review::findOrFail($id));
    }

    public function store(Request $request)
    {
        $review = Review::create($this->validated($request));
        $this->audit($request, 'review.create', $review);

        return messageResponse('Saved', $review, 201);
    }

    public function update(Request $request, int $id)
    {
        $review = Review::findOrFail($id);
        $review->update($this->validated($request));
        $this->audit($request, 'review.update', $review);

        return messageResponse('Saved', $review);
    }

    public function destroy(Request $request, int $id)
    {
        $review = Review::findOrFail($id);
        $review->delete();
        $this->audit($request, 'review.delete', $review);

        return messageResponse('Deleted');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'plan_id'      => 'nullable|exists:plans,id',
            'name'         => 'required|string|max:80',
            'business'     => 'nullable|string|max:120',
            'website'      => 'nullable|url:http,https|max:200',
            'text.bn'      => 'nullable|required_without:text.en|string|max:1000',
            'text.en'      => 'nullable|string|max:1000',
            'rating'       => 'required|integer|between:1,5',
            'is_published' => 'boolean',
            'sort_order'   => 'nullable|integer|min:0',
        ], ['text.bn.required_without' => 'Write the review in at least one language.']);

        return ['sort_order' => (int) ($data['sort_order'] ?? 0), 'plan_id' => $data['plan_id'] ?? null] + $data;
    }

    private function audit(Request $request, string $action, Review $review): void
    {
        Audit::record($request->user('sanctum')->id, $action, null, ['review' => $review->id, 'name' => $review->name]);
    }
}
