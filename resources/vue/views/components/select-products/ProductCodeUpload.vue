<template>
    <div>
        <button type="button" class="btn btn-secondary" :disabled="loading" @click="$refs.file.click()">
            <i class="la la-upload mr-1" aria-hidden="true"></i>
            {{ loading ? 'Reading codes…' : 'Upload product codes' }}
        </button>
        <input ref="file" type="file" accept=".csv,.txt" hidden @change="upload">
        <p class="small text-muted">Upload a single-column CSV or text file with one product code per row.</p>
        <p v-if="message" role="status">{{ message }}</p>
    </div>
</template>

<script>
export default {
    name: "ProductCodeUpload",
    props: {
        lookup: { type: Function, required: true },
        returnSkus: Boolean,
        loading: Boolean,
    },
    data() {
        return { message: '' };
    },
    methods: {
        async upload(event) {
            const input = event.target;
            const file = input.files[0];
            if (!file || this.loading) return;
            this.$emit('update:loading', true);
            this.message = '';
            try {
                const data = await this.lookup(file, this.returnSkus);
                this.$emit('select', data.products);
                this.message = data.unmatched.length ? 'Unmatched codes: ' + data.unmatched.join(', ') : 'Product codes reviewed.';
            } catch (error) {
                this.message = error.response?.data?.errors?.codes_file?.[0] || 'Could not read product codes.';
            } finally {
                this.$emit('update:loading', false);
                input.value = '';
            }
        },
    },
};
</script>
