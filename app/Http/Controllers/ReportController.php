<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use App\Queries\ReportQuery;
use App\Support\FinancialPeriod;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportQuery $query): Response
    {
        /** @var User $user */
        $user = $request->user();
        $period = FinancialPeriod::forUser($user);

        return Inertia::render('reports/Index', [
            'report' => $query->forUser($user, $period),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $period = FinancialPeriod::forUser($user);

        $filename = "kaskuno-transaksi-{$period->start->toDateString()}-{$period->end->toDateString()}.csv";

        return response()->streamDownload(function () use ($user, $period): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Tanggal', 'Tipe', 'Akun', 'Akun Tujuan', 'Kategori', 'Nominal', 'Catatan']);

            Transaction::query()
                ->where('user_id', $user->id)
                ->whereBetween('occurred_on', [$period->start->toDateString(), $period->end->toDateString()])
                ->with(['account:id,name', 'toAccount:id,name', 'category:id,name'])
                ->orderBy('occurred_on')
                ->orderBy('id')
                ->chunk(200, function ($rows) use ($handle): void {
                    foreach ($rows as $row) {
                        fputcsv($handle, [
                            $row->occurred_on->toDateString(),
                            $row->type->label(),
                            $row->account->name,
                            $row->toAccount->name ?? '',
                            $row->category->name ?? '',
                            $row->amount,
                            $row->note ?? '',
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
