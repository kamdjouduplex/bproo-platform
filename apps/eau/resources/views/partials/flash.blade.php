@if (session('success'))
    <div class="alert alert-ok">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-bad">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-bad">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
