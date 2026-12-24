@extends('layouts.admin')

@section('title', 'Doctors, Credentials & Publication Governance')

@section('content')
<div x-data="{ editModalOpen: false, editData: {} }">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <x-ui.card class="lg:col-span-5 space-y-4" padding="p-6">
            <div class="border-b border-[#E6E9E5] pb-3">
                <h1 class="text-base font-bold text-[#182B28]">Register Clinical Specialist</h1>
                <p class="text-xs text-[#53615D]">Unverified profiles stay unpublished until credentials are verified.</p>
            </div>
            <form action="{{ route('admin.doctors.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
                @csrf
                <x-ui.input name="name" label="Doctor Full Name" required />
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <x-ui.input name="title" label="Clinical Title" required placeholder="e.g. Consultant Dental Surgeon" />
                    <x-ui.input name="specialization" label="Specialization" placeholder="e.g. Implantology / Dermatology" />
                </div>
                <x-ui.input name="qualification_summary" label="Qualifications" required placeholder="e.g. BDS, FCPS" />
                <div class="grid grid-cols-2 gap-2">
                    <x-ui.input name="pmdc_number" label="PMDC Reg No" placeholder="Verified reg #" />
                    <x-ui.input type="number" name="years_experience" label="Verified Experience (Yrs)" placeholder="Leave blank if unverified" />
                </div>
                <x-ui.textarea name="verified_credentials" label="Verified Professional Credentials" :rows="2" placeholder="Fellowships, board certifications, verified registrations..." />
                <x-ui.textarea name="areas_of_practice_text" label="Areas of Practice (1 per line)" :rows="2" placeholder="Dental Implants&#10;Smile Design" />
                <x-ui.textarea name="bio" label="Clinical Biography" :rows="3" />
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <x-ui.input name="availability_summary" label="Availability" placeholder="e.g. Mon–Thu, 2:00 PM – 8:00 PM" />
                    <x-ui.input type="url" name="appointment_url" label="Custom Appointment Link (Optional)" placeholder="Defaults to online booking" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold text-[#182B28] mb-1">Photograph (JPG/PNG/WEBP)</label>
                        <input type="file" name="avatar" accept=".jpg,.jpeg,.png,.webp" class="mc-control text-xs">
                    </div>
                    <x-ui.input name="avatar_alt_text" label="Photo Alt Text (SEO)" />
                </div>
                <div>
                    <label class="block font-semibold text-[#182B28] mb-1">Assigned Treatments</label>
                    <select name="service_ids[]" multiple size="3" class="mc-control text-xs">
                        @foreach($services as $srv) <option value="{{ $srv->id }}">{{ $srv->title }}</option> @endforeach
                    </select>
                </div>
                <x-ui.select name="publish_status" label="Publication Status" :options="[
                    'pending_review' => 'Pending Verification (Unpublished)',
                    'draft' => 'Draft (Unpublished)',
                    'published' => 'Published (Requires Approval)',
                ]" />
                <div class="flex gap-4 font-semibold text-[#182B28]">
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_active" value="1" checked class="rounded text-[#063833]"> Active</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="accepts_international" value="1" checked class="rounded text-[#063833]"> International</label>
                </div>
                <x-ui.button type="submit" variant="primary" size="md" class="w-full" icon="user-plus">Save Specialist</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card class="lg:col-span-7 space-y-4" padding="p-6">
            <h2 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-3">Registered Clinical Specialists</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($specialists as $doc)
                <div class="bg-[#F7F5F0] p-5 rounded-2xl border border-[#E6E9E5] flex flex-col justify-between space-y-4 text-xs">
                    <div class="space-y-3">
                        <div class="flex items-start gap-3">
                            <img src="{{ asset($doc->avatar_path ?? 'images/doctors/dr-farhan.svg') }}" alt="{{ $doc->avatarAlt() }}" class="w-14 h-14 rounded-2xl object-cover object-top border-2 border-[#C6A66B]/60 bg-white shrink-0">
                            <div class="space-y-0.5 min-w-0">
                                <h3 class="font-bold text-[#182B28] text-sm truncate">{{ $doc->name }}</h3>
                                <p class="text-[#063833] font-semibold">{{ $doc->title }}</p>
                                <p class="text-[#53615D]">{{ $doc->qualification_summary }}</p>
                                @if($doc->pmdc_number)<p class="font-mono text-[10px] text-[#667571]">PMDC: {{ $doc->pmdc_number }}</p>@endif
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <x-ui.badge :variant="$doc->publish_status === 'published' ? 'success' : 'gold'">
                                {{ strtoupper(str_replace('_', ' ', $doc->publish_status ?? 'pending_review')) }}
                            </x-ui.badge>
                            @if($doc->specialization)<x-ui.badge variant="ivory">{{ $doc->specialization }}</x-ui.badge>@endif
                        </div>
                    </div>
                    <div class="flex items-center justify-between border-t border-[#E6E9E5] pt-3 gap-2">
                        <div class="space-x-3">
                            @can('content.verify_clinical')
                                @if($doc->publish_status !== 'published')
                                <form action="{{ route('admin.doctors.verify', $doc) }}" method="POST" class="inline">@csrf
                                    <button type="submit" class="text-[#166534] font-bold hover:underline">Verify &amp; Publish</button>
                                </form>
                                @endif
                            @endcan
                            <button type="button" @click="editData = @js($doc); editModalOpen = true" class="text-[#063833] font-bold hover:underline">Edit</button>
                        </div>
                        <form action="{{ route('admin.doctors.destroy', $doc) }}" method="POST" class="inline">@csrf @method('DELETE')
                            <button type="submit" onclick="return confirm('Archive doctor profile?')" class="text-[#A70000] font-semibold hover:underline">Archive</button>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>
        </x-ui.card>
    </div>

    <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 bg-[#182B28]/60 flex items-center justify-center p-4 overflow-y-auto">
        <div @click.away="editModalOpen = false" class="bg-white rounded-3xl border border-[#E6E9E5] max-w-xl w-full p-6 shadow-2xl space-y-3 text-xs max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b border-[#E6E9E5] pb-3">
                <h3 class="text-base font-bold text-[#182B28]">Edit Specialist &amp; SEO Metadata</h3>
                <button type="button" @click="editModalOpen = false" class="text-xl text-[#53615D]">&times;</button>
            </div>
            <form :action="'{{ url('/admin/doctors') }}/' + editData.id" method="POST" enctype="multipart/form-data" class="space-y-3">
                @csrf @method('PUT')
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="name" x-model="editData.name" required placeholder="Full Name" class="mc-control text-xs">
                    <input type="text" name="title" x-model="editData.title" required placeholder="Clinical Title" class="mc-control text-xs">
                    <input type="text" name="specialization" x-model="editData.specialization" placeholder="Specialization" class="mc-control text-xs">
                    <input type="text" name="pmdc_number" x-model="editData.pmdc_number" placeholder="PMDC Number" class="mc-control text-xs">
                    <input type="text" name="qualification_summary" x-model="editData.qualification_summary" required placeholder="Qualifications" class="mc-control text-xs">
                    <input type="number" name="years_experience" x-model="editData.years_experience" placeholder="Verified Years Exp." class="mc-control text-xs">
                </div>
                <textarea name="verified_credentials" x-model="editData.verified_credentials" rows="2" placeholder="Verified credentials..." class="mc-control text-xs"></textarea>
                <textarea name="bio" x-model="editData.bio" rows="3" placeholder="Clinical biography..." class="mc-control text-xs"></textarea>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="availability_summary" x-model="editData.availability_summary" placeholder="Availability summary" class="mc-control text-xs">
                    <input type="url" name="appointment_url" x-model="editData.appointment_url" placeholder="Custom Appointment URL" class="mc-control text-xs">
                    <input type="text" name="meta_title" x-model="editData.meta_title" placeholder="SEO Page Title" class="mc-control text-xs">
                    <input type="text" name="avatar_alt_text" x-model="editData.avatar_alt_text" placeholder="Photo Alt Text" class="mc-control text-xs">
                </div>
                <select name="publish_status" x-model="editData.publish_status" class="mc-control text-xs">
                    <option value="draft">Draft (Unpublished)</option>
                    <option value="pending_review">Pending Verification</option>
                    <option value="published">Published</option>
                </select>
                <input type="file" name="avatar" accept=".jpg,.jpeg,.png,.webp" class="mc-control text-xs">
                <div class="flex gap-4 font-semibold text-[#182B28]">
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_active" value="1" :checked="editData.is_active"> Active</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="accepts_international" value="1" :checked="editData.accepts_international"> International</label>
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-[#E6E9E5]">
                    <x-ui.button type="button" @click="editModalOpen = false" variant="secondary" size="sm">Cancel</x-ui.button>
                    <x-ui.button type="submit" variant="primary" size="sm">Update Specialist</x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
