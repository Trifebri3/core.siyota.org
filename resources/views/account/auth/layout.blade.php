<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Pusat Akun YOTA')</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(145deg, #0F2A22 0%, #163A35 52%, #17644E 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #182B2A;
        }
        .card {
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.28);
            border: 1px solid rgba(255, 255, 255, 0.14);
        }
        .header {
            background: #163A35;
            color: #ffffff;
            padding: 20px 26px;
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .brand-mark {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.18);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 16px;
            color: #E7D3A8;
            flex-shrink: 0;
        }
        .brand-title { font-weight: 800; font-size: 15px; letter-spacing: 0.05em; }
        .brand-sub { font-size: 11px; color: #A8C5BC; margin-top: 2px; }
        .body { padding: 26px; }
        .badge {
            display: inline-block;
            background: #E8EFEC;
            color: #17644E;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 7px;
            margin-bottom: 10px;
        }
        h1 { font-size: 21px; font-weight: 800; color: #182B2A; line-height: 1.25; letter-spacing: -0.02em; }
        .desc { font-size: 13px; color: #5B6D6A; margin-top: 6px; line-height: 1.5; }
        .alert {
            margin-top: 16px;
            padding: 11px 13px;
            border-radius: 10px;
            font-size: 12.5px;
            line-height: 1.45;
        }
        .alert-success { background: #E8EFEC; color: #163A35; border: 1px solid #C5DDD4; }
        .alert-warning { background: #FEF6E6; color: #7C581A; border: 1px solid #F0D9A8; }
        .alert-error { background: #FEF2F2; color: #991B1B; border: 1px solid #FECACA; }
        form.stack { margin-top: 18px; display: flex; flex-direction: column; gap: 14px; }
        .field label {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            font-weight: 700;
            color: #182B2A;
            margin-bottom: 6px;
        }
        .field input {
            width: 100%;
            padding: 11px 13px;
            border-radius: 10px;
            border: 1px solid #D8E0DD;
            background: #FAFBFA;
            font-size: 13.5px;
            color: #182B2A;
            outline: none;
            transition: border-color 0.15s, background-color 0.15s;
        }
        .field input:focus {
            border-color: #17644E;
            background: #ffffff;
        }
        .row-between {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: #5B6D6A;
        }
        .checkbox-label {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            font-weight: 500;
        }
        a.link {
            color: #17644E;
            font-weight: 700;
            text-decoration: none;
        }
        a.link:hover { text-decoration: underline; }
        .btn-primary {
            width: 100%;
            padding: 12px 16px;
            border-radius: 10px;
            border: none;
            background: #17644E;
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.15s;
        }
        .btn-primary:hover { background: #135240; }
        .btn-google {
            width: 100%;
            padding: 11px 16px;
            border-radius: 10px;
            border: 1px solid #D8E0DD;
            background: #ffffff;
            color: #182B2A;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            transition: border-color 0.15s, background-color 0.15s;
        }
        .btn-google:hover { border-color: #17644E; background: #F8FAF9; }
        .divider-text {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 18px 0;
            color: #7D8E8B;
            font-size: 11.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .divider-text::before,
        .divider-text::after {
            content: "";
            flex: 1;
            height: 1px;
            background: #E2E8E5;
        }
        .footer-note {
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid #EEF2F0;
            text-align: center;
            font-size: 12.5px;
            color: #5B6D6A;
        }
        .btn-ghost {
            width: 100%;
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid #D8E0DD;
            background: #FAFBFA;
            color: #5B6D6A;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-ghost:hover { border-color: #94A3B8; color: #182B2A; }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <div class="brand-mark">Y</div>
            <div>
                <div class="brand-title">PUSAT AKUN YOTA</div>
                <div class="brand-sub">Single Sign-On Ekosistem SIYOTA &amp; MYOIN</div>
            </div>
        </div>
        <div class="body">
            @yield('content')
        </div>
    </div>
</body>
</html>
