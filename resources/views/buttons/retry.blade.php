@if ($crud->hasAccess('retry'))
<form method="POST" action="{{ url($crud->route.'/'.$entry->getKey().'/retry') }}" class="d-inline">
    @csrf
    <button type="submit" class="btn btn-sm btn-link text-capitalize">
        <i class="las la-retweet"></i> retry
    </button>
</form>
@endif
