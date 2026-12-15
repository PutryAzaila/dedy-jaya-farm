{{--
    New animal (stepper: Jenis & nomor → Ciri-ciri → Harga & berat → Foto → Periksa) and edit animal
    (all sections on one page, sticky "Simpan perubahan"). Shell only: data via /api/v1, logic in
    resources/js/pages/dashboard/animals/form.js (Alpine component "animalForm").

    Variables: $animal (Animal|null; null = create), $options (species/genders/ear_types labels).
--}}
@php
    $isEdit = $animal !== null;
    $title = $isEdit ? 'Ubah data '.$animal->display_name : 'Tambah ternak';
    $backUrl = $isEdit ? route('dashboard.animals.show', $animal) : route('dashboard.animals.index');
    $config = [
        'animalId' => $animal?->id,
        'options' => $options,
        'listUrl' => route('dashboard.animals.index'),
        'showUrl' => $isEdit ? route('dashboard.animals.show', $animal) : null,
    ];
    $bcsOptions = [
        '' => 'Belum dinilai',
        '1' => '1 – Sangat kurus',
        '2' => '2 – Kurus',
        '3' => '3 – Sedang (ideal)',
        '4' => '4 – Gemuk',
        '5' => '5 – Sangat gemuk',
    ];
    $fieldClass = 'w-full min-h-12 rounded-control border-0 bg-white px-4 py-3 text-base text-ink shadow-sm ring-1 ring-inset ring-cream-300 transition placeholder:text-ink-soft hover:ring-brand-300 focus:ring-2 focus:ring-brand-600 focus:outline-none aria-[invalid=true]:ring-2 aria-[invalid=true]:ring-danger-600';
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

    <div x-data="animalForm" class="mx-auto flex w-full max-w-2xl scroll-mt-24 flex-col gap-6 pb-32">
        <x-page-header :title="$title" :back="$backUrl"
            :subtitle="$isEdit ? 'Perbaiki data yang salah lalu tekan Simpan perubahan.' : 'Isi langkah demi langkah. Yang bertanda wajib harus diisi.'" />

        {{-- Stepper progress (create only) --}}
        <template x-if="isCreate">
            <nav aria-label="Langkah pengisian" class="flex flex-col gap-3">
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
            <x-skeleton variant="text-block" :lines="2" />
            <x-skeleton variant="card" :count="2" :label="false" />
        </div>

        <template x-if="loadError">
            <x-empty-state title="Data belum bisa dibuka" illustration="broken-fence">
                <span x-text="loadError"></span>
                <x-slot:actions>
                    <x-button icon="refresh" @click="loadAnimal()">Coba lagi</x-button>
                    <x-button variant="ghost" :href="route('dashboard.animals.index')">Ke daftar ternak</x-button>
                </x-slot:actions>
            </x-empty-state>
        </template>

        <template x-if="ready">
            <form @submit.prevent="isCreate && !isLastStep ? next() : submit()" novalidate class="flex flex-col gap-6">

                {{-- STEP 1: identity --}}
                <section x-show="isVisible('identity')" x-transition:enter.opacity.duration.200ms class="flex flex-col gap-5 rounded-card bg-white p-5 shadow-card sm:p-6">
                    <h2 class="text-xl font-bold text-brand-900">Jenis &amp; nomor</h2>

                    @if ($isEdit)
                        <div class="flex items-center gap-3 rounded-control bg-cream-100 px-4 py-3">
                            <x-icon :name="$animal->species->value === 'goat' ? 'goat' : 'cow'" class="size-6 text-brand-800" />
                            <p><span class="font-semibold">Jenis ternak:</span> {{ $animal->species->label() }} <span class="text-sm text-ink-muted">(tidak bisa diubah)</span></p>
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
                        hint="Contoh: Bima, Jumbo. Boleh dikosongkan." alpine-error="errors.name" x-model="form.name" />
                </section>

                {{-- STEP 2: traits --}}
                <section x-show="isVisible('traits')" x-transition:enter.opacity.duration.200ms class="flex flex-col gap-5 rounded-card bg-white p-5 shadow-card sm:p-6">
                    <h2 class="text-xl font-bold text-brand-900">Ciri-ciri</h2>

                    {{-- Breed combobox --}}
                    <div class="relative flex flex-col gap-1.5" @click.outside="breedOpen = false">
                        <label for="breed-search" class="flex items-baseline gap-2 font-semibold text-brand-900">
                            Ras <span class="text-sm font-medium text-danger-600">wajib</span>
                        </label>
                        <template x-if="selectedBreed && !breedOpen">
                            <button type="button" @click="openBreeds(); $nextTick(() => $refs.breedInput?.focus())"
                                class="flex min-h-12 items-center justify-between gap-3 rounded-control bg-brand-50 px-4 py-3 text-left ring-2 ring-brand-700">
                                <span class="font-semibold text-brand-900" x-text="selectedBreed.name"></span>
                                <span class="text-sm font-semibold text-brand-700">Ganti</span>
                            </button>
                        </template>
                        <div x-show="!selectedBreed || breedOpen" class="relative">
                            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-ink-soft" />
                            <input id="breed-search" x-ref="breedInput" type="text" autocomplete="off" role="combobox"
                                :aria-expanded="breedOpen" aria-controls="breed-options" aria-autocomplete="list"
                                :aria-invalid="errors.breed_id ? 'true' : 'false'"
                                x-model="breedQuery" @focus="openBreeds()" @input="openBreeds()" @keydown="onBreedKey($event)"
                                :placeholder="form.species ? 'Ketik untuk mencari ras…' : 'Pilih jenis ternak dulu'" :disabled="!form.species"
                                class="{{ $fieldClass }} pl-11">
                        </div>
                        <ul id="breed-options" role="listbox" x-show="breedOpen && form.species" x-cloak x-transition.opacity.duration.150ms
                            class="absolute top-full z-20 mt-1 max-h-72 w-full overflow-y-auto rounded-control bg-white p-1 shadow-lift ring-1 ring-cream-300">
                            <template x-if="breedsLoading"><li class="px-4 py-3 text-ink-muted">Memuat daftar ras…</li></template>
                            <template x-if="breedsError">
                                <li class="flex items-center justify-between gap-2 px-4 py-3 text-danger-700">Daftar ras gagal dimuat.
                                    <button type="button" class="font-semibold underline" @click="loadBreeds()">Coba lagi</button></li>
                            </template>
                            <template x-for="(breed, index) in filteredBreeds" :key="breed.id">
                                <li role="option" :aria-selected="form.breed_id === breed.id" @click="pickBreed(breed)" @mouseenter="breedActive = index"
                                    class="flex min-h-12 cursor-pointer items-center justify-between rounded-lg px-4 font-semibold text-ink"
                                    :class="breedActive === index ? 'bg-brand-50 text-brand-900' : ''">
                                    <span x-text="breed.name"></span>
                                    <x-icon name="check" class="size-5 text-brand-700" x-show="form.breed_id === breed.id" />
                                </li>
                            </template>
                            <template x-if="!breedsLoading && !breedsError && !filteredBreeds.length && !canAddBreed">
                                <li class="px-4 py-3 text-ink-muted">Ketik nama ras untuk menambahkan.</li>
                            </template>
                            <template x-if="canAddBreed">
                                <li role="option" @click="addBreed()" @mouseenter="breedActive = filteredBreeds.length"
                                    class="flex min-h-12 cursor-pointer items-center gap-2 rounded-lg px-4 font-semibold text-brand-800"
                                    :class="breedActive === filteredBreeds.length ? 'bg-brand-50' : ''">
                                    <x-icon name="plus" class="size-5" />
                                    <span x-text="addingBreed ? 'Menambahkan…' : `Tambah ras baru: “${breedQuery.trim()}”`"></span>
                                </li>
                            </template>
                        </ul>
                        <p class="flex items-start gap-1.5 text-sm font-semibold text-danger-700" role="alert" x-show="errors.breed_id" x-cloak>
                            <x-icon name="alert" class="mt-0.5 size-4" /><span x-text="errors.breed_id"></span>
                        </p>
                    </div>

                    <x-form.radio-cards name="gender" label="Jenis kelamin" required alpine-error="errors.gender"
                        :options="['jantan' => 'Jantan', 'betina' => 'Betina']" x-model="form.gender" @change="delete errors.gender" />

                    <div class="flex flex-col gap-3">
                        <x-form.field label="Tanggal lahir" for="birth_date" optional alpine-error="errors.birth_date"
                            hint="Kosongkan jika tidak tahu. Umur dan kelayakan qurban dihitung dari tanggal ini.">
                            <input id="birth_date" type="date" x-model="form.birth_date" :max="new Date().toISOString().slice(0, 10)"
                                :aria-invalid="errors.birth_date ? 'true' : 'false'" class="{{ $fieldClass }} nums">
                        </x-form.field>
                        <label class="flex min-h-12 cursor-pointer items-center gap-3" x-show="form.birth_date" x-cloak>
                            <input type="checkbox" x-model="form.birth_date_is_estimate" class="size-6 rounded-md border-cream-400 text-brand-700 focus:ring-brand-600">
                            <span>Tanggal lahir ini <strong>perkiraan</strong> (tidak pasti)</span>
                        </label>
                    </div>

                    <x-form.date name="arrived_at" label="Tanggal masuk kandang" required max="today" model="form.arrived_at"
                        alpine-error="errors.arrived_at" hint="Hari ternak datang atau lahir di peternakan." />

                    <x-form.input name="coat_color" label="Warna bulu" optional maxlength="50" list="coat-colors" alpine-error="errors.coat_color" x-model="form.coat_color" />
                    <datalist id="coat-colors">
                        @foreach (['Putih', 'Cokelat', 'Hitam', 'Merah bata', 'Belang', 'Abu-abu', 'Krem'] as $color)
                            <option value="{{ $color }}"></option>
                        @endforeach
                    </datalist>

                    {{-- Species-specific details --}}
                    <template x-if="form.species === 'cow'">
                        <div class="flex flex-col gap-5 rounded-control bg-cream-50 p-4 ring-1 ring-cream-200">
                            <p class="font-bold text-brand-900">Khusus sapi</p>
                            <x-form.field label="Kondisi tubuh (skor 1–5)" for="bcs" optional alpine-error="errors['details.body_condition_score']"
                                hint="Nilai seberapa berisi badannya. 3 = sedang/ideal.">
                                <select id="bcs" x-model="form.details.body_condition_score" class="{{ $fieldClass }}">
                                    @foreach ($bcsOptions as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </x-form.field>
                            <x-form.toggle name="is_nose_roped" id="is_nose_roped" label="Sudah dipasang tali hidung (dikeluh)" x-model="form.details.is_nose_roped" />
                        </div>
                    </template>
                    <template x-if="form.species === 'goat'">
                        <div class="flex flex-col gap-5 rounded-control bg-cream-50 p-4 ring-1 ring-cream-200">
                            <p class="font-bold text-brand-900">Khusus kambing</p>
                            <x-form.field label="Bentuk telinga" for="ear_type" optional alpine-error="errors['details.ear_type']">
                                <select id="ear_type" x-model="form.details.ear_type" class="{{ $fieldClass }}">
                                    <option value="">Belum dicatat</option>
                                    @foreach ($options['ear_types'] as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </x-form.field>
                            <div x-show="form.gender === 'betina'">
                                <x-form.toggle name="is_lactating" id="is_lactating" label="Sedang menyusui" description="Untuk kambing betina yang sedang menyusui anaknya." x-model="form.details.is_lactating" />
                            </div>
                            <p class="text-sm font-semibold text-danger-700" x-show="errors['details.is_lactating']" x-text="errors['details.is_lactating']" x-cloak></p>
                        </div>
                    </template>
                </section>

                {{-- STEP 3: price, weight, visibility --}}
                <section x-show="isVisible('price')" x-transition:enter.opacity.duration.200ms class="flex flex-col gap-5 rounded-card bg-white p-5 shadow-card sm:p-6">
                    <h2 class="text-xl font-bold text-brand-900">Harga &amp; berat</h2>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <x-form.rupiah name="price_min" label="Harga terendah" optional model="form.price_min" alpine-error="errors.price_min" />
                        <x-form.rupiah name="price_max" label="Harga tertinggi" optional model="form.price_max" alpine-error="errors.price_max" />
                    </div>
                    <p class="-mt-2 text-sm text-ink-muted">Cukup isi satu harga jika harganya pas. Kosongkan semua jika ingin tertulis “Hubungi kami”.</p>

                    <template x-if="isCreate">
                        <x-form.input name="initial_weight_kg" label="Berat awal" optional type="number" inputmode="decimal" step="0.1" min="1" suffix="kg"
                            hint="Jika sudah ditimbang. Akan tersimpan sebagai catatan timbang pertama." alpine-error="errors.initial_weight_kg"
                            x-model="form.initial_weight_kg" x-bind:max="maxWeight" />
                    </template>

                    <x-form.field label="Keterangan untuk pembeli" for="description" optional alpine-error="errors.description"
                        hint="Contoh: jinak, sehat, makan lahap. Tampil di halaman website.">
                        <textarea id="description" rows="4" maxlength="5000" x-model="form.description" class="{{ $fieldClass }}"></textarea>
                    </x-form.field>

                    <x-form.toggle name="is_published" id="is_published" label="Tampilkan di website"
                        description="Jika dimatikan, ternak ini tidak terlihat oleh pembeli." x-model="form.is_published" />

                    <x-form.field label="Untuk qurban?" for="qurban" alpine-error="errors.qurban_override"
                        hint="Otomatis: sapi umur ≥ 2 tahun dan kambing umur ≥ 1 tahun dianggap layak qurban.">
                        <select id="qurban" x-model="form.qurban" class="{{ $fieldClass }}">
                            <option value="auto">Otomatis sesuai umur</option>
                            <option value="yes">Ya, layak qurban</option>
                            <option value="no">Tidak untuk qurban</option>
                        </select>
                    </x-form.field>
                </section>

                {{-- STEP 4: photos (create only) --}}
                @unless ($isEdit)
                    <section x-show="isVisible('photos')" class="flex flex-col gap-4 rounded-card bg-white p-5 shadow-card sm:p-6">
                        <div class="flex flex-col gap-1">
                            <h2 class="text-xl font-bold text-brand-900">Foto <span class="text-base font-normal text-ink-soft">(boleh dilewati)</span></h2>
                            <p class="text-ink-muted">Foto dari samping dengan cahaya terang paling disukai pembeli. Foto bertanda ★ jadi foto sampul.</p>
                        </div>
                        @include('dashboard.animals.partials.photo-picker')
                    </section>

                    {{-- STEP 5: review --}}
                    <section x-show="isVisible('review')" class="flex flex-col gap-4 rounded-card bg-white p-5 shadow-card sm:p-6">
                        <div class="flex flex-col gap-1">
                            <h2 class="text-xl font-bold text-brand-900">Periksa sebelum menyimpan</h2>
                            <p class="text-ink-muted">Pastikan data di bawah sudah benar. Anda masih bisa mengubahnya nanti.</p>
                        </div>
                        <dl class="divide-y divide-line rounded-control ring-1 ring-cream-300">
                            <template x-for="row in reviewRows()" :key="row.label">
                                <div class="flex flex-col gap-0.5 px-4 py-3 sm:flex-row sm:justify-between sm:gap-4">
                                    <dt class="text-sm font-semibold text-ink-muted" x-text="row.label"></dt>
                                    <dd class="font-semibold text-brand-900 sm:text-right" x-text="row.value"></dd>
                                </div>
                            </template>
                        </dl>
                    </section>
                @endunless

                {{-- Sticky actions --}}
                <div class="safe-bottom fixed inset-x-0 bottom-0 z-30 border-t border-line bg-cream-50/95 px-4 py-3 backdrop-blur lg:left-72">
                    <div class="mx-auto flex max-w-2xl items-center gap-3">
                        <template x-if="isCreate && step > 0">
                            <x-button variant="secondary" size="lg" icon="arrow-left" @click="back()" x-bind:disabled="saving">Kembali</x-button>
                        </template>
                        <template x-if="!isCreate || step === 0">
                            <x-button variant="ghost" size="lg" @click="cancel()" x-bind:disabled="saving">Batal</x-button>
                        </template>
                        <div class="flex-1"></div>
                        <template x-if="isCreate && !isLastStep">
                            <x-button type="submit" size="lg" icon-right="arrow-right">
                                <span x-text="currentStep.key === 'photos' ? 'Lanjut periksa' : 'Lanjut'"></span>
                            </x-button>
                        </template>
                        <template x-if="!isCreate || isLastStep">
                            <x-button type="submit" size="lg" icon="check" loading-when="saving">
                                <span x-text="saving ? savingLabel : (isCreate ? `Simpan ${speciesLabel.toLowerCase()}` : 'Simpan perubahan')"></span>
                            </x-button>
                        </template>
                    </div>
                </div>
            </form>
        </template>
    </div>
@endsection
