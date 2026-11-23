<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Service extends Model
{
    protected $fillable = ['name', 'niche', 'description', 'image_path', 'mobile_image_path', 'features', 'accent_color', 'link', 'status', 'sort_order'];

    public function showcasePalette(): array
    {
        // Keep user-selected accents while ensuring readable text on the DASH paper.
        $color = preg_match('/^#[0-9a-f]{6}$/i', $this->accent_color ?? '') ? $this->accent_color : '#2049c9';
        $channels = array_map('hexdec', str_split(substr($color, 1), 2));
        $luminance = static function (array $rgb): float {
            $linear = array_map(static function ($channel) {
                $value = $channel / 255;
                return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            }, $rgb);
            return $linear[0] * 0.2126 + $linear[1] * 0.7152 + $linear[2] * 0.0722;
        };
        $paper = $luminance([238, 239, 235]);
        $textChannels = $channels;
        while (($paper + 0.05) / ($luminance($textChannels) + 0.05) < 4.5) {
            $textChannels = array_map(fn ($channel) => (int) floor($channel * 0.9), $textChannels);
        }
        $accentLuminance = $luminance($channels);
        $whiteContrast = 1.05 / ($accentLuminance + 0.05);
        $blackContrast = ($accentLuminance + 0.05) / 0.05;

        return [
            'accent' => $color,
            'rgb' => implode(', ', $channels),
            'text' => sprintf('#%02x%02x%02x', ...$textChannels),
            'on_accent' => $whiteContrast >= $blackContrast ? '#ffffff' : '#000000',
        ];
    }

    protected function casts(): array
    {
        return ['features' => 'array'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }
}
