@extends(BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ trans('plugins/trevora-chatbot::chatbot.transfer_import') }}</h3>
                </div>
                <div class="card-body">
                    <p class="text-secondary">{{ trans('plugins/trevora-chatbot::chatbot.transfer_import_help') }}</p>

                    <form method="POST" action="{{ route('trevora-chatbot.transfer.import.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="transfer-file">{{ trans('plugins/trevora-chatbot::chatbot.transfer_file') }}</label>
                            <input type="file" id="transfer-file" name="file" class="form-control" accept=".json,.csv,.txt" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="transfer-format">{{ trans('plugins/trevora-chatbot::chatbot.transfer_format') }}</label>
                            <select id="transfer-format" name="format" class="form-select">
                                <option value="">Auto (from file extension)</option>
                                <option value="json">JSON</option>
                                <option value="csv">CSV</option>
                                <option value="txt">TXT</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">{{ trans('plugins/trevora-chatbot::chatbot.transfer_import_button') }}</button>
                        <a href="{{ route('trevora-chatbot.index') }}" class="btn btn-outline-secondary">{{ trans('core/base::forms.cancel') }}</a>
                    </form>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header">
                    <h3 class="card-title">{{ trans('plugins/trevora-chatbot::chatbot.transfer_export') }}</h3>
                </div>
                <div class="card-body">
                    <p class="text-secondary">{{ trans('plugins/trevora-chatbot::chatbot.transfer_export_help') }}</p>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-outline-primary" href="{{ route('trevora-chatbot.transfer.export', ['format' => 'json']) }}">JSON</a>
                        <a class="btn btn-outline-primary" href="{{ route('trevora-chatbot.transfer.export', ['format' => 'csv']) }}">CSV</a>
                        <a class="btn btn-outline-primary" href="{{ route('trevora-chatbot.transfer.export', ['format' => 'txt']) }}">TXT</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
