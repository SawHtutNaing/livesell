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

    public bool $vision_enabled = false;
    public string $vision_url = '';
    public string $vision_token = '';
    public string $vision_model = 'Qdrant/clip-ViT-B-32-vision';
    public $vision_match_threshold = 0.9;
    public $vision_candidate_threshold = 0.75;
    public $vision_match_margin = 0.05;

    public function mount(): void
    {
        Gate::authorize('manage-tenants');
        $settings = PlatformAiSetting::current();
        $this->enabled = $settings->enabled;
        $this->groq_model = $settings->groq_model;
        $this->gemini_model = $settings->gemini_model;
        foreach (['vision_enabled', 'vision_model', 'vision_match_threshold', 'vision_candidate_threshold', 'vision_match_margin'] as $field) {
            $this->{$field} = $settings->{$field};
        }
        $this->vision_url = (string) $settings->vision_url;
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

    public function saveVision(): void
    {
        Gate::authorize('manage-tenants');
        $this->vision_url = trim($this->vision_url);
        $this->vision_token = trim($this->vision_token);
        $this->vision_model = trim($this->vision_model);
        $this->validate([
            'vision_enabled' => ['boolean'],
            'vision_url' => ['nullable', 'string', 'max:255', function ($attribute, $value, $fail) {
                if ($value !== '' && ! \App\Support\Vision\VisionClient::validUrl($value)) {
                    $fail(__('Use an HTTPS AWS Lambda Function URL without a path or query.'));
                }
            }],
            'vision_token' => ['nullable', 'string', 'min:16', 'max:512', 'regex:/\A[\x21-\x7E]+\z/D'],
            'vision_model' => ['required', 'string', 'max:160', 'regex:/\A[A-Za-z0-9][A-Za-z0-9._\/:\-]*\z/D'],
            'vision_match_threshold' => ['required', 'numeric', 'min:0.5', 'max:0.999'],
            'vision_candidate_threshold' => ['required', 'numeric', 'min:0.5', 'lte:vision_match_threshold'],
            'vision_match_margin' => ['required', 'numeric', 'min:0', 'max:0.5'],
        ]);
        $settings = PlatformAiSetting::current();
        if ($this->vision_enabled && ($this->vision_url === '' || ! filled($this->vision_token ?: $settings->vision_token))) {
            throw ValidationException::withMessages(['vision_enabled' => __('Save a valid Lambda URL and token first.')]);
        }
        $data = [
            'vision_enabled' => $this->vision_enabled, 'vision_url' => $this->vision_url ?: null,
            'vision_model' => $this->vision_model,
            'vision_match_threshold' => round((float) $this->vision_match_threshold, 3),
            'vision_candidate_threshold' => round((float) $this->vision_candidate_threshold, 3),
            'vision_match_margin' => round((float) $this->vision_match_margin, 3),
        ];
        if ($this->vision_token !== '') {
            $data['vision_token'] = $this->vision_token;
        }
        $settings->update($data);
        $this->vision_token = '';
        $this->resetErrorBag();
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Photo search settings saved')]);
    }

    public function removeVisionToken(): void
    {
        Gate::authorize('manage-tenants');
        PlatformAiSetting::current()->update(['vision_token' => null, 'vision_enabled' => false]);
        $this->vision_token = '';
        $this->vision_enabled = false;
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Lambda token removed')]);
    }

    public function testVisionConnection(): void
    {
        Gate::authorize('manage-tenants');
        $this->resetErrorBag('vision_connection');
        $limit = 'vision-test:'.auth()->id();
        if (RateLimiter::tooManyAttempts($limit, 5)) {
            $this->addError('vision_connection', __('Please wait a minute before testing again.'));
            return;
        }
        RateLimiter::hit($limit, 60);
        try {
            $model = app(\App\Support\Vision\VisionClient::class)->health(PlatformAiSetting::current());
        } catch (\App\Support\Vision\VisionException $e) {
            $this->addError('vision_connection', $e->getMessage());
            return;
        }
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Connection successful'), 'text' => $model]);
    }

    public function render()
    {
        Gate::authorize('manage-tenants');
        $settings = PlatformAiSetting::current();

        return view('livewire.ai-settings', ['providers' => PlatformAiSetting::PROVIDERS, 'configured' => [
            'groq' => filled($settings->groq_api_key), 'gemini' => filled($settings->gemini_api_key), 'vision' => \App\Support\Vision\VisionClient::configured($settings), 'vision_token' => filled($settings->vision_token),
        ]]);
    }
}
