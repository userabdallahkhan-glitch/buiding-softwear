<?php

namespace App\Http\Controllers;

use App\Exports\IncomeExpenseExport;
use App\Models\Society;
use App\Services\Finance\StatementService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class FinanceExportController extends Controller
{
    public function pdf(Request $request, StatementService $statementService): Response
    {
        $fromDate = $request->string('from')->toString() ?: null;
        $toDate = $request->string('to')->toString() ?: null;
        $type = $request->string('type')->toString() ?: null;
        $headId = $request->integer('head_id') ?: null;

        $transactions = $statementService
            ->filteredQuery($fromDate, $toDate, $type, $headId)
            ->orderByDesc('transaction_date')
            ->get();

        $summary = $statementService->summarize($fromDate, $toDate, $type, $headId);

        $pdf = Pdf::loadView('pdf.income-expense-statement', [
            'society' => Society::current(),
            'transactions' => $transactions,
            'summary' => $summary,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]);

        return $pdf->download('income-expense-statement.pdf');
    }

    public function excel(Request $request, StatementService $statementService): BinaryFileResponse
    {
        $fromDate = $request->string('from')->toString() ?: null;
        $toDate = $request->string('to')->toString() ?: null;
        $type = $request->string('type')->toString() ?: null;
        $headId = $request->integer('head_id') ?: null;

        $transactions = $statementService
            ->filteredQuery($fromDate, $toDate, $type, $headId)
            ->orderByDesc('transaction_date')
            ->get();

        return Excel::download(new IncomeExpenseExport($transactions), 'income-expense-statement.xlsx');
    }
}
