@extends('layouts.auth')
@section('title', 'Pilih cabang')
@section('main')
<h1 class="mt-6">Bekerja di mana hari ini?</h1>
<p class="mt-1.5 text-abu-600">Anda bisa berpindah kapan saja dari menu kiri.</p>
@if ($branches->isEmpty())
    <x-ui.alert tone="warning" title="Akun Anda belum punya akses ke cabang mana pun" class="mt-6">Minta admin perusahaan memberi peran untuk akun ini.</x-ui.alert>
    <form method="post" action="{{ route('logout') }}" class="mt-4">@csrf<button class="tombol-teks px-0">Keluar</button></form>
@else
    <form class="mt-6" data-auto-submit><label class="relative block"><span class="mb-1 block text-xs/[18px] font-semibold">Perusahaan</span>
        <select name="perusahaan" class="isian isian-besar appearance-none">@foreach ($branches->unique('company_id') as $b)<option value="{{ $b->company_id }}" @selected($b->company_id === $company)>{{ $b->company }}</option>@endforeach</select><x-ui.icon name="chevron-down" class="pointer-events-none absolute top-[37px] right-3.5 size-[18px]" />
    </label></form>
    <form method="post" class="mt-6">
        @csrf
        <fieldset><legend class="mb-2 text-xs/[18px] font-semibold">Cabang</legend>
            <div class="space-y-2">
                @foreach ($branches->where('company_id', $company) as $b)
                    <label class="flex h-[50px] cursor-pointer items-center gap-2 rounded-[10px] border border-abu-200 px-4 has-checked:border-2 has-checked:border-brand-600 has-checked:px-[15px]">
                        <input type="radio" name="branch_id" value="{{ $b->id }}" @checked($b->id === (session('branch_id') ?? $branches->where('company_id', $company)->first()->id)) class="size-5 appearance-none rounded-full border-2 border-abu-300 checked:border-[6px] checked:border-brand-600" required>
                        <span class="flex-1">{{ $b->name }}</span><span class="text-xs/[18px] text-abu-600">{{ $b->role }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <button class="tombol-besar mt-6">Lanjutkan</button>
    </form>
@endif
@endsection
