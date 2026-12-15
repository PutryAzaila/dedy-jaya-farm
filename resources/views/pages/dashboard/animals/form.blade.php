{{--
    New animal (3 steps: Data utama → Berat, harga & foto → Periksa) and edit animal (all sections on one page,
    sticky "Simpan perubahan"). Optional details sit in "Data tambahan (boleh nanti)". Shell only: data via /api/v1,
    logic in resources/js/pages/dashboard/animals/form.js (Alpine component "animalForm").

    Variables: $animal (Animal|null; null = create), $options (species/genders/ear_types labels).
--}}
@php
    $isEdit = $animal !== null;
    $title = $isEdit ? 'Ubah data '.$animal->display_name : 'Tambah ternak';
    $backUrl = $isEdit ? route('dashboard.animals.show', $animal) : route('dashboard.animals.index');
    $canManageQr = auth()->user()->canAny(['dashboard:qr:create', 'dashboard:qr:assign']);
    $canManagePhotos = auth()->user()->can('dashboard:animal-photos:manage');
    $canPublish = auth()->user()->can('dashboard:animals:publish');
    $canCreateBreed = auth()->user()->can('dashboard:breeds:create');
    $config = [
        'animalId' => $animal?->id,
        'options' => $options,
        'listUrl' => route('dashboard.animals.index'),
        'showUrl' => $isEdit ? route('dashboard.animals.show', $animal) : null,
        'createUrl' => route('dashboard.animals.create'),
        'canManageQr' => $canManageQr,
    ];
    $bcsOptions = [
        '' => 'Belum dinilai',
        '1' => '1 Kurus sekali',
        '2' => '2 Kurus',
        '3' => '3 Sedang',
        '4' => '4 Gemuk',
        '5' => '5 Gemuk sekali',
    ];
    $earTypes = ['' => 'Belum dicatat'] + $options['ear_types'];
    $coatColors = ['Putih', 'Cokelat', 'Hitam', 'Merah bata', 'Belang', 'Abu-abu', 'Krem'];
@endphp
@extends('layouts.dashboard', [
    'title' => $title,
    'page' => 'dashboard/animals/form',
    'back' => $backUrl,
    'hideTabBar' => true,
    'breadcrumbs' => array_values(array_filter([
        ['label' => 'Ternak', 'url' => route('dashboard.animals.index')],
        $isEdit ? ['label' => $animal->display_name, 'url' => route('dashboard.animals.show', $animal)] : null,
        ['label' => $isEdit ? 'Ubah data' : 'Tambah ternak', 'url' => null],
    ])),
])

@section('content')
    <script type="application/json" id="animal-form-config">@json($config)</script>

    {{-- Phones/tablets: one column + fixed action bar at the bottom. xl+: form on the left, sticky side panel
         (steps, live summary, actions) on the right, so the buttons sit next to the form. --}}
    <div id="animal-form" x-data="animalForm"
        class="mx-auto grid w-full max-w-2xl scroll-mt-24 grid-cols-1 gap-6 pb-32 xl:max-w-6xl xl:grid-cols-[minmax(0,1fr)_18rem] 2xl:grid-cols-[minmax(0,1fr)_21rem] xl:items-start xl:gap-8 xl:pb-4">
        <x-layout.page-header :title="$title" class="xl:col-span-2"
            :subtitle="$isEdit ? 'Perbaiki data yang salah lalu tekan Simpan perubahan.' : 'Cukup 3 langkah. Semua isian wajib kecuali yang bertanda (boleh kosong).'" />

        <div class="flex min-w-0 flex-col gap-6">

        {{-- Stepper progress (create only) --}}
        <template x-if="isCreate && !created">
            <nav aria-label="Langkah pengisian" class="flex flex-col gap-3 xl:hidden">
                <ol class="-my-3 flex items-center gap-1.5">
                    <template x-for="(item, index) in visibleSteps" :key="item.key">
                        <li class="flex flex-1 flex-col gap-1.5">
                            <button type="button" @click="goTo(index)" :disabled="index > step"
                                class="focus-ring group flex min-h-11 w-full items-center rounded-lg enabled:cursor-pointer"
                                :aria-current="index === step ? 'step' : null">
                                <span class="block h-2 w-full rounded-full transition-colors motion-reduce:transition-none"
                                    :class="index <= step ? 'bg-brand-700 group-enabled:group-hover:bg-brand-600' : 'bg-cream-300'" aria-hidden="true"></span>
                                <span class="sr-only" x-text="`Langkah ${index + 1}: ${item.title}`"></span>
                            </button>
                        </li>
                    </template>
                </ol>
                <p class="text-sm font-semibold text-ink-muted">
                    Langkah <span class="nums" x-text="step + 1"></span> dari <span class="nums" x-text="visibleSteps.length"></span>:
                    <span class="text-brand-900" x-text="currentStep.title"></span>
                </p>
            </nav>
        </template>

        {{-- Loading (edit) --}}
        <div x-show="!ready && !loadError" aria-busy="true" class="flex flex-col gap-4">
            <x-ui.skeleton variant="text-block" :lines="2" />
            <x-ui.skeleton variant="card" :count="2" :label="false" />
        </div>

        <template x-if="loadError">
            <x-ui.empty-state title="Data belum bisa dibuka" illustration="broken-fence">
                <span x-text="loadError"></span>
                <x-slot:actions>
                    <x-ui.button icon="refresh" @click="loadAnimal()">Coba lagi</x-ui.button>
                    <x-ui.button variant="ghost" :href="route('dashboard.animals.index')">Ke daftar ternak</x-ui.button>
                </x-slot:actions>
            </x-ui.empty-state>
        </template>

        {{-- Saved (create): clear next steps --}}
        <template x-if="created">
            <section class="flex flex-col items-center gap-5 rounded-card bg-white p-6 text-center shadow-card ring-1 ring-success-100 motion-safe:animate-pop" aria-live="polite">
                <span class="grid size-16 place-items-center rounded-full bg-success-50 text-success-700"><x-ui.icon name="check-circle" class="size-9" /></span>
                <div class="flex flex-col gap-1">
                    <h2 class="text-2xl font-bold text-brand-900">Ternak tersimpan</h2>
                    <p class="text-lg text-ink-muted"><strong class="text-brand-900" x-text="created.display_name"></strong> sudah masuk daftar. <span x-show="photoNote" x-text="photoNote"></span></p>
                </div>
                <div class="flex w-full max-w-md flex-col gap-3">
                    @if ($canManageQr)
                        <x-ui.button size="lg" icon="qr" ::href="created.admin_url + '#qr'" href="#" block>Pasang QR sekarang</x-ui.button>
                    @endif
                    @if ($canManagePhotos)
                        <x-ui.button size="lg" variant="secondary" icon="camera" ::href="created.admin_url + '#foto'" href="#" block>Tambah foto</x-ui.button>
                    @endif
                    <x-ui.button size="lg" variant="secondary" icon="plus" ::href="config.createUrl + '?jenis=' + (created.species.value === 'cow' ? 'sapi' : 'kambing')" href="#" block>Tambah ternak lagi</x-ui.button>
                    <x-ui.button size="lg" variant="ghost" ::href="created.admin_url" href="#" block>Lihat ternak</x-ui.button>
                </div>
            </section>
        </template>

        <template x-if="ready && !created">
            <form id="form-ternak" @submit.prevent="isCreate && !isLastStep ? next() : submit()" novalidate class="flex flex-col gap-6">

                {{-- STEP 1: main data --}}
                <section x-show="isVisible('identity')" x-transition:enter.opacity.duration.200ms class="flex flex-col gap-5 rounded-card bg-white p-5 shadow-card sm:p-6">
                    <h2 class="text-xl font-bold text-brand-900">Data utama</h2>

                    @if ($isEdit)
                        <div class="flex items-center gap-3 rounded-control bg-cream-100 px-4 py-3">
                            <x-ui.icon :name="$animal->species->value === 'goat' ? 'goat' : 'cow'" class="size-6 shrink-0 text-brand-800" />
                            <p class="min-w-0"><span class="font-semibold">Jenis ternak:</span> {{ $animal->species->label() }} <span class="text-sm text-ink-muted">(tidak bisa diubah)</span></p>
                        </div>
                    @else
                        <x-form.radio-cards name="species" label="Jenis ternak" required alpine-error="errors.species"
                            :options="[
                                'cow' => ['label' => 'Sapi', 'description' => 'Sapi potong atau perah', 'icon' => 'cow'],
                                'goat' => ['label' => 'Kambing', 'description' => 'Kambing pedaging atau perah', 'icon' => 'goat'],
                            ]"
                            x-bind:checked="form.species === $el.value" @change="chooseSpecies($event.target.value)" />
                    @endif

                    <x-form.input name="tag_number" label="Nomor ternak (ear tag)" required maxlength="80" autocomplete="off" autocapitalize="characters"
                        hint="Nomor yang tertulis di anting telinga, contoh: DJF-1001." alpine-error="errors.tag_number"
                        x-model="form.tag_number" @input="delete errors.tag_number" class="nums uppercase" />

                    <x-form.input name="name" label="Nama panggilan" optional maxlength="100" autocomplete="off"
                        hint="Contoh: Bima, Jumbo." alpine-error="errors.name" x-model="form.name" />

                    {{-- Breed: one combobox per species (the list depends on the species) --}}
                    <template x-if="!form.species">
                        <x-form.combobox name="" id="breed-placeholder" label="Ras" required disabled placeholder="Pilih jenis ternak dulu" :options="[]" />
                    </template>
                    @foreach (['cow', 'goat'] as $speciesKey)
                        <template x-if="form.species === '{{ $speciesKey }}'">
                            <x-form.combobox name="breed_id" id="breed-{{ $speciesKey }}" label="Ras" required url="breeds" :params="['species' => $speciesKey]"
                                :min-length="0" :creatable="$canCreateBreed" create-text="Tambah ras baru" placeholder="Ketik atau pilih ras"
                                :value="$isEdit && $animal->species->value === $speciesKey ? $animal->breed_id : null"
                                :value-label="$isEdit && $animal->species->value === $speciesKey ? $animal->breed?->name : null"
                                alpine-error="errors.breed_id" x-model="form.breed_id"
                                @change="onBreedChange($event.detail)" />
                        </template>
                    @endforeach

                    <x-form.radio-cards name="gender" label="Jenis kelamin" required alpine-error="errors.gender"
                        :options="['jantan' => 'Jantan', 'betina' => 'Betina']" x-model="form.gender" @change="delete errors.gender" />

                    <x-form.date name="arrived_at" label="Tanggal masuk kandang" required max="today" x-model="form.arrived_at"
                        alpine-error="errors.arrived_at" hint="Hari ternak datang atau lahir di peternakan." @change="delete errors.arrived_at" />
                </section>

                {{-- STEP 2: weight, price, photos + optional details --}}
                <section x-show="isVisible('price')" x-transition:enter.opacity.duration.200ms class="flex flex-col gap-5 rounded-card bg-white p-5 shadow-card sm:p-6">
                    <h2 class="text-xl font-bold text-brand-900">{{ $isEdit ? 'Harga & tampilan' : 'Berat, harga & foto' }}</h2>

                    <template x-if="isCreate">
                        <x-form.number-stepper name="initial_weight_kg" label="Berat awal" optional unit="kg" step="0.5" :min="1" size="lg" placeholder="contoh 350"
                            hint="Jika sudah ditimbang. Tersimpan sebagai catatan timbang pertama." alpine-error="errors.initial_weight_kg"
                            x-model="form.initial_weight_kg" @change="delete errors.initial_weight_kg" />
                    </template>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <x-form.rupiah name="price_min" label="Harga terendah" optional model="form.price_min" alpine-error="errors.price_min" />
                        <x-form.rupiah name="price_max" label="Harga tertinggi" optional model="form.price_max" alpine-error="errors.price_max" />
                    </div>
                    <p class="-mt-2 text-sm text-ink-muted">Cukup isi satu harga jika harganya pas.</p>
                    <x-ui.alert tone="info" x-show="form.price_min === null && form.price_max === null" x-cloak>
                        Harga belum diisi: di website tertulis “Hubungi kami” sampai Anda mengisinya.
                    </x-ui.alert>

                    @if ($canPublish)
                        <x-form.toggle name="is_published" id="is_published" label="Tampilkan di website"
                            description="Jika dimatikan, ternak ini tidak terlihat oleh pembeli." x-model="form.is_published" />
                    @endif

                    @if (! $isEdit && $canManagePhotos)
                        <div class="flex flex-col gap-3 border-t border-line pt-5">
                            <div class="flex flex-col gap-1">
                                <h3 class="text-lg font-bold text-brand-900">Foto <span class="text-base font-normal text-ink-muted">(boleh kosong)</span></h3>
                                <p class="text-ink-muted">Foto dari samping dengan cahaya terang paling disukai pembeli. Foto bertanda ★ jadi foto sampul.</p>
                            </div>
                            @include('pages.dashboard.animals.partials.photo-picker')
                        </div>
                    @endif

                    {{-- Optional details --}}
                    <div class="rounded-control ring-1 ring-cream-300">
                        <button type="button" @click="extraOpen = !extraOpen" :aria-expanded="extraOpen.toString()" aria-controls="data-tambahan"
                            class="focus-ring flex min-h-14 w-full items-center justify-between gap-3 rounded-control px-4 py-2 text-left">
                            <span class="flex min-w-0 flex-col">
                                <span class="font-bold text-brand-900">Data tambahan <span class="font-normal text-ink-muted">(boleh nanti)</span></span>
                                <span class="text-sm text-ink-muted">Tanggal lahir, warna bulu, kondisi badan, keterangan, qurban</span>
                            </span>
                            <x-ui.icon name="chevron-down" class="size-5 shrink-0 transition" ::class="extraOpen && 'rotate-180'" />
                        </button>
                        <div id="data-tambahan" x-show="extraOpen" x-collapse x-cloak>
                            <div class="flex flex-col gap-5 border-t border-line p-4">
                                <div class="flex flex-col gap-3">
                                    <x-form.date name="birth_date" label="Tanggal lahir" optional empty max="today" x-model="form.birth_date"
                                        :quick="false" alpine-error="errors.birth_date"
                                        hint="Kosongkan jika tidak tahu. Umur dan kelayakan qurban dihitung dari tanggal ini." @change="delete errors.birth_date" />
                                    <div x-show="form.birth_date" x-cloak>
                                        <x-form.checkbox name="birth_date_is_estimate" label="Tanggal lahir ini perkiraan (tidak pasti)" x-model="form.birth_date_is_estimate" />
                                    </div>
                                </div>

                                <x-form.combobox name="coat_color" label="Warna bulu" optional free-text :options="$coatColors" placeholder="Pilih atau ketik warna"
                                    alpine-error="errors.coat_color" x-model="form.coat_color" />

                                {{-- Species-specific details --}}
                                <template x-if="form.species === 'cow'">
                                    <div class="flex flex-col gap-5 rounded-control bg-cream-50 p-4 ring-1 ring-cream-200">
                                        <p class="font-bold text-brand-900">Khusus sapi</p>
                                        <x-form.segmented name="body_condition_score" label="Kondisi badan" optional :columns="3" :options="$bcsOptions"
                                            hint="Nilai seberapa berisi badannya. 3 = sedang (ideal)." x-model="form.details.body_condition_score" />
                                        <x-form.toggle name="is_nose_roped" id="is_nose_roped" label="Sudah pakai tali hidung" x-model="form.details.is_nose_roped" />
                                    </div>
                                </template>
                                <template x-if="form.species === 'goat'">
                                    <div class="flex flex-col gap-5 rounded-control bg-cream-50 p-4 ring-1 ring-cream-200">
                                        <p class="font-bold text-brand-900">Khusus kambing</p>
                                        <x-form.radio-cards name="ear_type" label="Bentuk telinga" optional :columns="2" :options="$earTypes" x-model="form.details.ear_type"
                                            alpine-error="errors['details.ear_type']" />
                                        <div x-show="form.gender === 'betina'">
                                            <x-form.toggle name="is_lactating" id="is_lactating" label="Sedang menyusui" description="Untuk kambing betina yang sedang menyusui anaknya." x-model="form.details.is_lactating" />
                                        </div>
                                        <p class="text-sm font-semibold text-danger-700" x-show="errors['details.is_lactating']" x-text="errors['details.is_lactating']" x-cloak></p>
                                    </div>
                                </template>

                                <x-form.textarea name="description" id="description" label="Keterangan untuk pembeli" optional rows="4" maxlength="5000"
                                    x-model="form.description" alpine-error="errors.description"
                                    hint="Contoh: jinak, sehat, makan lahap. Tampil di halaman website." />

                                <x-form.segmented name="qurban" label="Untuk qurban?" :options="['auto' => 'Otomatis', 'yes' => 'Ya', 'no' => 'Tidak']"
                                    hint="Otomatis: sapi umur 2 tahun ke atas dan kambing umur 1 tahun ke atas dianggap layak qurban."
                                    x-model="form.qurban" alpine-error="errors.qurban_override" />
                            </div>
                        </div>
                    </div>
                </section>

                {{-- STEP 3: review (create only) --}}
                @unless ($isEdit)
                    <section x-show="isVisible('review')" class="flex flex-col gap-4 rounded-card bg-white p-5 shadow-card sm:p-6">
                        <div class="flex flex-col gap-1">
                            <h2 class="text-xl font-bold text-brand-900">Periksa sebelum menyimpan</h2>
                            <p class="text-ink-muted">Pastikan data di bawah sudah benar. Anda masih bisa mengubahnya nanti.</p>
                        </div>
                        <dl class="divide-y divide-line rounded-control ring-1 ring-cream-300">
                            <template x-for="row in reviewRows()" :key="row.label">
                                <div class="flex flex-col gap-0.5 px-4 py-3 sm:flex-row sm:justify-between sm:gap-4">
                                    <dt class="text-sm font-semibold text-ink-muted" x-text="row.label"></dt>
                                    <dd class="font-semibold break-words text-brand-900 sm:text-right" x-text="row.value"></dd>
                                </div>
                            </template>
                        </dl>
                    </section>
                @endunless

                {{-- Sticky actions --}}
                <div data-bottom-bar class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-cream-50 px-4 pt-3 safe-pb-3 lg:left-72 xl:hidden">
                    <div class="mx-auto flex max-w-2xl items-center gap-2 sm:gap-3">
                        <template x-if="isCreate && step > 0">
                            <x-ui.button variant="secondary" size="lg" icon="arrow-left" class="shrink-0 max-[400px]:px-4" @click="back()" x-bind:disabled="saving"><span class="max-[359px]:sr-only">Kembali</span></x-ui.button>
                        </template>
                        <template x-if="!isCreate || step === 0">
                            <x-ui.button variant="ghost" size="lg" class="shrink-0 max-[400px]:px-4" @click="cancel()" x-bind:disabled="saving">Batal</x-ui.button>
                        </template>
                        <div class="flex-1"></div>
                        <template x-if="isCreate && !isLastStep">
                            <x-ui.button type="submit" size="lg" icon-right="arrow-right" class="min-w-0 max-[400px]:px-4">
                                <span x-text="currentStep.key === 'price' ? 'Lanjut periksa' : 'Lanjut'"></span>
                            </x-ui.button>
                        </template>
                        <template x-if="!isCreate || isLastStep">
                            <x-ui.button type="submit" size="lg" icon="check" loading-when="saving" class="min-w-0 max-[400px]:px-4">
                                <span x-text="saving ? savingLabel : (isCreate ? `Simpan ${speciesLabel.toLowerCase()}` : 'Simpan perubahan')"></span>
                            </x-ui.button>
                        </template>
                    </div>
                </div>
            </form>
        </template>
        </div>

        {{-- Desktop side panel (xl+) --}}
        <aside x-show="ready && !created" x-cloak aria-label="Ringkasan dan tombol simpan"
            class="scroll-area hidden xl:sticky xl:top-[calc(4.5rem+2rem)] xl:-m-1 xl:flex xl:max-h-[calc(100dvh-14.5rem)] xl:flex-col xl:gap-4 xl:overflow-y-auto xl:p-1">
            <template x-if="isCreate">
                <nav aria-label="Langkah pengisian" class="rounded-card bg-white p-2 shadow-card">
                    <ol class="flex flex-col gap-0.5">
                        <template x-for="(item, index) in visibleSteps" :key="item.key">
                            <li>
                                <button type="button" @click="goTo(index)" :disabled="index > step" :aria-current="index === step ? 'step' : null"
                                    class="focus-ring flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-left transition-colors enabled:hover:bg-cream-100 disabled:cursor-default"
                                    :class="index === step ? 'bg-brand-50' : ''">
                                    <span class="grid size-7 shrink-0 place-items-center rounded-full text-sm font-bold transition-colors motion-reduce:transition-none"
                                        :class="index < step ? 'bg-success-600 text-white' : (index === step ? 'bg-brand-800 text-white' : 'bg-cream-200 text-ink-muted')">
                                        <x-ui.icon name="check" class="size-4" x-show="index < step" />
                                        <span class="nums" x-show="index >= step" x-text="index + 1"></span>
                                    </span>
                                    <span class="font-semibold" :class="index === step ? 'text-brand-900' : 'text-ink-muted'" x-text="item.title"></span>
                                </button>
                            </li>
                        </template>
                    </ol>
                </nav>
            </template>

            <section class="rounded-card bg-white px-4 py-3.5 shadow-card" aria-labelledby="ringkasan-ternak">
                <h2 id="ringkasan-ternak" class="font-bold text-brand-900" x-text="isCreate ? 'Ringkasan isian' : 'Ringkasan data'"></h2>
                <dl class="mt-2 flex flex-col divide-y divide-line">
                    <template x-for="row in summaryRows()" :key="row.label">
                        <div class="flex items-baseline justify-between gap-3 py-1.5">
                            <dt class="shrink-0 text-sm text-ink-muted" x-text="row.label"></dt>
                            <dd class="min-w-0 truncate text-right font-semibold text-brand-900" x-text="row.value" :title="row.value"></dd>
                        </div>
                    </template>
                </dl>
            </section>

            {{-- Actions last (after the summary), pinned to the panel bottom so they stay visible on short screens.
                 One row (primary on the right) when the labels fit, otherwise the primary wraps on top. --}}
            <div class="sticky bottom-0 z-10 flex flex-row-reverse flex-wrap gap-2 rounded-card bg-white p-3 shadow-card ring-1 ring-brand-900/6">
                <template x-if="isCreate && !isLastStep">
                    <x-ui.button type="submit" form="form-ternak" icon-right="arrow-right" class="grow basis-36">
                        <span x-text="currentStep.key === 'price' ? 'Lanjut periksa' : 'Lanjut'"></span>
                    </x-ui.button>
                </template>
                <template x-if="!isCreate || isLastStep">
                    <x-ui.button type="submit" form="form-ternak" icon="check" loading-when="saving" class="grow basis-36">
                        <span x-text="saving ? savingLabel : (isCreate ? `Simpan ${speciesLabel.toLowerCase()}` : 'Simpan perubahan')"></span>
                    </x-ui.button>
                </template>
                <template x-if="isCreate && step > 0">
                    <x-ui.button variant="secondary" icon="arrow-left" class="grow px-4" @click="back()" x-bind:disabled="saving">Kembali</x-ui.button>
                </template>
                <template x-if="!isCreate || step === 0">
                    <x-ui.button variant="ghost" class="grow px-4" @click="cancel()" x-bind:disabled="saving">Batal</x-ui.button>
                </template>
            </div>
        </aside>
    </div>
@endsection
