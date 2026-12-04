<?php

declare(strict_types=1);

namespace App\Livewire\Workspace;

use App\Models\User;
use App\Models\Workspace;
use App\Rules\VirusFree;
use App\Workspaces\Coaching;
use GdImage;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The workspace's own logo, set by its owner. Its coaches and candidates then see it in place
 * of CareerCraft's. The picture is drawn again as a PNG of at most 480 by 160 pixels, so
 * nothing but the image itself is kept.
 */
final class Branding extends Component
{
    use WithFileUploads;

    public const int MAX_WIDTH = 480;

    public const int MAX_HEIGHT = 160;

    /** @var TemporaryUploadedFile|null */
    public $logo = null;

    public function save(): void
    {
        $workspace = $this->ownWorkspace();
        $this->validate(
            ['logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024', 'dimensions:max_width=4000,max_height=4000', new VirusFree]],
            attributes: ['logo' => __('Logo')],
        );
        $file = $this->logo;
        abort_unless($file instanceof TemporaryUploadedFile, 422);

        $content = file_get_contents($file->getRealPath());
        $image = is_string($content) ? @imagecreatefromstring($content) : false;
        $file->delete();
        $this->logo = null;
        if ($image === false) {
            $this->addError('logo', __('This picture could not be opened. Use a JPEG or PNG file.'));

            return;
        }

        $old = $workspace->logo_path;
        $path = 'workspace-logos/'.$workspace->id.'-'.Str::random(24).'.png';
        Storage::disk('local')->put($path, self::png($image));
        $workspace->forceFill(['logo_path' => $path])->save();
        if ($old !== null) {
            Storage::disk('local')->delete($old);
        }
    }

    public function remove(): void
    {
        $workspace = $this->ownWorkspace();
        if ($workspace->logo_path !== null) {
            Storage::disk('local')->delete($workspace->logo_path);
            $workspace->forceFill(['logo_path' => null])->save();
        }
    }

    public function render(): View
    {
        $workspace = Coaching::workspaceOf($this->user());

        return view('livewire.workspace.branding', [
            'workspace' => $workspace,
            'owner' => $workspace !== null && $workspace->members()->whereKey($this->user()->id)->wherePivot('role', Workspace::OWNER)->exists(),
        ]);
    }

    /** The picture scaled to fit the logo box, transparency kept, as a PNG. */
    private static function png(GdImage $image): string
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, self::MAX_WIDTH / $width, self::MAX_HEIGHT / $height);
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, (int) imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        ob_start();
        imagepng($canvas);

        return (string) ob_get_clean();
    }

    private function ownWorkspace(): Workspace
    {
        $workspace = Coaching::workspaceOf($this->user());
        abort_unless($workspace !== null && $workspace->members()->whereKey($this->user()->id)->wherePivot('role', Workspace::OWNER)->exists(), 403);

        return $workspace;
    }

    private function user(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
