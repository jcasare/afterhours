<?php

namespace App\Domains\Media\Video;

use Symfony\Component\Process\Process;

/** Thin wrapper over the ffmpeg and ffprobe binaries. Arguments are passed as arrays, never through a shell. */
class Ffmpeg
{
    /** @return array{duration_ms: int, width: int, height: int}|null */
    public function probe(string $path): ?array
    {
        $process = new Process([
            config('media.video.ffprobe'), '-v', 'error', '-select_streams', 'v:0',
            '-show_entries', 'stream=width,height:format=duration', '-of', 'json', $path,
        ]);
        $process->setTimeout(20)->run();

        $data = json_decode($process->getOutput(), true);
        $stream = $data['streams'][0] ?? null;

        if (! $process->isSuccessful() || ! $stream || empty($data['format']['duration'])) {
            return null;
        }

        return [
            'duration_ms' => (int) round(((float) $data['format']['duration']) * 1000),
            'width' => (int) $stream['width'],
            'height' => (int) $stream['height'],
        ];
    }

    /** Duration of the first audio stream, or null if the file has none. */
    public function probeAudio(string $path): ?int
    {
        $process = new Process([
            config('media.video.ffprobe'), '-v', 'error', '-select_streams', 'a:0',
            '-show_entries', 'format=duration', '-of', 'json', $path,
        ]);
        $process->setTimeout(20)->run();
        $duration = json_decode($process->getOutput(), true)['format']['duration'] ?? null;

        return $process->isSuccessful() && $duration ? (int) round(((float) $duration) * 1000) : null;
    }

    /** Mono AAC in an M4A container, metadata stripped. */
    public function voice(string $input, string $output, string $bitrate): void
    {
        $this->run([
            config('media.video.ffmpeg'), '-y', '-v', 'error', '-i', $input, '-vn', '-map_metadata', '-1',
            '-ac', '1', '-c:a', 'aac', '-b:a', $bitrate, '-movflags', '+faststart', $output,
        ], 60);
    }

    /** Loudness per slice, 0 to 1, for drawing a waveform before playback. @return list<float> */
    public function waveform(string $input, int $bars): array
    {
        $process = new Process([config('media.video.ffmpeg'), '-v', 'error', '-i', $input, '-ac', '1', '-ar', '8000', '-f', 's16le', '-']);
        $process->setTimeout(30)->mustRun();
        $samples = unpack('s*', $process->getOutput()) ?: [];

        if (! $samples) {
            return array_fill(0, $bars, 0.0);
        }

        $size = max(1, intdiv(count($samples), $bars));
        $peaks = [];
        foreach (array_chunk($samples, $size) as $chunk) {
            $peaks[] = max(array_map('abs', $chunk)) / 32768;
        }
        $peaks = array_slice($peaks, 0, $bars);
        $loudest = max($peaks) ?: 1;

        return array_map(fn ($p) => round($p / $loudest, 3), $peaks);
    }

    /** First frame as JPEG. WebP conversion happens in PHP, so any ffmpeg build works. */
    public function frame(string $input, string $outputJpeg): void
    {
        $this->run([
            config('media.video.ffmpeg'), '-y', '-v', 'error', '-ss', '0.1', '-i', $input, '-frames:v', '1', '-q:v', '3', $outputJpeg,
        ], 30);
    }

    /** H.264 + AAC, at most 720p, metadata stripped, moov atom up front so playback starts while downloading. */
    public function transcode(string $input, string $output, int $maxEdge): void
    {
        $this->run([
            config('media.video.ffmpeg'), '-y', '-v', 'error', '-i', $input,
            '-map_metadata', '-1',
            '-vf', "scale='if(gt(iw,ih),min({$maxEdge},iw),-2)':'if(gt(iw,ih),-2,min({$maxEdge},ih))'",
            '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '28', '-pix_fmt', 'yuv420p',
            '-c:a', 'aac', '-b:a', '96k', '-movflags', '+faststart', $output,
        ], 300);
    }

    private function run(array $command, int $timeout): void
    {
        $process = new Process($command);
        $process->setTimeout($timeout)->mustRun();
    }
}
