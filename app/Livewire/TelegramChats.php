<?php

namespace App\Livewire;

use App\Models\TelegramBot;
use App\Models\TelegramCustomer;
use App\Models\TelegramMessage;
use App\Support\Permissions;
use App\Support\Telegram\StaffReply;
use App\Support\Telegram\TelegramError;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Every conversation with the shop's bot. Staff can take over one customer ("Staff answers"):
 * the bot then stays quiet for that customer and staff write (text or photo) until they hand
 * the customer back to the bot. Refreshes every 10 seconds (no websockets, light on the server).
 */
#[Layout('layouts.app')]
class TelegramChats extends Component
{
    use WithFileUploads;

    public string $search = '';

    #[Url(as: 'c')]
    public ?int $selectedId = null;

    public int $limit = 50;

    public string $reply = '';
    public $photo = null;

    public function mount(): void
    {
        Permissions::authorize('telegram_chats.list');
    }

    public function select(int $id): void
    {
        $this->selectedId = TelegramCustomer::whereKey($id)->exists() ? $id : null;
        $this->limit = 50;
        $this->reset(['reply', 'photo']);
        $this->resetErrorBag();
    }

    public function back(): void
    {
        $this->selectedId = null;
    }

    public function loadOlder(): void
    {
        $this->limit += 50;
    }

    /** Bot answers ↔ staff answer, for the open customer. */
    public function toggleMode(): void
    {
        Permissions::authorize('telegram_chats.create');
        $customer = TelegramCustomer::findOrFail($this->selectedId);
        $toStaff = ! $customer->staffAnswers();

        $customer->forceFill(['mode' => $toStaff ? 'staff' : 'bot', 'mode_changed_by' => auth()->id(), 'mode_changed_at' => now()])->save();
        TelegramMessage::create([
            'telegram_customer_id' => $customer->id,
            'direction' => 'sys',
            'sender' => 'staff',
            'user_id' => auth()->id(),
            'type' => 'text',
            'text' => $toStaff ? 'staff' : 'bot',
        ]);
        $this->reset(['reply', 'photo']);
    }

    public function send(): void
    {
        Permissions::authorize('telegram_chats.create');
        $customer = TelegramCustomer::findOrFail($this->selectedId);
        if (! $customer->staffAnswers()) {
            $this->addError('reply', __('Press "Staff answers" first, so the bot stops answering this customer.'));
            return;
        }

        $this->validate([
            'reply' => ['nullable', 'string', 'max:4000'],
            'photo' => ['nullable', 'image', 'max:8192'],
        ], [], ['reply' => __('Message'), 'photo' => __('Photo')]);
        if (trim($this->reply) === '' && ! $this->photo) {
            $this->addError('reply', __('Write a message or choose a photo.'));
            return;
        }
        if (! TelegramBot::current()->isConnected()) {
            $this->addError('reply', __('The bot is not connected.'));
            return;
        }

        try {
            StaffReply::send($customer, $this->reply, $this->photo ? $this->photo->get() : null);
        } catch (TelegramError $e) {
            $this->addError('reply', $e->isBlocked()
                ? __('This customer blocked the bot, so the message could not be sent.')
                : __('Telegram did not send it: :error', ['error' => $e->getMessage()]));
            return;
        }

        $this->reset(['reply', 'photo']);
    }

    public function render()
    {
        $customers = TelegramCustomer::query()
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('first_name', 'like', '%' . trim($this->search) . '%')
                ->orWhere('last_name', 'like', '%' . trim($this->search) . '%')
                ->orWhere('username', 'like', '%' . trim($this->search) . '%')))
            ->orderByDesc('last_message_at')
            ->limit(100)
            ->get();

        $selected = $this->selectedId ? TelegramCustomer::find($this->selectedId) : null;
        $messages = collect();
        $hasOlder = false;
        if ($selected) {
            if ($selected->unread_count > 0) {
                $selected->forceFill(['unread_count' => 0])->save();
            }
            $total = $selected->messages()->count();
            $messages = $selected->messages()->with('user')->orderByDesc('id')->limit($this->limit)->get()->reverse()->values();
            $hasOlder = $total > $this->limit;
        }

        return view('livewire.telegram-chats', [
            'customers' => $customers,
            'selected' => $selected,
            'messages' => $messages,
            'hasOlder' => $hasOlder,
            'bot' => TelegramBot::current(),
            'canReply' => Permissions::allows(auth()->user(), 'telegram_chats.create'),
        ]);
    }
}
