export default function registerSelectProducts(Vue) {
    Vue.component('SelectProducts', () => import('./SelectProducts.vue'));

    document.querySelectorAll('[data-select-products-field]').forEach(field => {
        if (!field.closest('#app') && !field.__vue__) new Vue({ el: field });
    });
}
