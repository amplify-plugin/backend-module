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
            <section
                class="header-operation datatable-header animated fadeIn d-flex mb-2 align-items-baseline d-print-none"
                bp-section="page-header">
                <h1 class="text-capitalize mb-0" bp-section="page-heading">{!! $crud->getHeading() ?? $crud->entity_name_plural !!}</h1>
                <p class="ms-2 ml-2 mb-0 animated fadeIn" bp-section="page-subheading" style="display: inline-flex;">
                <div class="dt-info" aria-live="polite" role="status">
                    Showing <b>{{ now()->subDays(28)->format('M j, y') }} - {{ now()->format('M j, y') }}</b> results.
                </div>
                <a href="{{ url($crud->route) }}" class="ml-1 ms-1">Reset</a>
                </p>
            </section>
            <div class="row">
                <div class="col-12">
                    <ul class="nav nav-pills nav-justified mb-3" role="tablist">
                        @foreach($tabs as $key => $label)
                            <li class="nav-item">
                                <a @class(["nav-link", 'active' => $key == $tab]) href="#{{ $key }}"
                                   data-toggle="tab" role="tab">{{ $label }}</a>
                            </li>
                        @endforeach
                    </ul>
                    <div class="tab-content bg-transparent" style="border:none !important;">
                        @foreach($tabs as $key => $label)
                        <div @class(["tab-pane fade", 'show active' => $key == $tab]) id="{{ $key }}" role="tabpanel">
                            @include(backpack_view('inc.widgets'), [ 'widgets' => app('widgets')->where('section', $key)->toArray() ])
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
