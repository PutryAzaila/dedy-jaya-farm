import { api } from '../../../../lib/api';
import { registerSalesActions } from '../../sales/actions';

/**
 * Animal detail tab "Booking & Jual". Loaded by pages/dashboard/animals/show.js (import.meta.glob('./tabs/*.js')).
 * Markup: resources/views/pages/dashboard/animals/tabs/booking.blade.php.
 * After a booking/sale change it re-fetches and dispatches window 'animal-status-changed' { id, status }.
 */
export default function init(Alpine) {
    registerSalesActions(Alpine);

    Alpine.data('animalBookingTab', ({ animalId }) => ({
        animalId,
        data: null,
        loading: true,
        error: false,

        init() {
            this.load();
            window.addEventListener('sales-changed', () => this.load(true));
        },

        /** Bookings in the history list (the active one is shown separately). */
        get history() {
            return (this.data?.bookings ?? []).filter((booking) => booking.state !== 'active');
        },

        /** Attach the animal to a nested record so the action sheets can show it. */
        withAnimal(record) {
            return { ...record, animal: this.data?.animal };
        },

        async load(afterChange = false) {
            if (!afterChange) {
                this.loading = true;
            }

            this.error = false;

            try {
                const previous = this.data?.animal?.status?.value;
                const response = await api.get(`animals/${this.animalId}/commerce`, null, { silent: true });
                this.data = response?.data ?? null;

                if (afterChange && previous && previous !== this.data?.animal?.status?.value) {
                    window.dispatchEvent(new CustomEvent('animal-status-changed', { detail: { id: this.animalId, status: this.data.animal.status } }));
                }
            } catch (error) {
                if (!error.isAbort) {
                    this.error = true;
                }
            } finally {
                this.loading = false;
            }
        },
    }));
}
