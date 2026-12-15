import { compose, prefersReducedMotion, readConfig } from './shared/compose';
import { pickerPart } from './shared/picker';
import { categoryIcon, healthFormPart } from './shared/health-form';

/**
 * /dashboard/catat/kesehatan — pick an animal, then record a treatment that was done
 * or schedule one (vaccine, deworming, vitamin, care…).
 */
export default function init(Alpine) {
    Alpine.data('healthRecordPage', () => {
        const config = readConfig('records-health-config', { preselectId: null, mode: 'done' });

        return compose(pickerPart(config), healthFormPart({ mode: config.mode }), {
            justSaved: null,
            defaultMode: config.mode,
            categoryIcon,

            init() {
                this.pickerInit();
            },

            healthTarget() {
                return this.selected;
            },

            onAnimalPicked() {
                this.justSaved = null;
                this.resetHealthForm({ mode: this.defaultMode });
            },

            async submit() {
                const response = await this.saveHealth();

                if (!response) {
                    this.$nextTick(() => document.querySelector('[aria-invalid="true"]')?.focus());

                    return;
                }

                this.justSaved = { record: response.data, next: response.next ?? null, message: response.message };
                this.$store.toast.success(response.message);
                window.scrollTo({ top: 0, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
            },

            recordAnother() {
                this.justSaved = null;
                this.selected = null;
                this.picker.q = '';
                this.pickerLoad();
            },

            recordSameAnimal() {
                this.justSaved = null;
                this.resetHealthForm({ mode: this.hform.type });
            },
        });
    });
}
