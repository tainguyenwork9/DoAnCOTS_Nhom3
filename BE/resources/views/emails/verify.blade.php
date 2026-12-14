<!doctype html>
<html lang="{{ app()->getLocale() }}">
<body style="margin:0;padding:32px;background:#f5f7fa;font-family:Arial,sans-serif;color:#111827">
    <div style="max-width:480px;margin:0 auto;background:#fff;border-radius:12px;padding:32px;border:1px solid #e5e7eb">
        <p style="margin:0 0 16px;font-size:18px">{{ __('Chào :ten,', ['ten' => $user->ten]) }}</p>
        <p style="margin:0 0 24px;line-height:22px;color:#4b5565">{{ __('Bấm nút bên dưới để kích hoạt tài khoản VDS. Liên kết có hiệu lực trong 60 phút.') }}</p>
        <a href="{{ $url }}" style="display:inline-block;background:#1d4ed8;color:#fff;text-decoration:none;padding:12px 20px;border-radius:8px">{{ __('Kích hoạt tài khoản') }}</a>
        <p style="margin:24px 0 0;font-size:13px;color:#6b7487">{{ __('Nếu bạn không đăng ký, hãy bỏ qua email này.') }}</p>
    </div>
</body>
</html>
