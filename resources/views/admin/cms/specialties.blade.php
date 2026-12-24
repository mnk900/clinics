@extends('layouts.admin')

@section('title', 'Specialties & Department SEO')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <x-ui.card class="lg:col-span-4 space-y-4" padding="p-6">
        <h1 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-3">Add Clinical Specialty</h1>
        <form action="{{ route('admin.cms.categories.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <x-ui.input name="title" label="Specialty Name" required placeholder="e.g. Dental Care" />
            <x-ui.textarea name="description" label="Description" :rows="3" />
            <x-ui.input name="meta_title" label="SEO Page Title" />
            <x-ui.textarea name="meta_description" label="SEO Meta Description" :rows="2" />
            <x-ui.input type="url" name="canonical_url" label="Canonical URL (Optional)" />
            <x-ui.button type="submit" variant="primary" size="md" class="w-full" icon="plus">Save Specialty</x-ui.button>
        </form>
    </x-ui.card>

    <div class="lg:col-span-8 space-y-4">
        @foreach($categories as $cat)
        <x-ui.card padding="p-6" class="space-y-3">
            <form action="{{ route('admin.cms.categories.update', $cat) }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div class="flex flex-wrap justify-between items-center gap-2 border-b border-[#E6E9E5] pb-2">
                    <div class="flex items-center gap-2">
                        <strong class="text-sm text-[#182B28]">{{ $cat->title }}</strong>
                        <x-ui.badge variant="teal">/{{ $cat->slug }}</x-ui.badge>
                    </div>
                    <x-ui.badge variant="ivory">{{ $cat->services_count }} treatment(s)</x-ui.badge>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input type="text" name="title" value="{{ $cat->title }}" required class="mc-control text-xs">
                    <input type="text" name="meta_title" value="{{ $cat->meta_title }}" placeholder="SEO Page Title" class="mc-control text-xs">
                </div>
                <textarea name="description" rows="2" class="mc-control text-xs" placeholder="Specialty description...">{{ $cat->description }}</textarea>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input type="text" name="meta_description" value="{{ $cat->meta_description }}" placeholder="Meta Description" class="mc-control text-xs">
                    <input type="url" name="canonical_url" value="{{ $cat->canonical_url }}" placeholder="Canonical URL" class="mc-control text-xs">
                </div>
                <div class="flex justify-end">
                    <x-ui.button type="submit" variant="secondary" size="sm">Update Specialty</x-ui.button>
                </div>
            </form>
        </x-ui.card>
        @endforeach
    </div>
</div>
@endsection
