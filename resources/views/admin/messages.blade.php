@if (session('status'))
    <p class="admin-feedback" role="status">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <ul class="admin-feedback admin-error" role="alert">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif
