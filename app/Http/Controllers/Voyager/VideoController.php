<?php

namespace App\Http\Controllers\Voyager;

use App\Models\InProgress;
use Exception;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use TCG\Voyager\Events\BreadDataAdded;
use TCG\Voyager\Events\BreadDataDeleted;
use TCG\Voyager\Events\BreadDataRestored;
use TCG\Voyager\Events\BreadDataUpdated;
use TCG\Voyager\Events\BreadImagesDeleted;
use TCG\Voyager\Facades\Voyager;
use TCG\Voyager\Http\Controllers\ContentTypes\Image as ContentImage;
use TCG\Voyager\Http\Controllers\Traits\BreadRelationshipParser;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;
use TCG\Voyager\Http\Controllers\ContentTypes\Checkbox;
use TCG\Voyager\Http\Controllers\ContentTypes\Coordinates;
use TCG\Voyager\Http\Controllers\ContentTypes\File;
use App\Http\Controllers\Voyager\ContentTypes\Preview as ContentPreview;
use App\Http\Controllers\Voyager\ContentTypes\Video as ContentVideo;
use TCG\Voyager\Http\Controllers\ContentTypes\MultipleCheckbox;
use TCG\Voyager\Http\Controllers\ContentTypes\MultipleImage;
use TCG\Voyager\Http\Controllers\ContentTypes\Password;
use TCG\Voyager\Http\Controllers\ContentTypes\Relationship;
use TCG\Voyager\Http\Controllers\ContentTypes\SelectMultiple;
use TCG\Voyager\Http\Controllers\ContentTypes\Text;
use TCG\Voyager\Http\Controllers\ContentTypes\Timestamp;
use App\Models\CategoryVideo;
use App\Models\Sites;

class VideoController extends VoyagerBaseController
{
    use BreadRelationshipParser;

    //***************************************
    //               ____
    //              |  _ \
    //              | |_) |
    //              |  _ <
    //              | |_) |
    //              |____/
    //
    //      Browse our Data Type (B)READ
    //
    //****************************************

    public function index(Request $request)
    {
        ini_set('memory_limit', '512M');

        // GET THE SLUG, ex. 'posts', 'pages', etc.
        $slug = $this->getSlug($request);

        // GET THE DataType based on the slug
        $dataType = Voyager::model('DataType')->where('slug', '=', $slug)->first();

        // Check permission
        $this->authorize('browse', app($dataType->model_name));

        $getter = $dataType->server_side ? 'paginate' : 'get';

        $searchParams = ['value' => $request->get('s'), 'key' => $request->get('key'), 'filter' => $request->get('filter')];

        if ($request->has('source'))
            $searchParams['source'] = $request->get('source');

        $search = (object) $searchParams;

        $searchNames = [];
        if ($dataType->server_side) {
            $searchNames = $dataType->browseRows->mapWithKeys(function ($row) {
                return [$row['field'] => $row->getTranslatedAttribute('display_name')];
            });
        }

        $orderBy = $request->get('order_by', $dataType->order_column);
        $sortOrder = $request->get('sort_order', $dataType->order_direction);
        $usesSoftDeletes = false;
        $showSoftDeleted = false;

        // Next Get or Paginate the actual content from the MODEL that corresponds to the slug DataType
        if (strlen($dataType->model_name) != 0) {
            $model = app($dataType->model_name);

            $query = $model::select($dataType->name.'.*');

            if ($dataType->scope && $dataType->scope != '' && method_exists($model, 'scope'.ucfirst($dataType->scope))) {
                $query->{$dataType->scope}();
            }

            // Use withTrashed() if model uses SoftDeletes and if toggle is selected
            if ($model && in_array(SoftDeletes::class, class_uses_recursive($model)) && Auth::user()->can('delete', app($dataType->model_name))) {
                $usesSoftDeletes = true;

                if ($request->get('showSoftDeleted')) {
                    $showSoftDeleted = true;
                    $query = $query->withTrashed();
                }
            }

            // If a column has a relationship associated with it, we do not want to show that field
            $this->removeRelationshipField($dataType, 'browse');

            if (property_exists($search, 'source')) {
                switch ($search->source) {
                    case 'grabbers':
                        $query
                            ->where('parsed_from', 'LIKE', 'http%');
                        break;
                    case 'users':
                        $query
                            ->where('parsed_from', 'NOT LIKE', 'http%')
                            ->orWhereNull('parsed_from');
                        break;
                }
            }

            if ($search->value != '' && $search->key && $search->filter) {
                $search_filter = ($search->filter == 'equals') ? '=' : 'LIKE';
                $search_value = ($search->filter == 'equals') ? $search->value : '%'.$search->value.'%';

                $searchField = $dataType->name.'.'.$search->key;
                if ($row = $this->findSearchableRelationshipRow($dataType->rows->where('type', 'relationship'), $search->key)) {
                    $query->whereIn(
                        $searchField,
                        $row->details->model::where($row->details->label, $search_filter, $search_value)->pluck('id')->toArray()
                    );
                } else {
                    if ($dataType->browseRows->pluck('field')->contains($search->key)) {
                        if (Schema::hasColumn($dataType->name, $search->key)){
                            $query->where($searchField, $search_filter, $search_value);
                        } else {
                            $row = $dataType
                                ->rows->where('type', 'relationship')
                                ->where('field', $search->key)
                                ->first();

                            if (!empty($row)) {
                                $query
                                    ->where($row->details->table.'.'.$row->details->label, $search_filter, $search_value);

                                if ($row->details->pivot == 1) {
                                    $query
                                        ->join($row->details->pivot_table, $row->details->pivot_table.'.'.$row->details->foreign_pivot_key, '=', $dataType->name.'.'.$row->details->column)
                                        ->join($row->details->table, $row->details->pivot_table.'.'.$row->details->related_pivot_key, '=', $row->details->table.'.'.$row->details->column);
                                } elseif ($row->details->pivot == 0) {
                                    $query
                                        ->join($row->details->table, $row->details->table.'.'.$row->details->column, '=', $dataType->name.'.'.$row->details->key);
                                }
                            }
                        }
                    }
                }
            }

            if ($orderBy == $search->key) {
                $row = [];
            } else {
                $row = $dataType->rows->where('field', $orderBy)->firstWhere('type', 'relationship');
            }

            if ($orderBy && (in_array($orderBy, $dataType->fields()) || !empty($row))) {
                $querySortOrder = (!empty($sortOrder)) ? $sortOrder : 'desc';
                if (!empty($row)) {
                    $query->select([
                        $dataType->name.'.*',
                        'joined.'.$row->details->label.' as '.$orderBy,
                    ])->leftJoin(
                        $row->details->table.' as joined',
                        $dataType->name.'.'.$row->details->column,
                        'joined.'.$row->details->key
                    );
                }

                $dataTypeContent = call_user_func([
                    $query->orderBy($orderBy, $querySortOrder),
                    $getter,
                ]);
            } elseif ($model->timestamps) {
                $dataTypeContent = call_user_func([$query->latest($model::CREATED_AT), $getter]);
            } else {
                $dataTypeContent = call_user_func([$query->orderBy($model->getKeyName(), 'DESC'), $getter]);
            }

            // Replace relationships' keys for labels and create READ links if a slug is provided.
            $dataTypeContent = $this->resolveRelations($dataTypeContent, $dataType);
        } else {
            // If Model doesn't exist, get data from table name
            $dataTypeContent = call_user_func([DB::table($dataType->name), $getter]);
            $model = false;
        }

        // Check if BREAD is Translatable
        $isModelTranslatable = is_bread_translatable($model);

        // Eagerload Relations
        $this->eagerLoadRelations($dataTypeContent, $dataType, 'browse', $isModelTranslatable);

        // Check if server side pagination is enabled
        $isServerSide = isset($dataType->server_side) && $dataType->server_side;

        // Check if a default search key is set
        $defaultSearchKey = $dataType->default_search_key ?? null;

        // Actions
        $actions = [];
        if (!empty($dataTypeContent->first())) {
            foreach (Voyager::actions() as $action) {
                $action = new $action($dataType, $dataTypeContent->first());

                if ($action->shouldActionDisplayOnDataType()) {
                    $actions[] = $action;
                }
            }
        }

        // Define showCheckboxColumn
        $showCheckboxColumn = false;
        if (Auth::user()->can('delete', app($dataType->model_name))) {
            $showCheckboxColumn = true;
        } else {
            foreach ($actions as $action) {
                if (method_exists($action, 'massAction')) {
                    $showCheckboxColumn = true;
                }
            }
        }

        // Define orderColumn
        $orderColumn = [];
        if ($orderBy) {
            $index = $dataType->browseRows->where('field', $orderBy)->keys()->first() + ($showCheckboxColumn ? 1 : 0);
            $orderColumn = [[$index, $sortOrder ?? 'desc']];
        }

        // Define list of columns that can be sorted server side
        $sortableColumns = $this->getSortableColumns($dataType->browseRows);

        $view = 'vendor.voyager.bread.browse';

        if (view()->exists("voyager::$slug.browse")) {
            $view = "voyager::$slug.browse";
        }

        return Voyager::view($view, compact(
            'actions',
            'dataType',
            'dataTypeContent',
            'isModelTranslatable',
            'search',
            'orderBy',
            'orderColumn',
            'sortableColumns',
            'sortOrder',
            'searchNames',
            'isServerSide',
            'defaultSearchKey',
            'usesSoftDeletes',
            'showSoftDeleted',
            'showCheckboxColumn'
        ));
    }

    //***************************************
    //                ______
    //               |  ____|
    //               | |__
    //               |  __|
    //               | |____
    //               |______|
    //
    //  Edit an item of our Data Type BR(E)AD
    //
    //****************************************

    public function edit(Request $request, $id)
    {
        $slug = $this->getSlug($request);
        $source = '';

        if($request->has('source'))
            $source = $request->source;

        $dataType = Voyager::model('DataType')->where('slug', '=', $slug)->first();

        if (strlen($dataType->model_name) != 0) {
            $model = app($dataType->model_name);
            $query = $model->query();

            // Use withTrashed() if model uses SoftDeletes and if toggle is selected
            if ($model && in_array(SoftDeletes::class, class_uses_recursive($model))) {
                $query = $query->withTrashed();
            }
            if ($dataType->scope && $dataType->scope != '' && method_exists($model, 'scope'.ucfirst($dataType->scope))) {
                $query = $query->{$dataType->scope}();
            }
            $dataTypeContent = call_user_func([$query, 'findOrFail'], $id);
        } else {
            // If Model doest exist, get data from table name
            $dataTypeContent = DB::table($dataType->name)->where('id', $id)->first();
        }

        if ($dataType->name === 'videos') {
            $dataTypeContent->videos_captions = $dataTypeContent
                ->captionsClicks()
                ->orderBy('clicks', 'DESC')
                ->get(['caption', 'clicks'])
                ->toArray();

            $videosTimeline = $dataTypeContent
                ->timelineClicks()
                ->orderBy('clicks', 'DESC')
                ->get(['thumb_id', 'clicks'])
                ->toArray();

            $framesPath = pathinfo($dataTypeContent->playlist, PATHINFO_DIRNAME) . DIRECTORY_SEPARATOR . '/frames';

            foreach ($videosTimeline as $key => $timeline) {
                $videosTimeline[$key]['src'] = Storage::disk(config('voyager.storage.disk'))->url($framesPath . DIRECTORY_SEPARATOR . str_pad($timeline['thumb_id'], 5, '0', STR_PAD_LEFT) . '.jpg');
            }

            $dataTypeContent->videos_timeline = $videosTimeline;

            $videosEnhanced = $dataTypeContent
                ->enhancedThumbsClicks()
                ->orderBy('clicks', 'DESC')
                ->get(['thumb_id', 'clicks'])
                ->toArray();

            $thumbsPath = pathinfo($dataTypeContent->playlist, PATHINFO_DIRNAME) . DIRECTORY_SEPARATOR . '/thumbs';

            foreach ($videosEnhanced as $key => $enhanced) {
                $videosEnhanced[$key]['src'] = Storage::disk(config('voyager.storage.disk'))->url($thumbsPath . DIRECTORY_SEPARATOR . $enhanced['thumb_id'] . '.jpg');
            }

            $dataTypeContent->videos_enhanced = $videosEnhanced;
        }


        foreach ($dataType->editRows as $key => $row) {
            $dataType->editRows[$key]['col_width'] = isset($row->details->width) ? $row->details->width : 100;
        }

        // If a column has a relationship associated with it, we do not want to show that field
        $this->removeRelationshipField($dataType, 'edit');

        // Check permission
        $this->authorize('edit', $dataTypeContent);

        // Check if BREAD is Translatable
        $isModelTranslatable = is_bread_translatable($dataTypeContent);

        // Eagerload Relations
        $this->eagerLoadRelations($dataTypeContent, $dataType, 'edit', $isModelTranslatable);

        $view = 'vendor.voyager.bread.edit-add';

        if (view()->exists('vendor.voyager.' . $slug . '.edit-add')) {
            $view = 'vendor.voyager.' . $slug . '.edit-add';
        }

        return Voyager::view($view, compact('dataType', 'dataTypeContent', 'isModelTranslatable', 'source'));
    }

    // POST BR(E)AD
    public function update(Request $request, $id)
    {
        $slug = $this->getSlug($request);

        $dataType = Voyager::model('DataType')->where('slug', '=', $slug)->first();

        // Compatibility with Model binding.
        $id = $id instanceof \Illuminate\Database\Eloquent\Model ? $id->{$id->getKeyName()} : $id;

        $model = app($dataType->model_name);
        $query = $model->query();
        if ($dataType->scope && $dataType->scope != '' && method_exists($model, 'scope'.ucfirst($dataType->scope))) {
            $query = $query->{$dataType->scope}();
        }
        if ($model && in_array(SoftDeletes::class, class_uses_recursive($model))) {
            $query = $query->withTrashed();
        }

        $data = $query->findOrFail($id);

        // Check permission
        $this->authorize('edit', $data);

        // Validate fields with ajax
        $val = $this->validateBread($request->all(), $dataType->editRows, $dataType->name, $id)->validate();

        // Get fields with images to remove before updating and make a copy of $data
        $to_remove = $dataType->editRows->whereIn('type', ['image', 'video'])
            ->filter(function ($item, $key) use ($request) {
                return $request->hasFile($item->field);
            });
        $original_data = clone($data);

        $this->insertUpdateData($request, $slug, $dataType->editRows, $data);

        // Delete Images
        $this->deleteBreadImages($original_data, $to_remove);

        event(new BreadDataUpdated($dataType, $data));

        if (auth()->user()->can('browse', app($dataType->model_name))) {
            $source = '';
            $parameters = [];

            if ($request->has('source'))
                $source = $request->source;

            if(!empty($source))
                $parameters['source'] = $source;

            $redirect = redirect()->route("voyager.{$dataType->slug}.index", $parameters);
        } else {
            $redirect = redirect()->back();
        }

        return $redirect->with([
            'message'    => __('voyager::generic.successfully_updated')." {$dataType->getTranslatedAttribute('display_name_singular')}",
            'alert-type' => 'success',
        ]);
    }

    /**
     * POST BRE(A)D - Store data.
     *
     * @param \Illuminate\Http\Request $request
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $slug = $this->getSlug($request);

        $dataType = Voyager::model('DataType')->where('slug', '=', $slug)->first();

        // Check permission
        $this->authorize('add', app($dataType->model_name));

        // Validate fields with ajax
        $val = $this->validateBread($request->all(), $dataType->addRows)->validate();
        $data = $this->insertUpdateData($request, $slug, $dataType->addRows, new $dataType->model_name());

        event(new BreadDataAdded($dataType, $data));

        if (!$request->has('_tagging')) {
            if (auth()->user()->can('browse', $data)) {
                $source = '';
                $parameters = [];

                if ($request->has('source'))
                    $source = $request->source;

                if(!empty($source))
                    $parameters['source'] = $source;

                $redirect = redirect()->route("voyager.{$dataType->slug}.index", $parameters);
            } else {
                $redirect = redirect()->back();
            }

            return $redirect->with([
                'message'    => __('voyager::generic.successfully_added_new')." {$dataType->getTranslatedAttribute('display_name_singular')}",
                'alert-type' => 'success',
            ]);
        } else {
            return response()->json(['success' => true, 'data' => $data]);
        }
    }

    //***************************************
    //                _____
    //               |  __ \
    //               | |  | |
    //               | |  | |
    //               | |__| |
    //               |_____/
    //
    //         Delete an item BREA(D)
    //
    //****************************************

    public function destroy(Request $request, $id)
    {
        $slug = $this->getSlug($request);

        $dataType = Voyager::model('DataType')->where('slug', '=', $slug)->first();

        // Init array of IDs
        $ids = [];
        if (empty($id)) {
            // Bulk delete, get IDs from POST
            $ids = explode(',', $request->ids);
        } else {
            // Single item delete, get ID from URL
            $ids[] = $id;
        }
        foreach ($ids as $id) {
            $data = call_user_func([$dataType->model_name, 'findOrFail'], $id);

            // Check permission
            $this->authorize('delete', $data);

            $model = app($dataType->model_name);
            if (!($model && in_array(SoftDeletes::class, class_uses_recursive($model)))) {
                $this->cleanup($dataType, $data);

                if (!empty($data->playlist)) {
                    $parts = pathinfo($data->playlist);
                    $pathParts = explode(DIRECTORY_SEPARATOR, $parts['dirname']);

                    if (Storage::disk(config('voyager.storage.disk'))->exists($parts['dirname']))
                        Storage::disk(config('voyager.storage.disk'))->deleteDirectory($parts['dirname']);

                    unset($pathParts[count($pathParts) - 1]);
                    $remainingPath = implode(DIRECTORY_SEPARATOR, $pathParts);

                    do {
                        $directories = Storage::disk(config('voyager.storage.disk'))->directories($remainingPath);
                        $files = Storage::disk(config('voyager.storage.disk'))->files($remainingPath);

                        if (!empty($directories) || !empty($files)) break;

                        if (Storage::disk(config('voyager.storage.disk'))->exists($remainingPath))
                            Storage::disk(config('voyager.storage.disk'))->deleteDirectory($remainingPath);

                        $pathParts = explode(DIRECTORY_SEPARATOR, $remainingPath);
                        unset($pathParts[count($pathParts) - 1]);
                        $remainingPath = implode(DIRECTORY_SEPARATOR, $pathParts);
                    } while ($remainingPath !== 'videos');
                }
            }
        }

        $displayName = count($ids) > 1 ? $dataType->getTranslatedAttribute('display_name_plural') : $dataType->getTranslatedAttribute('display_name_singular');

        $res = $data->destroy($ids);
        $data = $res
            ? [
                'message'    => __('voyager::generic.successfully_deleted')." {$displayName}",
                'alert-type' => 'success',
            ]
            : [
                'message'    => __('voyager::generic.error_deleting')." {$displayName}",
                'alert-type' => 'error',
            ];

        if ($res) {
            event(new BreadDataDeleted($dataType, $data));
        }

        $source = '';
        $parameters = [];

        if ($request->has('source'))
            $source = $request->source;

        if(!empty($source))
            $parameters['source'] = $source;

        return redirect()->route("voyager.{$dataType->slug}.index", $parameters)->with($data);
    }

    public function insertUpdateData($request, $slug, $rows, $data)
    {
        $multi_select = [];

        if ($request->has('in_progress') && $data->in_progress == 0 && isset($data->playlist) && !empty($data->playlist) && strpos($data->playlist, 'm3u8') === FALSE) {
            $request->merge([
                'state' => 'Queued',
            ]);

            $inProgress = new InProgress();
            $inProgress->video_id = $data->id;
            $inProgress->save();
        }

        // Pass $rows so that we avoid checking unused fields
        $request->attributes->add(['breadRows' => $rows->pluck('field')->toArray()]);

        /*
         * Prepare Translations and Transform data
         */
        $translations = is_bread_translatable($data)
            ? $data->prepareTranslations($request)
            : [];

        foreach ($rows as $row) {
            // if the field for this row is absent from the request, continue
            // checkboxes will be absent when unchecked, thus they are the exception
            if (!$request->hasFile($row->field) && !$request->has($row->field) && $row->type !== 'checkbox') {
                // if the field is a belongsToMany relationship, don't remove it
                // if no content is provided, that means the relationships need to be removed
                if (isset($row->details->type) && $row->details->type !== 'belongsToMany') {
                    continue;
                }
            }

            // Value is saved from $row->details->column row
            if ($row->type == 'relationship' && $row->details->type == 'belongsTo') {
                continue;
            }

            $content = $this->getContentBasedOnType($request, $slug, $row, $row->details);

            if ($row->type == 'relationship' && $row->details->type != 'belongsToMany') {
                $row->field = @$row->details->column;
            }

            if (in_array($row->type, ['preview', 'video'])) {
                $dirnames = [
                    $data->playlist,
                    $data->poster,
                    $data->preview
                ];

                foreach ($dirnames as $key => $dirname) {
                    $dirname = pathinfo($dirname);

                    if (array_key_exists('dirname', $dirname)) {
                        $dirnames[$key] = $dirname['dirname'];
                    } else {
                        unset($dirnames[$key]);
                    }
                }

                $dirnames = array_unique($dirnames);

                if (!empty($dirnames)) {
                    foreach ($dirnames as $dirname)
                        $request->attributes->add(['savePath' => $dirname . DIRECTORY_SEPARATOR]);
                } else {
                    $savingPath = 'videos' . DIRECTORY_SEPARATOR;
                    $sitePart = 0;

                    if (!empty($data->parsed_from)) {
                        $component = parse_url($data->parsed_from,  PHP_URL_HOST);
                        $site = Sites::where('url', 'LIKE', '%' . $component . '%')
                            ->first();
                        $sitePart = $site->id;
                    }

                    $savingPath .= $sitePart . DIRECTORY_SEPARATOR;
                    $categoryPath = 0;

                    if (!empty($request->video_belongstomany_category_video_relationship)) {
                        $categoryKey = array_rand($request->video_belongstomany_category_video_relationship);
                        $categoryPath = $request->video_belongstomany_category_video_relationship[$categoryKey];
                    }

                    $savingPath .= $categoryPath . DIRECTORY_SEPARATOR;

                    if ($categoryPath > 0) {
                        $videosCount = CategoryVideo::where('category_id', '=', $request->video_belongstomany_category_video_relationship[$categoryKey])
                            ->count();
                    } else {
                        $videosCount = DB::table('videos')
                            ->whereNotIn('id', function($query){
                                $query->select('video_id')->from('category_videos');
                            })
                            ->count();
                    }

                    $page = ceil($videosCount / setting('site.videos_per_page'));
                    $savingPath .= ($page == 0 ? 1 : $page) . DIRECTORY_SEPARATOR . $data->id . DIRECTORY_SEPARATOR;
                    $request->attributes->add(['savePath' => $savingPath . DIRECTORY_SEPARATOR]);
                }
            }
            /*
             * merge ex_images/files and upload images/files
             */
            if (in_array($row->type, ['multiple_images', 'file']) && !is_null($content)) {
                if (isset($data->{$row->field})) {
                    $ex_files = json_decode($data->{$row->field}, true);
                    if (!is_null($ex_files)) {
                        $content = json_encode(array_merge($ex_files, json_decode($content)));
                    }
                }
            }

            if (is_null($content)) {

                // If the image upload is null and it has a current image keep the current image
                if (in_array($row->type, ['preview', 'video']) && is_null($request->input($row->field)) && isset($data->{$row->field})) {
                    $content = $data->{$row->field};
                }

                // If the multiple_images upload is null and it has a current image keep the current image
                if ($row->type == 'multiple_images' && is_null($request->input($row->field)) && isset($data->{$row->field})) {
                    $content = $data->{$row->field};
                }

                // If the file upload is null and it has a current file keep the current file
                if ($row->type == 'file') {
                    $content = $data->{$row->field};
                    if (!$content) {
                        $content = json_encode([]);
                    }
                }

                if ($row->type == 'password') {
                    $content = $data->{$row->field};
                }
            }

            if ($row->type == 'relationship' && $row->details->type == 'belongsToMany') {
                // Only if select_multiple is working with a relationship
                $multi_select[] = [
                    'model'           => $row->details->model,
                    'content'         => $content,
                    'table'           => $row->details->pivot_table,
                    'foreignPivotKey' => $row->details->foreign_pivot_key ?? null,
                    'relatedPivotKey' => $row->details->related_pivot_key ?? null,
                    'parentKey'       => $row->details->parent_key ?? null,
                    'relatedKey'      => $row->details->key,
                ];
            } else {
                $data->{$row->field} = $content;
            }
        }

        if (isset($data->additional_attributes)) {
            foreach ($data->additional_attributes as $attr) {
                if ($request->has($attr)) {
                    $data->{$attr} = $request->{$attr};
                }
            }
        }

        $data->public = ($data->hidden == 0 && $data->approved == 1) ? 1 : 0;
        $data->save();

        // Save translations
        if (count($translations) > 0) {
            $data->saveTranslations($translations);
        }

        foreach ($multi_select as $sync_data) {
            $data->belongsToMany(
                $sync_data['model'],
                $sync_data['table'],
                $sync_data['foreignPivotKey'],
                $sync_data['relatedPivotKey'],
                $sync_data['parentKey'],
                $sync_data['relatedKey']
            )->sync($sync_data['content']);
        }

        // Rename folders for newly created data through media-picker
        if ($request->session()->has($slug.'_path') || $request->session()->has($slug.'_uuid')) {
            $old_path = $request->session()->get($slug.'_path');
            $uuid = $request->session()->get($slug.'_uuid');
            $new_path = str_replace($uuid, $data->getKey(), $old_path);
            $folder_path = substr($old_path, 0, strpos($old_path, $uuid)).$uuid;

            $rows->where('type', 'media_picker')->each(function ($row) use ($data, $uuid) {
                $data->{$row->field} = str_replace($uuid, $data->getKey(), $data->{$row->field});
            });
            $data->save();
            if ($old_path != $new_path &&
                !Storage::disk(config('voyager.storage.disk'))->exists($new_path) &&
                Storage::disk(config('voyager.storage.disk'))->exists($old_path)
            )
            {
                $request->session()->forget([$slug.'_path', $slug.'_uuid']);
                Storage::disk(config('voyager.storage.disk'))->move($old_path, $new_path);
                Storage::disk(config('voyager.storage.disk'))->deleteDirectory($folder_path);
            }
        }

        return $data;
    }

    public function getContentBasedOnType(Request $request, $slug, $row, $options = null)
    {
        switch ($row->type) {
            /********** PASSWORD TYPE **********/
            case 'password':
                return (new Password($request, $slug, $row, $options))->handle();
            /********** CHECKBOX TYPE **********/
            case 'checkbox':
                return (new Checkbox($request, $slug, $row, $options))->handle();
            /********** MULTIPLE CHECKBOX TYPE **********/
            case 'multiple_checkbox':
                return (new MultipleCheckbox($request, $slug, $row, $options))->handle();
            /********** FILE TYPE **********/
            case 'file':
                return (new File($request, $slug, $row, $options))->handle();
            /********** MULTIPLE IMAGES TYPE **********/
            case 'multiple_images':
                return (new MultipleImage($request, $slug, $row, $options))->handle();
            /********** SELECT MULTIPLE TYPE **********/
            case 'select_multiple':
                return (new SelectMultiple($request, $slug, $row, $options))->handle();
            /********** VIDEO TYPE **********/
            case 'video':
                return (new ContentVideo($request, $slug, $row, $options))->handle();
            /********** PREVIEW TYPE **********/
            case 'preview':
                return (new ContentPreview($request, $slug, $row, $options))->handle();
            /********** IMAGE TYPE **********/
            case 'image':
                return (new ContentImage($request, $slug, $row, $options))->handle();
            /********** DATE TYPE **********/
            case 'date':
                /********** TIMESTAMP TYPE **********/
            case 'timestamp':
                return (new Timestamp($request, $slug, $row, $options))->handle();
            /********** COORDINATES TYPE **********/
            case 'coordinates':
                return (new Coordinates($request, $slug, $row, $options))->handle();
            /********** RELATIONSHIPS TYPE **********/
            case 'relationship':
                return (new Relationship($request, $slug, $row, $options))->handle();
            /********** ALL OTHER TEXT TYPE **********/
            default:
                return (new Text($request, $slug, $row, $options))->handle();
        }
    }
}
