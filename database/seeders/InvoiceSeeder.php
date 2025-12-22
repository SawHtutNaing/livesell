<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use App\Models\Item;

class InvoiceSeeder extends Seeder
{
    public function run(): void
    {
        $seller = User::first();
        $item = Item::first();

        // SELL invoice
        $sellInvoice = Invoice::create([
            'invoice_number' => 'INV-1001',
            'invoice_type' => 'sell',
            'buyer_name' => 'John Doe',
            'buyer_phone' => '099999999',
            'buyer_address' => 'Yangon',
            'seller_id' => $seller->id,
            'total_price' => 150.00,
            'discount' => 10.00,
            'net_total' => 140.00,
        ]);

        InvoiceItem::create([
            'invoice_id' => $sellInvoice->id,
            'item_id' => $item->id,
            'quantity' => 20,
            'unit_id' => $item->unit_id,
        ]);

        // RETURN invoice
        $returnInvoice = Invoice::create([
            'invoice_number' => 'INV-1001-R',
            'invoice_type' => 'return',
            'original_invoice_id' => $sellInvoice->id,
            'received_date' => now(),
            'remark' => 'Damaged items',
            'lost_amount' => 20.00,
            'receiver_id' => $seller->id,
            'seller_id' => $seller->id,
            'total_price' => 30.00,
            'discount' => 0,
            'net_total' => 30.00,
        ]);

        InvoiceItem::create([
            'invoice_id' => $returnInvoice->id,
            'item_id' => $item->id,
            'quantity' => 5,
            'unit_id' => $item->unit_id,
        ]);
    }
}
