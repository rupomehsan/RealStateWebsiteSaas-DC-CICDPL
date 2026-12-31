<?php

namespace Modules\Management\CrmManagement\Crm\Controller;

use App\Http\Controllers\Controller as BaseController;
use App\Support\Crm;
use App\Support\Pager;
use App\Support\SaleReturns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Management\CrmManagement\ContactRequest\Database\Models\Model as Message;
use Modules\Management\CrmManagement\Crm\Database\Models\SettingModel as Setting;
use Modules\Management\CrmManagement\CustomerCategory\Database\Models\Model as Group;
use Modules\Management\CrmManagement\CustomerContactHistory\Database\Models\Model as Note;
use Modules\Management\CrmManagement\CustomerNextContactDate\Database\Models\Model as FollowUp;
use Modules\Management\CustomerManagement\Customer\Database\Models\Model as Customer;
use Modules\Management\OrderManagement\Order\Database\Models\Model as Order;
use Modules\Management\UserManagement\User\Database\Models\Model as User;

/** CRM: customers, their groups, whom to call, messages from the website */
class Controller extends BaseController
{
    private const SEGMENTS = ['new', 'regular', 'away', 'none'];

    public function __construct()
    {
        // "Customers" itself is open in every package; these pages are the Professional ones
        $this->middleware(function ($request, $next) {
            abort_unless(Crm::on(), 403, 'This feature is not included in your package.');

            return $next($request);
        });
    }

    /* ───────────── customers ───────────── */

    public function customers(Request $request)
    {
        $data = $request->validate([
            'q' => 'nullable|string|max:100', 'group' => 'nullable|integer', 'segment' => ['nullable', Rule::in([...self::SEGMENTS, 'due'])],
            'sort' => 'nullable|in:last,bought,orders,name', 'page' => 'nullable|integer|min:1',
        ]);
        $done = Crm::catchUp();
        $dues = $this->dues();
        $q    = trim((string) ($data['q'] ?? ''));
        $key  = Crm::phoneKey($q);
        $page = $this->list()
            ->when($q !== '', fn ($w) => $w->where(function ($s) use ($q, $key) {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $s->where('customers.name', 'like', $like)->orWhere('customers.phone_number', 'like', $like)->orWhere('customers.email', 'like', $like)->orWhere('customers.phone_key', 'like', $like);
                $key && $s->orWhere('customers.phone_key', $key);
            }))
            ->when($data['group'] ?? null, fn ($w, $id) => $w->where('customers.customer_category_id', $id))
            ->when($data['segment'] ?? null, fn ($w, $s) => $s === 'due' ? $w->whereIn('customers.id', array_keys($dues)) : $this->segment($w, $s))
            ->tap(fn ($w) => match ($data['sort'] ?? 'last') {
                'bought' => $w->orderByDesc('t.bought'),
                'orders' => $w->orderByDesc('t.orders_count'),
                'name'   => $w->orderByRaw('customers.name IS NULL')->orderBy('customers.name'),
                default  => $w->orderByDesc('t.last_at'),
            })->orderByDesc('customers.id')->paginate(Pager::size($request));
        $groups = Group::pluck('title', 'id');

        return entityResponse([
            'items' => $page->getCollection()->map(fn ($c) => $this->row($c, $groups, $dues)), ...Pager::info($page),
            'groups' => $groups->map(fn ($title, $id) => ['id' => $id, 'title' => $title])->values(), 'working' => !$done,
        ]);
    }

    public function customer(int $id)
    {
        $c      = $this->list()->findOrFail($id);
        $dues   = Crm::dues();
        $orders = Order::where('customer_id', $id)->latest('id')->limit(50)->get();
        $sees   = $this->may('order-view');
        $back   = SaleReturns::sums($orders->pluck('id')->all());
        $first  = Order::where('customer_id', $id)->oldest('id')->first();
        $notes  = Note::where('customer_id', $id)->orderByDesc('date')->orderByDesc('id')->limit(100)->get();
        $calls  = FollowUp::where('customer_id', $id)->where('contact_status', 'pending')->orderBy('next_date')->get();
        $people = User::whereIn('id', $notes->pluck('employee_id')->filter())->pluck('name', 'id');

        return entityResponse($this->row($c, Group::pluck('title', 'id'), $this->dues($dues)) + [
            'email' => $c->email, 'division' => $c->division, 'district' => $c->district, 'thana' => $c->thana, 'address' => $c->address ?: $orders->first()?->delivery_address,
            'account' => (bool) $c->user_id, 'since' => ($first?->created_at ?? $c->created_at)?->toIso8601String(), 'from' => $this->from($first), 'today' => Crm::today(),
            'size' => $c->size, 'height' => $c->height, 'likes' => $c->likes, 'history' => Crm::history($id),
            'returned' => round((float) array_sum($back), 2),
            'orders'   => $sees ? $orders->map(fn ($o) => ['id' => $o->id, 'slug' => $o->slug, 'number' => $o->order_number, 'time' => $o->created_at?->toIso8601String(), 'pos' => $o->source === 'pos', 'status' => $o->order_status, 'total' => $o->total_amount, 'back' => $back[$o->id] ?? 0, 'due' => $dues[$o->id] ?? 0]) : [],
            'sees_orders' => $sees,
            'notes'    => $notes->map(fn ($n) => ['id' => $n->id, 'date' => $n->date, 'text' => $n->note, 'by' => $people[$n->employee_id] ?? null]),
            'calls'    => $calls->map(fn ($f) => ['id' => $f->id, 'date' => $f->next_date, 'why' => $f->note]),
            'messages' => $this->may('contact-request-view') ? Message::where('customer_id', $id)->latest('id')->limit(20)->get()->map(fn ($m) => $this->message($m)) : [],
            'groups'   => Group::orderBy('id')->get(['id', 'title']),
        ]);
    }

    public function addCustomer(Request $request)
    {
        $data = $this->customerData($request);

        return entityResponse(['id' => Customer::create($data + ['status' => 'active'])->id], 201);
    }

    public function changeCustomer(Request $request, int $id)
    {
        $customer = Customer::findOrFail($id);
        if ($request->boolean('only_group')) {
            $customer->update(['customer_category_id' => $request->validate(['group' => ['nullable', 'integer', tenant_exists('customer_categories')]])['group'] ?? null]);
        } else {
            $customer->update($this->customerData($request, $customer));
        }

        return entityResponse(['id' => $id]);
    }

    /** Out of the list; the orders stay, and a new order brings the customer back */
    public function deleteCustomer(int $id)
    {
        Customer::findOrFail($id)->delete();

        return entityResponse(['id' => $id]);
    }

    /** What was talked about; with a date it is also written down whom to call again */
    public function addNote(Request $request, int $id)
    {
        Customer::findOrFail($id);
        $data = $request->validate(['text' => 'required|string|max:2000'] + $this->next());
        DB::transaction(function () use ($data, $id) {
            $this->note($id, $data['text']);
            $this->plan($id, $data);
        });

        return entityResponse(['id' => $id], 201);
    }

    public function orderHistory(int $id)
    {
        $order = Order::findOrFail($id);
        if ($order->customer_id === null) {
            Crm::link($order);
            $order->refresh();
        }
        $customer = $order->customer_id ? Customer::find($order->customer_id) : null;

        return entityResponse($order->customer_id ? Crm::history($order->customer_id, $id) + [
            'customer' => $customer && $this->may('customer-details') ? ['id' => $customer->id, 'group' => Group::whereKey($customer->customer_category_id)->value('title'), 'size' => $customer->size, 'height' => $customer->height, 'likes' => $customer->likes] : null,
        ] : null);
    }

    /* ───────────── rules and texts ───────────── */

    public function settings()
    {
        return entityResponse(Crm::settings());
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'rules' => 'sometimes|array:delivered,away', 'rules.*' => 'array:on,days,why', 'rules.*.on' => 'required|boolean', 'rules.*.days' => 'required|integer|min:1|max:730', 'rules.*.why' => 'required|string|max:500',
            'texts' => 'sometimes|array|max:20', 'texts.*.title' => 'required|string|max:60', 'texts.*.text' => 'required|string|max:1000',
        ]);
        if (isset($data['texts'])) {
            $data['texts'] = array_map(fn ($t) => ['title' => $t['title'], 'text' => $t['text']], array_values($data['texts']));
        }
        Setting::updateOrCreate(['tenant_id' => tenancy()->id()], $data);

        return entityResponse(Crm::settings());
    }

    /* ───────────── groups ───────────── */

    public function groups()
    {
        Crm::catchUp();
        if (!Group::withTrashed()->exists()) {
            foreach (['VIP', 'পাইকারি'] as $title) {
                Group::create(['title' => $title, 'status' => 'active']);
            }
        }
        $own  = Customer::whereNotNull('customer_category_id')->groupBy('customer_category_id')->selectRaw('customer_category_id, COUNT(*) as n')->toBase()->pluck('n', 'customer_category_id');
        $auto = array_combine(self::SEGMENTS, array_map(fn ($s) => $this->segment($this->list(), $s)->count(), self::SEGMENTS));

        return entityResponse([
            'auto' => $auto + ['due' => count($this->dues())], 'away_days' => Crm::AWAY_DAYS,
            'own'  => Group::orderBy('id')->get()->map(fn ($g) => ['id' => $g->id, 'title' => $g->title, 'count' => (int) ($own[$g->id] ?? 0)]),
        ]);
    }

    public function saveGroup(Request $request, ?int $id = null)
    {
        $title = trim($request->validate(['title' => 'required|string|max:100'])['title']);
        if (Group::where('title', $title)->when($id, fn ($q) => $q->whereKeyNot($id))->exists()) {
            throw ValidationException::withMessages(['title' => 'There is already a group with this name.']);
        }
        $group = $id ? Group::findOrFail($id) : new Group(['status' => 'active']);
        $group->fill(['title' => $title])->save();

        return entityResponse(['id' => $group->id], $id ? 200 : 201);
    }

    public function deleteGroup(int $id)
    {
        DB::transaction(function () use ($id) {
            Group::findOrFail($id)->delete();
            Customer::withTrashed()->where('customer_category_id', $id)->update(['customer_category_id' => null]);
        });

        return entityResponse(['id' => $id]);
    }

    /* ───────────── whom to call ───────────── */

    public function followUps(Request $request)
    {
        $data  = $request->validate(['tab' => 'nullable|in:due,later,done', 'page' => 'nullable|integer|min:1']);
        $today = Crm::today();
        $open  = fn () => FollowUp::where('contact_status', 'pending')->whereIn('customer_id', Customer::select('id'));
        $tab   = $data['tab'] ?? 'due';
        $page  = (match ($tab) {
            'due'   => $open()->whereDate('next_date', '<=', $today)->orderBy('next_date'),
            'later' => $open()->whereDate('next_date', '>', $today)->orderBy('next_date'),
            'done'  => FollowUp::where('contact_status', 'done')->whereIn('customer_id', Customer::select('id'))->latest('updated_at'),
        })->orderBy('id')->paginate(Pager::size($request));
        $rows      = $page->getCollection();
        $customers = $this->list()->whereIn('customers.id', $rows->pluck('customer_id'))->get()->keyBy('id');
        $groups    = Group::pluck('title', 'id');
        $dues      = $this->dues();
        $last      = Note::whereIn('id', Note::whereIn('customer_id', $rows->pluck('customer_id'))->groupBy('customer_id')->selectRaw('MAX(id)'))->pluck('note', 'customer_id');

        return entityResponse([
            'items' => $rows->map(fn ($f) => ['id' => $f->id, 'date' => $f->next_date, 'why' => $f->note, 'last_note' => $last[$f->customer_id] ?? null, 'customer' => $this->row($customers[$f->customer_id], $groups, $dues)]),
            ...Pager::info($page), 'today' => $today,
            'counts' => ['due' => $open()->whereDate('next_date', '<=', $today)->count(), 'later' => $open()->whereDate('next_date', '>', $today)->count()],
        ]);
    }

    public function addFollowUp(Request $request)
    {
        $data = $request->validate(['customer_id' => ['required', 'integer', tenant_exists('customers')], 'next_date' => 'required|date_format:Y-m-d|after_or_equal:' . Crm::today()] + $this->next());
        Customer::findOrFail($data['customer_id']);

        return entityResponse(['id' => $this->plan($data['customer_id'], $data)->id], 201);
    }

    /** done: called, with what was said; move: another day; drop: no longer needed */
    public function changeFollowUp(Request $request, int $id)
    {
        $data = $request->validate(['action' => 'required|in:done,move,drop', 'text' => 'nullable|string|max:2000', 'next_date' => 'required_if:action,move|nullable|date_format:Y-m-d|after_or_equal:' . Crm::today()] + $this->next());
        DB::transaction(function () use ($data, $id) {
            $call = FollowUp::where('contact_status', 'pending')->lockForUpdate()->findOrFail($id);
            if ($data['action'] === 'drop') {
                return $call->delete();
            }
            if ($data['action'] === 'move') {
                return $call->update(['next_date' => $data['next_date'], 'reminded_at' => $data['next_date'] <= Crm::today() ? now() : null, 'note' => $data['why'] ?? $call->note]);
            }
            $call->update(['contact_status' => 'done', 'employee_id' => auth()->id()]);
            if (trim((string) ($data['text'] ?? '')) !== '') {
                $this->note($call->customer_id, $data['text']);
            }
            $this->plan($call->customer_id, $data);
        });

        return entityResponse(['id' => $id]);
    }

    /* ───────────── messages ───────────── */

    public function messages(Request $request)
    {
        $data = $request->validate(['stage' => 'nullable|in:not_served,in_progress,served', 'q' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1']);
        $q    = trim((string) ($data['q'] ?? ''));
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $page = Message::query()->when($data['stage'] ?? null, fn ($w, $s) => $this->stage($w, $s))
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like)->orWhere('message', 'like', $like)))
            ->latest('id')->paginate(Pager::size($request));

        return entityResponse([
            'items' => $page->getCollection()->map(fn ($m) => $this->message($m)), ...Pager::info($page),
            'counts' => ['not_served' => $this->stage(Message::query(), 'not_served')->count(), 'in_progress' => $this->stage(Message::query(), 'in_progress')->count()],
        ]);
    }

    public function changeMessage(Request $request, int $id)
    {
        $data = $request->validate(['stage' => 'required|in:not_served,in_progress,served', 'admin_note' => 'nullable|string|max:1000']);
        Message::findOrFail($id)->update(['serve_status' => $data['stage']] + ($request->has('admin_note') ? ['admin_note' => $data['admin_note']] : []));

        return entityResponse(['id' => $id]);
    }

    public function messageToCustomer(int $id)
    {
        $m = Message::findOrFail($id);
        if (!Crm::phoneKey($m->phone)) {
            throw ValidationException::withMessages(['phone' => 'This message has no usable phone number.']);
        }
        $customer = Crm::find($m->phone) ?? Customer::create(['name' => $m->name, 'phone_number' => Crm::phoneKey($m->phone), 'email' => $m->email, 'status' => 'active']);
        $m->update(['customer_id' => $customer->id]);

        return entityResponse(['id' => $customer->id], 201);
    }

    public function deleteMessage(int $id)
    {
        Message::findOrFail($id)->delete();

        return entityResponse(['id' => $id]);
    }

    /* ───────────── inside ───────────── */

    private function list(): Builder
    {
        return Customer::query()->leftJoinSub(Crm::totals(), 't', 't.customer_id', '=', 'customers.id')->select('customers.*', 't.orders_count', 't.last_at', 't.bought');
    }

    private function segment(Builder $w, string $segment): Builder
    {
        $since = now()->subDays(Crm::AWAY_DAYS)->toDateTimeString();

        return match ($segment) {
            'none'    => $w->whereNull('t.orders_count'),
            'away'    => $w->where('t.last_at', '<', $since),
            'new'     => $w->where('t.orders_count', 1)->where('t.last_at', '>=', $since),
            'regular' => $w->where('t.orders_count', '>', 1)->where('t.last_at', '>=', $since),
        };
    }

    /** @return array<int, float> customer id => still to pay */
    private function dues(?array $orders = null): array
    {
        $orders ??= Crm::dues();
        $sum = [];
        foreach (Order::withTrashed()->whereIn('id', array_keys($orders))->where('customer_id', '>', 0)->pluck('customer_id', 'id') as $order => $customer) {
            $sum[$customer] = round(($sum[$customer] ?? 0) + $orders[$order], 2);
        }

        return $sum;
    }

    private function row(Customer $c, $groups, array $dues): array
    {
        return [
            'id' => $c->id, 'name' => $c->name, 'phone' => $c->phone_number, 'group_id' => isset($groups[$c->customer_category_id]) ? (int) $c->customer_category_id : null, 'group' => $groups[$c->customer_category_id] ?? null,
            'segment' => Crm::segment((int) $c->orders_count, $c->last_at), 'orders_count' => (int) $c->orders_count, 'bought' => round((float) $c->bought, 2), 'due' => $dues[$c->id] ?? 0,
            'last' => $c->last_at ? \Illuminate\Support\Carbon::parse($c->last_at)->toIso8601String() : null,
        ];
    }

    private function stage(Builder $w, string $stage): Builder
    {
        return $stage === 'not_served' ? $w->where(fn ($s) => $s->whereNull('serve_status')->orWhere('serve_status', $stage)) : $w->where('serve_status', $stage);
    }

    private function message(Message $m): array
    {
        return ['id' => $m->id, 'name' => $m->name, 'phone' => $m->phone, 'email' => $m->email, 'company' => $m->company_name, 'topic' => $m->topic, 'text' => $m->message, 'stage' => $m->serve_status ?: 'not_served',
            'admin_note' => $m->admin_note, 'customer_id' => $m->customer_id, 'time' => $m->created_at?->toIso8601String()];
    }

    private function customerData(Request $request, ?Customer $now = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120', 'phone' => 'required|string|max:20', 'email' => 'nullable|email|max:150', 'address' => 'nullable|string|max:500',
            'size' => 'nullable|string|max:60', 'height' => 'nullable|string|max:60', 'likes' => 'nullable|string|max:500',
            'district' => 'nullable|string|max:100', 'thana' => 'nullable|string|max:100', 'group' => ['nullable', 'integer', tenant_exists('customer_categories')],
        ]);
        $key = Crm::phoneKey($data['phone']);
        if (!$key) {
            throw ValidationException::withMessages(['phone' => 'Please write a right phone number, like 01712345678.']);
        }
        if ($now?->user_id && $key !== $now->phone_key) {
            throw ValidationException::withMessages(['phone' => 'This customer logs in to the website with this number, so it cannot be changed here.']);
        }
        if (Customer::where('phone_key', $key)->when($now, fn ($q) => $q->whereKeyNot($now->id))->exists() && $key !== $now?->phone_key) {
            throw ValidationException::withMessages(['phone' => 'There is already a customer with this number.']);
        }

        return ['name' => $data['name'], 'phone_number' => $key, 'email' => $data['email'] ?? null, 'address' => $data['address'] ?? null, 'district' => $data['district'] ?? null, 'thana' => $data['thana'] ?? null, 'customer_category_id' => $data['group'] ?? null,
            'size' => $data['size'] ?? null, 'height' => $data['height'] ?? null, 'likes' => $data['likes'] ?? null];
    }

    private function next(): array
    {
        return ['next_date' => 'nullable|date_format:Y-m-d|after_or_equal:' . Crm::today(), 'why' => 'nullable|string|max:500'];
    }

    private function note(int $customerId, string $text): void
    {
        Note::create(['customer_id' => $customerId, 'employee_id' => auth()->id(), 'date' => Crm::today(), 'note' => trim($text), 'contact_history_status' => 'held', 'status' => 'active']);
    }

    private function plan(int $customerId, array $data): ?FollowUp
    {
        // for today there is no need to ring: they are writing it right now
        return empty($data['next_date']) ? null : FollowUp::create(['customer_id' => $customerId, 'employee_id' => auth()->id(), 'next_date' => $data['next_date'], 'note' => $data['why'] ?? null,
            'contact_status' => 'pending', 'reminded_at' => $data['next_date'] <= Crm::today() ? now() : null, 'status' => 'active']);
    }

    private function may(string $slug): bool
    {
        $role = auth()->user()->role()->with('permissions')->first();

        return $role && ($role->serial_no == 1 || $role->hasAnyPermission([$slug]));
    }

    /** Where the first order came from */
    private function from(?Order $o): ?string
    {
        return match (true) {
            !$o                               => null,
            $o->source === 'pos'              => 'shop',
            (bool) ($o->utm_source ?: $o->fbclid) => mb_substr($o->utm_source ?: 'facebook', 0, 40),
            default                           => 'website',
        };
    }
}
