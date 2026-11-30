<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports): View
    {
        [$type, $from, $to] = $this->filters($request);
        $this->authorizeType($request, $type);

        return view('reports.index', [
            'type' => $type,
            'from' => $from,
            'to' => $to,
            'data' => $this->data($reports, $type, $from, $to),
        ]);
    }

    public function export(Request $request, ReportService $reports): StreamedResponse
    {
        [$type, $from, $to] = $this->filters($request);
        $this->authorizeType($request, $type);
        $data = $this->data($reports, $type, $from, $to);
        $filename = 'eau-'.$type.'-'.$from->toDateString().'-'.$to->toDateString().'.csv';

        [$headers, $rows] = match ($type) {
            'production' => [
                ['Date', 'Référence', 'Produit', 'Brut', 'Rejeté', 'Net'],
                $data['rows']->map(fn ($row) => [
                    $row->production_date->format('d/m/Y'),
                    $row->reference,
                    $row->product->name,
                    $row->gross_quantity,
                    $row->rejected_quantity,
                    $row->net_quantity,
                ]),
            ],
            'stock' => [
                ['Produit', 'Unité', 'Stock', 'Seuil', 'Alerte'],
                $data['products']->map(fn ($row) => [
                    $row->name,
                    $row->unit,
                    $row->stock_quantity,
                    $row->min_stock,
                    $row->isLowStock() ? 'oui' : 'non',
                ]),
            ],
            'finances' => [
                ['Indicateur', 'Montant'],
                collect([
                    ['Chiffre d\'affaires', $data['sales']],
                    ['Encaissements', $data['payments']],
                    ['Créances clients', $data['outstanding']],
                    ['Dépenses enregistrées', $data['expenses']],
                    ['Dépenses payées', $data['expenses_paid']],
                    ['Marge brute estimée', $data['margin'] ?? 'indisponible'],
                ]),
            ],
            default => [
                ['Date', 'Numéro', 'Client', 'Total', 'Encaissé', 'Reste', 'Statut'],
                $data['rows']->map(fn ($row) => [
                    $row->sold_at->format('d/m/Y H:i'),
                    $row->number,
                    $row->customer->name,
                    $row->total,
                    $row->amount_paid,
                    $row->balance,
                    $row->paymentStatusLabel(),
                ]),
            ],
        };

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ';');
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filters(Request $request): array
    {
        $type = $request->string('type')->toString();
        if (! in_array($type, ['ventes', 'production', 'stock', 'finances'], true)) {
            $type = $request->user()->canAccess('reports.sales') ? 'ventes' : 'production';
        }

        $from = ($request->date('du') ?? now()->startOfMonth())->startOfDay();
        $to = ($request->date('au') ?? now())->endOfDay();
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$type, $from, $to];
    }

    private function authorizeType(Request $request, string $type): void
    {
        $allowed = match ($type) {
            'ventes' => $request->user()->canAccess('reports.sales'),
            'production' => $request->user()->canAccess('reports.production'),
            'stock' => $request->user()->canAccess('catalog'),
            'finances' => $request->user()->canAccess('reports.finance'),
            default => false,
        };

        abort_unless($allowed, 403);
    }

    private function data(ReportService $reports, string $type, Carbon $from, Carbon $to): array
    {
        return match ($type) {
            'production' => $reports->production($from, $to),
            'stock' => $reports->stock($from, $to),
            'finances' => $reports->finance($from, $to),
            default => $reports->sales($from, $to),
        };
    }
}
