<template>
    <div>
        <input v-if="inputName && !chosen.length" type="hidden" :name="inputName" value="">
        <ul v-if="inputName && chosen.length" class="list-unstyled mb-2">
            <li v-for="product in chosen" :key="product.id">
                <input type="hidden" :name="inputName + '[]'" :value="product.id">
                {{ product.name || product.id }}
                <button type="button" class="btn btn-link btn-sm" @click="remove(product)">Remove</button>
            </li>
        </ul>
        <button type="button" class="btn btn-primary" :disabled="disabled" @click="open">{{ buttonLabel }}</button>

        <dialog ref="dialog" class="product-dialog rounded" :aria-labelledby="titleId"
                @cancel="cancel" @close="cancelSearch">
            <div class="picker-frame">
                <header class="modal-header">
                    <h5 :id="titleId" class="modal-title">
                        {{ title }}
                        <small v-if="subtitle" class="d-block text-muted mt-1">{{ subtitle }}</small>
                    </h5>
                    <button type="button" class="close" aria-label="Close" :disabled="saving" @click="$refs.dialog.close()">×</button>
                </header>

                <div class="modal-body picker-body">
                    <fieldset class="picker-content" :disabled="saving" aria-label="Find products">
                        <div class="picker-search">
                            <label :for="titleId + '-query'" class="font-weight-bold">Search products</label>
                            <div class="d-flex">
                                <input :id="titleId + '-query'" v-model.trim="term" ref="query" type="search" class="form-control"
                                       placeholder="Search by product name or code" @input="queueSearch" @keydown.enter.prevent="searchFirstPage">
                                <button ref="filterButton" type="button" class="btn d-lg-none ml-2 text-nowrap"
                                        :class="filtersOpen ? 'btn-primary' : 'btn-default'"
                                        :aria-controls="titleId + '-filters'" :aria-expanded="String(filtersOpen)" @click="filtersOpen = !filtersOpen">
                                    {{ filtersOpen ? 'Hide filters' : 'Filters' }}<span v-if="filterCategory || includeSkus"> ({{ Number(Boolean(filterCategory)) + Number(includeSkus) }})</span>
                                    <i class="la" :class="filtersOpen ? 'la-angle-up' : 'la-angle-down'" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <section :id="titleId + '-filters'" class="picker-filters" :class="{ 'filters-open': filtersOpen }" aria-label="Filter products">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <strong>Filter Products</strong>
                                <button type="button" class="btn btn-default btn-sm" aria-label="Reset search" title="Reset search" @click="resetSearch">
                                    <i class="la la-history" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="border rounded mb-2">
                                <div class="bg-light border-bottom p-2 font-weight-bold">Category</div>
                                <div v-if="categories.length" class="picker-categories p-1">
                                    <button v-for="category in categories" :key="category.id" type="button"
                                            class="btn btn-sm btn-link d-block w-100 text-left text-wrap"
                                            :class="{ 'bg-light font-weight-bold': filterCategory === category.id }"
                                            :aria-pressed="String(filterCategory === category.id)" @click="selectCategory(category)">
                                        {{ category.name }}
                                    </button>
                                </div>
                                <p v-else class="small text-center text-muted mb-0 p-2">No categories found</p>
                            </div>
                            <label class="d-block d-lg-none"><input v-model="includeSkus" type="checkbox" @change="searchFirstPage"> Return SKUs</label>
                            <button type="button" class="btn btn-secondary btn-sm d-lg-none" @click="closeFilters">Show results</button>
                        </section>

                        <section class="picker-results" aria-label="Product results">
                            <label class="picker-sku d-none d-lg-block my-2">
                                <input v-model="includeSkus" type="checkbox" @change="searchFirstPage"> Return SKUs
                            </label>
                            <div v-if="term || filterCategory" class="my-2">
                                <span class="mr-1">Viewing:</span>
                                <button type="button" class="btn btn-link btn-sm px-1" @click="resetSearch">All Products</button>
                                <button v-if="term" type="button" class="btn btn-link btn-sm px-1" @click="term = ''; searchFirstPage()">{{ term }} ×</button>
                                <button v-if="filterCategory" type="button" class="btn btn-link btn-sm px-1"
                                        @click="clearCategory">{{ filterName }} ×</button>
                            </div>
                            <template v-if="allowUpload">
                                <button type="button" class="btn btn-link btn-sm d-lg-none align-self-start px-0"
                                        :aria-controls="titleId + '-upload'" :aria-expanded="String(uploadOpen)" @click="uploadOpen = !uploadOpen">
                                    {{ uploadOpen ? 'Hide upload' : 'Upload codes' }}
                                </button>
                                <ProductCodeUpload :id="titleId + '-upload'" :key="session"
                                                   :class="{ 'd-none d-lg-block': !uploadOpen }" class="my-3"
                                                   :return-skus="includeSkus" :lookup="uploadCodes" :loading.sync="uploading" @select="selectPage" />
                            </template>

                            <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                                <span aria-live="polite">Results <small v-if="loading || total">({{ loading ? 'Searching…' : total + ' products' }})</small></span>
                                <button v-if="results.length" type="button" class="btn btn-primary btn-sm"
                                        :disabled="loading || !results.some(available)" @click="selectPage(results)">
                                    <i class="las la-object-group" aria-hidden="true"></i>
                                    Select all on this page
                                </button>
                            </div>
                            <p v-if="searchError" class="text-danger" role="alert">{{ searchError }}</p>

                            <div class="table-responsive rounded border mb-2">
                                <table class="table table-default table-hover m-0">
                                    <thead>
                                        <tr>
                                            <th scope="col">Add</th>
                                            <th scope="col" class="d-none d-lg-table-cell">Product code</th>
                                            <th scope="col">Product Name</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="product in results" :key="product.id"
                                            :class="{ 'already-added': unavailable(product), 'is-selected': pendingIds.has(String(product.id)) }">
                                            <td>
                                                <input type="checkbox" :aria-label="'Select ' + product.name"
                                                       :checked="unavailable(product) || pendingIds.has(String(product.id))"
                                                       :disabled="loading || unavailable(product)" @change="toggle(product)">
                                                <span v-if="unavailable(product)" class="badge badge-success ml-1">Added</span>
                                            </td>
                                            <td class="d-none d-lg-table-cell">{{ product.code }}</td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img v-if="product.image" :src="product.image" width="40" alt="" class="flex-shrink-0 mr-2">
                                                    <div>
                                                        {{ product.name }}
                                                        <small v-if="product.code" class="d-block d-lg-none mt-1">Code: <strong>{{ product.code }}</strong></small>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr v-if="!results.length">
                                            <td colspan="3" class="text-center text-muted">
                                                {{ loading ? 'Searching…' : emptyMessage }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <nav v-if="total" aria-label="Product search pages"
                                 class="picker-pages d-flex flex-wrap align-items-center justify-content-end mb-2">
                                <small class="mr-auto">{{ (page - 1) * pageSize + 1 }}–{{ Math.min(page * pageSize, total) }} of {{ total }}</small>
                                <button type="button" class="btn btn-default btn-sm mr-1" aria-label="Previous page"
                                        :disabled="loading || page <= 1" @click="load(page - 1)">
                                    <i class="la la-angle-left" aria-hidden="true"></i>
                                </button>
                                <select v-model="pageSize" class="custom-select custom-select-sm w-auto" aria-label="Results per page" @change="searchFirstPage">
                                    <option v-for="size in [12, 25, 50]" :key="size" :value="size">{{ size }}</option>
                                </select>
                                <button type="button" class="btn btn-default btn-sm ml-1" aria-label="Next page"
                                        :disabled="loading || page >= lastPage" @click="load(page + 1)">
                                    <i class="la la-angle-right" aria-hidden="true"></i>
                                </button>
                            </nav>
                        </section>

                        <aside class="picker-selection">
                            <div class="bg-light rounded p-3">
                                <h6 class="font-weight-bold">Selected products <span class="badge badge-light">{{ pending.length }}</span></h6>
                                <p v-if="!pending.length" class="text-muted mb-0">Products you select will appear here for review.</p>
                                <ul v-else class="list-group mb-2">
                                    <li v-for="product in pending" :key="product.id" class="list-group-item p-2">
                                        <strong>{{ product.code }}</strong>
                                        <div>{{ product.name }}</div>
                                        <button type="button" class="btn btn-link btn-sm p-0" @click="toggle(product)">Remove</button>
                                    </li>
                                </ul>
                                <button v-if="pending.length" type="button" class="btn btn-link btn-sm p-0" @click="pending = []">Clear selection</button>
                            </div>
                        </aside>
                    </fieldset>
                </div>

                <footer class="modal-footer">
                    <p v-if="saveError" class="text-danger w-100" role="alert">{{ saveError }}</p>
                    <p v-if="overSelectionLimit" class="text-danger w-100" role="status">
                        Select up to {{ selectionLimit.toLocaleString() }} products at a time.
                    </p>
                    <span class="mr-auto">{{ pending.length }} selected</span>
                    <button type="button" class="btn btn-primary" :disabled="saving || uploading || !pending.length || overSelectionLimit" @click="confirm">
                        {{ saving ? 'Adding…' : confirmLabel }}
                    </button>
                    <button type="button" class="btn btn-secondary" :disabled="saving" @click="$refs.dialog.close()">Cancel</button>
                </footer>
            </div>
        </dialog>
    </div>
</template>

<script>
import ProductCodeUpload from "./ProductCodeUpload.vue";

let pickerCount = 0;

export default {
    name: "SelectProducts",
    components: { ProductCodeUpload },
    props: {
        inputName: String,
        value: { type: Array, default: () => [] },
        searchUrl: { type: String, required: true },
        categoryId: [String, Number],
        allowUpload: Boolean,
        saveSelection: Function,
        selectionLimit: Number,
        disabled: Boolean,
        buttonLabel: { type: String, default: 'Select products' },
        title: { type: String, default: 'Select products' },
        subtitle: String,
        confirmLabel: { type: String, default: 'Add' },
    },
    data() {
        return {
            titleId: 'select-products-title-' + ++pickerCount,
            chosen: this.normalize(this.value),
            pending: [],
            results: [],
            categories: [],
            term: '',
            filterCategory: null,
            filterName: '',
            includeSkus: false,
            filtersOpen: false,
            uploadOpen: false,
            page: 1,
            pageSize: 12,
            lastPage: 1,
            total: 0,
            loading: false,
            uploading: false,
            saving: false,
            searchError: '',
            saveError: '',
            timer: null,
            requestId: 0,
            session: 0,
        };
    },
    computed: {
        chosenIds() { return new Set(this.chosen.map(product => String(product.id))); },
        pendingIds() { return new Set(this.pending.map(product => String(product.id))); },
        emptyMessage() {
            return this.term.length >= 2 || this.filterCategory
                ? 'No products match this search.'
                : 'Choose a category or enter at least two characters.';
        },
        overSelectionLimit() { return this.selectionLimit != null && this.pending.length > this.selectionLimit; },
    },
    watch: {
        value(value) { this.chosen = this.normalize(value); },
    },
    beforeDestroy() {
        this.cancelSearch();
    },
    methods: {
        normalize(value) {
            return value.filter(item => item != null).map(item => typeof item === 'object' ? item : { id: item });
        },
        open() {
            this.session++;
            this.pending = [];
            this.results = [];
            this.categories = [];
            this.term = '';
            this.filterCategory = null;
            this.filterName = '';
            this.includeSkus = false;
            this.filtersOpen = false;
            this.uploadOpen = false;
            this.uploading = false;
            this.saveError = '';
            this.total = 0;
            this.$refs.dialog.showModal();
            this.$refs.query.focus();
            this.load(1);
        },
        selectCategory(category) {
            this.filterCategory = category.id;
            this.filterName = category.name;
            this.searchFirstPage();
        },
        clearCategory() {
            this.filterCategory = null;
            this.filterName = '';
            this.searchFirstPage();
        },
        resetSearch() {
            this.term = '';
            this.clearCategory();
        },
        closeFilters() {
            this.filtersOpen = false;
            this.$refs.filterButton.focus();
        },
        cancel(event) {
            if (this.saving) event.preventDefault();
        },
        cancelSearch() {
            clearTimeout(this.timer);
            this.requestId++;
        },
        queueSearch() {
            this.cancelSearch();
            this.loading = true;
            this.timer = setTimeout(this.searchFirstPage, 350);
        },
        searchFirstPage() {
            return this.load(1);
        },
        async load(page) {
            this.cancelSearch();
            const request = this.requestId;
            this.loading = true;
            this.searchError = '';
            try {
                const { data } = await axios.post(this.searchUrl, {
                    category_id: this.categoryId,
                    filter_category_id: this.filterCategory,
                    include_skus: this.includeSkus,
                    term: this.term,
                    per_page: this.pageSize,
                    page,
                });
                if (request !== this.requestId) return;

                this.categories = data.categories;
                this.results = data.products;
                this.page = page;
                this.lastPage = data.last_page;
                this.total = data.total;
            } catch (error) {
                if (request === this.requestId) {
                    this.results = [];
                    this.searchError = 'Could not load products. Try searching again.';
                }
            } finally {
                if (request === this.requestId) this.loading = false;
            }
        },
        async uploadCodes(file, includeSkus) {
            const form = new FormData();
            form.append('codes_file', file);
            form.append('include_skus', includeSkus ? '1' : '0');
            if (this.categoryId) form.append('category_id', this.categoryId);
            const { data } = await axios.post(this.searchUrl, form);
            return data;
        },
        unavailable(product) {
            return product.assigned || this.chosenIds.has(String(product.id));
        },
        available(product) {
            return !this.unavailable(product) && !this.pendingIds.has(String(product.id));
        },
        toggle(product) {
            if (this.pendingIds.has(String(product.id))) {
                this.pending = this.pending.filter(item => String(item.id) !== String(product.id));
            } else if (this.available(product)) {
                this.pending.push(product);
            }
        },
        selectPage(products) {
            this.pending = this.pending.concat(products.filter(this.available));
        },
        async confirm() {
            if (this.saving || this.uploading || !this.pending.length || this.overSelectionLimit) return;
            this.saving = true;
            this.saveError = '';
            const products = this.pending.slice();
            try {
                if (this.saveSelection) await this.saveSelection(products);
                if (this.inputName) {
                    this.chosen = this.chosen.concat(products);
                    this.$emit('input', this.chosen);
                }
                this.$emit('select', products);
                this.$refs.dialog.close();
            } catch (error) {
                this.saveError = error.response?.data?.message || 'Could not add the selected products.';
            } finally {
                this.saving = false;
            }
        },
        remove(product) {
            this.chosen = this.chosen.filter(item => String(item.id) !== String(product.id));
            this.$emit('input', this.chosen);
        },
    },
};
</script>

<style scoped>
.product-dialog {
    box-sizing: border-box;
    width: min(1440px, calc(100% - 1rem));
    max-width: none;
    max-height: calc(100% - 1rem);
    padding: 0;
    overflow: hidden;
    border: 1px solid #ced4da;
    color: inherit;
}

.product-dialog::backdrop {
    background: rgb(0 0 0 / 50%);
}

.picker-frame {
    display: flex;
    flex-direction: column;
    height: 92vh;
    height: 92dvh;
    max-height: inherit;
}

.picker-body {
    min-height: 0;
    overflow: auto;
    overflow-wrap: anywhere;
}

.modal-title small {
    font-size: .875rem;
    line-height: 1.5;
}

.picker-content {
    display: grid;
    gap: .75rem 1rem;
    min-width: 0;
}

.picker-results {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.picker-categories {
    max-height: 12rem;
    overflow: auto;
}

.picker-filters {
    display: none;
}

.picker-filters.filters-open {
    display: block;
}

.picker-results th:nth-child(-n+2) {
    width: 1%;
    white-space: nowrap;
}

.picker-results img {
    max-height: 40px;
    vertical-align: middle;
    object-fit: contain;
}

.picker-results .already-added > td {
    background-color: #f7f1e3;
}

.picker-results .is-selected > td {
    background-color: #e8efff;
}

@media (min-width: 992px) {
    .product-dialog {
        width: min(1440px, calc(100% - 3rem));
    }

    .picker-content {
        grid-template-columns: minmax(0, 1fr) minmax(0, 2fr) minmax(0, 1fr);
        grid-template-areas: "filters search selection" "filters results selection";
        align-items: start;
    }

    .picker-search { grid-area: search; }
    .picker-filters { grid-area: filters; display: block; }
    .picker-results {
        grid-area: results;
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: center;
    }

    .picker-results > * { grid-column: 1 / -1; }
    .picker-results > .picker-sku { grid-area: 1 / 1; }
    .picker-results > .picker-pages { grid-area: 1 / 2; }
    .picker-selection { grid-area: selection; }
}
</style>
