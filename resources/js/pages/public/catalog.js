import { registerCatalogList } from './catalog-list';

/** /katalog, /sapi, /kambing — filters + "Muat lagi" over the public API. */
export default function init(Alpine) {
    registerCatalogList(Alpine);
}
