<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductImportRequest;
use App\Services\Import\ProductCsvExporter;
use App\Services\Import\ProductCsvImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV import (upload → preview → confirm) and export.
 * The uploaded file is kept privately between preview and confirmation.
 */
class ProductImportController extends Controller
{
    private const string SESSION_KEY = 'product_import';

    public function create(): View
    {
        return view('admin.imports.create');
    }

    public function preview(ProductImportRequest $request, ProductCsvImporter $importer): View|RedirectResponse
    {
        $this->forgetPending($request);

        $path = $request->file('file')->storeAs('imports', Str::uuid().'.csv', 'local');
        $mode = $request->validated('mode');
        $result = $importer->preview(Storage::disk('local')->path($path), $mode);

        if ($result['header_errors'] !== []) {
            Storage::disk('local')->delete($path);

            return back()->withErrors(['file' => $result['header_errors'][0]]);
        }

        $request->session()->put(self::SESSION_KEY, ['path' => $path, 'mode' => $mode]);

        return view('admin.imports.preview', [
            'rows' => $result['rows'],
            'mode' => $mode,
            'validCount' => collect($result['rows'])->where('errors', [])->count(),
            'invalidCount' => collect($result['rows'])->reject(fn ($row) => $row['errors'] === [])->count(),
        ]);
    }

    public function store(Request $request, ProductCsvImporter $importer): RedirectResponse
    {
        abort_unless($request->user()->can('import-export-products'), 403);

        $pending = $request->session()->get(self::SESSION_KEY);

        if (! $pending || ! Storage::disk('local')->exists($pending['path'])) {
            return redirect()->route('admin.imports.create')->withErrors(['file' => 'The import expired. Upload the file again.']);
        }

        $result = $importer->preview(Storage::disk('local')->path($pending['path']), $pending['mode']);
        $invalidCount = collect($result['rows'])->reject(fn ($row) => $row['errors'] === [])->count();

        if ($result['header_errors'] !== [] || collect($result['rows'])->where('errors', [])->isEmpty()) {
            $this->forgetPending($request);

            return redirect()->route('admin.imports.create')->withErrors(['file' => 'There are no valid rows to import.']);
        }

        if ($invalidCount > 0 && ! $request->boolean('skip_invalid')) {
            return redirect()->route('admin.imports.create')->withErrors(['file' => "Confirm that the {$invalidCount} invalid rows should be skipped, or fix the file and upload it again."]);
        }

        $summary = $importer->import($result['rows'], $request->user());
        $this->forgetPending($request);

        return redirect()->route('admin.imports.create')->with('import_summary', $summary)
            ->with('toast', "Import finished: {$summary['created']} created, {$summary['updated']} updated, {$summary['skipped']} skipped.");
    }

    public function export(Request $request, ProductCsvExporter $exporter): StreamedResponse
    {
        abort_unless($request->user()->can('import-export-products'), 403);

        return $exporter->download('products-'.now()->format('Y-m-d-His').'.csv');
    }

    public function template(Request $request, ProductCsvExporter $exporter): StreamedResponse
    {
        abort_unless($request->user()->can('import-export-products'), 403);

        return $exporter->template();
    }

    private function forgetPending(Request $request): void
    {
        $pending = $request->session()->pull(self::SESSION_KEY);

        if ($pending) {
            Storage::disk('local')->delete($pending['path']);
        }
    }
}
