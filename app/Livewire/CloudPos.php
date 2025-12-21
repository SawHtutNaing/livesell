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
            ['id' => 1, 'name' => 'ကော်ဖီ (Coffee)', 'price' => 4500, 'qty' => 2],
            ['id' => 2, 'name' => 'ခေါက်ဆွဲ (Noodles)', 'price' => 3000, 'qty' => 1],
            ['id' => 3, 'name' => 'လိမ္မော်ရည် (Juice)', 'price' => 3500, 'qty' => 1],
        ];

        // Predefined print settings
        $this->printSettings = [
            'paperWidth' => 42,
            'storeName' => 'ကော်ဖီဆိုင်',
            'storeAddress' => 'အမှတ် ၁၂၃၊ ပင်မလမ်း',
            'storePhone' => 'ဖုန်း: ၀၉-၁၂၃-၄၅၆၇၈၉',
            'currency' => 'ကျပ်',
            'taxRate' => 0.00,
            'footerText' => 'ကျေးဇူးတင်ပါတယ်!',
            'showLogo' => true,
            'useZawgyi' => true, // Enable Zawgyi conversion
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

    // Convert Unicode to Zawgyi
    private function toZawgyi($text)
    {
        if (!$this->printSettings['useZawgyi']) {
            return $text;
        }

        // Using Rabbit Converter
        // If you installed: composer require rabbit-converter/rabbit-php
        try {
            $converter = new \Rabbit\Converter();
            return $converter->uni2zg($text);
        } catch (\Exception $e) {
            // Fallback: Use manual conversion map (simplified)
            return $this->manualUnicodeToZawgyi($text);
        }
    }

    // Fallback manual conversion (basic mapping)
    private function manualUnicodeToZawgyi($text)
    {
        // Basic Unicode to Zawgyi mapping
        $unicodeToZawgyi = [
            'ကျ' => 'က်',
            'ကြ' => 'ကြ',
            'ကွ' => 'ကွ',
            'ကျွ' => 'က်ွ',
            'င်္' => 'င္',
            'ာ' => 'ာ',
            'ိ' => 'ိ',
            'ီ' => 'ီ',
            'ု' => 'ု',
            'ူ' => 'ူ',
            'ေ' => 'ေ',
            'ဲ' => 'ဲ',
            'ံ' => 'ံ',
            '့' => '့',
            'း' => 'း',
            // Add more mappings as needed
        ];

        return strtr($text, $unicodeToZawgyi);
    }

    public function generateReceipt()
    {
        $receipt = '';

        // Header
        if ($this->printSettings['showLogo']) {
            $receipt .= $this->centerText('================================') . "\n";
        }
        $receipt .= $this->centerText($this->toZawgyi($this->printSettings['storeName'])) . "\n";
        $receipt .= $this->centerText($this->toZawgyi($this->printSettings['storeAddress'])) . "\n";
        $receipt .= $this->centerText($this->toZawgyi($this->printSettings['storePhone'])) . "\n";
        $receipt .= $this->centerText('================================') . "\n";
        $receipt .= $this->centerText($this->formatMyanmarDate(now())) . "\n\n";

        // Items header
        $receipt .= $this->formatLine($this->toZawgyi('ပစၥည္း'), $this->toZawgyi('ေစ်း')) . "\n";
        $receipt .= str_repeat('-', $this->printSettings['paperWidth']) . "\n";

        // Cart items
        foreach ($this->cart as $item) {
            $itemName = $this->toZawgyi($item['name']);
            $itemLine = "{$itemName} x{$this->toMyanmarNumber($item['qty'])}";
            $itemTotal = $this->formatMyanmarPrice($item['price'] * $item['qty']);
            $receipt .= $itemLine . "\n";
            $receipt .= $this->formatLine('', $itemTotal) . "\n";
        }

        $receipt .= str_repeat('-', $this->printSettings['paperWidth']) . "\n";

        // Totals
        $receipt .= $this->formatLine($this->toZawgyi('စုစုေပါင္း:'), $this->formatMyanmarPrice($this->subtotal)) . "\n";

        if ($this->printSettings['taxRate'] > 0) {
            $receipt .= $this->formatLine($this->toZawgyi('အခြန္') . ' (' . ($this->printSettings['taxRate'] * 100) . '%):', $this->formatMyanmarPrice($this->tax)) . "\n";
        }

        $receipt .= $this->formatLine($this->toZawgyi('ေပးရန္:'), $this->formatMyanmarPrice($this->total)) . "\n\n";

        // Footer
        $receipt .= $this->centerText($this->toZawgyi($this->printSettings['footerText'])) . "\n";
        $receipt .= $this->centerText('================================') . "\n";
        $receipt .= "\n\n\n";

        return $receipt;
    }

    public function generateTestReceipt()
    {
        $receipt = '';
        $receipt .= $this->centerText($this->toZawgyi('စမ္းသပ္ပုံႏွိပ္ျခင္း')) . "\n";
        $receipt .= $this->centerText('================================') . "\n";
        $receipt .= $this->centerText($this->toZawgyi($this->printSettings['storeName'])) . "\n\n";

        $receipt .= $this->toZawgyi("ပုံစံခ်ိန္ညႇိမႈမ်ား:\n");
        $receipt .= $this->toZawgyi("စကၠဴအက်ယ္: {$this->printSettings['paperWidth']} chars\n");
        $receipt .= $this->toZawgyi("ေငြေၾကး: {$this->printSettings['currency']}\n");
        $receipt .= $this->toZawgyi("ဘာသာစကား: Zawgyi\n\n");

        $receipt .= $this->formatLine($this->toZawgyi('ဘယ္ဘက္'), $this->toZawgyi('ညာဘက္')) . "\n";
        $receipt .= str_repeat('-', $this->printSettings['paperWidth']) . "\n";
        $receipt .= $this->centerText($this->toZawgyi('အလယ္ခ်ိန္ညႇိ')) . "\n\n";

        $receipt .= $this->toZawgyi("ျမန္မာဂဏန္းစမ္းသပ္:\n");
        $receipt .= "၀၁၂၃၄၅၆၇၈၉\n\n";

        $receipt .= $this->toZawgyi("ျမန္မာစာလုံးစမ္းသပ္:\n");
        $receipt .= $this->toZawgyi("က ခ ဂ ဃ င စ ဆ ဇ ဈ ည\n");
        $receipt .= $this->toZawgyi("ေက်းဇူးတင္ပါတယ္\n\n");

        $receipt .= $this->centerText($this->toZawgyi($this->printSettings['footerText'])) . "\n";
        $receipt .= "\n\n\n";

        return $receipt;
    }

    private function formatLine($left, $right)
    {
        $width = $this->printSettings['paperWidth'];
        $leftStr = (string) $left;
        $rightStr = (string) $right;

        // For Zawgyi, use simple string length
        $spaces = $width - mb_strlen($leftStr, 'UTF-8') - mb_strlen($rightStr, 'UTF-8');
        return $leftStr . str_repeat(' ', max(1, $spaces)) . $rightStr;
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
        return $myanmarNumber . ' ' . $this->toZawgyi($this->printSettings['currency']);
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
