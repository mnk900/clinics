@extends('layouts.admin')

@section('title', 'MAXCARE INTERNATIONAL Travel & Accommodation CMS')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <x-ui.card class="lg:col-span-4 space-y-4" padding="p-6">
        <div class="border-b border-[#E6E9E5] pb-3">
            <h1 class="text-base font-bold text-[#182B28]">Add Hotel / Transport Guidance</h1>
            <p class="text-xs text-[#53615D]">New listings publish as independent guidance only. Official partner status requires separate formal verification.</p>
        </div>
        <form action="{{ route('admin.international.travel.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <x-ui.select name="resource_type" label="Category" required :options="[
                'hotel' => 'Hotel / Accommodation',
                'transport' => 'Airport / Local Transport',
                'visa_guidance' => 'Visa / Travel Documentation Guidance',
            ]" />
            <x-ui.input name="name" label="Listing Name" required />
            <x-ui.input name="category_label" label="Sub-Label" placeholder="e.g. Business Hotel / Airport Transfer" />
            <x-ui.input name="distance_from_clinic" label="Distance / Travel Time" placeholder="e.g. 15 mins from Satellite Town" />
            <x-ui.textarea name="description" label="Description" :rows="3" />
            <x-ui.input name="contact_info" label="Contact Info (Optional)" />
            <x-ui.input type="url" name="website_url" label="Website URL (Optional)" />
            <x-ui.select name="publish_status" label="Publish Status" required :options="['draft' => 'Draft (Hidden)', 'published' => 'Published']" />
            <x-ui.button type="submit" variant="primary" size="md" class="w-full" icon="plus">Save Listing</x-ui.button>
        </form>
    </x-ui.card>

    <div class="lg:col-span-8">
        <x-ui.table :headers="['Type', 'Listing', 'Partner Verification', 'Actions']">
            @forelse($resources as $r)
            <tr class="hover:bg-[#F7F5F0]/60 transition">
                <td class="py-3.5 px-4 text-xs"><x-ui.badge variant="ivory">{{ strtoupper($r->resource_type) }}</x-ui.badge></td>
                <td class="py-3.5 px-4 text-xs">
                    <strong class="text-[#182B28]">{{ $r->name }}</strong>
                    <div class="text-[#53615D]">{{ $r->distance_from_clinic }} &bull; {{ strtoupper($r->publish_status) }}</div>
                </td>
                <td class="py-3.5 px-4 text-xs">
                    @if($r->isOfficialPartner())
                        <x-ui.badge variant="gold">Official Verified Partner</x-ui.badge>
                    @else
                        <x-ui.badge variant="ivory">Independent (Not Partner)</x-ui.badge>
                    @endif
                </td>
                <td class="py-3.5 px-4 text-xs space-x-2 whitespace-nowrap">
                    @if(auth()->user()->canAny(['content.verify_clinical', 'settings.system.manage']))
                    <form action="{{ route('admin.international.travel.verify', $r) }}" method="POST" class="inline">@csrf
                        <button type="submit" class="text-[#063833] font-bold hover:underline">
                            {{ $r->isOfficialPartner() ? 'Revoke Partner' : 'Verify Partner' }}
                        </button>
                    </form>
                    @endif
                    <form action="{{ route('admin.international.travel.destroy', $r) }}" method="POST" class="inline">@csrf @method('DELETE')
                        <button type="submit" onclick="return confirm('Archive this travel listing?')" class="text-[#A70000] font-semibold hover:underline">Archive</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr><td colspan="4" class="p-6"><x-ui.empty-state icon="plane" title="No Travel Listings" description="Add hotel or transport guidance for international visitors." /></td></tr>
            @endforelse
        </x-ui.table>
    </div>
</div>
@endsection
