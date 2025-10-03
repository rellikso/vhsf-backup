@extends('voyager::master')

@section('page_title', __('voyager::generic.viewing').' Grabbers logging')

@section('page_header')
    <div class="container-fluid">
        <h1 class="page-title">
            <i class="voyager-logbook"></i> Grabbers logging
        </h1>
        @include('voyager::multilingual.language-selector')
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        @include('voyager::alerts')
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <form method="get" class="form-search">
                            <div id="search-input">
                                <div class="col-2">
                                    <select id="search_key" name="site_id">
                                        <option value="0" @if($site_id == 0) selected @endif>Select a site</option>
                                        @foreach($sites as $key => $site)
                                            <option value="{{ $key }}" @if($site_id == $key) selected @endif>{{ $site['url'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-2">
                                    <select id="filter" name="per_page">
                                        @foreach($pageSteps as $key => $step)
                                            <option value="{{ $key }}" @if($perPage == $key) selected @endif>{{ $step }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="input-group col-md-12">
                                    <input type="text" class="form-control" id="adminLoggingDatepicker" name="log_date" value="{{ $logDate }}">
                                    <button id="adminLoggingSubmit" type="submit">
                                        <i class="voyager-eye"></i>
                                        <span>View</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                        <div class="table-responsive">
                            <table id="dataTable" class="table table-hover table-logging">
                                <thead>
                                <tr>
                                    @if($site_id)
                                        @foreach($columns as $column)
                                            <th>{{ $column }}</th>
                                        @endforeach
                                    @else
                                        <th>Please, choose a site to view logs!</th>
                                    @endif
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($logData as $row)
                                    <tr>
                                        <td>
                                            <a href="{!! $row[0] !!}" target="_blank">{!! $row[0] !!}</a>
                                        </td>
                                        <td>
                                            {!! $row[1] !!}
                                        </td>
                                        <td>
                                            <a href="{!! $row[2] !!}" target="_blank">{!! $row[2] !!}</a>
                                        </td>
                                        <td>
                                            {!! $row[3] !!}
                                        </td>
                                        <td>
                                            <a href="{!! $row[4] !!}" target="_blank">{!! $row[4] !!}</a>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="pull-left">
                            <div role="status" class="show-res" aria-live="polite">{{ trans_choice(
                                    'voyager::generic.showing_entries', $total, [
                                        'from' => $min,
                                        'to' => $max,
                                        'all' => $total
                                    ]) }}</div>
                        </div>
                        <div class="pull-right">
                            @if(!empty($yesterday))
                                <a href="{{ route('voyager.logging.index') }}?site_id={{ $site_id }}&per_page={{ $perPage }}&log_date={{ $yesterday['log_date'] }}&page={{ $yesterday['page'] }}" class="navigation__button" aria-label="Go to yesterday log">
                                    {{ $yesterday['log_date'] }}
                                </a>
                            @endif
                            {{ $paginator->withQueryString()->links() }}
                            @if(!empty($tomorrow))
                                <a href="{{ route('voyager.logging.index') }}?site_id={{ $site_id }}&per_page={{ $perPage }}&log_date={{ $tomorrow['log_date'] }}" class="navigation__button" aria-label="Go to tomorrow log">
                                    {{ $tomorrow['log_date'] }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="{{ voyager_asset('lib/css/responsive.dataTables.min.css') }}">
@stop

@section('javascript')
    <!-- DataTables -->
    <script src="{{ voyager_asset('lib/js/dataTables.responsive.min.js') }}"></script>
    <script>
        let currentDateForDatepicker = "{{ $logDate }}";
        let minimalDateForDatepicker = "{{ $minDate }}";
        $(document).ready(function () {
            $('.toggleswitch').bootstrapToggle();

            setInterval(getGrabbedCount, 10000);

            function getGrabbedCount () {
                $.ajax({
                    url: "{{ url('/grabbed/count') }}",
                    success: function(result) {
                        $.each(result, function(ind, val) {
                            if (ind != 'spaceData') {
                                $('#' + val['id']).text(val['all'])
                                $('#' + val['id'] + '24').text(val['24hrs'])
                            } else {
                                $('#' + ind).html(val)
                            }
                        });
                    }
                });
            }

            $('#search-input select').select2({
                minimumResultsForSearch: Infinity
            });

            {{--
            @if ($isModelTranslatable)
            $('.side-body').multilingual();
            //Reinitialise the multilingual features when they change tab
            $('#dataTable').on('draw.dt', function(){
                $('.side-body').data('multilingual').init();
            })
            @endif
            --}}
            $('.select_all').on('click', function(e) {
                $('input[name="row_id"]').prop('checked', $(this).prop('checked')).trigger('change');
            });
        });


        {{--
        var deleteFormAction;
        $('td').on('click', '.delete', function (e) {
            $('#delete_form')[0].action = '{{ route('voyager.'.$dataType->slug.'.destroy', '__id') }}'.replace('__id', $(this).data('id'));
            $('#delete_modal').modal('show');
        });

        @if($usesSoftDeletes)
        @php
            $params = [
                's' => $search->value,
                'filter' => $search->filter,
                'key' => $search->key,
                'order_by' => $orderBy,
                'sort_order' => $sortOrder,
            ];
        @endphp
        $(function() {
            $('#show_soft_deletes').change(function() {
                if ($(this).prop('checked')) {
                    $('#dataTable').before('<a id="redir" href="{{ (route('voyager.'.$dataType->slug.'.index', array_merge($params, ['showSoftDeleted' => 1]), true)) }}"></a>');
                }else{
                    $('#dataTable').before('<a id="redir" href="{{ (route('voyager.'.$dataType->slug.'.index', array_merge($params, ['showSoftDeleted' => 0]), true)) }}"></a>');
                }

                $('#redir')[0].click();
            })
        })
        @endif
        --}}
        $('input[name="row_id"]').on('change', function () {
            var ids = [];
            $('input[name="row_id"]').each(function() {
                if ($(this).is(':checked')) {
                    ids.push($(this).val());
                }
            });
            $('.selected_ids').val(ids);
        });

        $('.toggleswitch').change(function () {
            var isChecked = $(this).is(':checked') ? 1 : 0;
            var currId = $(this).data('id');

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                }
            });
            $.ajax({
                url: "{{ url('/site/toggle') }}",
                method: 'post',
                data: {
                    enabled: isChecked,
                    id: currId
                },
                success: function(result) {
                }
            });
        });
    </script>
@stop
