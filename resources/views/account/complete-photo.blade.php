<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lengkapi Foto Profil — Pusat Akun YOTA</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(145deg, #0D381E 0%, #144D29 55%, #1D6B3B 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #0f172a;
        }
        .card {
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.28);
        }
        .header {
            background: #0D381E;
            color: #ffffff;
            padding: 24px 28px;
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .header img {
            height: 36px;
            width: auto;
            filter: brightness(0) invert(1);
        }
        .divider {
            width: 1px;
            height: 28px;
            background: rgba(255, 255, 255, 0.25);
        }
        .brand-title { font-weight: 800; font-size: 16px; letter-spacing: 0.06em; }
        .brand-sub { font-size: 11px; color: #a7f3d0; margin-top: 2px; }
        .body { padding: 28px; }
        .badge {
            display: inline-block;
            background: #e8f3eb;
            color: #144D29;
            font-size: 11px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 999px;
            margin-bottom: 12px;
        }
        h1 { font-size: 21px; font-weight: 800; color: #0f172a; line-height: 1.3; }
        .desc { font-size: 13px; color: #475569; margin-top: 8px; line-height: 1.55; }
        .user-box {
            margin-top: 18px;
            padding: 12px 14px;
            border-radius: 14px;
            background: #f4f6f3;
            border: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .user-name { font-size: 13px; font-weight: 700; color: #0f172a; }
        .user-email { font-size: 12px; color: #64748b; }
        .yota-id {
            font-family: ui-monospace, SFMono-Regular, monospace;
            font-size: 12px;
            font-weight: 700;
            color: #144D29;
            background: #ffffff;
            padding: 4px 10px;
            border-radius: 999px;
            border: 1px solid #cbd5e1;
        }
        .preview-wrap {
            margin: 22px 0 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
        }
        .avatar-ring {
            width: 124px;
            height: 124px;
            border-radius: 999px;
            border: 3px dashed #144D29;
            background: #f4f6f3;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            cursor: pointer;
        }
        .avatar-ring img { width: 100%; height: 100%; object-fit: cover; }
        .avatar-placeholder { font-size: 12px; color: #475569; text-align: center; padding: 12px; font-weight: 600; }
        .file-label {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 10px;
            background: #e8f3eb;
            color: #144D29;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }
        input[type="file"] { display: none; }
        .error {
            margin-top: 10px;
            padding: 10px 12px;
            border-radius: 12px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            font-size: 12px;
            font-weight: 600;
        }
        .btn {
            margin-top: 20px;
            width: 100%;
            padding: 13px 18px;
            border: none;
            border-radius: 14px;
            background: #144D29;
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s;
        }
        .btn:hover { background: #0D381E; }
        .hint { font-size: 11px; color: #64748b; text-align: center; margin-top: 12px; line-height: 1.5; }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <img src="/logo.png" alt="Yota Adiwidya Center">
            <div class="divider"></div>
            <div>
                <div class="brand-title">PUSAT AKUN</div>
                <div class="brand-sub">One Identity · YOTA Digital Ecosystem</div>
            </div>
        </div>
        <div class="body">
            <span class="badge">Langkah Wajib · Verifikasi Identitas</span>
            <h1>Unggah Foto Profil Anda</h1>
            <p class="desc">
                Untuk menjaga keamanan &amp; keaslian identitas di seluruh ekosistem YOTA (Hub, EDU, OS, dan RUMA), setiap pengguna wajib mengunggah foto profil yang jelas.
            </p>

            <div class="user-box">
                <div>
                    <div class="user-name">{{ $user->full_name }}</div>
                    <div class="user-email">{{ $user->email }}</div>
                </div>
                <span class="yota-id">{{ $user->yota_id }}</span>
            </div>

            <form method="POST" action="{{ route('account.photo.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="preview-wrap">
                    <label for="photoInput" class="avatar-ring" id="avatarRing">
                        <span class="avatar-placeholder" id="placeholderText">Klik untuk pilih foto</span>
                        <img id="previewImg" src="" alt="Preview" style="display:none;">
                    </label>
                    <label for="photoInput" class="file-label">Pilih Foto (JPG / PNG / WEBP · Maks 3 MB)</label>
                    <input id="photoInput" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required>
                </div>

                @error('photo')
                    <div class="error">{{ $message }}</div>
                @enderror

                <button type="submit" class="btn">Simpan Foto &amp; Lanjutkan ke Aplikasi →</button>
                <p class="hint">
                    Foto profil ini akan otomatis tersinkronisasi ke YOTA Hub, YOTA EDU, dan YOTA OS melalui satu YOTA ID.
                </p>
            </form>
        </div>
    </div>

    <script>
        const input = document.getElementById('photoInput');
        const img = document.getElementById('previewImg');
        const placeholder = document.getElementById('placeholderText');
        input.addEventListener('change', (e) => {
            const file = e.target.files && e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (ev) => {
                img.src = ev.target.result;
                img.style.display = 'block';
                placeholder.style.display = 'none';
            };
            reader.readAsDataURL(file);
        });
    </script>
</body>
</html>
