@extends('layouts.base')
@section('title', $title)
@section('body')
<main class="mx-auto flex min-h-screen max-w-md flex-col items-center justify-center gap-4 px-6 text-center"><x-ui.logo /><h1>{{ $title }}</h1><p class="text-abu-600">{{ $slot }}</p><a href="/" class="tombol-utama">Kembali ke ringkasan</a></main>
@endsection
