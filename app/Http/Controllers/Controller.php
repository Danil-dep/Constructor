<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Barryvdh\DomPDF\Facade\Pdf;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    public function downloadPdf(File $file)
    {
        if ($file->user_id !== auth()->id()) {
            abort(403);
        }
        
        $data = [
            'file' => $file,
            'typeName' => $this->getTypeName($file->type)
        ];
        
        $pdf = Pdf::loadView('files.pdf', $data);
        
        return $pdf->download(str_slug($file->name) . '.pdf');
    }
}
