@extends('layouts.dashboard', [
    'title' => 'Pengguna',
    'page' => 'dashboard/rbac/users',
    'back' => url('/dashboard'),
    'breadcrumbs' => [['label' => 'Beranda', 'url' => url('/dashboard')], ['label' => 'Pengguna']],
])

@section('content')
    <div x-data="usersPage({ canManageRoles: @js((bool) auth()->user()?->can('dashboard:roles:view')) })" class="flex flex-col gap-5">
        <x-layout.page-header title="Pengguna" subtitle="Siapa saja yang bisa masuk ke dashboard, dan apa perannya.">
            @can('dashboard:users:create')
                <x-slot:actions>
                    <x-ui.button icon="plus" @click="openCreate()">Tambah pengguna</x-ui.button>
                </x-slot:actions>
            @endcan
        </x-layout.page-header>

        {{-- Search & filter --}}
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
            <x-form.search id="cari-pengguna" label="Cari pengguna" class="flex-1 lg:max-w-2xl" placeholder="Cari nama, email, atau HP" x-model="search"
                @search="applyFilters()" />
            <x-form.segmented name="status_filter" label="Saring status" hide-label size="md" class="lg:w-80" x-model="status" @change="status = $event.target.value; applyFilters()"
                :options="['active' => 'Aktif', 'inactive' => 'Nonaktif', '' => 'Semua']" value="active" />
        </div>

        {{-- List --}}
        <div x-data="infiniteList({ url: 'users', params: { status: 'active' } })"
            @users-filter.window="setParams($event.detail)"
            @users-replace.window="replace($event.detail)"
            @users-prepend.window="prepend($event.detail)">

            <div x-show="initialLoading" aria-busy="true" class="flex flex-col gap-3">
                <x-ui.skeleton variant="list-item" :count="4" />
            </div>

            <div x-show="error && !items.length" x-cloak>
                <x-ui.card>
                    <x-ui.empty-state compact title="Daftar pengguna gagal dimuat" illustration="broken-fence">
                        <span x-text="error"></span>
                        <x-slot:actions><x-ui.button icon="refresh" @click="retry()">Coba lagi</x-ui.button></x-slot:actions>
                    </x-ui.empty-state>
                </x-ui.card>
            </div>

            <div x-show="isEmpty" x-cloak>
                <x-ui.card>
                    <x-ui.empty-state compact title="Tidak ada pengguna di sini" illustration="magnifier">
                        <span x-text="search ? 'Tidak ada yang cocok dengan “' + search + '”. Coba kata lain.' : 'Belum ada pengguna dengan status ini.'"></span>
                        <x-slot:actions>
                            <x-ui.button variant="secondary" x-show="search || status !== 'active'" @click="resetFilters()">Tampilkan semua yang aktif</x-ui.button>
                        </x-slot:actions>
                    </x-ui.empty-state>
                </x-ui.card>
            </div>

            <ul x-show="items.length" x-cloak class="grid grid-cols-1 gap-3 2xl:grid-cols-2">
                <template x-for="(user, index) in items" :key="user.id">
                    <li class="rounded-card bg-white p-4 shadow-card ring-1 ring-brand-900/5 motion-safe:animate-pop sm:p-5"
                        :class="!user.is_active && 'bg-cream-50 opacity-90'" :style="`animation-delay: ${Math.min(index, 8) * 40}ms`">
                        <div class="flex items-start gap-3 sm:gap-4">
                            <span class="grid size-12 shrink-0 place-items-center rounded-full text-lg font-bold"
                                :class="user.is_active ? 'bg-accent-300 text-brand-950' : 'bg-cream-300 text-ink-muted'" x-text="initials(user.name)" aria-hidden="true"></span>
                            <div class="flex min-w-0 flex-1 flex-col gap-1.5">
                                <p class="flex flex-wrap items-center gap-2 text-lg font-bold text-brand-900">
                                    <span class="break-words" x-text="user.name"></span>
                                    <template x-if="user.is_self"><x-ui.badge size="sm" tone="info">Anda</x-ui.badge></template>
                                </p>
                                <p class="text-ink-muted break-all" x-text="user.email"></p>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="role in user.roles" :key="role.id">
                                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-sm font-semibold ring-1 ring-inset"
                                            :class="role.is_owner ? 'bg-accent-50 text-accent-800 ring-accent-200' : 'bg-brand-50 text-brand-800 ring-brand-200'">
                                            <x-ui.icon name="shield" class="size-4" /><span x-text="role.name"></span>
                                        </span>
                                    </template>
                                    <template x-if="!user.is_active"><x-ui.badge size="md" tone="danger" dot>Nonaktif</x-ui.badge></template>
                                </div>
                                <p class="text-sm text-ink-muted" x-text="user.last_login_at ? 'Terakhir masuk ' + $fmt.timeAgo(user.last_login_at) : 'Belum pernah masuk'"></p>
                            </div>
                        </div>
                        <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-3" x-show="user.abilities.update || user.abilities.deactivate || user.abilities.reset_password">
                            <x-ui.button size="sm" variant="secondary" icon="edit" x-show="user.abilities.update" @click="openEdit(user)">Ubah</x-ui.button>
                            <template x-if="user.abilities.reset_password">
                                <x-ui.button size="sm" variant="ghost" icon="lock" @click="openPassword(user)">Buat kata sandi baru</x-ui.button>
                            </template>
                            <template x-if="user.abilities.deactivate && user.is_active">
                                <x-ui.button size="sm" variant="ghost" icon="x" class="text-danger-700 hover:bg-danger-50" @click="deactivate(user)">Nonaktifkan</x-ui.button>
                            </template>
                            <template x-if="user.abilities.deactivate && !user.is_active">
                                <x-ui.button size="sm" variant="ghost" icon="undo" @click="activate(user)">Aktifkan lagi</x-ui.button>
                            </template>
                        </div>
                        <p class="mt-3 flex items-center gap-1.5 border-t border-line pt-3 text-sm text-ink-muted" x-show="!user.abilities.update && !user.abilities.deactivate && !user.abilities.reset_password">
                            <x-ui.icon name="lock" class="size-4" />
                            <span x-text="user.is_owner ? 'Hanya pemilik yang bisa mengubah akun pemilik.' : 'Akun ini punya hak akses lebih dari Anda. Hanya pemilik yang bisa mengubahnya.'"></span>
                        </p>
                    </li>
                </template>
            </ul>

            <div class="mt-4 flex justify-center" x-show="hasMore" x-cloak>
                <x-ui.button variant="secondary" icon="refresh" loading-when="loadingMore" @click="more()">Muat lagi</x-ui.button>
            </div>
            <p class="mt-4 text-center text-sm text-ink-muted" x-show="total !== null && items.length && !hasMore" x-cloak x-text="'Menampilkan ' + items.length + ' pengguna'"></p>
        </div>

        @if (auth()->user()?->can('dashboard:roles:view'))
            <x-ui.alert tone="brand" title="Ingin mengatur apa saja yang boleh dilakukan tiap peran?">
                Buka halaman Peran & Akses untuk mencentang hak akses setiap peran.
                <x-slot:actions><x-ui.button size="sm" variant="secondary" icon="shield" href="{{ route('dashboard.roles.index') }}">Buka Peran & Akses</x-ui.button></x-slot:actions>
            </x-ui.alert>
        @endif

        {{-- Create / edit sheet --}}
        <x-ui.modal name="form-pengguna" size="lg">
            <form id="form-pengguna" @submit.prevent="saveUser()" novalidate class="flex flex-col gap-5 pb-2">
                <div class="flex flex-col gap-1 pr-12">
                    <h2 class="text-xl font-bold text-brand-900" x-text="editing ? 'Ubah ' + editing.name : 'Tambah pengguna'"></h2>
                    <p class="text-ink-muted" x-text="editing ? 'Ubah data atau peran pengguna ini.' : 'Buat akun untuk pekerja atau keluarga yang ikut mengurus kandang.'"></p>
                </div>
                <x-form.input name="user_name" id="user_name" label="Nama" required icon="user" x-model="userForm.name" alpine-error="userErrors.name" />
                <x-form.input name="user_email" id="user_email" type="email" label="Email" required icon="mail" inputmode="email" autocapitalize="none"
                    hint="Dipakai untuk masuk." x-model="userForm.email" alpine-error="userErrors.email" />
                <x-form.input name="user_phone" id="user_phone" type="tel" label="Nomor HP" optional icon="phone" inputmode="tel" x-model="userForm.phone" alpine-error="userErrors.phone" />
                <template x-if="!editing">
                    <div class="flex flex-col gap-5">
                        <x-form.password name="user_password" id="user_password" label="Kata sandi awal" required autocomplete="new-password"
                            hint="Minimal 8 karakter. Beri tahu kata sandi ini ke orangnya." x-model="userForm.password" alpine-error="userErrors.password" />
                        @include('partials.password-strength', ['field' => 'userForm.password'])
                        <x-form.password name="user_password_confirmation" id="user_password_confirmation" label="Ulangi kata sandi" required autocomplete="new-password"
                            x-model="userForm.password_confirmation" alpine-error="userErrors.password_confirmation" />
                    </div>
                </template>

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-2 font-semibold text-brand-900">Peran</legend>
                    <p class="-mt-1 mb-1 text-sm text-ink-muted">Pilih minimal satu. Contoh: Pekerja bisa mencatat timbang dan kesehatan.</p>
                    <div x-show="rolesLoading" class="flex flex-col gap-2" aria-busy="true"><x-ui.skeleton variant="list-item" :count="2" /></div>
                    <template x-for="role in roleOptions" :key="role.id">
                        <label class="group relative flex min-h-12 min-w-0 cursor-pointer items-center gap-3 rounded-control bg-white px-4 py-3 shadow-sm ring-1 ring-cream-300 transition select-none hover:ring-brand-300 has-[:checked]:bg-brand-50 has-[:checked]:ring-2 has-[:checked]:ring-brand-700 has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-60 has-[:focus-visible]:shadow-[var(--shadow-focus)]">
                            <input type="checkbox" class="peer sr-only" :value="role.id" :checked="userForm.role_ids.includes(role.id)" :disabled="!role.assignable" @change="toggleRole(role.id)">
                            <span class="grid size-6 shrink-0 place-items-center rounded-md bg-white ring-2 ring-inset ring-cream-400 transition group-hover:ring-brand-400 peer-checked:bg-brand-700 peer-checked:ring-brand-700 [&>svg]:scale-50 [&>svg]:opacity-0 peer-checked:[&>svg]:scale-100 peer-checked:[&>svg]:opacity-100" aria-hidden="true">
                                <x-ui.icon name="check" class="size-4 text-white transition" stroke-width="3" />
                            </span>
                            <span class="flex min-w-0 flex-1 flex-col">
                                <span class="font-semibold break-words text-brand-900" x-text="role.name"></span>
                                <span class="text-sm text-ink-muted" x-text="role.assignable ? (role.description || '') : (role.is_owner ? 'Hanya pemilik yang bisa memberi peran ini.' : 'Peran ini punya hak akses yang tidak Anda miliki, jadi tidak bisa Anda ubah.')"></span>
                            </span>
                        </label>
                    </template>
                    <p class="flex items-start gap-1.5 text-sm font-semibold text-danger-700" role="alert" x-show="userErrors.role_ids" x-cloak>
                        <x-ui.icon name="alert" class="mt-0.5 size-4" /><span x-text="userErrors.role_ids"></span>
                    </p>
                </fieldset>
            </form>
            <x-slot:footer>
                <x-ui.button variant="secondary" @click="$dispatch('close-modal', 'form-pengguna')">Batal</x-ui.button>
                <x-ui.button type="submit" form="form-pengguna" icon="check" loading-when="saving">
                    <span x-text="saving ? 'Menyimpan…' : (editing ? 'Simpan perubahan' : 'Buat akun')">Simpan</span>
                </x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Password reset sheet --}}
        <x-ui.modal name="sandi-pengguna">
            <form id="form-sandi-pengguna" @submit.prevent="savePassword()" novalidate class="flex flex-col gap-5 pb-2">
                <div class="flex flex-col gap-1 pr-12">
                    <h2 class="text-xl font-bold text-brand-900" x-text="'Kata sandi baru untuk ' + (passwordTarget?.name ?? '')"></h2>
                    <p class="text-ink-muted">Setelah disimpan, beri tahu kata sandi baru ini kepadanya. Ia akan otomatis keluar dari HP lain.</p>
                </div>
                <x-form.password name="reset_password" id="reset_password" label="Kata sandi baru" required autocomplete="new-password"
                    hint="Minimal 8 karakter." x-model="passwordForm.password" alpine-error="passwordErrors.password" />
                <x-form.password name="reset_password_confirmation" id="reset_password_confirmation" label="Ulangi kata sandi baru" required autocomplete="new-password"
                    x-model="passwordForm.password_confirmation" alpine-error="passwordErrors.password_confirmation" />
            </form>
            <x-slot:footer>
                <x-ui.button variant="secondary" @click="$dispatch('close-modal', 'sandi-pengguna')">Batal</x-ui.button>
                <x-ui.button type="submit" form="form-sandi-pengguna" icon="lock" loading-when="saving">
                    <span x-text="saving ? 'Menyimpan…' : 'Simpan kata sandi'">Simpan kata sandi</span>
                </x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>
@endsection
