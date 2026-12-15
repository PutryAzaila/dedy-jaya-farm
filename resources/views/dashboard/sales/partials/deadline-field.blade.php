{{-- Booking deadline: quick +N days chips, date picker, "no deadline" switch. Bound to salesActions. --}}
<x-form.field label="Batas waktu pelunasan" for="sales-expires-at" alpine-error="errors.expires_at"
    hint="Hanya pengingat. Booking tidak batal sendiri setelah lewat batas.">
    <div class="flex flex-col gap-3">
        <div class="flex flex-wrap gap-2">
            @foreach ([7, 14, 30] as $days)
                <button type="button" class="tap rounded-control bg-white px-3 text-sm font-semibold text-brand-800 ring-1 ring-cream-300 hover:bg-brand-50"
                    @click="extendDays({{ $days }})">+{{ $days }} hari</button>
            @endforeach
        </div>
        <input id="sales-expires-at" type="date" x-model="form.expires_at" :min="todayIso" x-show="!noDeadline"
            @input="noDeadline = false"
            class="nums min-h-12 rounded-control border-0 bg-white px-4 py-3 text-base text-ink shadow-sm ring-1 ring-inset ring-cream-300 focus:ring-2 focus:ring-brand-600 focus:outline-none">
        <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-control bg-white px-4 ring-1 ring-cream-300">
            <input type="checkbox" x-model="noDeadline" class="size-5 rounded accent-brand-700">
            <span class="font-semibold text-brand-900">Tanpa batas waktu</span>
        </label>
        <p class="text-sm font-semibold text-brand-700" x-text="expiryLabel"></p>
    </div>
</x-form.field>
