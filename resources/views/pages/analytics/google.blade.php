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
                <h1 class="text-capitalize mb-0" bp-section="page-heading">{{ $crud->entity_name_plural }}</h1>
                <p class="ms-2 ml-2 mb-0 animated fadeIn" bp-section="page-subheading" style="display: inline-flex;">
                <div class="dt-info" aria-live="polite" role="status">Showing 1 to 1 of 1 entries.</div>
                <a href="#" class="ml-1 ms-1">Reset</a>
                </p>
            </section>
            <div class="row">
                <div class="col-12">
                    <ul class="nav nav-pills nav-justified mb-3" role="tablist">
                        <li class="nav-item"><a class="nav-link active" href="#overview"
                                                data-toggle="tab" role="tab">Overview</a>
                        </li>
                        <li class="nav-item"><a class="nav-link" href="#traffic" data-toggle="tab"
                                                role="tab">Traffic</a></li>
                        <li class="nav-item"><a class="nav-link" href="#pages" data-toggle="tab" role="tab">Pages</a>
                        </li>
                        <li class="nav-item"><a class="nav-link" href="#audience" data-toggle="tab"
                                                role="tab">Audience</a></li>
                        <li class="nav-item"><a class="nav-link" href="#events" data-toggle="tab" role="tab">Events</a>
                        </li>
                        <li class="nav-item"><a class="nav-link" href="#tag-manager" data-toggle="tab" role="tab">Tag
                                Manager</a></li>
                    </ul>
                    <div class="tab-content" style="border:none !important;">
                        <div class="tab-pane fade show active" id="overview" role="tabpanel">
                            <div class="d-flex gap-3 flex-wrap">
                                @dump(config('amplify.google'))
                            </div>
                        </div>
                        <div class="tab-pane fade" id="traffic" role="tabpanel">
                        </div>
                        <div class="tab-pane fade" id="pages" role="tabpanel">
                        </div>
                        <div class="tab-pane fade" id="audience" role="tabpanel">
                        </div>
                        <div class="tab-pane fade" id="events" role="tabpanel">
                        </div>
                        <div class="tab-pane fade" id="tag-manager" role="tabpanel">
                            <h1>Tag Manager</h1>
                            <p>What your Google Tag Manager containers load on the site, explained.</p>
                            <div class="card">
                                <div class="card-body">
                                    The connected Google account cannot see any Tag Manager containers. Ask the container owner to add your account (Read access is enough) under Admin → User Management in Tag Manager.

                                    Hidden by the settings file (GTM_EXCLUDE_CONTAINER_IDS): GTM-M7W2X7T, GTM-PM2N32B3.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
