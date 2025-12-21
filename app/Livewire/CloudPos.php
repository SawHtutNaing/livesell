<?php

namespace App\Livewire;

use Livewire\Component;

class CloudPos extends Component
{
    public $cart = [];
    public $printSettings = [];
    public $connected = false;
    public $printStatus = '';

    public function mount()
    {
        // Sample cart data
        $this->cart = [
            ['id' => 1, 'name' => 'Cappuccino', 'price' => 4.50, 'qty' => 2],
            ['id' => 2, 'name' => 'Croissant', 'price' => 3.00, 'qty' => 1],
            ['id' => 3, 'name' => 'Orange Juice', 'price' => 3.50, 'qty' => 1],
        ];

        // Predefined print settings (from your other app)
        $this->printSettings = [
            'paperWidth' => 48,
             'storeName' => 'ကော်ဖီဆိုင်',
    'storeAddress' => 'လမ်းမကြီး ၁၂၃',
            'storePhone' => 'Tel: (555) 123-4567',
            'currency' => '$',
            'taxRate' => 0.10,
         'footerText' => 'လာရောက်အားပေးမှုအတွက် ကျေးဇူးတင်ပါသည်',

            'showLogo' => true,
        ];
    }

    public function getSubtotalProperty()
    {
        return collect($this->cart)->sum(function ($item) {
            return $item['price'] * $item['qty'];
        });
    }

    public function getTaxProperty()
    {
        return $this->subtotal * $this->printSettings['taxRate'];
    }

    public function getTotalProperty()
    {
        return $this->subtotal + $this->tax;
    }

    public function generateReceipt()
    {
        $receipt = '';

        // Header
        if ($this->printSettings['showLogo']) {
            $receipt .= $this->centerText('================================') . "\n";
        }
        $receipt .= $this->centerText($this->printSettings['storeName']) . "\n";
        $receipt .= $this->centerText($this->printSettings['storeAddress']) . "\n";
        $receipt .= $this->centerText($this->printSettings['storePhone']) . "\n";
        $receipt .= $this->centerText('================================') . "\n";
        $receipt .= $this->centerText(now()->format('Y-m-d H:i:s')) . "\n\n";

        // Items header
        $receipt .= $this->formatLine('Item', 'Price') . "\n";
        $receipt .= str_repeat('-', $this->printSettings['paperWidth']) . "\n";

        // Cart items
        foreach ($this->cart as $item) {
            $itemLine = "{$item['name']} x{$item['qty']}";
            $itemTotal = number_format($item['price'] * $item['qty'], 2);
            $receipt .= $this->formatLine($itemLine, $this->printSettings['currency'] . $itemTotal) . "\n";
        }

        $receipt .= str_repeat('-', $this->printSettings['paperWidth']) . "\n";

        // Totals
        $receipt .= $this->formatLine('Subtotal:', $this->printSettings['currency'] . number_format($this->subtotal, 2)) . "\n";
        $receipt .= $this->formatLine('Tax (10%):', $this->printSettings['currency'] . number_format($this->tax, 2)) . "\n";
        $receipt .= $this->formatLine('TOTAL:', $this->printSettings['currency'] . number_format($this->total, 2)) . "\n\n";

        // Footer
        $receipt .= $this->centerText($this->printSettings['footerText']) . "\n";
        $receipt .= $this->centerText('================================') . "\n";
        $receipt .= "\n\n\n";

        return $receipt;
    }

    public function generateTestReceipt()
    {
        $receipt = '';
        $receipt .= $this->centerText('TEST PRINT') . "\n";
        $receipt .= $this->centerText('================================') . "\n";
        $receipt .= $this->centerText($this->printSettings['storeName']) . "\n\n";
        $receipt .= "Format Settings:\n";
        $receipt .= "Paper Width: {$this->printSettings['paperWidth']} chars\n";
        $receipt .= "Currency: {$this->printSettings['currency']}\n";
        $receipt .= "Tax Rate: " . ($this->printSettings['taxRate'] * 100) . "%\n\n";
        $receipt .= $this->formatLine('Left Align', 'Right Align') . "\n";
        $receipt .= str_repeat('-', $this->printSettings['paperWidth']) . "\n";
        $receipt .= $this->centerText('Center Aligned Text') . "\n\n";
        $receipt .= "Character Test:\n";
        $receipt .= "0123456789 ABCDEFGHIJKLMNOPQRSTUVWXYZ\n";
        $receipt .= "abcdefghijklmnopqrstuvwxyz\n";
        $receipt .= "!@#$%^&*()_+-=[]{}|;:,.<>?\n\n";
        $receipt .= $this->centerText($this->printSettings['footerText']) . "\n";
        $receipt .= "\n\n\n";

        return $receipt;
    }

    private function formatLine($left, $right)
    {
        $width = $this->printSettings['paperWidth'];
        $leftStr = (string) $left;
        $rightStr = (string) $right;
        $spaces = $width - strlen($leftStr) - strlen($rightStr);
        return $leftStr . str_repeat(' ', max(0, $spaces)) . $rightStr;
    }

    private function centerText($text)
    {
        $width = $this->printSettings['paperWidth'];
        $padding = floor(($width - strlen($text)) / 2);
        return str_repeat(' ', max(0, $padding)) . $text;
    }

    public function render()
    {
        return view('livewire.cloud-pos')

        ;
    }
}
