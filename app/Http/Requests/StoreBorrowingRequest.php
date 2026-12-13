<?php

namespace App\Http\Requests;

use App\Services\BorrowingService;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Throwable;

class StoreBorrowingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pickup_date' => ['required', 'date', 'after_or_equal:today'],
            'return_date' => [
                'required',
                'date',
                'after_or_equal:pickup_date',
                function (string $attribute, mixed $value, \Closure $fail) {
                    try {
                        $pickup = Carbon::parse((string) $this->input('pickup_date'));
                        $return = Carbon::parse((string) $value);
                    } catch (Throwable) {
                        return; // the base 'date' rules report the problem
                    }

                    if ($pickup->diffInDays($return, true) + 1 > BorrowingService::MAX_LOAN_DAYS) {
                        $fail('Items can be borrowed for at most '.BorrowingService::MAX_LOAN_DAYS.' days at a time.');
                    }
                },
            ],
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'pickup_date' => 'pickup date',
            'return_date' => 'return date',
        ];
    }
}
