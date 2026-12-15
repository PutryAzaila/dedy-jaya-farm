{{--
    Animal detail tab "Booking & Jual" (bookings module). Included by dashboard.animals.show via
    @includeIf('pages.dashboard.animals.tabs.booking', ['animal' => $animal]). Data: GET /api/v1/animals/{id}/commerce,
    loaded by resources/js/pages/dashboard/animals/tabs/booking.js (Alpine `animalBookingTab`).
--}}
@php
    $animalId = (int) data_get($animal ?? null, 'id');
    $summaryRow = 'flex items-start justify-between gap-4 border-b border-line py-3 last:border-0';
@endphp
@canany(['dashboard:bookings:view', 'dashboard:sales:view'])
    <div x-data="animalBookingTab({ animalId: @js($animalId) })" class="flex flex-col gap-5" data-tab="booking">
        <div x-show="loading" aria-busy="true" class="flex flex-col gap-4">
            <x-ui.skeleton variant="card" />
            <x-ui.skeleton variant="list-item" :count="2" />
        </div>

        <template x-if="!loading && error">
            <x-ui.card>
                <x-ui.empty-state title="Data booking gagal dimuat" illustration="broken-fence" compact>
                    Periksa sinyal internet Anda, lalu coba lagi.
                    <x-slot:actions><x-ui.button icon="refresh" @click="load()">Coba lagi</x-ui.button></x-slot:actions>
                </x-ui.empty-state>
            </x-ui.card>
        </template>

        <template x-if="!loading && data">
            <div class="flex flex-col gap-5">
                {{-- Available --}}
                <template x-if="data.animal.status.value === 'available' && !data.animal.is_trashed">
                    <x-ui.card>
                        <div class="flex flex-col gap-4">
                            <div class="flex items-center gap-3">
                                <span class="grid size-12 place-items-center rounded-xl bg-success-50 text-success-700"><x-ui.icon name="check-circle" class="size-6" /></span>
                                <div>
                                    <p class="text-lg font-bold text-brand-900">Ternak ini masih tersedia</p>
                                    <p class="text-ink-muted">Belum ada pembeli yang memesan.</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                @can('dashboard:bookings:create')
                                    <button type="button" class="hover-lift focus-ring flex flex-col items-start gap-1 rounded-2xl bg-accent-50 p-4 text-left ring-1 ring-accent-200"
                                        @click="$dispatch('sales-action', { action: 'book', animal: data.animal })">
                                        <span class="flex items-center gap-2 text-lg font-bold text-accent-800"><x-ui.icon name="clock" class="size-5" /> Booking</span>
                                        <span class="text-sm text-ink-muted">Pembeli sudah bayar uang muka (DP). Ternak disimpan untuknya.</span>
                                    </button>
                                @endcan
                                @can('dashboard:sales:create')
                                    <button type="button" class="hover-lift focus-ring flex flex-col items-start gap-1 rounded-2xl bg-brand-50 p-4 text-left ring-1 ring-brand-200"
                                        @click="$dispatch('sales-action', { action: 'sell', animal: data.animal })">
                                        <span class="flex items-center gap-2 text-lg font-bold text-brand-800"><x-ui.icon name="cash" class="size-5" /> Langsung terjual</span>
                                        <span class="text-sm text-ink-muted">Pembeli sudah membayar dan ternak dibawa / diantar.</span>
                                    </button>
                                @endcan
                            </div>
                        </div>
                    </x-ui.card>
                </template>

                {{-- Booked --}}
                <template x-if="data.active_booking">
                    <section class="flex flex-col gap-4 rounded-card border-l-4 bg-white p-4 shadow-card ring-1 ring-accent-200 sm:p-5"
                        :class="{ 'border-danger-600': data.active_booking.urgency === 'expired', 'border-warn-600': data.active_booking.urgency === 'soon', 'border-accent-400': data.active_booking.urgency === 'normal' }"
                        aria-label="Booking aktif">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="flex items-center gap-2 text-lg font-bold text-accent-800"><x-ui.icon name="clock" class="size-5" /> Sudah dibooking</p>
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-sm font-bold ring-1 ring-inset"
                                :class="$sales.toneClass($sales.deadline(data.active_booking).tone)" x-text="$sales.deadline(data.active_booking).label"></span>
                        </div>
                        <dl class="rounded-2xl bg-cream-50 px-4 ring-1 ring-cream-300">
                            <div class="{{ $summaryRow }}"><dt class="text-ink-muted">Pembeli</dt>
                                <dd class="text-right"><span class="block font-bold" x-text="data.active_booking.buyer.name"></span>
                                    <span class="nums block text-sm text-ink-muted" x-text="data.active_booking.buyer.whatsapp_display"></span></dd></div>
                            <div class="{{ $summaryRow }}"><dt class="text-ink-muted">DP diterima</dt>
                                <dd class="nums text-right text-lg font-extrabold text-accent-800" x-text="$fmt.rupiah(data.active_booking.down_payment)"></dd></div>
                            <div class="{{ $summaryRow }}"><dt class="text-ink-muted">Tanggal booking</dt>
                                <dd class="text-right font-semibold" x-text="$fmt.formatDate(data.active_booking.booked_at)"></dd></div>
                            <template x-if="data.active_booking.note">
                                <div class="{{ $summaryRow }}"><dt class="text-ink-muted">Catatan</dt><dd class="text-right" x-text="data.active_booking.note"></dd></div>
                            </template>
                        </dl>
                        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                            @can('dashboard:sales:create')
                                <x-ui.button size="lg" icon="cash" @click="$dispatch('sales-action', { action: 'sell', animal: data.animal, booking: data.active_booking })">Tandai terjual</x-ui.button>
                            @endcan
                            @can('dashboard:bookings:extend')
                                <x-ui.button variant="secondary" icon="edit" @click="$dispatch('sales-action', { action: 'edit-booking', booking: withAnimal(data.active_booking) })">Ubah / perpanjang</x-ui.button>
                            @endcan
                            @can('dashboard:bookings:view')
                                <x-ui.button variant="whatsapp" icon="whatsapp" @click="$dispatch('sales-action', { action: 'receipt', receipt: data.active_booking.receipt, title: 'Kirim tanda booking' })">Kirim tanda booking</x-ui.button>
                            @endcan
                            @can('dashboard:bookings:cancel')
                                <x-ui.button variant="ghost" icon="x" class="text-danger-700" @click="$dispatch('sales-action', { action: 'cancel-booking', booking: withAnimal(data.active_booking) })">Batalkan booking</x-ui.button>
                            @endcan
                        </div>
                    </section>
                </template>

                {{-- Sold --}}
                <template x-if="data.sale">
                    <section class="flex flex-col gap-4 rounded-card border-l-4 border-brand-600 bg-white p-4 shadow-card ring-1 ring-brand-200 sm:p-5" aria-label="Penjualan">
                        <p class="flex items-center gap-2 text-lg font-bold text-brand-800"><x-ui.icon name="check-circle" class="size-5" /> Sudah terjual</p>
                        <dl class="rounded-2xl bg-cream-50 px-4 ring-1 ring-cream-300">
                            <div class="{{ $summaryRow }}"><dt class="text-ink-muted">Pembeli</dt><dd class="text-right font-bold" x-text="data.sale.buyer.name"></dd></div>
                            <div class="{{ $summaryRow }}"><dt class="text-ink-muted">Harga jual</dt><dd class="nums text-right text-lg font-extrabold text-brand-800" x-text="$fmt.rupiah(data.sale.sale_amount)"></dd></div>
                            <template x-if="data.sale.down_payment">
                                <div class="{{ $summaryRow }}"><dt class="text-ink-muted">DP / sisa</dt>
                                    <dd class="nums text-right" x-text="`${$fmt.rupiah(data.sale.down_payment)} / ${$fmt.rupiah(data.sale.remaining_amount)}`"></dd></div>
                            </template>
                            <div class="{{ $summaryRow }}"><dt class="text-ink-muted">Tanggal jual</dt><dd class="text-right font-semibold" x-text="$fmt.formatDateLong(data.sale.sold_at)"></dd></div>
                        </dl>
                        <div class="flex flex-col gap-2 sm:flex-row">
                            <x-ui.button variant="whatsapp" icon="whatsapp" @click="$dispatch('sales-action', { action: 'receipt', receipt: data.sale.receipt, title: 'Kirim bukti penjualan' })">Kirim bukti penjualan</x-ui.button>
                            <template x-if="data.sale.can_correct">
                                <x-ui.button variant="ghost" icon="undo" class="text-danger-700" @click="$dispatch('sales-action', { action: 'correct-sale', sale: data.sale })">Koreksi (batalkan penjualan)</x-ui.button>
                            </template>
                        </div>
                    </section>
                </template>

                {{-- Archived / deleted --}}
                <template x-if="data.animal.status.value === 'archived' || data.animal.is_trashed">
                    <x-ui.alert tone="info" title="Tidak bisa dibooking atau dijual">
                        Ternak ini sudah diarsipkan atau ada di Sampah. Pulihkan dulu jika ingin menjualnya.
                    </x-ui.alert>
                </template>

                {{-- Pending requests for this animal --}}
                @can('dashboard:booking-requests:view')
                    <template x-if="data.pending_requests.length">
                        <section class="flex flex-col gap-3" aria-label="Permintaan booking">
                            <h3 class="text-lg font-bold text-brand-900">Permintaan dari website <span class="nums text-ink-muted" x-text="`(${data.pending_requests.length})`"></span></h3>
                            <template x-for="request in data.pending_requests" :key="request.id">
                                <article class="flex flex-col gap-3 rounded-card bg-white p-4 shadow-card ring-1 ring-brand-900/6">
                                    <div>
                                        <p class="font-bold text-brand-900" x-text="request.buyer.name"></p>
                                        <p class="nums text-sm text-ink-muted" x-text="`${request.buyer.whatsapp_display} · ${$fmt.timeAgo(request.created_at)}`"></p>
                                        <template x-if="request.message"><p class="mt-2 rounded-xl bg-cream-100 p-3 italic" x-text="`“${request.message}”`"></p></template>
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        <x-ui.button variant="whatsapp" size="sm" icon="whatsapp" ::href="request.buyer.whatsapp_url" href="#" target="_blank" rel="noopener">Chat</x-ui.button>
                                        @can('dashboard:booking-requests:reject')
                                            <x-ui.button variant="ghost" size="sm" @click="$dispatch('sales-action', { action: 'reject-request', request: withAnimal(request) })">Tolak</x-ui.button>
                                        @endcan
                                        @can('dashboard:booking-requests:confirm')
                                            <x-ui.button variant="accent" size="sm" icon="check" ::disabled="!data.can_book"
                                                @click="$dispatch('sales-action', { action: 'confirm-request', request: withAnimal(request) })">Konfirmasi</x-ui.button>
                                        @endcan
                                    </div>
                                </article>
                            </template>
                        </section>
                    </template>
                @endcan

                {{-- History --}}
                <template x-if="history.length || data.corrections.length">
                    <section x-data="{ expanded: false }" class="flex flex-col gap-3" aria-label="Riwayat">
                        <button type="button" class="tap flex items-center justify-between rounded-control px-1 text-left font-bold text-brand-900" @click="expanded = !expanded" :aria-expanded="expanded">
                            <span x-text="`Riwayat booking & penjualan (${history.length + data.corrections.length})`"></span>
                            <x-ui.icon name="chevron-down" class="size-5 transition motion-reduce:transition-none" ::class="expanded && 'rotate-180'" />
                        </button>
                        <ol x-show="expanded" x-collapse class="flex flex-col gap-2">
                            <template x-for="booking in history" :key="`b${booking.id}`">
                                <li class="flex flex-col gap-1 rounded-2xl bg-white p-3 ring-1 ring-cream-300">
                                    <p class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-bold ring-1 ring-inset"
                                            :class="$sales.toneClass(booking.state === 'cancelled' ? 'neutral' : 'success')" x-text="booking.state_label"></span>
                                        <span class="font-semibold" x-text="booking.buyer.name"></span>
                                        <span class="nums text-sm text-ink-muted" x-text="`DP ${$fmt.rupiah(booking.down_payment)} · ${$fmt.formatDate(booking.booked_at)}`"></span>
                                    </p>
                                    <template x-if="booking.cancel_reason"><p class="text-sm text-ink-muted" x-text="`Alasan batal: ${booking.cancel_reason}`"></p></template>
                                </li>
                            </template>
                            <template x-for="correction in data.corrections" :key="`c${correction.id}`">
                                <li class="flex flex-col gap-1 rounded-2xl bg-danger-50 p-3 ring-1 ring-danger-100">
                                    <p class="font-semibold text-danger-700" x-text="`Penjualan ke ${correction.buyer.name} (${$fmt.rupiah(correction.sale_amount)}) dibatalkan`"></p>
                                    <p class="text-sm text-ink-muted" x-text="`${$fmt.formatDate(correction.corrected_at)} · ${correction.reason}`"></p>
                                </li>
                            </template>
                        </ol>
                    </section>
                </template>
            </div>
        </template>

        @include('pages.dashboard.sales.partials.action-sheets')
    </div>
@else
    <x-ui.alert tone="info" title="Tidak ada akses">Akun Anda belum diberi izin mengelola booking atau penjualan.</x-ui.alert>
@endcanany
