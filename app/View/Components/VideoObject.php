<?php

namespace App\View\Components;

use Illuminate\View\Component;

class VideoObject extends Component
{
    public string $title;
    public string $url;
    public string $description;
    public string $thumbnailUrl;
    public string $duration;
    public string $uploadDate;
    public string $contentUrl;
    public string $watchAction;
    public string $likeAction;
    public string $bookmarkAction;
    public string $authorName;
    public string $authorUrl;
    public string $authorLogo;
    
    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct(
        string $title = '',
        string $url = '',
        string $description = '',
        string $thumbnailUrl = '',
        string $duration = '',
        string $uploadDate = '',
        string $contentUrl = '',
        string $watchAction = '',
        string $likeAction = '',
        string $bookmarkAction = '',
        string $authorName = '',
        string $authorUrl = '',
        string $authorLogo = ''
    ) {
        $this->title = $title;
        $this->url = $url;
        $this->description = $description;
        $this->thumbnailUrl = $thumbnailUrl;
        $this->duration = $duration;
        $this->uploadDate = $uploadDate;
        $this->contentUrl = $contentUrl;
        $this->watchAction = $watchAction;
        $this->likeAction = $likeAction;
        $this->bookmarkAction = $bookmarkAction;
        $this->authorName = $authorName;
        $this->authorUrl = $authorUrl;
        $this->authorLogo = $authorLogo;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\Contracts\View\View|\Closure|string
     */
    public function render()
    {
        return view('schema_markup.json.video-object');
    }
}
