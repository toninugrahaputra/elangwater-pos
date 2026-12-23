@extends('layouts.app')

@section('content')
@php
    $rule = app(\App\Services\WholesaleService::class)->rule();
    $units = \App\Models\Unit::query()->orderBy('name')->pluck('name');
    $editable = $user->can('products.edit');
@endphp
<!-- SKEMA HARGA: aturan grosir. Disimpan lewat PUT /api/pricing/wholesale (resources/js/wholesale.js) -->
<div id="section-master-harga" class="mx-auto w-full max-w-3xl space-y-6" data-permission="products.index">
    <div>
        <h2 class="text-2xl font-extrabold tracking-tight">Skema Harga</h2>
        <p class="text-fg-subtle text-sm mt-0.5">Atur kapan kasir memakai harga grosir. Harga retail dan grosir tiap barang diisi di Data Produk.</p>
    </div>

    <form id="wholesale-form" class="bg-white border border-line rounded-2xl p-6 sm:p-7" novalidate>
        <fieldset class="space-y-6" @disabled(! $editable)>
            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" name="enabled" class="mt-0.5 h-5 w-5 accent-accent" @checked($rule['enabled'])>
                <span>
                    <span class="block text-sm font-bold">Pakai harga grosir otomatis</span>
                    <span class="block text-xs text-fg-subtle mt-0.5">Kalau dimatikan, semua penjualan memakai harga retail.</span>
                </span>
            </label>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                @foreach (['galon' => 'Galon', 'karton' => 'Karton'] as $group => $label)
                <div class="field">
                    <label class="field-label" for="wholesale-min-{{ $group }}">Minimal {{ strtolower($label) }}</label>
                    <input type="number" id="wholesale-min-{{ $group }}" name="min_{{ $group }}" min="2" max="10000" step="1" value="{{ $rule['min'][$group] }}" class="field-input text-end tabular-nums">
                </div>
                @endforeach
            </div>
            <p class="text-xs text-fg-subtle">Merek dan ukuran boleh campur. Galon dan karton dihitung terpisah, dan hanya kelompok yang mencapai minimal yang mendapat harga grosir.</p>

            <div class="space-y-3">
                <h3 class="text-sm font-bold">Satuan yang dihitung</h3>
                @foreach ($units as $unit)
                <div class="flex items-center justify-between gap-4">
                    <label class="text-sm" for="wholesale-unit-{{ $loop->index }}">{{ $unit }}</label>
                    <select id="wholesale-unit-{{ $loop->index }}" data-unit="{{ $unit }}" class="field-input w-48">
                        @foreach (['galon' => 'Sebagai galon', 'karton' => 'Sebagai karton', '' => 'Tidak dihitung'] as $value => $text)
                        <option value="{{ $value }}" @selected(($rule['units'][$unit] ?? '') === $value)>{{ $text }}</option>
                        @endforeach
                    </select>
                </div>
                @endforeach
            </div>

            <p id="wholesale-error" class="text-sm text-danger-text" role="alert" hidden></p>
            @if ($editable)
            <div class="flex justify-end"><button type="submit" class="btn btn-primary">Simpan Aturan</button></div>
            @else
            <p class="text-xs text-fg-subtle">Hanya akun yang boleh mengubah produk yang bisa mengubah aturan ini.</p>
            @endif
        </fieldset>
    </form>
</div>
@endsection
