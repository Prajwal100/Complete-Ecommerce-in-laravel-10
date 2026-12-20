@extends('backend.layouts.master')

@section('main-content')

<div class="card">
    <h5 class="card-header">Edit Post</h5>
    <div class="card-body">
    <form method="post" action="{{route('settings.update')}}">
        @csrf 
        {{-- @method('PATCH') --}}
        {{-- {{dd($data)}} --}}
        <div class="form-group">
          <label for="short_des" class="col-form-label">Short Description <span class="text-danger">*</span></label>
          <textarea class="form-control" id="quote" name="short_des">{{$data->short_des}}</textarea>
          @error('short_des')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>
        <div class="form-group">
          <label for="description" class="col-form-label">Description <span class="text-danger">*</span></label>
          <textarea class="form-control" id="description" name="description">{{$data->description}}</textarea>
          @error('description')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>

        <div class="form-group">
          <label for="inputPhoto" class="col-form-label">Logo <span class="text-danger">*</span></label>
          <div class="input-group">
              <span class="input-group-btn">
                  <a id="lfm1" data-input="thumbnail1" data-preview="holder1" class="btn btn-primary">
                  <i class="fa fa-picture-o"></i> Choose
                  </a>
              </span>
          <input id="thumbnail1" class="form-control" type="text" name="logo" value="{{$data->logo}}">
        </div>
        <div id="holder1" style="margin-top:15px;max-height:100px;"></div>

          @error('logo')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>

        <div class="form-group">
          <label for="inputPhoto" class="col-form-label">Photo <span class="text-danger">*</span></label>
          <div class="input-group">
              <span class="input-group-btn">
                  <a id="lfm" data-input="thumbnail" data-preview="holder" class="btn btn-primary">
                  <i class="fa fa-picture-o"></i> Choose
                  </a>
              </span>
          <input id="thumbnail" class="form-control" type="text" name="photo" value="{{$data->photo}}">
        </div>
        <div id="holder" style="margin-top:15px;max-height:100px;"></div>

          @error('photo')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>

        <div class="form-group">
          <label for="address" class="col-form-label">Address <span class="text-danger">*</span></label>
          <input type="text" class="form-control" name="address" required value="{{$data->address}}">
          @error('address')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>
        <div class="form-group">
          <label for="email" class="col-form-label">Email <span class="text-danger">*</span></label>
          <input type="email" class="form-control" name="email" required value="{{$data->email}}">
          @error('email')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>
        <div class="form-group">
          <label for="phone" class="col-form-label">Phone Number <span class="text-danger">*</span></label>
          <input type="text" class="form-control" name="phone" required value="{{$data->phone}}">
          @error('phone')
          <span class="text-danger">{{$message}}</span>
          @enderror
        </div>

        <hr>
<h5 class="mt-4">Footer credit</h5>
<div class="form-group form-check">
  <input type="hidden" name="show_powered_by" value="0">
  <input type="checkbox" class="form-check-input" id="show_powered_by" name="show_powered_by" value="1" {{ old('show_powered_by', $data->show_powered_by ?? true) ? 'checked' : '' }}>
  <label class="form-check-label" for="show_powered_by">Show the small "sponsored by Nepvox AI" credit in the shop footer</label>
  <small class="form-text text-muted">The free template is sponsored by <a href="https://nepvox.com/" target="_blank" rel="noopener">Nepvox AI</a>. Untick to remove the credit; nothing else changes.</small>
</div>

<h5 class="mt-4">"Listen to this product" (optional, uses your Nepvox AI account)</h5>
<p class="text-muted small mb-2">
  Adds a button on product pages that reads the product description aloud with natural text-to-speech from
  <a href="https://nepvox.com/text-to-speech" target="_blank" rel="noopener">Nepvox AI</a>.
  It is off until you tick the box and add your own API key: <a href="https://nepvox.com/register" target="_blank" rel="noopener">create a Nepvox account</a>,
  then Settings &rarr; API keys. Usage counts against your Nepvox plan; audio is cached for 7 days per product so each description is converted once.
  See the <a href="https://nepvox.com/api-docs" target="_blank" rel="noopener">API docs</a>.
</p>
<div class="form-group form-check">
  <input type="hidden" name="listen_button_enabled" value="0">
  <input type="checkbox" class="form-check-input" id="listen_button_enabled" name="listen_button_enabled" value="1" {{ old('listen_button_enabled', $data->listen_button_enabled ?? false) ? 'checked' : '' }}>
  <label class="form-check-label" for="listen_button_enabled">Show the "Listen to this product" button</label>
</div>
<div class="form-group">
  <label for="nepvox_api_key" class="col-form-label">Nepvox API key</label>
  <input id="nepvox_api_key" type="password" autocomplete="off" class="form-control" name="nepvox_api_key" value="" placeholder="{{ filled($data->nepvox_api_key ?? null) ? 'A key is saved. Leave empty to keep it.' : 'Paste your API key' }}">
  @if(filled($data->nepvox_api_key ?? null))
  <div class="form-check mt-1">
    <input type="checkbox" class="form-check-input" id="remove_nepvox_api_key" name="remove_nepvox_api_key" value="1">
    <label class="form-check-label" for="remove_nepvox_api_key">Remove the saved key</label>
  </div>
  @endif
  <small class="form-text text-muted">Stored encrypted. Never shown again after saving.</small>
  @error('nepvox_api_key')<span class="text-danger">{{$message}}</span>@enderror
</div>
<div class="form-group">
  <label for="nepvox_voice_id" class="col-form-label">Voice</label>
  <input id="nepvox_voice_id" type="text" class="form-control" name="nepvox_voice_id" value="{{ old('nepvox_voice_id', $data->nepvox_voice_id ?? '') }}" placeholder="e.g. en-US-AndrewNeural">
  <small class="form-text text-muted">The voice's <code>ShortName</code> from <a href="https://nepvox.com/api/voices" target="_blank" rel="noopener">nepvox.com/api/voices</a> (add <code>?language=English</code> to filter). Pick one in your shop's language.</small>
  @error('nepvox_voice_id')<span class="text-danger">{{$message}}</span>@enderror
</div>

<div class="form-group mb-3">
           <button class="btn btn-success" type="submit">Update</button>
        </div>
      </form>
    </div>
</div>

@endsection

@push('styles')
<link rel="stylesheet" href="{{asset('backend/summernote/summernote.min.css')}}">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.13.1/css/bootstrap-select.css" />

@endpush
@push('scripts')
<script src="/vendor/laravel-filemanager/js/stand-alone-button.js"></script>
<script src="{{asset('backend/summernote/summernote.min.js')}}"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.13.1/js/bootstrap-select.min.js"></script>

<script>
    $('#lfm').filemanager('image');
    $('#lfm1').filemanager('image');
    $(document).ready(function() {
    $('#summary').summernote({
      placeholder: "Write short description.....",
        tabsize: 2,
        height: 150
    });
    });

    $(document).ready(function() {
      $('#quote').summernote({
        placeholder: "Write short Quote.....",
          tabsize: 2,
          height: 100
      });
    });
    $(document).ready(function() {
      $('#description').summernote({
        placeholder: "Write detail description.....",
          tabsize: 2,
          height: 150
      });
    });
</script>
@endpush