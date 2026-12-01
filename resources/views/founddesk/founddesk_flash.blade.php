@if(session('success'))<div class="fd-ok" role="status"><i class="fas fa-check"></i> {{ session('success') }}</div>@endif
@if(session('error'))<div class="fd-ng" role="alert">{{ session('error') }}</div>@endif
@if($errors->has('error'))<div class="fd-ng" role="alert">{{ $errors->first('error') }}</div>@endif
