<x-layouts.guest title="Masuk">
<main class="login-screen"><div class="login-stage">
 <div class="login-system-banner"><span><x-ui.icon name="shield"/> Pusat Sertifikasi TKSS</span><span>Portal pengajuan ST</span></div>
 <section class="login-card" aria-labelledby="login-title">
 <div class="login-brand"><img class="login-brand-image" src="{{ asset('logo.png') }}" alt="PUSSERTIF TKSS, Pusat Sertifikasi Teknologi Keamanan Siber dan Sandi" width="2172" height="724"></div>
 <h1 id="login-title" class="login-title">ST Workspace</h1><p class="login-subtitle">Sistem Manajemen Pengajuan &amp; Penyusunan Dokumen Security Target (ISO/IEC 15408)</p>
 @if(session('status'))<p class="login-notice" role="status">{{ session('status') }}</p>@endif
 @if($errors->any())<div class="ui-notice error" role="alert"><x-ui.icon name="info"/><div><strong>Login belum berhasil</strong><p>{{ $errors->first() }}</p></div></div>@endif
 <form method="post" action="{{ route('login') }}" class="login-form">@csrf
 <div class="login-field"><label for="email">Email Pegawai / Pemohon <span class="field-required">*</span></label><div class="login-input-wrap"><x-ui.icon name="user"/><input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@instansi.go.id" required autocomplete="username" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"></div></div>
 <div class="login-field"><div class="login-label-row"><label for="password">Kata Sandi <span class="field-required">*</span></label><small>Akun workspace Anda</small></div><div class="login-password-wrap"><x-ui.icon name="lock"/><input id="password" name="password" type="password" placeholder="Masukkan kata sandi" required autocomplete="current-password"><button class="login-password-toggle" type="button" data-password-toggle aria-label="Tampilkan password" aria-pressed="false"><x-ui.icon name="eye"/></button></div></div>
 <div class="login-auxiliary"><label class="login-remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Ingat sesi akun ini</label><a href="{{ route('password.request') }}">Lupa password?</a></div>
 <button class="login-submit" type="submit"><x-ui.icon name="logout"/> Masuk ke Sistem</button>
 </form>
 <div class="login-trust"><x-ui.icon name="shield"/><div><strong>Akses sesuai peran pengguna</strong><p>Gunakan akun yang diberikan administrator untuk mengakses proyek Anda.</p></div></div>
 <div class="login-card-footer"><a href="{{ route('privacy') }}">Kebijakan Privasi</a><span>Security Target Workspace</span></div>
 </section>
 <p class="login-footnote">Pusat Sertifikasi Teknologi Keamanan Siber dan Sandi<br>Kendala akses? Hubungi administrator workspace Anda.</p>
</div></main>
</x-layouts.guest>