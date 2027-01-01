@extends('layouts.app')
@section('title', $report->title)
@php($query = array_filter(['bulan' => request('bulan'), 'cabang' => $scope->branch, 'akun' => request('akun')]))
@section('main')
<x-ui.head :title="$report->title" :back="route('reports')" back-label="Laporan" :sub="$report->subtitle()">
    <span class="tak-cetak flex flex-wrap gap-2">
        @if (in_array('banding', $report::CONTROLS, true))<a href="{{ route('reports.show', [$report->slug] + $query + ($scope->compare ? [] : ['banding' => 1])) }}" @if ($scope->compare) aria-current="true" @endif class="tombol-putih aria-[current=true]:border-brand-600 aria-[current=true]:text-brand-600">Bandingkan periode</a>@endif
        <a href="{{ route('reports.export', [$report->slug] + $query + ($scope->compare ? ['banding' => 1] : [])) }}" class="tombol-putih"><x-ui.icon name="download" />Unduh Excel</a>
        <button type="button" data-print class="tombol-putih"><x-ui.icon name="printer" />Cetak</button>
    </span>
</x-ui.head>
@if ($report::CONTROLS)<form class="tak-cetak flex flex-wrap gap-2" data-auto-submit>
    @if (in_array('bulan', $report::CONTROLS, true))<x-ui.select label="Bulan" name="bulan" :options="$scope->months" :value="$scope->month" />@endif
    <x-ui.select label="Cabang" name="cabang" :options="$scope->choices" :value="$scope->branch" />
    @if ($accounts)<x-ui.select label="Akun" name="akun" :options="$accounts" :value="$report->account()->code" width="w-[280px]" />@endif
    @if ($scope->compare)<input type="hidden" name="banding" value="1">@endif
</form>@endif
@foreach ($blocks as $block)<x-report.block :block="$block" />@endforeach
@endsection
