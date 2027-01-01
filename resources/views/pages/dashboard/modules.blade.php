@extends('layouts.app')
@section('title', 'Semua modul')
@section('main')
<x-ui.head title="Semua modul" sub="Pilih modul yang ingin dibuka. Modul yang paling sering Anda pakai ada di atas." />
<x-bento.grid :tiles="$tiles" class="xl:auto-rows-[148px]!" />
@endsection
