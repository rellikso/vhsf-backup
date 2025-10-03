<?php

namespace App\Classes;

use TCG\Voyager\FormFields\AbstractHandler;

class PreviewFormField extends AbstractHandler
{
    protected $codename = 'preview';

    public function createContent($row, $dataType, $dataTypeContent, $options)
    {
        return view('vendor.voyager.preview', [
            'row' => $row,
            'options' => $options,
            'dataType' => $dataType,
            'dataTypeContent' => $dataTypeContent
        ]);
    }
}
