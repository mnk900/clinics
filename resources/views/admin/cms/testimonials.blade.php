@extends('layouts.admin')

@section('title', 'Patient Testimonials Moderation')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <x-ui.card class="lg:col-span-4 space-y-4" padding="p-6">
        <h1 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-3">Add Verified Patient Testimonial</h1>
        <form action="{{ route('admin.cms.testimonials.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <x-ui.input name="display_name" label="Patient Initials / Display Name" required placeholder="e.g. A. R." />
            <x-ui.input name="patient_country" label="City / Country" value="Rawalpindi, Pakistan" required />
            <x-ui.select name="source" label="Verification Source" required :options="[
                'verified_visit' => 'Verified Clinic Visit',
                'international' => 'MAXCARE INTERNATIONAL',
                'google' => 'Verified Google Review',
            ]" />
            <x-ui.select name="service_id" label="Treatment (Optional)" placeholder="General Care">
                @foreach($services as $srv) <option value="{{ $srv->id }}">{{ $srv->title }}</option> @endforeach
            </x-ui.select>
            <x-ui.select name="rating" label="Rating" required :options="['5' => '5 Stars', '4' => '4 Stars', '3' => '3 Stars']" selected="5" />
            <x-ui.textarea name="content" label="Verified Review Text" required :rows="3" />
            <x-ui.button type="submit" variant="primary" size="md" class="w-full" icon="plus">Save Testimonial</x-ui.button>
        </form>
    </x-ui.card>

    <div class="lg:col-span-8 space-y-4">
        <x-ui.table :headers="['Patient', 'Review', 'Source', 'Status', 'Moderation']">
            @forelse($testimonials as $t)
            <tr class="hover:bg-[#F7F5F0]/60 transition text-xs">
                <td class="py-3.5 px-4">
                    <strong class="text-[#182B28]">{{ $t->display_name }}</strong>
                    <div class="text-[#53615D]">{{ $t->patient_country }}</div>
                </td>
                <td class="py-3.5 px-4 max-w-md">
                    <div class="text-[#C6A66B]">{{ str_repeat('★', $t->rating) }}</div>
                    <p class="text-[#182B28] line-clamp-2">{{ $t->content }}</p>
                </td>
                <td class="py-3.5 px-4"><x-ui.badge variant="ivory">{{ strtoupper(str_replace('_', ' ', $t->source ?? 'verified')) }}</x-ui.badge></td>
                <td class="py-3.5 px-4"><x-ui.badge :variant="$t->publish_status === 'published' ? 'success' : 'gold'">{{ strtoupper($t->publish_status) }}</x-ui.badge></td>
                <td class="py-3.5 px-4">
                    <form action="{{ route('admin.cms.testimonials.toggle', $t) }}" method="POST">@csrf
                        <x-ui.button type="submit" variant="secondary" size="sm">{{ $t->publish_status === 'published' ? 'Unpublish' : 'Publish' }}</x-ui.button>
                    </form>
                </td>
            </tr>
            @empty
            <tr><td colspan="5" class="p-6"><x-ui.empty-state icon="message-square" title="No Testimonials Yet" description="Add verified patient testimonials using the form." /></td></tr>
            @endforelse
        </x-ui.table>
        <x-ui.pagination :paginator="$testimonials" />
    </div>
</div>
@endsection
