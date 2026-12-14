<?php

namespace Botble\TrevoraChatbot\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Base\Supports\Breadcrumb;
use Botble\TrevoraChatbot\Services\KnowledgeTransferService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class KnowledgeTransferController extends BaseController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/trevora-chatbot::chatbot.name'), route('trevora-chatbot.index'))
            ->add(trans('plugins/trevora-chatbot::chatbot.transfer'), route('trevora-chatbot.transfer.import'));
    }

    public function export(Request $request, KnowledgeTransferService $transfer): Response
    {
        $format = strtolower((string) $request->input('format', 'json'));

        if (! in_array($format, KnowledgeTransferService::FORMATS, true)) {
            $format = 'json';
        }

        $export = $transfer->export($format);

        return response($export['content'], 200, [
            'Content-Type' => $export['mime'],
            'Content-Disposition' => 'attachment; filename="' . $export['filename'] . '"',
        ]);
    }

    public function importForm(): View
    {
        $this->pageTitle(trans('plugins/trevora-chatbot::chatbot.transfer_import'));

        return view('plugins/trevora-chatbot::transfer.import');
    }

    public function import(Request $request, KnowledgeTransferService $transfer): BaseHttpResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120'],
            'format' => ['nullable', 'string', 'in:json,csv,txt'],
        ]);

        $file = $request->file('file');
        $format = strtolower((string) $request->input('format', ''));

        if ($format === '') {
            $format = strtolower((string) $file->getClientOriginalExtension());
        }

        if (! in_array($format, KnowledgeTransferService::FORMATS, true)) {
            return $this->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/trevora-chatbot::chatbot.transfer_bad_format'));
        }

        $content = (string) file_get_contents($file->getRealPath());
        $result = $transfer->import($content, $format);

        return $this->httpResponse()
            ->setPreviousUrl(route('trevora-chatbot.index'))
            ->setMessage(trans('plugins/trevora-chatbot::chatbot.transfer_done', [
                'created' => $result['created'],
                'updated' => $result['updated'],
                'skipped' => $result['skipped'],
            ]));
    }
}
