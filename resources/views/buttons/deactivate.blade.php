@if ($crud->hasAccess('update'))
<form method="POST"
      action="{{ $entry->deleted_at ? url($crud->route.'/'.$entry->getKey().'/activate') : url($crud->route.'/'.$entry->getKey().'/deactivate') }}"
      class="d-inline">
    @csrf
    <button type="submit" class="m-2 btn btn-sm btn-link">
        <i class="fa fa-ban"></i>
        {{ $entry->deleted_at ? 'Activate' : 'Deactivate' }}
    </button>
</form>
@endif
