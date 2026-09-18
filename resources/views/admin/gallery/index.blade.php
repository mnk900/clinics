@extends('layouts.admin')

@section('title', 'Before & After Transformation Gallery')

@section('content')
<div x-data="{ editModalOpen: false, editData: {} }">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Add Gallery Case Form -->
        <div class="lg:col-span-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
            <h3 class="text-lg font-bold text-slate-900 font-heading border-b border-slate-100 pb-3">Publish Clinical Case</h3>

            <form action="{{ route('admin.gallery.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Case Title *</label>
                    <input type="text" name="title" required placeholder="e.g. FUE Hair Transplant 3800 Grafts" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Related Treatment Service</label>
                    <select name="service_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                        <option value="">General Clinical Case</option>
                        @foreach($services as $srv)
                            <option value="{{ $srv->id }}">{{ $srv->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Before Treatment Image</label>
                    <input type="file" name="before_image" accept="image/*" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-600 file:text-white hover:file:bg-teal-700">
                    <span class="text-[11px] text-slate-400">Upload initial pre-procedure condition photo</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">After Treatment Image</label>
                    <input type="file" name="after_image" accept="image/*" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-600 file:text-white hover:file:bg-teal-700">
                    <span class="text-[11px] text-slate-400">Upload final post-procedure outcome photo</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Case Summary / Patient Notes *</label>
                    <textarea name="case_summary" required rows="3" placeholder="Describe patient age, Norwood stage/dental condition, and results timeline..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm"></textarea>
                </div>

                <div class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="checkbox" name="is_published" value="1" checked class="rounded border-slate-300 text-teal-600">
                    <span>Publish to Live Website</span>
                </div>

                <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold py-3 rounded-xl transition shadow">
                    Publish Clinical Case
                </button>
            </form>
        </div>

        <!-- Gallery Cases Grid -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <h3 class="text-lg font-bold text-slate-900 font-heading border-b border-slate-100 pb-3">Transformation Gallery Cases</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach($cases as $c)
                <div class="bg-slate-50 rounded-2xl p-5 border border-slate-200 space-y-3 flex flex-col justify-between">
                    <div class="space-y-3">
                        <div class="grid grid-cols-2 gap-2 rounded-xl overflow-hidden relative">
                            <div class="relative">
                                <img src="{{ asset($c->before_image_path) }}" class="w-full h-32 object-cover">
                                <span class="absolute bottom-1 left-1 bg-slate-900/80 text-white text-[9px] font-bold px-1.5 py-0.5 rounded">BEFORE</span>
                            </div>
                            <div class="relative">
                                <img src="{{ asset($c->after_image_path) }}" class="w-full h-32 object-cover">
                                <span class="absolute bottom-1 left-1 bg-emerald-600/90 text-white text-[9px] font-bold px-1.5 py-0.5 rounded">AFTER</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-bold text-teal-700 uppercase bg-teal-100 px-2 py-0.5 rounded">{{ $c->service ? $c->service->title : 'General' }}</span>
                            <form action="{{ route('admin.gallery.toggle-status', $c->id) }}" method="POST" class="inline">
                                @csrf
                                @if($c->is_published)
                                    <button type="submit" title="Click to Unpublish" class="bg-emerald-100 text-emerald-800 text-[10px] font-bold px-2 py-0.5 rounded-full border border-emerald-200 hover:bg-rose-100 hover:text-rose-800 transition">
                                        ● Published
                                    </button>
                                @else
                                    <button type="submit" title="Click to Publish" class="bg-slate-200 text-slate-600 text-[10px] font-bold px-2 py-0.5 rounded-full border border-slate-300 hover:bg-emerald-100 hover:text-emerald-800 transition">
                                        ○ Draft
                                    </button>
                                @endif
                            </form>
                        </div>

                        <h4 class="font-bold text-slate-900 text-sm leading-snug">{{ $c->title }}</h4>
                        <p class="text-xs text-slate-500 line-clamp-2">{{ $c->case_summary }}</p>
                    </div>

                    <div class="pt-3 border-t border-slate-200 flex items-center justify-between text-xs">
                        <button type="button" @click="editData = {{ json_encode($c) }}; editModalOpen = true" class="text-teal-600 hover:text-teal-800 font-bold">
                            Edit Case
                        </button>

                        <form action="{{ route('admin.gallery.destroy', $c->id) }}" method="POST" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" onclick="return confirm('Delete this transformation case?')" class="text-rose-600 hover:text-rose-800 font-bold">
                                Delete Case
                            </button>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

    </div>

    <!-- Edit Gallery Case Modal -->
    <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div @click.away="editModalOpen = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4 border border-slate-200">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-lg font-bold text-slate-900 font-heading">Edit Transformation Case</h3>
                <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600 font-bold text-xl">&times;</button>
            </div>

            <form :action="'{{ url('/admin/gallery') }}/' + editData.id" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Case Title *</label>
                    <input type="text" name="title" x-model="editData.title" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Related Treatment Service</label>
                    <select name="service_id" x-model="editData.service_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                        <option value="">General Clinical Case</option>
                        @foreach($services as $srv)
                            <option value="{{ $srv->id }}">{{ $srv->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Replace Before Image</label>
                    <input type="file" name="before_image" accept="image/*" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-600 file:text-white">
                    <span class="text-[11px] text-slate-400">Leave blank to retain current before photo</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Replace After Image</label>
                    <input type="file" name="after_image" accept="image/*" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-600 file:text-white">
                    <span class="text-[11px] text-slate-400">Leave blank to retain current after photo</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Case Summary / Patient Notes *</label>
                    <textarea name="case_summary" x-model="editData.case_summary" required rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm"></textarea>
                </div>

                <div class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="checkbox" name="is_published" value="1" :checked="editData.is_published" class="rounded border-slate-300 text-teal-600">
                    <span>Publish to Live Website</span>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-bold text-xs">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs shadow">Update Case</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
