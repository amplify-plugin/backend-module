@if ($crud->hasAccess('update') || $crud->hasAccess('delete'))
    <div class="dropdown">
        <a href="#"
           class="btn btn-sm btn-link px-2"
           data-toggle="dropdown"
           data-bs-toggle="dropdown"
           data-boundary="window"
           aria-haspopup="true"
           aria-expanded="false"
           title="{{ trans('backpack::crud.actions') }}">
            <i class="la la-ellipsis-v"></i>
        </a>
        <div class="dropdown-menu dropdown-menu-right">
            @if ($crud->hasAccess('update'))
                <a class="dropdown-item" href="{{ url($crud->route.'/'.$entry->getKey().'/edit') }}">
                    <i class="la la-edit"></i> {{ trans('backpack::crud.edit') }}
                </a>
            @endif
            @if ($crud->hasAccess('delete'))
                <a href="javascript:void(0)"
                   onclick="deleteEntry(this)"
                   data-route="{{ url($crud->route.'/'.$entry->getKey()) }}"
                   class="dropdown-item"
                   data-button-type="delete">
                    <i class="la la-trash"></i> {{ trans('backpack::crud.delete') }}
                </a>
            @endif
        </div>
    </div>
    <span class="d-none">@include('crud::buttons.delete')</span>
@endif
