@extends('voyager::master')

@section('page_title', __('voyager::generic.'.(isset($dataTypeContent->id) ? 'edit' : 'add')).' '.$dataType->getTranslatedAttribute('display_name_singular'))

@section('css')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@stop

@section('page_header')
    <h1 class="page-title">
        <i class="{{ $dataType->icon }}"></i>
        {{ __('voyager::generic.'.(isset($dataTypeContent->id) ? 'edit' : 'add')).' '.$dataType->getTranslatedAttribute('display_name_singular') }}
    </h1>
@stop

@section('content')
    <div class="page-content container-fluid">
        <form class="form-edit-add" role="form"
              action="@if(!is_null($dataTypeContent->getKey())){{ route('voyager.'.$dataType->slug.'.update', $dataTypeContent->getKey()) }}@else{{ route('voyager.'.$dataType->slug.'.store') }}@endif"
              method="POST" enctype="multipart/form-data" autocomplete="off">
            <!-- PUT Method if we are editing -->
            @if(isset($dataTypeContent->id))
                {{ method_field("PUT") }}
            @endif
            {{ csrf_field() }}
            @if(!empty($level))
                <input type="hidden" name="level" value="{{ $level }}">
            @endif

            <div class="row">
                <div class="col-md-8">
                    <div class="panel panel-bordered">
                    {{-- <div class="panel"> --}}
                        @if (count($errors) > 0)
                            <div class="alert alert-danger">
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="panel-body">
                            <div class="form-group">
                                <label for="name">{{ __('voyager::generic.name') }} *</label>
                                <input type="text" class="form-control" id="name" name="name" placeholder="{{ __('voyager::generic.name') }}"
                                       value="{{ old('name', $dataTypeContent->name ?? '') }}" required>
                                <input type="hidden" name="site_id" id="site_id" value="{{ old('site_id', $dataTypeContent->site_id ?? 0) }}" />
                            </div>

                            <div class="form-group">
                                <label for="name">Username *</label>
                                <input type="text" class="form-control" id="username" name="username" placeholder="Username"
                                       value="{{ old('username', $dataTypeContent->username ?? '') }}" required>
                            </div>

                            <div class="form-group">
                                <label for="email">{{ __('voyager::generic.email') }} *</label>
                                <input type="email" class="form-control" id="email" name="email" placeholder="{{ __('voyager::generic.email') }}"
                                       value="{{ old('email', $dataTypeContent->email ?? '') }}" required>
                            </div>

                            <div class="form-group">
                                <label for="password">{{ __('voyager::generic.password') }} *</label>
                                @if(isset($dataTypeContent->password))
                                    <br>
                                    <small>{{ __('voyager::profile.password_hint') }}</small>
                                @endif
                                <input type="password" class="form-control" id="password" name="password" value="" autocomplete="new-password">
                            </div>

                            @if(\Illuminate\Support\Facades\Auth::user()->hasPermission('edit_roles'))
                                <div class="form-group">
                                    <label for="default_role">{{ __('voyager::profile.role_default') }}</label>
                                    @php
                                        $dataTypeRows = $dataType->{(isset($dataTypeContent->id) ? 'editRows' : 'addRows' )};

                                        $row     = $dataTypeRows->where('field', 'user_belongsto_role_relationship')->first();
                                        $options = $row->details;
                                    @endphp
                                    @include('voyager::formfields.relationship')
                                </div>
                                {{--
                                <div class="form-group">
                                    <label for="additional_roles">{{ __('voyager::profile.roles_additional') }}</label>
                                    @php
                                        $row     = $dataTypeRows->where('field', 'user_belongstomany_role_relationship')->first();
                                        $options = $row->details;
                                    @endphp
                                    @include('voyager::formfields.relationship')
                                </div>
                                --}}
                            @endif
                            {{--
                            @php
                            if (isset($dataTypeContent->locale)) {
                                $selected_locale = $dataTypeContent->locale;
                            } else {
                                $selected_locale = config('app.locale', 'en');
                            }

                            @endphp
                            <div class="form-group">
                                <label for="locale">{{ __('voyager::generic.locale') }}</label>
                                <select class="form-control select2" id="locale" name="locale">
                                    @foreach (Voyager::getLocales() as $locale)
                                    <option value="{{ $locale }}"
                                    {{ ($locale == $selected_locale ? 'selected' : '') }}>{{ $locale }}</option>
                                    @endforeach
                                </select>
                            </div>
                            --}}
                            <div class="form-group">
                              <label for="creator_file">Verification document</label>
                              @if(isset($dataTypeContent->creator_file))
                                @if(json_decode($dataTypeContent->creator_file) !== null)
                                  @foreach(json_decode($dataTypeContent->creator_file) as $file)
                                    @php
                                      $fileNameArr = pathinfo($file->original_name);

                                      if (strlen($fileNameArr['filename'] > 20))
                                          $fileNameArr['filename'] = substr($fileNameArr['filename'], 0, 20) . '... ';

                                      $file->display_name = $fileNameArr['filename'] . '.' . $fileNameArr['extension'];
                                    @endphp
                                    <div data-field-name="creator_file">
                                      <a class="fileType" target="_blank"
                                         href="{{ Storage::disk(config('voyager.storage.disk'))->url($file->download_link) ?: '' }}"
                                         data-file-name="{{ $file->original_name }}" data-id="{{ $dataTypeContent->getKey() }}">
                                        {{ $file->display_name ?: '' }}
                                      </a>
                                      <a href="#" class="voyager-x remove-multi-file"></a>
                                    </div>
                                  @endforeach
                                @else
                                  <div data-field-name="creator_file">
                                    <a class="fileType" target="_blank"
                                       href="{{ Storage::disk(config('voyager.storage.disk'))->url($dataTypeContent->creator_file) }}"
                                       data-file-name="{{ $dataTypeContent->creator_file }}" data-id="{{ $dataTypeContent->getKey() }}">>
                                      {{ __('voyager::generic.download') }}
                                    </a>
                                    <a href="#" class="voyager-x remove-single-file"></a>
                                  </div>
                                @endif
                              @endif
                              <input type="file" name="creator_file" id="creator_file" accept="image/jpeg, image/png, application/pdf">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="panel panel panel-bordered panel-warning">
                        <div class="panel-body">
                            <div class="form-group">
                                @if(isset($dataTypeContent->avatar))
                                    <img src="{{ filter_var($dataTypeContent->avatar, FILTER_VALIDATE_URL) ? $dataTypeContent->avatar : Voyager::image( $dataTypeContent->avatar ) }}" style="width:200px; height:auto; clear:both; display:block; padding:2px; border:1px solid #ddd; margin-bottom:10px;" />
                                @endif
                                <input type="file" data-name="avatar" name="avatar" accept="image/gif, image/jpeg, image/png">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary pull-right save">
                {{ __('voyager::generic.save') }}
            </button>
        </form>
        <div style="display:none">
            <input type="hidden" id="upload_url" value="{{ route('voyager.upload') }}">
            <input type="hidden" id="upload_type_slug" value="{{ $dataType->slug }}">
        </div>
    </div>

    <div class="modal fade modal-danger" id="confirm_delete_modal">
      <div class="modal-dialog">
        <div class="modal-content">

          <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal"
                    aria-hidden="true">&times;</button>
            <h4 class="modal-title"><i class="voyager-warning"></i> {{ __('voyager::generic.are_you_sure') }}</h4>
          </div>

          <div class="modal-body">
            <h4>{{ __('voyager::generic.are_you_sure_delete') }} '<span class="confirm_delete_name"></span>'</h4>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-default" data-dismiss="modal">{{ __('voyager::generic.cancel') }}</button>
            <button type="button" class="btn btn-danger" id="confirm_delete">{{ __('voyager::generic.delete_confirm') }}</button>
          </div>
        </div>
      </div>
    </div>
    <!-- End Delete File Modal -->
@stop

@section('javascript')
    <script>
        var params = {};
        var $file;

        function deleteHandler(tag, isMulti) {
          return function() {
            $file = $(this).siblings(tag);

            params = {
              slug:   '{{ $dataType->slug }}',
              filename:  $file.data('file-name'),
              id:     $file.data('id'),
              field:  $file.parent().data('field-name'),
              multi: isMulti,
              _token: '{{ csrf_token() }}'
            }

            $('.confirm_delete_name').text(params.filename);
            $('#confirm_delete_modal').modal('show');
          };
        }

        $('document').ready(function () {
            $('.toggleswitch').bootstrapToggle();

            $('.form-group').on('click', '.remove-multi-file', deleteHandler('a', true));

            $('#confirm_delete').on('click', function(){
              $.post('{{ route('voyager.'.$dataType->slug.'.media.remove') }}', params, function (response) {
                if ( response
                  && response.data
                  && response.data.status
                  && response.data.status == 200 ) {

                  toastr.success(response.data.message);
                  $file.parent().fadeOut(300, function() { $(this).remove(); })
                } else {
                  toastr.error("Error removing file.");
                }
              });

              $('#confirm_delete_modal').modal('hide');
            });
            $('[data-toggle="tooltip"]').tooltip();
        });
    </script>
@stop
