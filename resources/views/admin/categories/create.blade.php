@extends('layouts.app')

@section('header')
        <x-admin.page-header title="Tambah Kategori">Kategori mengelompokkan aktivitas usaha di halaman Layanan &amp; Jasa.</x-admin.page-header>
@endsection

@section('actions')
            <x-admin.back :href="route('admin.categories.index')" />
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data" data-unsaved-guard {{ collect($errors->getBags())->contains(fn ($bag) => $bag->any()) ? 'data-unsaved-dirty' : '' }}>
        @include('admin.categories._form')
    </form>
@endsection
