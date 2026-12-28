@extends('layouts.app')
@section('title', 'Pemeriksaan data')
@section('main')
<x-ui.head title="Pemeriksaan data" sub="Mencocokkan ulang semua mutasi stok dan jurnal dari awal." />
@if ($report === null)@include('pages.reports.engine-off')@else
@if ($report['problems'])<x-ui.alert tone="danger" title="Ada data yang tidak cocok"><ul>@foreach ($report['problems'] as $p)<li>{{ $p }}</li>@endforeach</ul></x-ui.alert>
@else<x-ui.alert tone="success" title="Semua data cocok">{{ number_format($report['movements'], 0, ',', '.') }} mutasi stok dan {{ number_format($report['entries'], 0, ',', '.') }} jurnal sudah diperiksa.</x-ui.alert>@endif
@endif
@endsection
