@extends('layouts.app')

@section('content')
<!-- AKUN - UBAH KATA SANDI. Untuk semua user yang login; logika di resources/js/account.js -->
<div id="section-akun-password" data-change-password class="space-y-6 max-w-xl">
    <div>
        <h2 class="text-2xl font-extrabold tracking-tight">Ubah Kata Sandi</h2>
        <p class="text-fg-subtle text-sm mt-0.5">Akun: <span class="font-semibold text-fg-secondary">{{ $user->email }}</span>. Setelah kata sandi diganti, perangkat lain akan diminta masuk kembali.</p>
    </div>

    <div class="bg-white border border-line rounded-2xl p-6 shadow-sm">
        <form id="change-password-form" class="space-y-5" novalidate autocomplete="off">
            <div class="field">
                <label class="field-label" for="cp-current">Kata sandi saat ini <span class="text-danger-text">*</span></label>
                <div class="flex gap-2">
                    <input id="cp-current" name="current_password" type="password" required autocomplete="current-password" class="field-input flex-1 min-w-0">
                    <button type="button" class="btn btn-secondary" data-toggle-password="cp-current" aria-pressed="false">Tampilkan</button>
                </div>
                <p data-error-for="current_password" class="field-error hidden" role="alert"></p>
            </div>

            <div class="field">
                <label class="field-label" for="cp-new">Kata sandi baru <span class="text-danger-text">*</span></label>
                <div class="flex gap-2">
                    <input id="cp-new" name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="cp-new-hint" class="field-input flex-1 min-w-0">
                    <button type="button" class="btn btn-secondary" data-toggle-password="cp-new" aria-pressed="false">Tampilkan</button>
                </div>
                <p id="cp-new-hint" class="field-hint">Minimal 8 karakter, berbeda dari kata sandi saat ini, dan tidak berupa kata sandi umum seperti "password" atau "12345678".</p>
                <p data-error-for="password" class="field-error hidden" role="alert"></p>
            </div>

            <div class="field">
                <label class="field-label" for="cp-confirm">Ulangi kata sandi baru <span class="text-danger-text">*</span></label>
                <div class="flex gap-2">
                    <input id="cp-confirm" name="password_confirmation" type="password" required autocomplete="new-password" class="field-input flex-1 min-w-0">
                    <button type="button" class="btn btn-secondary" data-toggle-password="cp-confirm" aria-pressed="false">Tampilkan</button>
                </div>
                <p data-error-for="password_confirmation" class="field-error hidden" role="alert"></p>
            </div>

            <p id="cp-error" class="field-summary-error hidden" role="alert"></p>

            <div class="flex justify-end pt-1">
                <button type="submit" id="cp-submit" class="btn btn-primary">Simpan Kata Sandi</button>
            </div>
        </form>
    </div>
</div>
@endsection
