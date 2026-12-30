<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGiftRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        if ($this->routeIs('gifts.reply.store') && $this->route('gift')) {
            $this->merge([
                'person_id' => $this->route('gift')->person_id,
                'direction' => 'given',
                'reply_to_gift_id' => $this->route('gift')->id,
            ]);
        }
    }

    public function rules(): array
    {
        $ownerId = $this->routeIs('gifts.reply.store')
            ? $this->user()?->id
            : ($this->route('gift')?->user_id ?? $this->user()?->id);
        $currentExpenseId = $this->route('gift')?->expense_id;
        $giving = $this->input('direction') === 'given';
        $action = $this->input('expense_action', 'none');

        return [
            'person_id'   => ['required', 'exists:people,id'],
            'direction'        => ['required', 'in:received,given'],
            'gift_type'        => ['nullable', 'in:cash,item,service'], // ✅
            'gift_date'        => ['nullable', 'date'],
            'event'            => ['nullable', 'string', 'max:191'],
            'note'             => ['nullable', 'string'],
            'estimated_value'  => ['nullable', 'integer', 'min:0'],
            'reply_to_gift_id' => ['nullable', 'integer', 'exists:gifts,id'],
            'expense_action' => ['nullable', 'in:none,link,create'],
            'expense_id' => [
                Rule::requiredIf($giving && $action === 'link'), 'nullable', 'integer',
                Rule::prohibitedIf(! $giving || $action !== 'link'),
                Rule::exists('expenses', 'id')->where('user_id', $ownerId)
                    ->where(fn ($query) => $query->whereNull('deleted_at')
                        ->when($currentExpenseId, fn ($q) => $q->orWhere('id', $currentExpenseId))),
            ],
            'new_expense_opening_balance_id' => [
                Rule::requiredIf($giving && $action === 'create'), 'nullable', 'integer',
                Rule::exists('opening_balances', 'id')->where('user_id', $this->user()?->id),
            ],
            'new_expense_type_id' => [
                Rule::requiredIf($giving && $action === 'create'), 'nullable', 'integer', 'exists:expense_types,id',
            ],
            'new_expense_amount' => [Rule::requiredIf($giving && $action === 'create'), 'nullable', 'numeric', 'gt:0'],
            'new_expense_date' => [Rule::requiredIf($giving && $action === 'create'), 'nullable', 'date_format:Y-m-d'],
            'new_expense_description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
