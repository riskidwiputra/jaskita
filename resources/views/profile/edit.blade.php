<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="font-display text-2xl text-navy">Pengaturan profil</h1>
            <p class="mt-1 text-sm text-muted">Perbarui nama pengguna, email masuk, dan kata sandi akun admin.</p>
        </div>
    </x-slot>

    <div class="max-w-3xl space-y-6">
        <section class="rounded-2xl border border-border bg-surface p-5 shadow-sm sm:p-7">
            <div class="mb-5">
                <h2 class="font-display text-xl text-foreground">Informasi akun</h2>
                <p class="mt-1 text-sm text-muted">Nama pengguna akan ditampilkan pada panel admin.</p>
            </div>

            @if (session('status') === 'profile-updated')
                <p class="mb-4 rounded-xl border border-success/20 bg-success/10 px-4 py-3 text-sm text-success">Profil berhasil diperbarui.</p>
            @endif

            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('PATCH')
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-semibold">Nama pengguna</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->nama) }}" required maxlength="255" autocomplete="name" class="w-full rounded-xl border border-border bg-white px-3.5 py-2.5 text-sm focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10">
                    @error('name')<p class="mt-1.5 text-xs text-danger">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-sm font-semibold">Email untuk masuk</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="191" autocomplete="email" class="w-full rounded-xl border border-border bg-white px-3.5 py-2.5 text-sm focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10">
                    @error('email')<p class="mt-1.5 text-xs text-danger">{{ $message }}</p>@enderror
                </div>

                <div class="pt-1">
                    <button type="submit" class="rounded-xl bg-navy px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-navy-light">Simpan profil</button>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-border bg-surface p-5 shadow-sm sm:p-7">
            <div class="mb-5">
                <h2 class="font-display text-xl text-foreground">Ganti kata sandi</h2>
                <p class="mt-1 text-sm text-muted">Masukkan kata sandi saat ini untuk mengonfirmasi perubahan.</p>
            </div>

            @if (session('status') === 'password-updated')
                <p class="mb-4 rounded-xl border border-success/20 bg-success/10 px-4 py-3 text-sm text-success">Kata sandi berhasil diperbarui.</p>
            @endif

            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="update_password_current_password" class="mb-1.5 block text-sm font-semibold">Kata sandi saat ini</label>
                    <input id="update_password_current_password" name="current_password" type="password" required autocomplete="current-password" class="w-full rounded-xl border border-border bg-white px-3.5 py-2.5 text-sm focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10">
                    @error('current_password', 'updatePassword')<p class="mt-1.5 text-xs text-danger">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="update_password_password" class="mb-1.5 block text-sm font-semibold">Kata sandi baru</label>
                    <input id="update_password_password" name="password" type="password" required autocomplete="new-password" class="w-full rounded-xl border border-border bg-white px-3.5 py-2.5 text-sm focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10">
                    @error('password', 'updatePassword')<p class="mt-1.5 text-xs text-danger">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="update_password_password_confirmation" class="mb-1.5 block text-sm font-semibold">Konfirmasi kata sandi baru</label>
                    <input id="update_password_password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="w-full rounded-xl border border-border bg-white px-3.5 py-2.5 text-sm focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10">
                </div>

                <div class="pt-1">
                    <button type="submit" class="rounded-xl bg-navy px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-navy-light">Perbarui kata sandi</button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
