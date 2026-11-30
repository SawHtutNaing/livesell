<?php

namespace App\Livewire;

use App\Models\PlatformAiSetting;
use App\Support\Ai\AiConnectionException;
use App\Support\Ai\IntentClient;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class AiSettings extends Component
{
    public bool $enabled = false;

    public string $groq_api_key = '';

    public string $gemini_api_key = '';

    public string $groq_model = '';

    public string $gemini_model = '';

    public function mount(): void
    {
        Gate::authorize('manage-tenants');
        $settings = PlatformAiSetting::current();
        $this->enabled = $settings->enabled;
        $this->groq_model = $settings->groq_model;
        $this->gemini_model = $settings->gemini_model;
    }

    public function save(): void
    {
        Gate::authorize('manage-tenants');
        $this->groq_api_key = trim($this->groq_api_key);
        $this->gemini_api_key = trim($this->gemini_api_key);
        $this->groq_model = trim($this->groq_model);
        $this->gemini_model = trim($this->gemini_model);
        $this->validate([
            'enabled' => ['boolean'],
            'groq_api_key' => ['nullable', 'string', 'min:10', 'max:512', 'regex:/^[\x21-\x7E]+$/'],
            'gemini_api_key' => ['nullable', 'string', 'min:10', 'max:512', 'regex:/^[\x21-\x7E]+$/'],
            'groq_model' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9][A-Za-z0-9._\/:\-]*$/'],
            'gemini_model' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9][A-Za-z0-9._\/:\-]*$/'],
        ]);

        $settings = PlatformAiSetting::current();
        $data = ['enabled' => $this->enabled, 'groq_model' => $this->groq_model, 'gemini_model' => $this->gemini_model];
        foreach (array_keys(PlatformAiSetting::PROVIDERS) as $provider) {
            $field = $provider.'_api_key';
            if ($this->{$field} !== '') {
                $data[$field] = $this->{$field};
            }
        }
        if ($this->enabled && ! filled($data['groq_api_key'] ?? $settings->groq_api_key)
            && ! filled($data['gemini_api_key'] ?? $settings->gemini_api_key)) {
            throw ValidationException::withMessages(['enabled' => __('Add at least one provider key before enabling AI.')]);
        }

        $settings->update($data);
        $this->reset(['groq_api_key', 'gemini_api_key']);
        $this->resetErrorBag();
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('AI settings saved')]);
    }

    public function removeKey(string $provider): void
    {
        Gate::authorize('manage-tenants');
        abort_unless(isset(PlatformAiSetting::PROVIDERS[$provider]), 404);
        $settings = PlatformAiSetting::current();
        $settings->{$provider.'_api_key'} = null;
        if (! filled($settings->groq_api_key) && ! filled($settings->gemini_api_key)) {
            $settings->enabled = false;
            $this->enabled = false;
        }
        $settings->save();
        $this->{$provider.'_api_key'} = '';
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('API key removed')]);
    }

    public function testConnection(string $provider): void
    {
        Gate::authorize('manage-tenants');
        abort_unless(isset(PlatformAiSetting::PROVIDERS[$provider]), 404);
        $this->resetErrorBag('connection');
        $limit = 'ai-test:'.auth()->id();
        if (RateLimiter::tooManyAttempts($limit, 5)) {
            $this->addError('connection', __('Please wait a minute before testing again.'));

            return;
        }
        RateLimiter::hit($limit, 60);

        $settings = PlatformAiSetting::current();
        try {
            app(IntentClient::class)->extract($provider, (string) $settings->{$provider.'_api_key'}, $settings->{$provider.'_model'}, 'Hello');
        } catch (AiConnectionException $e) {
            $this->addError('connection', $e->getMessage());

            return;
        }
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Connection successful'), 'text' => PlatformAiSetting::PROVIDERS[$provider]]);
    }

    public function render()
    {
        Gate::authorize('manage-tenants');
        $settings = PlatformAiSetting::current();

        return view('livewire.ai-settings', ['providers' => PlatformAiSetting::PROVIDERS, 'configured' => [
            'groq' => filled($settings->groq_api_key), 'gemini' => filled($settings->gemini_api_key),
        ]]);
    }
}
