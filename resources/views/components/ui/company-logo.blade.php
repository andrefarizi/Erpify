{{-- Logo perusahaan, atau lambang Erpify bila belum diunggah --}}
@if (json_decode(DB::table('companies')->where('id', session('company_id'))->value('data') ?? '{}')->logo ?? null)<img src="{{ route('company.logo') }}" alt="" {{ $attributes }}>@else<x-ui.mark class="size-7" />@endif
