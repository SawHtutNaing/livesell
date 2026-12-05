<?php

namespace App\Support;

use App\Models\Invoice;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

class InvoiceReceipt
{
    public static function data(Invoice $invoice): array
    {
        $invoice->loadMissing(['seller', 'items.item', 'items.unit', 'delivery', 'shop', 'township', 'paymentType', 'originalInvoice']);
        $settings = Setting::firstOrCreate([]);

        return [
            'invoice_number' => $invoice->invoice_number,
            'invoice_type' => ucfirst($invoice->invoice_type),
            'buyer_name' => $invoice->buyer_name,
            'buyer_phone' => $invoice->buyer_phone ?? 'N/A',
            'seller' => $invoice->seller?->name ?? '',
            'buyer_address' => $invoice->buyer_address,

            'date' => $invoice->created_at->format('d M Y, h:i A'),
            'items' => $invoice->items->map(function ($item) {

                return [
                    'name' => $item->item?->name ?? __('Deleted item'),
                    'unit' => $item->unit->name ?? null,
                    'qty' => $item->quantity,
                    'price' => $item->each_price, // Use invoice item's each_price
                    'total' => $item->quantity * $item->each_price,
                ];
            })->toArray(),
            'subtotal' => $invoice->total_price,
            'discount' => $invoice->discount ?? 0,
            'tax' => $invoice->tax_amount ?? 0,
            'total' => $invoice->net_total,
            'remark' => $invoice->remark ?? '',
            'currency' => $settings->currency ?? 'MMK', // Add currency to invoiceData
            'delivery_name' => $invoice->delivery->name ?? null, // Add delivery name
            'delivery_cost' => $invoice->delivery_cost ?? 0, // Add delivery cost
            'shop_name' => $invoice->shop->name ?? null,
            'shop_phone' => $invoice->shop->phone ?? null,
            'shop_address' => $invoice->shop->address ?? null,
            'shop_title' => $settings->shop_name_title_one,
            'shop_description' => $invoice->shop->description ?? null,
            'shop_thankyou_text' => $invoice->shop->thankyou_text ?? null, // Added this line
            'township_name' => $invoice->township->name ?? null,
            'payment_type' => $invoice->paymentType->name ?? null,
            'is_refund' => $invoice->invoice_type === 'return',
            'original_invoice_number' => $invoice->originalInvoice->invoice_number ?? null,
            // Same-origin URL, so the receipt canvas can draw it and still be exported/printed
            'logo_url' => $settings->logo ? Storage::url($settings->logo) : null,
            'logo_print_mode' => $settings->logo_print_mode ?: 'bold',
            'logo_size' => $settings->logo_size ?: 'medium',
            // Lines the shop chose to show or hide (Settings > Receipt)
            'show' => $settings->receiptFields(),
            // Credit sale: what is paid so far and still owed
            'paid_amount' => (float) $invoice->paid_amount,
            'balance' => $invoice->balance(),
            'due_date' => $invoice->due_date?->format('d M Y'),
            // Loyalty points on this invoice, and the customer's balance right after it
            'points_earned' => (int) $invoice->points_earned,
            'points_used' => (int) $invoice->points_used,
            'points_balance' => $invoice->pointLogs()->whereIn('type', ['earn', 'redeem'])->latest('id')->value('balance_after'),
        ];
    }
}
