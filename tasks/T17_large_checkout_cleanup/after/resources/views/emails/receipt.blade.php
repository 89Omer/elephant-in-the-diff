@component('mail::message')
# {{ __('checkout.receipt_heading') }}

{{ __('checkout.receipt_intro', ['plan' => $receipt->planName]) }}

@component('mail::table')
| | |
|:--|--:|
| {{ $receipt->planName }} | £{{ number_format($receipt->listPricePence / 100, 2) }} |
@if ($receipt->couponCode)
| {{ __('checkout.receipt_discount', ['code' => $receipt->couponCode]) }} | -£{{ number_format($receipt->discountPence() / 100, 2) }} |
@endif
| **{{ __('checkout.receipt_total') }}** | **£{{ number_format($receipt->paidPence / 100, 2) }}** |
@endcomponent

{{ __('checkout.receipt_number', ['number' => $receipt->number]) }}
@endcomponent
