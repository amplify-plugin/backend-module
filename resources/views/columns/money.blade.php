{{-- money column --}}
@php
    $value = $column['value'] ?? data_get($entry, $column['name']);

    if ($value instanceof \Closure) {
        $value = $value($entry);
    }

    $currencyCode = data_get($entry, 'currency');
    if (! $currencyCode || ! config("amplify.constant.currency.{$currencyCode}")) {
        $currencyCode = null;
    }

    $text = is_numeric($value)
        ? currency_format(value: $value, code: $currencyCode, withSymbol: true)
        : ($column['default'] ?? '-');
@endphp

<span>
    @includeWhen(!empty($column['wrapper']), 'crud::columns.inc.wrapper_start')
        {{ $text }}
    @includeWhen(!empty($column['wrapper']), 'crud::columns.inc.wrapper_end')
</span>
