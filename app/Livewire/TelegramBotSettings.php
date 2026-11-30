<?php

namespace App\Livewire;

use App\Models\TelegramBot;
use App\Support\ItemSizes;
use App\Support\Features;
use App\Support\Permissions;
use App\Support\Telegram\BotSetup;
use App\Support\Telegram\TelegramError;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

/** The shop's own Telegram bot: how to make one, connect it, test it, and what it shows customers. */
#[Layout('layouts.app')]
class TelegramBotSettings extends Component
{
    public string $token = '';

    public string $price_level = 'retail';
    public bool $show_quantity = false;
    public string $welcome_text = '';
    public string $contact_phone = '';
    public string $contact_text = '';
    public bool $ai_enabled = false;

    public function mount(): void
    {
        Permissions::authorize('telegram_bot.list');
        $bot = TelegramBot::current();
        $this->price_level = $bot->price_level ?: 'retail';
        $this->show_quantity = (bool) $bot->show_quantity;
        $this->welcome_text = (string) $bot->welcome_text;
        $this->contact_phone = (string) $bot->contact_phone;
        $this->contact_text = (string) $bot->contact_text;
        $this->ai_enabled = Features::enabled('ai') && (bool) $bot->ai_enabled;
    }

    public function connect(): void
    {
        Permissions::authorize('telegram_bot.edit');
        $this->token = trim($this->token);
        $this->validate(['token' => ['required', 'string', 'regex:' . BotSetup::TOKEN_PATTERN]], [
            'token.regex' => __('This does not look like a bot token. Copy the whole token BotFather sent (numbers, a colon, then letters).'),
        ], ['token' => __('Bot token')]);

        try {
            BotSetup::connect(TelegramBot::current(), $this->token);
        } catch (TelegramError $e) {
            $this->addError('token', $e->getCode() === 401
                ? __('Telegram says this token is not valid. Copy it again from BotFather (/mybots → your bot → API Token).')
                : __('Telegram did not accept the connection: :error', ['error' => $e->getMessage()]));
            return;
        } catch (\Throwable $e) {
            $this->addError('token', __('Could not reach Telegram. Check the internet connection and try again.'));
            return;
        }

        $this->token = '';
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Bot connected'), 'text' => __('Now send any message to your bot from your phone to test it.')]);
    }

    public function disconnect(): void
    {
        Permissions::authorize('telegram_bot.edit');
        $this->dispatch('swal:confirm', [
            'title' => __('Disconnect the bot?'),
            'text' => __('The bot stops answering customers. Chats are kept. You can connect it again later.'),
            'icon' => 'warning',
            'confirmButtonText' => __('Yes, disconnect'),
            'onConfirm' => 'telegramDisconnectConfirmed',
        ]);
    }

    #[On('telegramDisconnectConfirmed')]
    public function disconnectConfirmed(): void
    {
        Permissions::authorize('telegram_bot.edit');
        BotSetup::disconnect(TelegramBot::current());
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Bot disconnected')]);
    }

    public function saveSettings(): void
    {
        Permissions::authorize('telegram_bot.edit');
        $this->validate([
            'price_level' => ['required', 'in:' . implode(',', array_keys(ItemSizes::LEVELS))],
            'show_quantity' => ['boolean'],
            'welcome_text' => ['nullable', 'string', 'max:1000'],
            'contact_phone' => ['nullable', 'string', 'max:100'],
            'contact_text' => ['nullable', 'string', 'max:500'],
            'ai_enabled' => ['boolean'],
        ]);

        if ($this->ai_enabled && ! Features::enabled('ai')) {
            $this->addError('ai_enabled', __('AI must first be allowed by the super admin.'));
            return;
        }

        TelegramBot::current()->update([
            'price_level' => $this->price_level,
            'show_quantity' => $this->show_quantity,
            'welcome_text' => trim($this->welcome_text) ?: null,
            'contact_phone' => trim($this->contact_phone) ?: null,
            'contact_text' => trim($this->contact_text) ?: null,
            'ai_enabled' => $this->ai_enabled,
        ]);
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Saved')]);
    }

    public function render()
    {
        $bot = TelegramBot::current();

        return view('livewire.telegram-bot-settings', [
            'bot' => $bot,
            'connected' => $bot->isConnected(),
            // a message came in after the bot was connected
            'tested' => $bot->isConnected() && $bot->last_update_at && $bot->last_update_at->gte($bot->connected_at),
            'levels' => collect(array_keys(ItemSizes::LEVELS))->mapWithKeys(fn ($l) => [$l => ItemSizes::label($l)]),
            'canEdit' => Permissions::allows(auth()->user(), 'telegram_bot.edit'),
            'aiAllowed' => Features::enabled('ai'),
        ]);
    }
}
