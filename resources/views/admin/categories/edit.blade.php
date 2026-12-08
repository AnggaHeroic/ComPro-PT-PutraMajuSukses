@extends('layouts.app')

@section('header')
        <x-admin.page-header title="Edit Kategori">
            {{ $category->name }}
            <x-slot:meta>
                <x-admin.last-changed :subject="$category" :since="$category->updated_at" :created="$category->created_at" class="lg:border-l lg:border-gray-300 lg:pl-3" />
            </x-slot:meta>
        </x-admin.page-header>
@endsection

@section('actions')
            <x-admin.back :href="route('admin.categories.index')" />
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.categories.update', $category) }}" enctype="multipart/form-data" data-unsaved-guard {{ collect($errors->getBags())->contains(fn ($bag) => $bag->any()) ? 'data-unsaved-dirty' : '' }}>
        @method('PUT')
        @include('admin.categories._form')
    </form>
@endsection
