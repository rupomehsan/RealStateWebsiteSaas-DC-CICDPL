<?php

namespace Modules\Management\SaaSManagement\PlatformAdmin\Controller;

use App\Http\Controllers\Controller as BaseController;
use App\Support\EmailDesign;
use App\Support\PlatformSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Modules\Mail\SaasNoticeMail;
use Modules\Management\SaaSManagement\PlatformAdmin\Actions\LoginCode;
use Modules\Management\SaaSManagement\PlatformAdmin\Database\Models\AuditLogModel as Audit;

/** Platform admin → Settings: the SMTP account and how shops pay. Passwords go in, never out. */
class SettingsController extends BaseController
{
    private const SECRETS = ['mail' => 'password', 'payment' => 'store_password'];

    public function index()
    {
        return entityResponse([
            'mail'     => $this->hideSecret('mail'),
            'payment'  => $this->hideSecret('payment'),
            'email'    => EmailDesign::settings(),
            'security' => ['login_code' => (bool) (PlatformSettings::get('security')['login_code'] ?? false), 'email' => auth('sanctum')->user()?->email],
            'designs'  => collect(EmailDesign::DESIGNS)->map(fn ($d, $key) => ['key' => $key] + $d)->values(),
        ]);
    }

    public function mail(Request $request)
    {
        $data = $request->validate([
            'host'         => ['required', 'string', 'max:150', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'port'         => 'required|integer|between:1,65535',
            'encryption'   => 'required|in:tls,ssl,none',
            'username'     => 'nullable|string|max:150',
            'password'     => 'nullable|string|max:255',
            'from_address' => 'required|email|max:150',
        ]);

        return $this->save($request, 'mail', $data);
    }

    /** Sends a real message now and shows the mail server's own answer when it fails. */
    public function testMail(Request $request)
    {
        $to = $request->validate(['to' => 'required|email|max:150'])['to'];

        try {
            Mail::to($to)->send(new SaasNoticeMail('Test e-mail', ['ইমেইল সেটিংস ঠিকমতো কাজ করছে।']));
        } catch (\Throwable $e) {
            return messageResponse('E-mail was not sent: ' . mb_strimwidth($e->getMessage(), 0, 400, '…'), [], 422, 'error');
        }

        return messageResponse('Test e-mail sent');
    }

    /** The code by e-mail at login. It can only be switched on with a code that arrived, so nobody locks themselves out. */
    public function security(Request $request)
    {
        $data  = $request->validate(['login_code' => 'required|boolean', 'code' => 'nullable|string|max:10']);
        $admin = $request->user('sanctum');

        if ($data['login_code']) {
            if (blank($data['code'] ?? null)) {
                return LoginCode::send($admin);
            }
            if (!LoginCode::matches($admin, $data['code'])) {
                return messageResponse('The code is wrong or too old.', [], 422, 'error');
            }
        }

        PlatformSettings::put('security', ['login_code' => $data['login_code']]);
        Audit::record($admin->id, 'settings.update', null, ['part' => 'security', 'login_code' => $data['login_code']]);

        return messageResponse('Saved');
    }

    /** The look of the platform's e-mails, and whether the welcome mail shows the password. */
    public function email(Request $request)
    {
        $data = $request->validate($this->designRules() + ['send_password' => 'required|boolean', 'language' => ['sometimes', Rule::in(EmailDesign::LANGUAGES)]]);
        PlatformSettings::put('email', $data);
        Audit::record($request->user('sanctum')->id, 'settings.update', null, ['part' => 'email', 'design' => $data['design']]);

        return messageResponse('Saved', EmailDesign::settings());
    }

    /** A sample mail as HTML, in a design that need not be saved yet. */
    public function emailPreview(Request $request)
    {
        $data = $request->validate($this->designRules() + ['type' => ['required', Rule::in(EmailDesign::SAMPLES)], 'language' => ['nullable', Rule::in(EmailDesign::LANGUAGES)]]);
        app()->setLocale($data['language'] ?? EmailDesign::language());

        return entityResponse(['html' => view(
            EmailDesign::view($data['design']),
            EmailDesign::data(EmailDesign::sample($data['type']), $data['design'], $data['color'] ?? null)
        )->render()]);
    }

    private function designRules(): array
    {
        return ['design' => ['required', Rule::in(array_keys(EmailDesign::DESIGNS))], 'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/']];
    }

    public function payment(Request $request)
    {
        $rules = [
            'bank'           => 'nullable|string|max:1000',
            'note'           => 'nullable|string|max:500',
            'online'         => 'boolean',
            'sandbox'        => 'boolean',
            'store_id'       => 'nullable|required_if:online,true|string|max:100',
            'store_password' => ['nullable', 'string', 'max:255', Rule::requiredIf(
                fn () => $request->boolean('online') && empty(PlatformSettings::get('payment')['store_password'])
            )],
        ];
        foreach (array_keys(PlatformSettings::METHODS) as $key) {
            $rules[$key]           = ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9][0-9 \-]{9,}$/'];
            $rules["{$key}_type"]  = 'nullable|in:personal,merchant,agent';
        }

        return $this->save($request, 'payment', $request->validate($rules));
    }

    private function hideSecret(string $name): array
    {
        $value  = PlatformSettings::get($name);
        $secret = self::SECRETS[$name];
        $hasOne = !empty($value[$secret]);
        unset($value[$secret]);

        return $value + ["{$secret}_set" => $hasOne];
    }

    private function save(Request $request, string $name, array $data)
    {
        // An empty password field means: keep the one we have
        $secret = self::SECRETS[$name];
        if (blank($data[$secret] ?? null)) {
            $data[$secret] = PlatformSettings::get($name)[$secret] ?? null;
        }

        PlatformSettings::put($name, $data);
        Audit::record($request->user('sanctum')->id, 'settings.update', null, ['part' => $name]);

        return messageResponse('Saved', $this->hideSecret($name));
    }
}
