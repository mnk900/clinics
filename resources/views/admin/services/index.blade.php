@extends('layouts.admin')

@section('title', 'Manage Treatments & Procedures')

@section('content')
<div x-data="{ editModalOpen: false, editData: {} }">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Add Service Form -->
        <div class="lg:col-span-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
            <h3 class="text-lg font-bold text-slate-900 font-heading border-b border-slate-100 pb-3">Add New Treatment</h3>

            <form action="{{ route('admin.services.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Category *</label>
                    <select name="category_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Treatment Title *</label>
                    <input type="text" name="title" required placeholder="e.g. Sapphire FUE Hair Transplant" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Treatment Banner Image</label>
                    <input type="file" name="image" accept="image/*" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-600 file:text-white hover:file:bg-teal-700">
                    <span class="text-[11px] text-slate-400">Upload procedure photo or banner (PNG, JPG, WEBP, SVG)</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Short Description *</label>
                    <textarea name="short_description" required rows="2" placeholder="Brief high-conversion summary..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Duration (Mins) *</label>
                        <input type="number" name="duration_minutes" value="30" min="15" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Fee (PKR)</label>
                        <input type="number" name="starting_price" placeholder="15000" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                    </div>
                </div>

                <div class="flex items-center gap-4 text-xs font-semibold text-slate-700 pt-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_featured" value="1" checked class="rounded border-slate-300 text-teal-600">
                        <span>Featured</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-teal-600">
                        <span>Active Status</span>
                    </label>
                </div>

                <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold py-3 rounded-xl transition shadow">
                    Save Treatment Service
                </button>
            </form>
        </div>

        <!-- Services Table -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <h3 class="text-lg font-bold text-slate-900 font-heading border-b border-slate-100 pb-3">Treatment Services Directory</h3>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-700">
                    <thead class="bg-slate-50 text-xs uppercase font-bold text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Image</th>
                            <th class="py-3 px-4">Title & Details</th>
                            <th class="py-3 px-4">Category</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Price (PKR)</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @forelse($services as $srv)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3.5 px-4">
                                @if($srv->image_path)
                                    <img src="{{ asset($srv->image_path) }}" class="w-12 h-12 rounded-lg object-cover border border-slate-200">
                                @else
                                    <div class="w-12 h-12 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400 text-xs font-bold">
                                        No Img
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 font-bold text-slate-900">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span>{{ $srv->title }}</span>
                                    @if($srv->is_featured)
                                        <span class="bg-teal-100 text-teal-800 text-[10px] font-bold px-2 py-0.5 rounded">FEATURED</span>
                                    @endif
                                </div>
                                <span class="text-xs text-slate-400 font-normal block">{{ $srv->duration_minutes }} mins duration</span>
                            </td>
                            <td class="py-3.5 px-4 text-xs font-semibold text-slate-500">
                                {{ $srv->category ? $srv->category->title : 'N/A' }}
                            </td>
                            <td class="py-3.5 px-4 text-xs">
                                <form action="{{ route('admin.services.toggle-status', $srv->id) }}" method="POST" class="inline">
                                    @csrf
                                    @if($srv->is_active)
                                        <button type="submit" title="Click to Deactivate" class="bg-emerald-100 text-emerald-800 text-xs font-bold px-2.5 py-1 rounded-full border border-emerald-200 hover:bg-rose-100 hover:text-rose-800 hover:border-rose-300 transition">
                                            ● Active
                                        </button>
                                    @else
                                        <button type="submit" title="Click to Activate" class="bg-slate-100 text-slate-500 text-xs font-bold px-2.5 py-1 rounded-full border border-slate-200 hover:bg-emerald-100 hover:text-emerald-800 hover:border-emerald-300 transition">
                                            ○ Inactive
                                        </button>
                                    @endif
                                </form>
                            </td>
                            <td class="py-3.5 px-4 text-xs font-bold text-emerald-600">
                                {{ number_format($srv->starting_price ?? 0) }}
                            </td>
                            <td class="py-3.5 px-4 text-right space-x-2">
                                <button type="button" @click="editData = {{ json_encode($srv) }}; editModalOpen = true" class="text-teal-600 hover:text-teal-800 text-xs font-bold">
                                    Edit
                                </button>

                                <form action="{{ route('admin.services.destroy', $srv->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" onclick="return confirm('Delete this treatment service?')" class="text-rose-600 hover:text-rose-800 text-xs font-bold">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                No treatment services created yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pt-4">
                {{ $services->links() }}
            </div>
        </div>

    </div>

    <!-- Edit Service Modal -->
    <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div @click.away="editModalOpen = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4 border border-slate-200">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-lg font-bold text-slate-900 font-heading">Edit Treatment Service</h3>
                <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600 font-bold text-xl">&times;</button>
            </div>

            <form :action="'{{ url('/admin/services') }}/' + editData.id" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')
                
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Category *</label>
                    <select name="category_id" x-model="editData.category_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Treatment Title *</label>
                    <input type="text" name="title" x-model="editData.title" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Replace Banner Image</label>
                    <input type="file" name="image" accept="image/*" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-600 file:text-white">
                    <span class="text-[11px] text-slate-400">Leave blank to keep existing image</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Short Description *</label>
                    <textarea name="short_description" x-model="editData.short_description" required rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Duration (Mins) *</label>
                        <input type="number" name="duration_minutes" x-model="editData.duration_minutes" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Fee (PKR)</label>
                        <input type="number" name="starting_price" x-model="editData.starting_price" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                    </div>
                </div>

                <div class="flex items-center gap-4 text-xs font-semibold text-slate-700 pt-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_featured" value="1" :checked="editData.is_featured" class="rounded border-slate-300 text-teal-600">
                        <span>Featured</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" :checked="editData.is_active" class="rounded border-slate-300 text-teal-600">
                        <span>Active Status</span>
                    </label>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-bold text-xs">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs shadow">Update Treatment</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
