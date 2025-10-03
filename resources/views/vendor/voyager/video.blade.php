@if(isset($dataTypeContent->{$row->field}))
    <div id="player-wrapper" data-field-name="{{ $row->field }}" style="width: 100%; max-width: 500px;">
        <a href="#" class="voyager-x remove-single-image" style="position: absolute; display: none;"></a>
        <video
            id="player"
            class="video-js admin-player"
            controls
            preload="auto"
            poster=""
            data-setup='{}'
            data-file-name="{{ $dataTypeContent->{$row->field} }}"
            data-id="{{ $dataTypeContent->getKey() }}">
            <source src="@if( !filter_var($dataTypeContent->{$row->field}, FILTER_VALIDATE_URL)){{ Voyager::image( $dataTypeContent->{$row->field} ) }}@else{{ $dataTypeContent->{$row->field} }}@endif"></source>
            <p class="vjs-no-js">
                To view this video please enable JavaScript, and consider upgrading to a
                web browser that
                <a href="https://videojs.com/html5-video-support/" target="_blank">
                supports HTML5 video
                </a>
            </p>
        </video>
    </div>
@endif
<input style="display: none;" @if($row->required == 1 && !isset($dataTypeContent->{$row->field})) required @endif type="file" name="{{ $row->field }}" accept="application/x-mpegURL,vnd.apple.mpegURL">
