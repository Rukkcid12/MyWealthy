@include('debt-settlements.form', ['kind' => 'receivable', 'record' => new \App\Models\CashReceipt(), 'debts' => $receivables])
