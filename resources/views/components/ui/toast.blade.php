<div
    x-data="{
        toasts: [],
        add(detail) {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, type: detail.type || 'success', title: detail.title || 'Update', message: detail.message || '' });
            setTimeout(() => this.remove(id), 4500);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    x-on:toast.window="add($event.detail)"
    aria-live="polite"
    class="fixed bottom-5 right-5 z-[60] flex flex-col gap-2.5 max-w-sm w-full pointer-events-none"
>
    <template x-for="t in toasts" :key="t.id">
        <div
            x-transition
            class="pointer-events-auto bg-white border border-[#E6E9E5] rounded-xl shadow-lg p-4 flex items-start gap-3"
            :class="t.type === 'error' ? 'border-l-4 border-l-[#A70000]' : 'border-l-4 border-l-[#063833]'"
        >
            <div class="flex-1 text-xs">
                <p class="font-bold text-[#182B28]" x-text="t.title"></p>
                <p class="text-[#53615D] mt-0.5" x-text="t.message"></p>
            </div>
            <button type="button" @click="remove(t.id)" aria-label="Dismiss notification" class="text-[#53615D] hover:text-[#182B28] text-sm font-bold">&times;</button>
        </div>
    </template>
</div>
