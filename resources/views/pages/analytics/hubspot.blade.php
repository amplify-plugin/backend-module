@extends(backpack_view('blank'))

@php
    $defaultBreadcrumbs = [
      trans('backpack::crud.admin') => url(config('backpack.base.route_prefix'), 'dashboard'),
      $crud->entity_name_plural => url($crud->route),
      trans('backpack::crud.list') => false,
    ];

    // if breadcrumbs aren't defined in the CrudController, use the default breadcrumbs
    $breadcrumbs = $breadcrumbs ?? $defaultBreadcrumbs;
@endphp

@section('content')
    {{-- Default box --}}
    <div class="row" bp-section="crud-operation-list">

        {{-- THE ACTUAL CONTENT --}}
        <div class="{{ $crud->getListContentClass() }}">
            <section class="header-operation datatable-header animated fadeIn d-flex mb-2 align-items-baseline d-print-none" bp-section="page-header">
                <h1 class="text-capitalize mb-0" bp-section="page-heading">{{ $crud->entity_name_plural }}</h1>
                <p class="ms-2 ml-2 mb-0 animated fadeIn" id="datatable_info_stack_crudTable_1800e2fb5d74bc8826b623bc4b850cee"
                   bp-section="page-subheading" style="display: inline-flex;">
                <div class="dt-info" aria-live="polite" id="crudTable_1800e2fb5d74bc8826b623bc4b850cee_info" role="status">Showing 1 to 1 of 1 entries.</div>
                <a href="https://appstarterv1.test/admin/catalog" class="ml-1 ms-1" id="crudTable_1800e2fb5d74bc8826b623bc4b850cee_reset_button">Reset</a>
                </p>
            </section>
        </div>

    </div>

@endsection
