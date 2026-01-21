<?php

namespace App\Http\Controllers\Purchases;

use App\Abstracts\Http\Controller;
use App\Exports\Purchases\Bills\Bills as Export;
use App\Http\Requests\Common\Import as ImportRequest;
use App\Http\Requests\Document\Document as Request;
use App\Imports\Purchases\Bills\Bills as Import;
use App\Jobs\Document\CreateDocument;
use App\Jobs\Document\DeleteDocument;
use App\Jobs\Document\DuplicateDocument;
use App\Jobs\Document\UpdateDocument;
use App\Models\Document\Document;
use App\Traits\Documents;

class Bills extends Controller
{
    use Documents;

    public string $type = Document::BILL_TYPE;

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        $this->setActiveTabForDocuments();

        $bills = Document::bill()->with('contact', 'items', 'item_taxes', 'last_history', 'transactions', 'totals', 'histories', 'media')->collect(['issued_at' => 'desc']);

        $total_bills = Document::bill()->count();

        return $this->response('purchases.bills.index', compact('bills', 'total_bills'));
    }

    /**
     * Show the form for viewing the specified resource.
     *
     * @param  Document $bill
     *
     * @return Response
     */
    public function show(Document $bill)
    {
        $bill->load([
            'items.taxes.tax',
            'items.item',
            'totals',
            'contact',
            'currency',
            'category',
            'histories',
            'media',
            'transactions',
            'recurring',
            'children',
        ]);

        return view('purchases.bills.show', compact('bill'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        return view('purchases.bills.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     *
     * @return Response
     */
    public function store(Request $request)
    {
        $response = $this->ajaxDispatch(new CreateDocument($request));

        if ($response['success']) {
            $response['redirect'] = route('bills.show', $response['data']->id);

            $message = trans('messages.success.created', ['type' => trans_choice('general.bills', 1)]);

            flash($message)->success();
        } else {
            $response['redirect'] = route('bills.create');

            $message = $response['message'];

            flash($message)->error()->important();
        }

        return response()->json($response);
    }

    /**
     * Duplicate the specified resource.
     *
     * @param  Document $bill
     *
     * @return Response
     */
    public function duplicate(Document $bill)
    {
        $clone = $this->dispatch(new DuplicateDocument($bill));

        $message = trans('messages.success.duplicated', ['type' => trans_choice('general.bills', 1)]);

        flash($message)->success();

        return redirect()->route('bills.edit', $clone->id);
    }

    /**
     * Import the specified resource.
     *
     * @param  ImportRequest  $request
     *
     * @return Response
     */
    public function import(ImportRequest $request)
    {
        $response = $this->importExcel(new Import, $request, trans_choice('general.bills', 2));

        if ($response['success']) {
            $response['redirect'] = route('bills.index');

            flash($response['message'])->success();
        } else {
            $response['redirect'] = route('import.create', ['purchases', 'bills']);

            flash($response['message'])->error()->important();
        }

        return response()->json($response);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  Document $bill
     *
     * @return Response
     */
    public function edit(Document $bill)
    {
        return view('purchases.bills.edit', compact('bill'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Document $bill
     * @param  Request  $request
     *
     * @return Response
     */
    public function update(Document $bill, Request $request)
    {
        $response = $this->ajaxDispatch(new UpdateDocument($bill, $request));

        if ($response['success']) {
            $response['redirect'] = route('bills.show', $response['data']->id);

            $message = trans('messages.success.updated', ['type' => trans_choice('general.bills', 1)]);

            flash($message)->success();
        } else {
            $response['redirect'] = route('bills.edit', $bill->id);

            $message = $response['message'];

            flash($message)->error()->important();
        }

        return response()->json($response);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  $bill
     *
     * @return Response
     */
    public function destroy(Document $bill)
    {
        $response = $this->ajaxDispatch(new DeleteDocument($bill));

        $response['redirect'] = route('bills.index');

        if ($response['success']) {
            $message = trans('messages.success.deleted', ['type' => trans_choice('general.bills', 1)]);

            flash($message)->success();
        } else {
            $message = $response['message'];

            flash($message)->error()->important();
        }

        return response()->json($response);
    }

    /**
     * Export the specified resource.
     *
     * @return Response
     */
    public function export()
    {
        return $this->exportExcel(new Export, trans_choice('general.bills', 2));
    }

    /**
     * Mark the bill as received.
     *
     * @param  Document $bill
     *
     * @return Response
     */
    public function markReceived(Document $bill)
    {
        event(new \App\Events\Document\DocumentReceived($bill));

        $message = trans('documents.messages.marked_received', ['type' => trans_choice('general.bills', 1)]);

        flash($message)->success();

        return redirect()->back();
    }

    /**
     * Mark the bill as cancelled.
     *
     * @param  Document $bill
     *
     * @return Response
     */
    public function markCancelled(Document $bill)
    {
        event(new \App\Events\Document\DocumentCancelled($bill));

        $message = trans('documents.messages.marked_cancelled', ['type' => trans_choice('general.bills', 1)]);

        flash($message)->success();

        return redirect()->back();
    }

    /**
     * Restore the bill.
     *
     * @param  Document $bill
     *
     * @return Response
     */
    public function restoreBill(Document $bill)
    {
        event(new \App\Events\Document\DocumentRestored($bill));

        $message = trans('documents.messages.restored', ['type' => trans_choice('general.bills', 1)]);

        flash($message)->success();

        return redirect()->back();
    }

    /**
     * Print the bill.
     *
     * @param  Document $bill
     *
     * @return Response
     */
    public function printBill(Document $bill)
    {
        $bill = $this->prepareBill($bill);

        $view = view($bill->template_path, compact('bill'));

        return mb_convert_encoding($view, 'HTML-ENTITIES', 'UTF-8');
    }

    /**
     * Download the PDF file of bill.
     *
     * @param  Document $bill
     *
     * @return Response
     */
    public function pdfBill(Document $bill)
    {
        $bill = $this->prepareBill($bill);

        $currency_style = true;

        $view = view($bill->template_path, compact('bill', 'currency_style'))->render();
        $html = mb_convert_encoding($view, 'HTML-ENTITIES', 'UTF-8');

        $pdf = app('dompdf.wrapper');
        $pdf->loadHTML($html);

        $file_name = $this->getDocumentFileName($bill);

        return $pdf->download($file_name);
    }

    /**
     * Download the PDF file of bill with all attachments.
     *
     * @param  Document $bill
     *
     * @return Response
     */
    public function pdfBillWithAttachments(Document $bill)
    {
        $bill = $this->prepareBill($bill);

        $job = new \App\Jobs\Document\ExportDocumentWithAttachments($bill);
        $pdfPath = $job->handle();

        $fileName = $this->getDocumentFileName($bill, '-with-attachments');

        return response()->download($pdfPath, $fileName)->deleteFileAfterSend(true);
    }

    /**
     * Show the form for converting a bill to recurring.
     *
     * @param Document $bill
     * @return Response
     */
    public function convertToRecurring(Document $bill)
    {
        // Clone the bill as a recurring template
        $bill->load(['items', 'totals', 'contact', 'category']);
        
        return view('purchases.bills.convert-to-recurring', compact('bill'));
    }

    /**
     * Store the recurring bill created from a one-off bill.
     *
     * @param Document $bill
     * @param Request $request
     * @return Response
     */
    public function storeRecurring(Document $bill, Request $request)
    {
        // Load the original bill's data
        $bill->load(['items', 'totals', 'contact', 'category']);
        
        // Prepare the data for the recurring bill template
        $data = $bill->toArray();
        $data['type'] = Document::BILL_RECURRING_TYPE;
        $data['issued_at'] = $request->get('recurring_started_at');
        
        // Remove ID to create a new document
        unset($data['id']);
        unset($data['created_at']);
        unset($data['updated_at']);
        unset($data['document_number']);
        
        // Add recurring settings
        $data['recurring_frequency'] = $request->get('recurring_frequency');
        $data['recurring_custom_frequency'] = $request->get('recurring_custom_frequency');
        $data['recurring_interval'] = $request->get('recurring_interval', 1);
        $data['recurring_started_at'] = $request->get('recurring_started_at');
        $data['recurring_limit'] = $request->get('recurring_limit', 'count');
        $data['recurring_limit_count'] = $request->get('recurring_limit_count', 0);
        $data['recurring_limit_date'] = $request->get('recurring_limit_date');
        $data['recurring_send_email'] = $request->get('recurring_send_email', 0);

        // Prepare items
        $items = [];
        foreach ($bill->items as $item) {
            $items[] = [
                'item_id' => $item->item_id,
                'name' => $item->name,
                'description' => $item->description,
                'quantity' => $item->quantity,
                'price' => $item->price,
                'tax_ids' => $item->taxes->pluck('tax_id')->toArray(),
                'discount' => $item->discount_rate,
                'discount_type' => $item->discount_type,
            ];
        }
        $data['items'] = $items;

        $response = $this->ajaxDispatch(new CreateDocument(request()->merge($data)));

        if ($response['success']) {
            $response['redirect'] = route('recurring-bills.show', $response['data']->id);

            $message = trans('messages.success.created', ['type' => trans_choice('general.recurring_bills', 1)]);

            flash($message)->success();
        } else {
            $response['redirect'] = route('bills.show', $bill->id);

            $message = $response['message'];

            flash($message)->error()->important();
        }

        return response()->json($response);
    }

    protected function prepareBill(Document $bill)
    {
        $paid = 0;

        foreach ($bill->transactions as $item) {
            $amount = $item->amount;

            if ($bill->currency_code != $item->currency_code) {
                $item->default_currency_code = $bill->currency_code;

                $amount = $item->getAmountConvertedFromDefault();
            }

            $paid += $amount;
        }

        $bill->paid = $paid;

        $bill->template_path = 'purchases.bills.print';

        return $bill;
    }
}
