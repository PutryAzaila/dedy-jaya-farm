@extends('layouts.dashboard', [
    'title' => 'Peran & Akses',
    'page' => 'dashboard/rbac/roles',
    'back' => url('/dashboard'),
    'breadcrumbs' => [['label' => 'Beranda', 'url' => url('/dashboard')], ['label' => 'Peran & Akses']],
])

@section('content')
    <div x-data="rolesPage" class="flex flex-col gap-5">
        <x-layout.page-header title="Peran & Akses" subtitle="Peran menentukan apa saja yang boleh dilakukan seseorang di dashboard.">
            @can('dashboard:roles:create')
                <x-slot:actions>
                    <x-ui.button icon="plus" @click="openCreate()">Tambah peran</x-ui.button>
                </x-slot:actions>
            @endcan
        </x-layout.page-header>

        <div x-show="loading" aria-busy="true" class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <x-ui.skeleton variant="card" :count="2" />
        </div>

        <div x-show="loadError" x-cloak>
            <x-ui.card>
                <x-ui.empty-state compact title="Daftar peran gagal dimuat" illustration="broken-fence">
                    Periksa sinyal internet lalu coba lagi.
                    <x-slot:actions><x-ui.button icon="refresh" @click="load()">Coba lagi</x-ui.button></x-slot:actions>
                </x-ui.empty-state>
            </x-ui.card>
        </div>

        <ul x-show="!loading && !loadError" x-cloak class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <template x-for="(role, index) in roles" :key="role.id">
                <li class="flex flex-col gap-3 rounded-card bg-white p-5 shadow-card ring-1 ring-brand-900/5 motion-safe:animate-pop" :style="`animation-delay: ${Math.min(index, 8) * 50}ms`">
                    <div class="flex items-start gap-3">
                        <span class="grid size-12 shrink-0 place-items-center rounded-xl"
                            :class="role.is_owner ? 'bg-accent-100 text-accent-800' : 'bg-brand-100 text-brand-800'">
                            <x-ui.icon name="shield" class="size-6" />
                        </span>
                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <p class="text-lg font-bold break-words text-brand-900" x-text="role.name"></p>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-if="role.is_owner"><x-ui.badge size="sm" tone="accent" icon="star">Semua akses</x-ui.badge></template>
                                <template x-if="role.is_system && !role.is_owner"><x-ui.badge size="sm" tone="brand">Peran bawaan</x-ui.badge></template>
                            </div>
                        </div>
                    </div>
                    <p class="text-ink-muted" x-show="role.description" x-text="role.description"></p>
                    <dl class="grid grid-cols-2 gap-2">
                        <div class="rounded-xl bg-cream-50 px-3 py-2 ring-1 ring-line">
                            <dt class="text-sm text-ink-muted">Pengguna</dt>
                            <dd class="nums text-lg font-bold text-brand-900" x-text="role.users_count + ' orang'"></dd>
                        </div>
                        <div class="rounded-xl bg-cream-50 px-3 py-2 ring-1 ring-line">
                            <dt class="text-sm text-ink-muted">Hak akses</dt>
                            <dd class="nums text-lg font-bold text-brand-900" x-text="role.is_owner ? 'Semua' : role.permissions.length + ' dari ' + totalPermissions"></dd>
                        </div>
                    </dl>
                    <div class="mt-auto flex flex-wrap gap-2 border-t border-line pt-3">
                        <template x-if="role.abilities.update">
                            <x-ui.button size="sm" variant="secondary" icon="edit" @click="openEdit(role)">Ubah</x-ui.button>
                        </template>
                        <template x-if="role.abilities.delete">
                            <x-ui.button size="sm" variant="ghost" icon="trash" class="text-danger-700 hover:bg-danger-50" @click="remove(role)">Hapus</x-ui.button>
                        </template>
                        <p class="flex items-center gap-1.5 text-sm text-ink-muted" x-show="!role.abilities.update">
                            <x-ui.icon name="lock" class="size-4" /> Hanya pemilik yang bisa mengubah peran ini.
                        </p>
                    </div>
                </li>
            </template>
        </ul>

        {{-- Create / edit sheet --}}
        <x-ui.modal name="form-peran" size="lg">
            <form id="form-peran" @submit.prevent="save()" novalidate class="flex flex-col gap-5 pb-2">
                <div class="flex flex-col gap-1 pr-12">
                    <h2 class="text-xl font-bold text-brand-900" x-text="editing ? 'Ubah peran ' + editing.name : 'Tambah peran'"></h2>
                    <p class="text-ink-muted">Beri nama yang mudah dimengerti, lalu centang apa saja yang boleh dilakukan.</p>
                </div>
                <x-form.input name="role_name" id="role_name" label="Nama peran" required icon="shield" placeholder="contoh: Kasir, Mandor kandang"
                    x-model="form.name" alpine-error="errors.name" />
                <x-form.textarea name="role_description" id="role_description" label="Keterangan" optional rows="2" placeholder="contoh: Mengurus booking dan penjualan"
                    x-model="form.description" alpine-error="errors.description" />

                <template x-if="editing?.is_owner">
                    <x-ui.alert tone="brand" title="Pemilik selalu punya semua hak akses">Hak akses peran ini tidak bisa dikurangi agar peternakan tidak terkunci.</x-ui.alert>
                </template>

                <fieldset x-show="!editing?.is_owner" class="flex flex-col gap-4">
                    <legend class="mb-1 font-semibold text-brand-900">Hak akses</legend>
                    <div x-show="!permissionsLoading" class="flex flex-col gap-1.5" role="status">
                        <p class="text-sm font-semibold text-brand-900" x-text="form.permissions.length + ' dari ' + totalPermissions + ' hak akses dipilih'"></p>
                        <div class="h-2 overflow-hidden rounded-full bg-cream-200" aria-hidden="true">
                            <div class="h-full rounded-full bg-brand-700 transition-[width] duration-300" :style="'width:' + (Number(totalPermissions) ? Math.round(form.permissions.length / Number(totalPermissions) * 100) : 0) + '%'"></div>
                        </div>
                    </div>
                    <div x-show="permissionsLoading" aria-busy="true" class="flex flex-col gap-2"><x-ui.skeleton variant="list-item" :count="3" /></div>
                    <div x-show="!permissionsLoading && grantableSlugs.length" class="flex justify-end">
                        <button type="button" class="focus-ring min-h-11 rounded-lg px-3 text-sm font-semibold text-brand-700 hover:bg-brand-50"
                            @click="toggleAll()" x-text="allChecked ? 'Hapus semua centang' : 'Pilih semua hak akses'"></button>
                    </div>
                    <template x-for="area in permissionAreas" :key="area.area">
                        <section class="flex flex-col gap-3" :aria-label="area.label">
                            <h3 class="text-base font-bold text-brand-900" x-text="area.label" x-show="permissionAreas.length > 1"></h3>
                            <template x-for="group in area.groups" :key="group.feature">
                                <div class="flex flex-col gap-2 rounded-card bg-cream-50 p-3 ring-1 ring-cream-200 sm:p-4" role="group" :aria-label="group.group">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="flex items-baseline gap-2">
                                            <span class="font-bold text-brand-900" x-text="group.group"></span>
                                            <span class="nums text-sm text-ink-muted" x-text="groupCheckedCount(group) + '/' + group.permissions.length"></span>
                                        </p>
                                        <button type="button" class="focus-ring min-h-11 rounded-lg px-2 text-sm font-semibold text-brand-700 hover:bg-brand-50"
                                            x-show="group.permissions.some((p) => p.grantable)" @click="toggleGroup(group)"
                                            x-text="groupFullyChecked(group) ? 'Hapus centang' : 'Pilih semua'"></button>
                                    </div>
                                    <template x-for="permission in group.permissions" :key="permission.slug">
                                        <label class="group relative flex min-h-12 min-w-0 items-center gap-3 rounded-control bg-white px-4 py-3 shadow-sm ring-1 ring-cream-300 transition select-none hover:ring-brand-300 has-[:checked]:bg-brand-50 has-[:checked]:ring-2 has-[:checked]:ring-brand-700 has-[:focus-visible]:shadow-[var(--shadow-focus)]"
                                            :class="permission.grantable ? 'cursor-pointer' : 'cursor-not-allowed opacity-60'">
                                            <input type="checkbox" class="peer sr-only"
                                                :checked="form.permissions.includes(permission.slug)" :disabled="!permission.grantable" @change="togglePermission(permission.slug)">
                                            <span class="grid size-6 shrink-0 place-items-center rounded-md bg-white ring-2 ring-inset ring-cream-400 transition group-hover:ring-brand-400 peer-checked:bg-brand-700 peer-checked:ring-brand-700 [&>svg]:scale-50 [&>svg]:opacity-0 peer-checked:[&>svg]:scale-100 peer-checked:[&>svg]:opacity-100" aria-hidden="true">
                                                <x-ui.icon name="check" class="size-4 text-white transition" stroke-width="3" />
                                            </span>
                                            <span class="flex min-w-0 flex-1 flex-col">
                                                <span class="font-semibold break-words text-brand-900" x-text="permission.name"></span>
                                                <span class="text-sm text-ink-muted" x-show="!permission.grantable">Anda sendiri tidak punya hak ini, jadi tidak bisa mengubahnya.</span>
                                            </span>
                                        </label>
                                    </template>
                                </div>
                            </template>
                        </section>
                    </template>
                    <p class="flex items-start gap-1.5 text-sm font-semibold text-danger-700" role="alert" x-show="errors.permissions" x-cloak>
                        <x-ui.icon name="alert" class="mt-0.5 size-4" /><span x-text="errors.permissions"></span>
                    </p>
                </fieldset>
            </form>
            <x-slot:footer>
                <x-ui.button variant="secondary" @click="$dispatch('close-modal', 'form-peran')">Batal</x-ui.button>
                <x-ui.button type="submit" form="form-peran" icon="check" loading-when="saving">
                    <span x-text="saving ? 'Menyimpan…' : (editing ? 'Simpan perubahan' : 'Buat peran')">Simpan</span>
                </x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>
@endsection
