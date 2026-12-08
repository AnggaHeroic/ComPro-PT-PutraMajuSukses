@extends('layouts.app')

@section('header')
        <x-admin.page-header title="Edit Aktivitas">
            {{ $activity->name }}
            <x-slot:meta>
                <x-admin.last-changed :subject="$activity" :since="$activity->updated_at" :created="$activity->created_at" class="lg:border-l lg:border-gray-300 lg:pl-3" />
            </x-slot:meta>
        </x-admin.page-header>
@endsection

@section('actions')
            <x-ui.button variant="secondary" size="sm" :href="route('admin.gallery.show', $activity)">Kelola galeri</x-ui.button>
            <x-admin.back :href="route('admin.activities.index', ['category' => $activity->service_category_id])" />
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.activities.update', $activity) }}" enctype="multipart/form-data" data-unsaved-guard {{ collect($errors->getBags())->contains(fn ($bag) => $bag->any()) ? 'data-unsaved-dirty' : '' }}>
        @method('PUT')
        @include('admin.activities._form')
    </form>
@endsection
