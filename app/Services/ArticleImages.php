<?php

namespace App\Services;

use App\Models\Article;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Pictures of articles. An upload is drawn again as a new WebP file, so nothing that was hidden in it survives
 * (scripts, camera position), and it is stored outside the public folder under a random name.
 */
class ArticleImages
{
    /** The size is checked before the picture is opened, because a small file can unfold to a huge picture. */
    public const RULES = ['bail', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:min_width=640,min_height=360,max_width=4000,max_height=4000'];

    private const FOLDER = 'article-images';

    private const MAX_WIDTH = 1280;

    public function store(UploadedFile $file): string
    {
        $path = self::FOLDER.'/'.Str::random(32).'.webp';
        Storage::disk('local')->put($path, self::redraw($file, 'image', self::MAX_WIDTH));

        return $path;
    }

    /** The picture as a new WebP file. $field is where an error message belongs. */
    public static function redraw(UploadedFile $file, string $field, int $maxWidth): string
    {
        $picture = @imagecreatefromstring($file->getContent());

        if (! $picture) {
            throw ValidationException::withMessages([$field => 'This picture is damaged or not supported. Choose another one.']);
        }

        // photos of phones are often stored lying on their side with a note how to turn them
        $turn = [3 => 180, 6 => -90, 8 => 90][$file->getMimeType() === 'image/jpeg' ? (@exif_read_data($file->getPathname())['Orientation'] ?? 1) : 1] ?? 0;
        $picture = $turn ? imagerotate($picture, $turn, 0) : $picture;
        imagepalettetotruecolor($picture);
        $picture = imagesx($picture) > $maxWidth ? imagescale($picture, $maxWidth) : $picture;
        imagesavealpha($picture, true);

        ob_start();
        imagewebp($picture, null, 85);

        return ob_get_clean();
    }

    public function delete(?string $path): void
    {
        if ($path && str_starts_with($path, self::FOLDER.'/')) {
            Storage::disk('local')->delete($path);
        }
    }

    public function response(Article $article): BinaryFileResponse
    {
        abort_unless($article->image_path && Storage::disk('local')->exists($article->image_path), 404);

        return response()->file(Storage::disk('local')->path($article->image_path), ['Content-Type' => 'image/webp', 'X-Content-Type-Options' => 'nosniff']);
    }
}
