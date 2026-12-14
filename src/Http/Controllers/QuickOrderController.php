<?php

namespace Amplify\System\Backend\Http\Controllers;

use Amplify\System\Backend\Http\Requests\OrderFileRequest;
use Amplify\System\Imports\QuickOrderImport;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class QuickOrderController extends Controller
{
    public function quickOrderFileUpload(OrderFileRequest $request)
    {
        $file = $request->file('file');

        if ($file === null) {
            abort(422, 'The file field is required.');
        }

        $filePath = $file->storeAs('public/quick_order', $request->storedFileName());
        $readerType = $this->spreadsheetReaderType($file->extension());

        $fileData = Excel::toCollection(new QuickOrderImport, $filePath, 'local', $readerType);
        $fileData = $fileData->toArray();
        unset($fileData[0][0]);
        $all_products = $fileData[0];

        Storage::delete($filePath);

        return response()->json([
            'success' => true,
            'data' => $all_products,
        ]);
    }

    private function spreadsheetReaderType(?string $extension): string
    {
        return match (strtoupper((string) $extension)) {
            'XLS' => Excel::XLS,
            'XLSX' => Excel::XLSX,
            default => Excel::CSV,
        };
    }
}
