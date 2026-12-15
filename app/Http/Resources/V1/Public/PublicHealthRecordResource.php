<?php

namespace App\Http\Resources\V1\Public;

use App\Models\HealthRecord;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public health history entry or upcoming scheduled task. Cost, skip reasons and the
 * author are never exposed.
 *
 * @mixin HealthRecord
 */
class PublicHealthRecordResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isUpcoming = $this->performed_at === null && $this->scheduled_for !== null;

        return [
            'id' => $this->id,
            'category' => ['value' => $this->category->value, 'label' => $this->category->label(), 'tone' => $this->category->color()],
            'title' => $this->title,
            'description' => $this->description,
            'product_or_dose' => $this->product_or_dose,
            'vet_name' => $this->vet_name,
            'date' => ($this->performed_at ?? $this->scheduled_for)?->toDateString(),
            'performed_at' => $this->performed_at?->toDateString(),
            'scheduled_for' => $this->scheduled_for?->toDateString(),
            'is_upcoming' => $isUpcoming,
            'status' => $isUpcoming
                ? ['value' => 'scheduled', 'label' => 'Dijadwalkan', 'tone' => 'info']
                : ['value' => 'done', 'label' => 'Sudah dilakukan', 'tone' => 'success'],
            'youtube_embed_url' => self::youtubeEmbed($this->youtube_url),
        ];
    }

    /**
     * Privacy-friendly embed URL (youtube-nocookie) or null for invalid links.
     */
    public static function youtubeEmbed(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';
        $id = null;

        if ($host === 'youtu.be') {
            $id = ltrim($path, '/');
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            parse_str($parts['query'] ?? '', $query);
            $id = $query['v'] ?? null;

            if ($id === null && preg_match('#^/(embed|shorts|live)/([^/?]+)#', $path, $matches) === 1) {
                $id = $matches[2];
            }
        }

        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1
            ? 'https://www.youtube-nocookie.com/embed/'.$id
            : null;
    }
}
