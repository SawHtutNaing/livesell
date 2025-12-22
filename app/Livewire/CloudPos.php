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
        // Sample cart data with Myanmar text
        $this->cart = [
            ['id' => 1, 'name' => 'ကော်ဖီ', 'price' => 4500, 'qty' => 2],
            ['id' => 2, 'name' => 'ခေါက်ဆွဲ', 'price' => 3000, 'qty' => 1],
            ['id' => 3, 'name' => 'လိမ္မော်ရည်', 'price' => 3500, 'qty' => 1],
        ];

        // Predefined print settings
        $this->printSettings = [
            'paperWidth' => 32, // Characters (adjust for your printer)
            'storeName' => 'ကော်ဖီဆိုင်',
            'storeAddress' => 'အမှတ် ၁၂၃၊ ပင်မလမ်း',
            'storePhone' => 'ဖုန်း: ၀၉-၁၂၃-၄၅၆၇၈၉',
            'currency' => 'ကျပ်',
            'taxRate' => 0.00,
            'footerText' => 'ကျေးဇူးတင်ပါတယ်!',
            'showLogo' => true,
            'encoding' => 'zawgyi', // 'unicode' or 'zawgyi'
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
        $receipt .= $this->centerText($this->formatMyanmarDate(now())) . "\n\n";

        // Items header
        $receipt .= $this->formatLine('ပစ္စည်း', 'စျေး') . "\n";
        $receipt .= str_repeat('-', $this->printSettings['paperWidth']) . "\n";

        // Cart items
        foreach ($this->cart as $item) {
            $itemLine = "{$item['name']} x{$this->toMyanmarNumber($item['qty'])}";
            $itemTotal = $this->formatMyanmarPrice($item['price'] * $item['qty']);
            $receipt .= $itemLine . "\n";
            $receipt .= $this->formatLine('', $itemTotal) . "\n";
        }

        $receipt .= str_repeat('-', $this->printSettings['paperWidth']) . "\n";

        // Totals
        $receipt .= $this->formatLine('စုစုပေါင်း:', $this->formatMyanmarPrice($this->subtotal)) . "\n";

        if ($this->printSettings['taxRate'] > 0) {
            $receipt .= $this->formatLine('အခွန် (' . ($this->printSettings['taxRate'] * 100) . '%):', $this->formatMyanmarPrice($this->tax)) . "\n";
        }

        $receipt .= $this->formatLine('ပေးရန်:', $this->formatMyanmarPrice($this->total)) . "\n\n";

        // Footer
        $receipt .= $this->centerText($this->printSettings['footerText']) . "\n";
        $receipt .= $this->centerText('================================') . "\n";
        $receipt .= "\n\n\n";

        return $receipt;
    }

    public function generateTestReceipt()
    {
        $receipt = '';
        $receipt .= $this->centerText('စမ်းသပ်ပုံနှိပ်ခြင်း') . "\n";
        $receipt .= $this->centerText('================================') . "\n";
        $receipt .= $this->centerText($this->printSettings['storeName']) . "\n\n";

        $receipt .= "ပုံစံချိန်ညှိမှုများ:\n";
        $receipt .= "စက္ကူအကျယ်: {$this->printSettings['paperWidth']} chars\n";
        $receipt .= "ငွေကြေး: {$this->printSettings['currency']}\n";
        $receipt .= "ဘာသာစကား: " . ($this->printSettings['encoding'] === 'unicode' ? 'Unicode' : 'Zawgyi') . "\n\n";

        $receipt .= $this->formatLine('ဘယ်ဘက်', 'ညာဘက်') . "\n";
        $receipt .= str_repeat('-', $this->printSettings['paperWidth']) . "\n";
        $receipt .= $this->centerText('အလယ်ချိန်ညှိ') . "\n\n";

        $receipt .= "မြန်မာဂဏန်းစမ်းသပ်:\n";
        $receipt .= "၀၁၂၃၄၅၆၇၈၉\n\n";

        $receipt .= "မြန်မာစာလုံးစမ်းသပ်:\n";
        $receipt .= "က ခ ဂ ဃ င စ ဆ ဇ ဈ ည\n";
        $receipt .= "ကျေးဇူးတင်ပါတယ်\n\n";

        $receipt .= $this->centerText($this->printSettings['footerText']) . "\n";
        $receipt .= "\n\n\n";

        return $receipt;
    }

    public function generateReceiptHtml()
{
    $items = collect($this->cart)->map(function ($item) {
        return [
            'name' => $item['name'],
            'qty' => $item['qty'],
            'total' => $item['price'] * $item['qty'],
        ];
    })->toArray();

    return view('receipts.simple-receipt', [
        'storeName' => $this->printSettings['storeName'],
        'storeAddress' => $this->printSettings['storeAddress'],
        'storePhone' => $this->printSettings['storePhone'],
        'date' => now()->format('Y-m-d H:i:s'),
        'items' => $items,
        'currency' => $this->printSettings['currency'],
        'subtotal' => $this->subtotal,
        'total' => $this->total,
        'footerText' => $this->printSettings['footerText'],
    ])->render();
}

    private function formatLine($left, $right)
    {
        $width = $this->printSettings['paperWidth'];

        // Simple approach for Myanmar text
        $leftLength = mb_strlen($left, 'UTF-8');
        $rightLength = mb_strlen($right, 'UTF-8');

        $spaces = $width - $leftLength - $rightLength;
        return $left . str_repeat(' ', max(1, $spaces)) . $right;
    }

    private function centerText($text)
    {
        $width = $this->printSettings['paperWidth'];
        $textLength = mb_strlen($text, 'UTF-8');
        $padding = floor(($width - $textLength) / 2);
        return str_repeat(' ', max(0, $padding)) . $text;
    }

    private function toMyanmarNumber($number)
    {
        $englishDigits = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $myanmarDigits = ['၀', '၁', '၂', '၃', '၄', '၅', '၆', '၇', '၈', '၉'];

        return str_replace($englishDigits, $myanmarDigits, (string)$number);
    }

    private function formatMyanmarPrice($amount)
    {
        $formatted = number_format($amount, 0);
        $myanmarNumber = $this->toMyanmarNumber($formatted);
        return $myanmarNumber . ' ' . $this->printSettings['currency'];
    }

    private function formatMyanmarDate($date)
    {
        $dateStr = $date->format('Y-m-d H:i:s');
        return $this->toMyanmarNumber($dateStr);
    }

    public function render()
    {
        return view('livewire.cloud-pos');
    }
}
