@extends('layouts.admin')

@section('title', 'Treatments, Pricing Modes & Clinical Verification')

@section('content')
<div x-data="{ editModalOpen: false, editData: {} }">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <x-ui.card class="lg:col-span-5 space-y-4" padding="p-6">
            <div class="border-b border-[#E6E9E5] pb-3">
                <h1 class="text-base font-bold text-[#182B28]">Add New Clinical Treatment</h1>
                <p class="text-xs text-[#53615D]">Unverified clinical drafts stay unpublished until approved. PKR 0 is never displayed.</p>
            </div>
            <form action="{{ route('admin.services.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
                @csrf
                <x-ui.select name="category_id" label="Specialty" required>
                    @foreach($categories as $cat) <option value="{{ $cat->id }}">{{ $cat->title }}</option> @endforeach
                </x-ui.select>
                <x-ui.input name="title" label="Treatment Name" required placeholder="e.g. Titanium Dental Implants" />
                <x-ui.textarea name="short_description" label="Overview Summary" required :rows="2" />
                <x-ui.textarea name="full_details" label="Detailed Clinical Overview" :rows="3" />

                <details class="bg-[#F7F5F0] border border-[#E6E9E5] rounded-xl p-3.5 space-y-2.5">
                    <summary class="font-bold text-[#063833] cursor-pointer">Clinical Governance Fields (Suitability, Stages, Risks, Aftercare)</summary>
                    <div class="pt-2 space-y-2.5">
                        <x-ui.textarea name="conditions_addressed_text" label="Conditions / Concerns Addressed (1 per line)" :rows="2" />
                        <x-ui.textarea name="patient_suitability" label="Patient Suitability" :rows="2" />
                        <x-ui.textarea name="assessment_requirements" label="Assessment Requirements" :rows="2" />
                        <x-ui.textarea name="procedure_stages_text" label="Procedure Stages (1 per line)" :rows="2" />
                        <x-ui.input name="expected_visits" label="Expected Visit Requirements" placeholder="e.g. 2 clinical visits over 10 days" />
                        <x-ui.textarea name="risks_and_limitations" label="Risks & Limitations" :rows="2" />
                        <x-ui.input name="recovery_timeline" label="Recovery Information" placeholder="e.g. 24–48 hours mild sensitivity" />
                        <x-ui.textarea name="preparation_notes" label="Preparation Notes" :rows="2" />
                        <x-ui.textarea name="aftercare_notes" label="Aftercare Guidance" :rows="2" />
                        <x-ui.textarea name="benefits_text" label="Clinical Highlights (1 per line)" :rows="2" />
                    </div>
                </details>

                <div class="grid grid-cols-2 gap-2">
                    <x-ui.select name="price_type" label="Pricing Configuration" required :options="[
                        'fixed' => 'Fixed Price (PKR)',
                        'starting_from' => 'Starting Price (PKR)',
                        'consultation_required' => 'Price on Consultation',
                        'not_disclosed' => 'Price Not Disclosed',
                        'range' => 'Price Range (PKR)',
                    ]" />
                    <x-ui.input type="number" name="duration_minutes" label="Consultation Duration (Mins)" value="30" min="15" required />
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <input type="number" name="starting_price" placeholder="Fee / Starting PKR" class="mc-control text-xs">
                    <input type="number" name="max_price" placeholder="Max PKR (Range)" class="mc-control text-xs">
                    <input type="number" name="intl_starting_usd" placeholder="Intl USD Est." class="mc-control text-xs">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#182B28] mb-1">Treating Clinician(s)</label>
                    <select name="specialist_ids[]" multiple size="3" class="mc-control text-xs">
                        @foreach($specialists as $sp) <option value="{{ $sp->id }}">{{ $sp->name }}</option> @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-[#182B28] mb-1">Featured Image (JPG/PNG/WEBP)</label>
                        <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="mc-control text-xs">
                    </div>
                    <x-ui.input name="image_alt_text" label="Image Alt Text (SEO)" placeholder="Descriptive clinical alt text" />
                </div>

                <details class="bg-[#F7F5F0] border border-[#E6E9E5] rounded-xl p-3.5 space-y-2.5">
                    <summary class="font-bold text-[#063833] cursor-pointer">SEO &amp; Open Graph Metadata</summary>
                    <div class="pt-2 space-y-2.5">
                        <x-ui.input name="meta_title" label="Page Title (SEO)" />
                        <x-ui.textarea name="meta_description" label="Meta Description" :rows="2" />
                        <x-ui.input type="url" name="canonical_url" label="Canonical URL (Optional)" placeholder="https://maxcareclinics.pk/..." />
                        <x-ui.input name="og_title" label="Open Graph Title" />
                        <x-ui.textarea name="og_description" label="Open Graph Description" :rows="2" />
                    </div>
                </details>

                <x-ui.select name="publish_status" label="Publication Status" :options="[
                    'pending_review' => 'Pending Clinical Review (Unpublished)',
                    'draft' => 'Draft (Unpublished)',
                    'published' => 'Published (Requires Clinical Approval)',
                ]" />

                <div class="flex flex-wrap gap-3 pt-1 font-semibold text-[#182B28]">
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_featured" value="1" class="rounded text-[#063833]"> Featured</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_active" value="1" checked class="rounded text-[#063833]"> Active</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_international_eligible" value="1" class="rounded text-[#063833]"> International</label>
                </div>
                <x-ui.button type="submit" variant="primary" size="md" class="w-full" icon="plus">Save Treatment</x-ui.button>
            </form>
        </x-ui.card>

        <div class="lg:col-span-7 space-y-4">
            <x-ui.card padding="p-6" class="space-y-4">
                <h2 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-3">Treatment Catalog &amp; Clinical Approval Queue</h2>
                <x-ui.table :headers="['Treatment', 'Fee Policy', 'Publish State', 'Actions']">
                    @foreach($services as $srv)
                    <tr class="hover:bg-[#F7F5F0]/60 transition">
                        <td class="py-3 px-4 text-xs">
                            <strong class="text-[#182B28]">{{ $srv->title }}</strong>
                            <div class="text-[#53615D]">{{ $srv->category?->title }} &bull; {{ $srv->duration_minutes }}m</div>
                        </td>
                        <td class="py-3 px-4 text-xs font-bold text-[#063833]">{{ $srv->formattedPrice() }}</td>
                        <td class="py-3 px-4">
                            <x-ui.badge :variant="$srv->publish_status === 'published' ? 'success' : 'gold'">
                                {{ strtoupper(str_replace('_', ' ', $srv->publish_status ?? 'pending_review')) }}
                            </x-ui.badge>
                        </td>
                        <td class="py-3 px-4 text-xs space-x-2 whitespace-nowrap">
                            @can('content.verify_clinical')
                                @if($srv->publish_status !== 'published')
                                <form action="{{ route('admin.services.verify', $srv) }}" method="POST" class="inline">@csrf
                                    <button type="submit" class="text-[#166534] font-bold hover:underline">Approve</button>
                                </form>
                                @endif
                            @endcan
                            <button type="button" @click="editData = @js($srv); editModalOpen = true" class="text-[#063833] font-bold hover:underline">Edit</button>
                            <form action="{{ route('admin.services.destroy', $srv) }}" method="POST" class="inline">@csrf @method('DELETE')
                                <button type="submit" onclick="return confirm('Archive this treatment safely?')" class="text-[#A70000] font-semibold hover:underline">Archive</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </x-ui.table>
                <x-ui.pagination :paginator="$services" />
            </x-ui.card>
        </div>
    </div>

    <!-- Edit Modal -->
    <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 bg-[#182B28]/60 flex items-center justify-center p-4 overflow-y-auto">
        <div @click.away="editModalOpen = false" class="bg-white rounded-3xl border border-[#E6E9E5] max-w-2xl w-full p-6 shadow-2xl space-y-4 text-xs max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b border-[#E6E9E5] pb-3">
                <h3 class="text-base font-bold text-[#182B28]">Edit Treatment &amp; SEO Settings</h3>
                <button type="button" @click="editModalOpen = false" class="text-xl text-[#53615D]">&times;</button>
            </div>
            <form :action="'{{ url('/admin/services') }}/' + editData.id" method="POST" enctype="multipart/form-data" class="space-y-3">
                @csrf @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <select name="category_id" x-model="editData.category_id" required class="mc-control text-xs">
                        @foreach($categories as $cat) <option value="{{ $cat->id }}">{{ $cat->title }}</option> @endforeach
                    </select>
                    <input type="text" name="title" x-model="editData.title" required class="mc-control text-xs">
                </div>
                <textarea name="short_description" x-model="editData.short_description" required rows="2" class="mc-control text-xs" placeholder="Overview summary"></textarea>
                <textarea name="full_details" x-model="editData.full_details" rows="3" placeholder="Detailed clinical overview..." class="mc-control text-xs"></textarea>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <textarea name="patient_suitability" x-model="editData.patient_suitability" rows="2" placeholder="Patient suitability..." class="mc-control text-xs"></textarea>
                    <textarea name="assessment_requirements" x-model="editData.assessment_requirements" rows="2" placeholder="Assessment requirements..." class="mc-control text-xs"></textarea>
                    <textarea name="risks_and_limitations" x-model="editData.risks_and_limitations" rows="2" placeholder="Risks & limitations..." class="mc-control text-xs"></textarea>
                    <textarea name="aftercare_notes" x-model="editData.aftercare_notes" rows="2" placeholder="Aftercare notes..." class="mc-control text-xs"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="expected_visits" x-model="editData.expected_visits" placeholder="Expected visit requirements" class="mc-control text-xs">
                    <input type="text" name="recovery_timeline" x-model="editData.recovery_timeline" placeholder="Recovery information" class="mc-control text-xs">
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <select name="price_type" x-model="editData.price_type" class="mc-control text-xs">
                        <option value="fixed">Fixed Price</option>
                        <option value="starting_from">Starting Price</option>
                        <option value="consultation_required">Price on Consultation</option>
                        <option value="not_disclosed">Price Not Disclosed</option>
                        <option value="range">Price Range</option>
                    </select>
                    <input type="number" name="duration_minutes" x-model="editData.duration_minutes" required class="mc-control text-xs" placeholder="Mins">
                    <input type="number" name="starting_price" x-model="editData.starting_price" class="mc-control text-xs" placeholder="PKR">
                    <select name="publish_status" x-model="editData.publish_status" class="mc-control text-xs">
                        <option value="draft">Draft</option>
                        <option value="pending_review">Pending Review</option>
                        <option value="published">Published</option>
                    </select>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <input type="text" name="meta_title" x-model="editData.meta_title" placeholder="SEO Page Title" class="mc-control text-xs">
                    <input type="text" name="image_alt_text" x-model="editData.image_alt_text" placeholder="Image Alt Text" class="mc-control text-xs">
                    <input type="text" name="meta_description" x-model="editData.meta_description" placeholder="SEO Meta Description" class="mc-control text-xs">
                    <input type="url" name="canonical_url" x-model="editData.canonical_url" placeholder="Canonical URL" class="mc-control text-xs">
                </div>
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="mc-control text-xs">
                <div class="flex gap-4 font-semibold text-[#182B28]">
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_featured" value="1" :checked="editData.is_featured"> Featured</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_active" value="1" :checked="editData.is_active"> Active</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_international_eligible" value="1" :checked="editData.is_international_eligible"> International</label>
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-[#E6E9E5]">
                    <x-ui.button type="button" @click="editModalOpen = false" variant="secondary" size="sm">Cancel</x-ui.button>
                    <x-ui.button type="submit" variant="primary" size="sm">Update Treatment</x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
