import { registerCatalogList } from './catalog-list';

/** /terjual — "Muat lagi" over GET /api/v1/public/animals?status=sold. */
export default function init(Alpine) {
    registerCatalogList(Alpine);
}
