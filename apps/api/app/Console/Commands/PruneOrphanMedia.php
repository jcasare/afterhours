<?php

namespace App\Console\Commands;

use App\Domains\Media\MediaPurpose;
use App\Domains\Media\Models\Media;
use Illuminate\Console\Command;

class PruneOrphanMedia extends Command
{
    protected $signature = 'media:prune-orphans';

    protected $description = 'Delete uploads that were never attached to a post or profile';

    public function handle(): int
    {
        $cutoff = now()->subHours(config('media.orphan_ttl_hours'));

        $orphans = Media::query()
            ->where('created_at', '<', $cutoff)
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('purpose', MediaPurpose::Post)->whereDoesntHave('posts'))
                ->orWhere(fn ($q) => $q->where('purpose', MediaPurpose::Comment)->whereNotIn('id', fn ($q) => $q
                    ->select('media_id')->from('comments')->whereNotNull('media_id')))
                ->orWhere(fn ($q) => $q->where('purpose', MediaPurpose::Message)->whereNotIn('id', fn ($q) => $q
                    ->select('media_id')->from('messages')->whereNotNull('media_id')))
                ->orWhere(fn ($q) => $q->where('purpose', MediaPurpose::Avatar)->whereNotIn('id', fn ($q) => $q
                    ->select('avatar_media_id')->from('profiles')->whereNotNull('avatar_media_id')))
                ->orWhere(fn ($q) => $q->whereIn('purpose', [MediaPurpose::ClubLogo, MediaPurpose::ClubCover])
                    ->whereNotIn('id', fn ($q) => $q->select('logo_media_id')->from('clubs')->whereNotNull('logo_media_id'))
                    ->whereNotIn('id', fn ($q) => $q->select('cover_media_id')->from('clubs')->whereNotNull('cover_media_id'))));

        $count = 0;
        // Deleting models (not a bulk query) also removes the files from storage.
        $orphans->lazyById()->each(function (Media $media) use (&$count) {
            $media->delete();
            $count++;
        });

        $this->components->info("Pruned {$count} orphaned uploads.");

        return self::SUCCESS;
    }
}
