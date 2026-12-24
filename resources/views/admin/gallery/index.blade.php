@extends('layouts.admin')

@section('title', 'Consent-Gated Before & After Transformations')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <x-ui.card class="lg:col-span-4 space-y-4" padding="p-6">
        <div class="border-b border-[#E6E9E5] pb-3">
            <h1 class="text-base font-bold text-[#182B28]">Upload Clinical Transformation</h1>
            <p class="text-xs text-[#53615D]">Originals are archived in private non-web storage; optimized EXIF-stripped copies are generated for public display only after consent &amp; approval.</p>
        </div>
        <form action="{{ route('admin.gallery.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
            @csrf
            <x-ui.input name="title" label="Case Title" required />
            <x-ui.select name="service_category_id" label="Treatment Category" placeholder="Auto-detect from treatment">
                @foreach($categories as $cat) <option value="{{ $cat->id }}">{{ $cat->title }}</option> @endforeach
            </x-ui.select>
            <x-ui.select name="service_id" label="Related Treatment" placeholder="Select Treatment">
                @foreach($services as $srv) <option value="{{ $srv->id }}">{{ $srv->title }}</option> @endforeach
            </x-ui.select>
            <x-ui.select name="specialist_id" label="Treating Specialist" placeholder="Select Specialist">
                @foreach($specialists as $sp) <option value="{{ $sp->id }}">{{ $sp->name }}</option> @endforeach
            </x-ui.select>
            <x-ui.select name="patient_id" label="Patient Record (Required for Written Consent)" placeholder="Link Canonical Patient MRN">
                @foreach($patients as $p) <option value="{{ $p->id }}">{{ $p->mrn }} — {{ $p->full_name }}</option> @endforeach
            </x-ui.select>
            <div>
                <label class="block font-semibold text-[#182B28] mb-1">Before Photo (JPG/PNG/WEBP) *</label>
                <input type="file" name="before_image" required accept=".jpg,.jpeg,.png,.webp" class="mc-control text-xs">
                <input type="text" name="before_alt_text" placeholder="Before photo alt text (SEO)" class="mc-control text-xs mt-1.5">
            </div>
            <div>
                <label class="block font-semibold text-[#182B28] mb-1">After Photo (JPG/PNG/WEBP) *</label>
                <input type="file" name="after_image" required accept=".jpg,.jpeg,.png,.webp" class="mc-control text-xs">
                <input type="text" name="after_alt_text" placeholder="After photo alt text (SEO)" class="mc-control text-xs mt-1.5">
            </div>
            <x-ui.input name="treatment_timeline" label="Treatment Timeline" placeholder="e.g. 2 visits over 14 days" />
            <x-ui.textarea name="case_summary" label="Clinical Summary" required :rows="3" />
            <label class="flex items-start gap-2 font-semibold text-[#182B28] bg-[#F7F5F0] p-3 rounded-xl border border-[#E6E9E5]">
                <input type="checkbox" name="photo_consent_confirmed" value="1" class="mt-0.5 rounded text-[#063833]">
                <span>Written patient photography release consent verified &amp; archived</span>
            </label>
            <label class="flex items-center gap-2 font-semibold text-[#182B28]">
                <input type="checkbox" name="is_published" value="1" class="rounded text-[#063833]"> Publish immediately (if clinician-verified)
            </label>
            <x-ui.button type="submit" variant="primary" size="md" class="w-full" icon="upload">Submit Clinical Case</x-ui.button>
        </form>
    </x-ui.card>

    <x-ui.card class="lg:col-span-8 space-y-4" padding="p-6">
        <h2 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-3">Transformation Cases, Consent Status &amp; Secure Originals</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 text-xs">
            @foreach($cases as $c)
            <div class="bg-[#F7F5F0] rounded-2xl p-4 border border-[#E6E9E5] space-y-3 flex flex-col justify-between">
                <div class="space-y-2.5">
                    @if($c->publish_status !== 'consent_withdrawn' && $c->before_image_path && $c->after_image_path)
                    <div class="grid grid-cols-2 gap-2 rounded-xl overflow-hidden border border-[#E6E9E5] bg-white">
                        <img src="{{ asset($c->before_image_path) }}" alt="{{ $c->before_alt_text ?: $c->title . ' Before' }}" class="w-full h-28 object-cover">
                        <img src="{{ asset($c->after_image_path) }}" alt="{{ $c->after_alt_text ?: $c->title . ' After' }}" class="w-full h-28 object-cover">
                    </div>
                    @else
                    <div class="p-4 rounded-xl bg-[#FDF2F2] border border-[#A70000]/25 text-[#860000] text-center font-semibold">
                        Public images removed (Consent Withdrawn)
                    </div>
                    @endif

                    <div class="flex flex-wrap justify-between items-center gap-1.5">
                        <x-ui.badge :variant="$c->publish_status === 'published' ? 'success' : ($c->publish_status === 'consent_withdrawn' ? 'red' : 'gold')">
                            {{ strtoupper(str_replace('_', ' ', $c->publish_status ?? 'draft')) }}
                        </x-ui.badge>
                        <x-ui.badge :variant="$c->hasActiveConsent() ? 'teal' : 'red'">
                            {{ $c->hasActiveConsent() ? 'Written Consent Active' : ($c->consent_withdrawn_at ? 'Consent Withdrawn' : 'No Consent') }}
                        </x-ui.badge>
                    </div>

                    <div>
                        <span class="text-[11px] font-semibold text-[#8B6E36] uppercase">{{ $c->category?->title ?? $c->service?->title ?? 'General' }}</span>
                        <h3 class="font-bold text-[#182B28] text-sm">{{ $c->title }}</h3>
                        <p class="text-[#53615D] line-clamp-2 mt-0.5">{{ $c->case_summary }}</p>
                    </div>

                    @if($c->original_before_path || $c->original_after_path)
                    <div class="flex gap-2 pt-1 text-[11px]">
                        @if($c->original_before_path)
                            <a href="{{ route('admin.gallery.original', [$c, 'before']) }}" class="text-[#063833] font-semibold underline">Private Original (Before)</a>
                        @endif
                        @if($c->original_after_path)
                            <a href="{{ route('admin.gallery.original', [$c, 'after']) }}" class="text-[#063833] font-semibold underline">Private Original (After)</a>
                        @endif
                    </div>
                    @endif
                </div>

                <div class="pt-3 border-t border-[#E6E9E5] flex flex-wrap justify-between items-center gap-2">
                    @can('content.verify_clinical')
                        @if($c->publish_status !== 'published' && $c->hasActiveConsent())
                        <form action="{{ route('admin.gallery.verify', $c) }}" method="POST">@csrf
                            <button type="submit" class="text-[#166534] font-bold hover:underline">Verify &amp; Publish</button>
                        </form>
                        @endif
                    @endcan

                    @if($c->hasActiveConsent())
                    <form action="{{ route('admin.gallery.withdraw-consent', $c) }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="reason" value="Patient withdrew publication consent">
                        <button type="submit" onclick="return confirm('Withdraw patient consent? This immediately unpublishes the case and deletes public display copies.')" class="text-[#A70000] font-bold hover:underline">
                            Withdraw Consent
                        </button>
                    </form>
                    @endif

                    <form action="{{ route('admin.gallery.destroy', $c) }}" method="POST">@csrf @method('DELETE')
                        <button type="submit" onclick="return confirm('Archive this case?')" class="text-[#53615D] hover:text-[#A70000] font-semibold">Archive</button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>
    </x-ui.card>
</div>
@endsection
