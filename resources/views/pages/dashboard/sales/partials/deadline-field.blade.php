{{-- Booking deadline: custom date picker (quick +N days; when extending a booking they count from its current deadline)
     and a "no deadline" switch. Bound to salesActions (form.expires_at, noDeadline, booking). --}}
<div class="flex flex-col gap-3">
    <div x-show="!noDeadline" class="flex flex-col gap-1">
        <x-form.date name="expires_at" label="Batas waktu pelunasan" min="today" empty clearable
            :quick="[7 => '+1 minggu', 14 => '+2 minggu', '1m' => '+1 bulan']"
            quick-from="active === 'edit-booking' ? booking?.expires_at : null"
            hint="Hanya pengingat. Booking tidak batal sendiri setelah lewat batas."
            x-model="form.expires_at" alpine-error="errors.expires_at" @change="noDeadline = false" />
    </div>
    <x-form.toggle name="no_deadline" label="Tanpa batas waktu" description="Booking tidak punya tenggat pelunasan." x-model="noDeadline" compact />
    <p class="text-sm font-semibold text-brand-700" x-text="expiryLabel"></p>
</div>
