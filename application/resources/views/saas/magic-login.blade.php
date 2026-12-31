<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="robots" content="noindex"><title>{{ __('লগইন হচ্ছে…') }}</title></head>
<body style="font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;color:#475569">
<p>{{ __('লগইন হচ্ছে…') }}</p>
<script>
    localStorage.setItem('auth_token', @json($token));
    localStorage.setItem('auth_role', @json((string) $roleId));
    location.replace(@json($redirect));
</script>
</body>
</html>
