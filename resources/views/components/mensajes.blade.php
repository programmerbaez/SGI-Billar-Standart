@if($errors->any())
    <div class="notice error" role="alert"><x-icon name="alerta"/><ul>@foreach($errors->all() as $mensaje)<li>{{ $mensaje }}</li>@endforeach</ul></div>
@endif
@if(session('aviso'))
    <div class="notice" role="status">{{ session('aviso') }}</div>
@endif
