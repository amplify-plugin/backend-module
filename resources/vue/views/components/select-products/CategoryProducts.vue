<template>
    <div id="tab_products" class="tab-pane active" role="tabpanel">
        <p v-if="method === 'post' || !category.id" class="text-muted mb-0">Save the category before adding products.</p>
        <template v-else>
            <div class="d-flex align-items-start flex-wrap mb-3">
                <SelectProducts class="mr-3 mb-2" :search-url="adminUrl + 'select-products/search'" :category-id="category.id"
                                :subtitle="category.category_name" :save-selection="addProducts" :selection-limit="1000" :disabled="saving" allow-upload
                                title="Add products to category" confirm-label="Add to category" button-label="Search products" />
                <div class="input-group w-auto mb-2">
                    <input v-model.trim="productId" type="text" inputmode="numeric" class="form-control" :disabled="saving"
                           placeholder="Product ID" aria-label="Product ID" @keydown.enter.prevent="addById">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-default" :disabled="saving || !validProductId" @click="addById">Add</button>
                    </div>
                </div>
            </div>
            <h5>Products in category</h5>
            <div class="d-flex flex-wrap align-items-center mb-2">
                <input v-model.trim="filter" type="search" class="form-control w-auto mr-2" placeholder="Filter assigned products"
                       aria-label="Filter assigned products" @input="queueFilter" @keydown.enter.prevent="load(1)">
                <button type="button" class="btn btn-default btn-sm mr-2" :disabled="!filter" @click="filter = ''; load(1)">Reset</button>
                <button type="button" class="btn btn-default btn-sm mr-2" @click="grid = !grid">{{ grid ? 'List view' : 'Grid view' }}</button>
                <button type="button" class="btn btn-danger btn-sm" :disabled="saving || !total" @click="remove()">Remove all</button>
            </div>
            <p v-if="error" role="alert" class="text-danger">{{ error }}</p>
            <p v-if="loading" role="status">Loading products…</p>
            <p v-else-if="!products.length" class="text-muted">No products found.</p>
            <ul v-else class="list-unstyled mb-2" :class="{ 'product-grid': grid }">
                <li v-for="product in products" :key="product.id" class="d-flex align-items-center border rounded p-2 mb-2">
                    <img v-if="product.product_image && product.product_image.main" :src="product.product_image.main" alt="" width="48" class="mr-2">
                    <span class="mr-2">{{ product.local_product_name }} <small class="text-muted">#{{ product.id }}</small></span>
                    <button type="button" class="btn btn-link btn-sm ml-auto" :disabled="saving"
                            :aria-label="'Remove ' + product.local_product_name" @click="remove(product)">Remove</button>
                </li>
            </ul>
            <nav v-if="total" class="d-flex align-items-center" aria-label="Assigned product pages">
                <button type="button" class="btn btn-default btn-sm mr-2" :disabled="loading || page <= 1" @click="load(page - 1)">Previous</button>
                <span class="mr-2">Page {{ page }} of {{ lastPage }}</span>
                <button type="button" class="btn btn-default btn-sm mr-2" :disabled="loading || page >= lastPage" @click="load(page + 1)">Next</button>
                <select v-model="pageSize" class="custom-select custom-select-sm w-auto" aria-label="Assigned products per page" @change="load(1)">
                    <option v-for="size in [12, 24, 48]" :key="size" :value="size">{{ size }}</option>
                </select>
            </nav>
        </template>
    </div>
</template>

<script>
import SelectProducts from "./SelectProducts.vue";

export default {
    name: "CategoryProducts",
    components: { SelectProducts },
    props: {
        category: { type: Object, required: true },
        method: { type: String, required: true },
        categoryUrl: { type: String, required: true },
    },
    data() {
        return {
            products: [],
            productId: '',
            filter: '',
            grid: true,
            page: 1,
            lastPage: 1,
            pageSize: 12,
            total: 0,
            error: '',
            loading: false,
            saving: false,
            requestId: 0,
            filterTimer: null,
        };
    },
    computed: {
        adminUrl() { return new URL('../../', new URL(this.categoryUrl + '/', window.location.origin)).href; },
        validProductId() { return /^0*[1-9][0-9]*$/.test(this.productId); },
    },
    mounted() {
        if (this.method === 'put' && this.category.id) this.load(1);
    },
    beforeDestroy() {
        clearTimeout(this.filterTimer);
        this.requestId++;
    },
    methods: {
        queueFilter() {
            clearTimeout(this.filterTimer);
            this.requestId++;
            this.loading = true;
            this.filterTimer = setTimeout(() => this.load(1), 350);
        },
        async load(page) {
            clearTimeout(this.filterTimer);
            const request = ++this.requestId;
            this.loading = true;
            this.error = '';
            try {
                const { data } = await axios.post(this.adminUrl + 'category/fetch/products-by-id', {
                    id: this.category.id,
                    search: this.filter,
                    pagination: { resultsPerPage: this.pageSize },
                    page,
                });
                if (request !== this.requestId) return;
                if (page > data.last_page) return this.load(data.last_page);
                this.products = data.data;
                this.page = data.current_page;
                this.lastPage = data.last_page;
                this.total = data.total;
            } catch (error) {
                if (request === this.requestId) this.error = 'Could not load assigned products.';
            } finally {
                if (request === this.requestId) this.loading = false;
            }
        },
        async addProducts(products) {
            await this.save(this.adminUrl + 'select-products/category/' + this.category.id, {
                products: products.map(product => product.id),
            });
        },
        async addById() {
            if (this.saving || !this.validProductId) return;
            try {
                await this.addProducts([{ id: this.productId.replace(/^0+/, '') }]);
                this.productId = '';
            } catch (error) {
                const errors = error.response?.data?.errors;
                this.error = errors?.products?.[0] || errors?.['products.0']?.[0] || 'Could not add the product.';
            }
        },
        async remove(product) {
            const result = await this.$swal({
                title: product ? 'Remove this product?' : 'Remove all products?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Remove',
            });
            if (!result.isConfirmed || this.saving) return;
            try {
                if (product) {
                    await this.save(this.adminUrl + 'category/fetch/remove-product-category-from-product', {
                        product_id: product.id, category_id: this.category.id,
                    });
                } else {
                    await this.save(this.adminUrl + 'product/fetch/remove-all-products', {
                        id: this.category.id, removeFrom: 'category',
                    });
                }
            } catch (error) {
                this.error = 'Could not remove products.';
            }
        },
        async save(url, data) {
            if (this.saving) throw new Error('A product update is in progress.');
            this.saving = true;
            try {
                await axios.post(url, data);
                await this.load(this.page);
            } finally {
                this.saving = false;
            }
        },
    },
};
</script>

<style scoped>
.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 16rem), 1fr));
    gap: .5rem;
}
</style>
