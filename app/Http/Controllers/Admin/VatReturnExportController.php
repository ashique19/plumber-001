<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Invoicing\ZHeart\ZHeartApiException;
use App\Services\Invoicing\ZHeart\ZHeartClient;
use Illuminate\Http\Response;

final class VatReturnExportController extends Controller
{
    public function packPdf(string $periodKey, ZHeartClient $client): Response
    {
        try {
            $file = $client->downloadVatReturnPackPdf($periodKey);
        } catch (ZHeartApiException $e) {
            abort($e->statusCode >= 400 && $e->statusCode < 600 ? $e->statusCode : 502, $e->getMessage());
        }

        return response($file['body'], 200, [
            'Content-Type' => $file['content_type'],
            'Content-Disposition' => 'attachment; filename="'.$file['filename'].'"',
        ]);
    }

    public function salesRegisterCsv(string $periodKey, ZHeartClient $client): Response
    {
        try {
            $file = $client->downloadVatReturnSalesRegisterCsv($periodKey);
        } catch (ZHeartApiException $e) {
            abort($e->statusCode >= 400 && $e->statusCode < 600 ? $e->statusCode : 502, $e->getMessage());
        }

        return response($file['body'], 200, [
            'Content-Type' => $file['content_type'],
            'Content-Disposition' => 'attachment; filename="'.$file['filename'].'"',
        ]);
    }
}
