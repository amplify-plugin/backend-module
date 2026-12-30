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
                <div class="dt-info" aria-live="polite" role="status">
                    Showing <b>{{ now()->subDays(28)->format('M j, y') }} - {{ now()->format('M j, y') }}</b> compared
                    with <b>{{ now()->subDays(28*2)->format('M j, y') }}
                        - {{ now()->subDays(28)->format('M j, y') }}</b> results.
                </div>
                <a href="#" class="ml-1 ms-1">Reset</a>
                </p>
            </section>
            <div class="row">
                <div class="col-12">
                    <ul class="nav nav-pills nav-justified mb-3" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link" href="#overview" data-toggle="tab" role="tab">Overview</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="#traffic" data-toggle="tab" role="tab">
                                Traffic
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#pages" data-toggle="tab" role="tab">Pages</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#audience" data-toggle="tab" role="tab">Audience</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#events" data-toggle="tab" role="tab">Events</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#tag-manager" data-toggle="tab" role="tab">Tag Manager</a>
                        </li>
                    </ul>
                    <div class="tab-content" style="border:none !important;">
                        <div class="tab-pane fade" id="overview" role="tabpanel">
                            <div class="d-flex gap-3 flex-wrap">
                                @dump(config('amplify.google'))
                            </div>
                            @include(backpack_view('inc.widgets'), [ 'widgets' => app('widgets')->where('section', 'overview')->toArray() ])
                        </div>
                        <div class="tab-pane fade show active" id="traffic" role="tabpanel">
                            <div class="mb-4 w-100 border-left border-primary px-3 py-2 bg-secondary rounded"
                                 style="border-left-width: 3px !important;">
                                <h5 class="border-bottom pb-2">Visitors Traffic Sources</h5>
                                <p>
                                    How people found the site. GA4 sorts every visit into a channel
                                    (a broad group like “Organic Search”) and records the exact source
                                    / medium (like “google / organic” or “newsletter / email”).
                                </p>
                            </div>
                            @include(backpack_view('inc.widgets'), [ 'widgets' => app('widgets')->where('section', 'traffic')->toArray() ])
                        </div>
                        <div class="tab-pane fade" id="pages" role="tabpanel">
                            <div class="mb-4 w-100 border-left border-primary px-3 py-2 bg-secondary rounded"
                                 style="border-left-width: 3px !important;">
                                <h5 class="border-bottom pb-2">Visiting Pages</h5>
                                <p>
                                    <b>Most viewed pages</b> shows every page people looked at.
                                    <b>Landing pages</b> are the first page of a visit: the page
                                    that has to make a good first impression.
                                </p>
                            </div>
                            @include(backpack_view('inc.widgets'), [ 'widgets' => app('widgets')->where('section', 'pages')->toArray() ])
                        </div>
                        <div class="tab-pane fade" id="audience" role="tabpanel">
                            <div class="mb-4 w-100 border-left border-primary px-3 py-2 bg-secondary rounded"
                                 style="border-left-width: 3px !important;">
                                <h5 class="border-bottom pb-2">Visitors Traffic Sources</h5>
                                <p>
                                    How people found the site. GA4 sorts every visit into a channel
                                    (a broad group like “Organic Search”) and records the exact source
                                    / medium (like “google / organic” or “newsletter / email”).
                                </p>
                            </div>
                            @include(backpack_view('inc.widgets'), [ 'widgets' => app('widgets')->where('section', 'audience')->toArray() ])
                        </div>
                        <div class="tab-pane fade" id="events" role="tabpanel">
                            <div class="mb-4 w-100 border-left border-primary px-3 py-2 bg-secondary rounded"
                                 style="border-left-width: 3px !important;">
                                <h5 class="border-bottom pb-2">Visitors Traffic Sources</h5>
                                <p>
                                    How people found the site. GA4 sorts every visit into a channel
                                    (a broad group like “Organic Search”) and records the exact source
                                    / medium (like “google / organic” or “newsletter / email”).
                                </p>
                            </div>
                            @include(backpack_view('inc.widgets'), [ 'widgets' => app('widgets')->where('section', 'events')->toArray() ])
                        </div>
                        <div class="tab-pane fade" id="tag-manager" role="tabpanel">
                            <div class="mb-4 w-100 border-left border-primary px-3 py-2 bg-secondary rounded"
                                 style="border-left-width: 3px !important;">
                                <h5 class="border-bottom pb-2">Visitors Traffic Sources</h5>
                                <p>
                                    How people found the site. GA4 sorts every visit into a channel
                                    (a broad group like “Organic Search”) and records the exact source
                                    / medium (like “google / organic” or “newsletter / email”).
                                </p>
                            </div>
                            <h1>Tag Manager</h1>
                            <p>What your Google Tag Manager containers load on the site, explained.</p>
                            <div class="card">
                                <div class="card-body">
                                    The connected Google account cannot see any Tag Manager containers. Ask the
                                    container owner to add your account (Read access is enough) under Admin → User
                                    Management in Tag Manager.

                                    Hidden by the settings file (GTM_EXCLUDE_CONTAINER_IDS): GTM-M7W2X7T, GTM-PM2N32B3.
                                </div>
                            </div>
                            @include(backpack_view('inc.widgets'), [ 'widgets' => app('widgets')->where('section', 'tag')->toArray() ])
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
