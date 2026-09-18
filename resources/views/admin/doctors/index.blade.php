@extends('layouts.admin')

@section('title', 'Doctor & Specialist Directory')

@section('content')
<div x-data="{ editModalOpen: false, editData: {} }">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Add Doctor Form -->
        <div class="lg:col-span-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
            <h3 class="text-lg font-bold text-slate-900 font-heading border-b border-slate-100 pb-3">Register Specialist</h3>

            <form action="{{ route('admin.doctors.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Doctor Name *</label>
                    <input type="text" name="name" required placeholder="e.g. Dr. Ayesha Ahmed" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Doctor Profile Avatar / Photo</label>
                    <input type="file" name="avatar" accept="image/*" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-600 file:text-white hover:file:bg-teal-700">
                    <span class="text-[11px] text-slate-400">Upload portrait photo or avatar (JPG, PNG, WEBP, SVG)</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Clinical Title *</label>
                    <input type="text" name="title" required placeholder="e.g. Senior Hair Transplant Surgeon" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Qualifications *</label>
                    <input type="text" name="qualification_summary" required placeholder="e.g. MBBS, FCPS (Dermatology)" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Doctor Biography</label>
                    <textarea name="bio" rows="3" placeholder="Brief clinical background and achievements..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm"></textarea>
                </div>

                <div class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-teal-600">
                    <span>Active Clinical Status</span>
                </div>

                <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold py-3 rounded-xl transition shadow">
                    Save Doctor Profile
                </button>
            </form>
        </div>

        <!-- Doctors Directory -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <h3 class="text-lg font-bold text-slate-900 font-heading border-b border-slate-100 pb-3">Registered Doctors</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($specialists as $doc)
                <div class="bg-slate-50 p-5 rounded-2xl border border-slate-200 flex flex-col justify-between space-y-4">
                    <div class="flex items-start gap-4">
                        <img src="{{ asset($doc->avatar_path ?? 'images/doctors/dr-farhan.svg') }}" class="w-14 h-14 rounded-full object-cover border-2 border-slate-300 shadow-sm shrink-0">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <h4 class="font-bold text-slate-900 text-base leading-snug">{{ $doc->name }}</h4>
                                <form action="{{ route('admin.doctors.toggle-status', $doc->id) }}" method="POST" class="inline">
                                    @csrf
                                    @if($doc->is_active)
                                        <button type="submit" title="Click to Deactivate Doctor" class="bg-emerald-100 text-emerald-800 text-[10px] font-bold px-2 py-0.5 rounded-full border border-emerald-200 hover:bg-rose-100 hover:text-rose-800 transition">
                                            ● Active
                                        </button>
                                    @else
                                        <button type="submit" title="Click to Activate Doctor" class="bg-slate-200 text-slate-600 text-[10px] font-bold px-2 py-0.5 rounded-full border border-slate-300 hover:bg-emerald-100 hover:text-emerald-800 transition">
                                            ○ Inactive
                                        </button>
                                    @endif
                                </form>
                            </div>
                            <p class="text-xs text-emerald-600 font-semibold">{{ $doc->title }}</p>
                            <p class="text-[11px] text-slate-400">{{ $doc->qualification_summary }}</p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between border-t border-slate-200/80 pt-3 text-xs">
                        <button type="button" @click="editData = {{ json_encode($doc) }}; editModalOpen = true" class="text-teal-600 hover:text-teal-800 font-bold">
                            Edit Profile
                        </button>

                        <form action="{{ route('admin.doctors.destroy', $doc->id) }}" method="POST" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" onclick="return confirm('Remove doctor profile?')" class="text-rose-600 hover:text-rose-800 font-bold">
                                Remove Profile
                            </button>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

    </div>

    <!-- Edit Doctor Modal -->
    <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div @click.away="editModalOpen = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4 border border-slate-200">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-lg font-bold text-slate-900 font-heading">Edit Doctor Profile</h3>
                <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600 font-bold text-xl">&times;</button>
            </div>

            <form :action="'{{ url('/admin/doctors') }}/' + editData.id" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Doctor Name *</label>
                    <input type="text" name="name" x-model="editData.name" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Replace Avatar / Photo</label>
                    <input type="file" name="avatar" accept="image/*" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-600 file:text-white">
                    <span class="text-[11px] text-slate-400">Leave empty to keep existing avatar photo</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Clinical Title *</label>
                    <input type="text" name="title" x-model="editData.title" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Qualifications *</label>
                    <input type="text" name="qualification_summary" x-model="editData.qualification_summary" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Doctor Biography</label>
                    <textarea name="bio" x-model="editData.bio" rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm"></textarea>
                </div>

                <div class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="checkbox" name="is_active" value="1" :checked="editData.is_active" class="rounded border-slate-300 text-teal-600">
                    <span>Active Clinical Status</span>
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-bold text-xs">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs shadow">Update Profile</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
