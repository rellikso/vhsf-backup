<?php

namespace App\Classes;

use TCG\Voyager\FormFields\AbstractHandler;

class VideoFormField extends AbstractHandler
{
    protected $codename = 'video';

    public function createContent($row, $dataType, $dataTypeContent, $options)
    {
        return view('vendor.voyager.video', [
            'row' => $row,
            'options' => $options,
            'dataType' => $dataType,
            'dataTypeContent' => $dataTypeContent
        ]);
    }
}
