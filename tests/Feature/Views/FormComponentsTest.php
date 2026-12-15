<?php

namespace Tests\Feature\Views;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class FormComponentsTest extends TestCase
{
    private function render(string $template): string
    {
        view()->share('errors', new ViewErrorBag);

        return Blade::render($template);
    }

    public function test_select_renders_a_custom_listbox_instead_of_a_native_select(): void
    {
        $html = $this->render('<x-form.select name="sort" label="Urutkan" value="price_asc" :options="[\'newest\' => \'Terbaru\', \'price_asc\' => \'Harga termurah\']" x-model="filters.sort" />');

        $this->assertStringNotContainsString('<select', $html);
        $this->assertStringContainsString('data-form-control="select"', $html);
        $this->assertStringContainsString('role="combobox"', $html);
        $this->assertStringContainsString('role="listbox"', $html);
        $this->assertStringContainsString('x-modelable="value"', $html);
        $this->assertStringContainsString('x-model="filters.sort"', $html);
        $this->assertStringContainsString('type="hidden" name="sort"', $html);
        $this->assertStringContainsString('Harga termurah', $html);
    }

    public function test_select_shows_the_server_error_and_marks_the_trigger_invalid(): void
    {
        view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag(['sort' => 'Pilih urutan.'])));

        $html = Blade::render('<x-form.select name="sort" label="Urutkan" :options="[\'a\' => \'A\']" />');

        $this->assertStringContainsString('Pilih urutan.', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('role="alert"', $html);
    }

    public function test_combobox_supports_remote_search_and_creating_new_options(): void
    {
        $html = $this->render('<x-form.combobox name="breed_id" label="Ras" url="breeds" :params="[\'species\' => \'cow\']" creatable create-name="breed_name" value-label="Limosin" value="3" />');

        $this->assertStringContainsString('data-form-control="combobox"', $html);
        $this->assertStringContainsString('aria-autocomplete="list"', $html);
        $this->assertStringContainsString('name="breed_name"', $html);
        $this->assertStringContainsString('value="Limosin"', $html);
        $this->assertStringContainsString('breeds', $html);
        $this->assertStringContainsString('uiCombobox(', $html);
    }

    public function test_multi_select_submits_an_array_of_values(): void
    {
        $html = $this->render('<x-form.multi-select name="breeds" label="Ras" :value="[\'bali\']" :options="[\'bali\' => \'Bali\', \'madura\' => \'Madura\']" searchable />');

        $this->assertStringContainsString('aria-multiselectable="true"', $html);
        $this->assertStringContainsString('name="breeds[]" value="bali"', $html);
        $this->assertStringContainsString('Saring pilihan', $html);
    }

    public function test_date_picker_has_no_native_date_input_and_shows_an_indonesian_long_date(): void
    {
        $html = $this->render('<x-form.date name="weighed_at" label="Tanggal timbang" value="2026-12-15" max="today" />');

        $this->assertStringNotContainsString('type="date"', $html);
        $this->assertStringContainsString('data-form-control="date"', $html);
        $this->assertStringContainsString('Selasa, 15 Desember 2026', $html);
        $this->assertStringContainsString('role="grid"', $html);
        $this->assertStringContainsString('Hari ini', $html);
        $this->assertStringContainsString('Kemarin', $html);
        $this->assertStringContainsString('type="hidden" name="weighed_at"', $html);
    }

    public function test_future_date_picker_offers_forward_quick_picks_and_can_start_empty(): void
    {
        $html = $this->render('<x-form.date name="next_due" label="Jadwal" min="today" empty optional />');

        $this->assertStringContainsString('Besok', $html);
        $this->assertStringContainsString('Kosongkan', $html);
        $this->assertStringContainsString('Pilih tanggal', $html);
        $this->assertStringNotContainsString('Kemarin', $html);
    }

    public function test_number_stepper_is_a_spinbutton_with_unit_and_quick_chips(): void
    {
        $html = $this->render('<x-form.number-stepper name="weight_kg" label="Berat" unit="kg" step="0.5" value="352.5" :compare="340" :chips="[4 => \'4\']" />');

        $this->assertStringNotContainsString('type="number"', $html);
        $this->assertStringContainsString('role="spinbutton"', $html);
        $this->assertStringContainsString('inputmode="decimal"', $html);
        $this->assertStringContainsString('value="352,5"', $html);
        $this->assertStringContainsString('Kurangi 0,5 kg', $html);
        $this->assertStringContainsString('Tambah 0,5 kg', $html);
    }

    public function test_search_has_a_custom_clear_button_and_optional_get_form(): void
    {
        $html = $this->render('<x-form.search label="Cari ternak" action="/dashboard/ternak" url="animals" />');

        $this->assertStringContainsString('<form', $html);
        $this->assertStringContainsString('role="search"', $html);
        $this->assertStringContainsString('Hapus pencarian', $html);
        $this->assertStringContainsString('role="combobox"', $html);
        $this->assertStringContainsString('Cari ternak', $html);
    }

    public function test_checkbox_keeps_native_semantics_behind_a_custom_box(): void
    {
        $html = $this->render('<x-form.checkbox name="remember" label="Ingat saya" :checked="true" />');

        $this->assertStringContainsString('type="checkbox"', $html);
        $this->assertStringContainsString('peer sr-only', $html);
        $this->assertStringContainsString('checked', $html);
        $this->assertStringContainsString('min-h-12', $html);
    }

    public function test_segmented_control_renders_hidden_radios_with_the_checked_value(): void
    {
        $html = $this->render('<x-form.segmented name="species" label="Jenis" value="cow" :options="[\'\' => \'Semua\', \'cow\' => \'Sapi\', \'goat\' => \'Kambing\']" />');

        $this->assertSame(3, substr_count($html, 'type="radio"'));
        $this->assertMatchesRegularExpression('/value="cow"[^>]*checked/', $html);
        $this->assertStringContainsString('id="species-semua"', $html);
    }

    public function test_toggle_and_file_picker_render_custom_controls(): void
    {
        $toggle = $this->render('<x-form.toggle name="is_published" label="Tampilkan" description="Pembeli bisa melihat." />');
        $file = $this->render('<x-form.file name="logo" label="Logo" remove-name="remove_logo" existing="/logo.png" />');

        $this->assertStringContainsString('role="switch"', $toggle);
        $this->assertStringContainsString('aria-describedby="is_published-description"', $toggle);
        $this->assertStringContainsString('class="sr-only"', $file);
        $this->assertStringContainsString('Pilih foto', $file);
        $this->assertStringContainsString('name="remove_logo"', $file);
    }

    public function test_required_fields_no_longer_show_wajib_and_optional_fields_say_boleh_kosong(): void
    {
        $required = $this->render('<x-form.input name="name" label="Nama" required />');
        $optional = $this->render('<x-form.input name="note" label="Catatan" optional />');

        $this->assertStringNotContainsString('wajib', $required);
        $this->assertStringContainsString('required', $required);
        $this->assertStringContainsString('(boleh kosong)', $optional);
    }
}
