<?php

namespace App\Http\Requests\Admin;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Validation\Rule;

class RecordBalanceRequest extends AdminRequest
{
    public function rules(): array
    {
        $booking = Booking::query()->where('code', $this->route('code'))->first();

        return [
            'method' => ['required', Rule::in(array_keys(collect(Payment::METHODS)->except('midtrans')->all()))],
            'amount' => ['required', 'integer', 'min:1', 'max:'.max(1, $booking?->balanceDue() ?? 1)],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'method.required' => 'Pilih metode pembayaran.',
            'amount.max' => 'Nominal melebihi sisa tagihan.',
            'amount.required' => 'Isi nominal yang dibayar.',
        ];
    }
}
