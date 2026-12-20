import CategoryCreate from '../../pages/category/Create.vue';
import CategoryProducts from './CategoryProducts.vue';

export default {
    extends: CategoryCreate,
    provide() {
        return {
            categoryProductsProps: () => ({
                category: this.category,
                method: this.method,
                categoryUrl: this.axios_url,
            }),
        };
    },
    components: {
        Products: {
            inject: ['categoryProductsProps'],
            render(createElement) {
                return createElement(CategoryProducts, { props: this.categoryProductsProps() });
            },
        },
    },
};
