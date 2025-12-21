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
            ['id' => 1, 'name' => 'ကော်ဖီ (Cappuccino)', 'price' => 4500, 'qty' => 2],
            ['id' => 2, 'name' => 'ခေါက်ဆွဲ (Noodles)', 'price' => 3000, 'qty' => 1],
            ['id' => 3, 'name' => 'လိမ္မော်ရည် (Orange Juice)', 'price' => 3500, 'qty' => 1],
        ];

        // Predefined print settings (from your other app)
        $this->printSettings = [
            'paperWidth' => 32, // Myanmar text takes more space
            'storeName' => 'ကော်ဖီဆိုင်', // Coffee Shop
            'storeAddress' => 'အမှတ် ၁၂၃၊ ပင်မလမ်း', // 123 Main Street
            'storePhone' => 'ဖုန်း: ၀၉-၁၂၃-၄၅၆၇၈၉', // Tel: 09-123-456789
            'currency' => 'ကျပ်', // Kyat
            'taxRate' => 0.00, // No tax or 5% if needed
            'footerText' => 'ကျေးဇူးတင်ပါတယ်!', // Thank you!
            'showLogo' => true,
            'language' => 'myanmar', // or 'english' or 'both'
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
        $receipt .= $this->formatLine('ပစ္စည်း', 'စျေး') . "\n"; // Item, Price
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
        $receipt .= $this->centerText('စမ်းသပ်ပုံနှိပ်ခြင်း') . "\n"; // TEST PRINT
        $receipt .= $this->centerText('================================') . "\n";
        $receipt .= $this->centerText($this->printSettings['storeName']) . "\n\n";

        $receipt .= "ပုံစံချိန်ညှိမှုများ:\n"; // Format Settings
        $receipt .= "စက္ကူအကျယ်: {$this->printSettings['paperWidth']} chars\n";
        $receipt .= "ငွေကြေး: {$this->printSettings['currency']}\n";
        $receipt .= "ဘာသာစကား: Myanmar Unicode\n\n";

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

    private function formatLine($left, $right)
    {
        $width = $this->printSettings['paperWidth'];

        // For Myanmar text, calculate display width more accurately
        $leftLength = mb_strlen($left, 'UTF-8');
        $rightLength = mb_strlen($right, 'UTF-8');

        // Adjust for Myanmar characters (they often take more visual space)
        $leftVisual = $this->getMyanmarVisualLength($left);
        $rightVisual = $this->getMyanmarVisualLength($right);

        $spaces = $width - $leftVisual - $rightVisual;
        return $left . str_repeat(' ', max(1, $spaces)) . $right;
    }

    private function centerText($text)
    {
        $width = $this->printSettings['paperWidth'];
        $visualLength = $this->getMyanmarVisualLength($text);
        $padding = floor(($width - $visualLength) / 2);
        return str_repeat(' ', max(0, $padding)) . $text;
    }

    private function getMyanmarVisualLength($text)
    {
        // Myanmar combining characters don't take extra space
        // This is approximate - adjust based on your printer
        $length = mb_strlen($text, 'UTF-8');

        // Count combining marks (they don't add width)
        $combiningMarks = preg_match_all('/[\x{102B}-\x{103E}]/u', $text);

        return $length - ($combiningMarks ?: 0);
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
        // Format: 2024-12-21 14:30:25
        $dateStr = $date->format('Y-m-d H:i:s');
        return $this->toMyanmarNumber($dateStr);
    }

    public function render()
    {
        return view('livewire.cloud-pos');
    }
}
