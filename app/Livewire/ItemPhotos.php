<?php

namespace App\Livewire;

use App\Models\Item;
use App\Models\ItemPhoto;
use App\Models\PlatformAiSetting;
use App\Support\Permissions;
use App\Support\Tenancy;
use App\Support\Vision\ItemPhotoStore;
use App\Support\Vision\VisionClient;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class ItemPhotos extends Component
{
    use WithFileUploads;

    #[Locked]
    public Item $item;
    public array $uploads = [];
    public $cameraPhoto = null;

    public function mount(Item $item): void
    {
        $this->item = $item;
        $this->authorizePage();
    }

    private function authorizePage(): void
    {
        Permissions::authorize('items.edit');
        abort_unless(Tenancy::owns($this->item), 404);
        abort_unless(VisionClient::tenantAllowed((int) $this->item->tenant_id), 403);
    }

    private function ready(): void
    {
        $this->authorizePage();
        if (! VisionClient::available((int) $this->item->tenant_id)) {
            throw ValidationException::withMessages(['photos' => __('Photo search is not configured or enabled yet.')]);
        }
    }

    public function saveUploads(ItemPhotoStore $store): void
    {
        $this->ready();
        $this->validate([
            'uploads' => ['required', 'array', 'min:1', 'max:10'],
            'uploads.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:4096',
                'dimensions:min_width=64,min_height=64,max_width=8000,max_height=8000'],
        ]);
        foreach ($this->uploads as $file) {
            $store->add($this->item, $file);
        }
        $this->reset('uploads');
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Photos queued for indexing')]);
    }

    public function saveCaptured(ItemPhotoStore $store): int
    {
        $this->ready();
        $this->validate(['cameraPhoto' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:4096']]);
        $photo = $store->add($this->item, $this->cameraPhoto);
        $this->reset('cameraPhoto');

        return (int) $photo->id;
    }

    public function importCover(ItemPhotoStore $store): void
    {
        $this->ready();
        $path = (string) $this->item->fresh()->image;
        if (! preg_match('~\Aitems/[A-Za-z0-9_.-]+\.(jpe?g|png)\z~iD', $path) || ! Storage::disk('public')->exists($path)) {
            $this->addError('photos', __('There is no JPEG or PNG item image to import.'));
            return;
        }
        $file = new UploadedFile(Storage::disk('public')->path($path), basename($path), null, null, true);
        $store->add($this->item, $file);
        $this->dispatch('swal:message', ['icon' => 'success', 'title' => __('Photos queued for indexing')]);
    }

    public function retry(int $id, ItemPhotoStore $store): void
    {
        $this->ready();
        $store->retry($this->item->photos()->findOrFail($id));
    }

    public function deletePhoto(int $id): void
    {
        $this->authorizePage();
        $this->item->photos()->findOrFail($id)->delete();
    }

    public function refreshPhotos(): void
    {
        $this->authorizePage();
    }

    public function render()
    {
        $this->authorizePage();
        return view('livewire.item-photos', [
            'photos' => $this->item->photos()->latest('id')->get(),
            'visionReady' => VisionClient::available((int) $this->item->tenant_id),
            'visionModel' => PlatformAiSetting::current()->vision_model,
        ]);
    }
}
