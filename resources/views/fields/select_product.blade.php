@php
    $products = old($field['name'], $field['value'] ?? $field['default'] ?? []);
@endphp

@include('crud::fields.inc.wrapper_start')
    <span class="font-weight-bold">{{ $field['label'] }}</span>

    <div data-select-products-field>
        <select-products
            input-name="{{ $field['name'] }}"
            search-url="{{ $field['search_url'] ?? route('select-products.search') }}"
            :value="{{ json_encode(is_array($products) ? array_values($products) : []) }}"
        ></select-products>
    </div>
@include('crud::fields.inc.wrapper_end')

@once
    @push('crud_fields_scripts')
        <script src="{{ mix('js/backend.js', 'vendor/backend') }}"></script>
    @endpush
@endonce
