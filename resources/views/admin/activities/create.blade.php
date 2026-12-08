@extends('layouts.app')

@section('header')
        <x-admin.page-header title="Tambah Aktivitas">Aktivitas usaha ditampilkan pada halaman kategori dan halaman detail.</x-admin.page-header>
@endsection

@section('actions')
            <x-admin.back :href="route('admin.activities.index', array_filter(['category' => $activity->service_category_id]))" />
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.activities.store') }}" enctype="multipart/form-data" data-unsaved-guard {{ collect($errors->getBags())->contains(fn ($bag) => $bag->any()) ? 'data-unsaved-dirty' : '' }}>
        @include('admin.activities._form')
    </form>
@endsection
