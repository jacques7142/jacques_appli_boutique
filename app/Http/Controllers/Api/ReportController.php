<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\Product;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\SalesExport;
use App\Exports\StockExport;

class ReportController extends Controller
{
    public function sales()
    {
        $sales = Sale::with(['user', 'customer'])->latest()->get();
        return response()->json($sales);
    }

    public function stock()
    {
        $products = Product::with('category')->get();
        return response()->json($products);
    }

    public function exportPdf()
    {
        $sales = Sale::with(['user', 'customer'])->latest()->take(100)->get();
        $pdf = Pdf::loadView('pdf.sales', compact('sales'));
        return $pdf->download('rapport_ventes_' . now()->format('d-m-Y') . '.pdf');
    }

    public function exportExcel()
    {
        return Excel::download(new SalesExport, 'ventes_' . now()->format('d-m-Y') . '.xlsx');
    }
}