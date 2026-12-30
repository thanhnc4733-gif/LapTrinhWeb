<?php

namespace Modules\Knowledge\Services;

use Modules\Knowledge\Models\ArticleVersion;

final class VersionDiff
{
    private const MAX_MATRIX_CELLS = 250000;

    /**
     * Đối chiếu tiêu đề, nội dung từng dòng và nguồn tham chiếu giữa 2 phiên bản (KNW-MF-04).
     */
    public function compare(
        ArticleVersion $from,
        ArticleVersion $to,
        array $fromSources = ['links' => [], 'files' => []],
        array $toSources = ['links' => [], 'files' => []]
    ): array {
        $fromLines = $this->splitLines($from->content);
        $toLines = $this->splitLines($to->content);
        $rows = $this->diffLines($fromLines, $toLines);

        $added = 0;
        $removed = 0;
        $unchanged = 0;
        foreach ($rows as $row) {
            if ($row['type'] === 'added') {
                $added++;
            } elseif ($row['type'] === 'removed') {
                $removed++;
            } else {
                $unchanged++;
            }
        }

        return [
            'title_changed' => $from->title !== $to->title,
            'from_title' => $from->title,
            'to_title' => $to->title,
            'lines' => $rows,
            'stats' => [
                'added' => $added,
                'removed' => $removed,
                'unchanged' => $unchanged,
            ],
            'sources' => $this->diffSources($fromSources, $toSources),
        ];
    }

    /**
     * @return list<string>
     */
    private function splitLines(string $text): array
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $text);
        if ($normalized === '') {
            return [];
        }
        return explode("\n", $normalized);
    }

    /**
     * Thuật toán LCS theo từng dòng, cắt gọn đầu/cuối giống nhau để không cần thư viện ngoài.
     *
     * @param list<string> $old
     * @param list<string> $new
     * @return list<array{type: string, old_line: ?int, new_line: ?int, text: string}>
     */
    private function diffLines(array $old, array $new): array
    {
        $oldCount = count($old);
        $newCount = count($new);

        $prefix = 0;
        while ($prefix < $oldCount && $prefix < $newCount && $old[$prefix] === $new[$prefix]) {
            $prefix++;
        }

        $suffix = 0;
        while (
            $suffix < ($oldCount - $prefix)
            && $suffix < ($newCount - $prefix)
            && $old[$oldCount - 1 - $suffix] === $new[$newCount - 1 - $suffix]
        ) {
            $suffix++;
        }

        $result = [];
        for ($i = 0; $i < $prefix; $i++) {
            $result[] = [
                'type' => 'same',
                'old_line' => $i + 1,
                'new_line' => $i + 1,
                'text' => $old[$i],
            ];
        }

        $oldMid = array_slice($old, $prefix, $oldCount - $prefix - $suffix);
        $newMid = array_slice($new, $prefix, $newCount - $prefix - $suffix);
        $m = count($oldMid);
        $n = count($newMid);

        if ($m > 0 || $n > 0) {
            if (($m * $n) > self::MAX_MATRIX_CELLS) {
                for ($i = 0; $i < $m; $i++) {
                    $result[] = [
                        'type' => 'removed',
                        'old_line' => $prefix + $i + 1,
                        'new_line' => null,
                        'text' => $oldMid[$i],
                    ];
                }
                for ($j = 0; $j < $n; $j++) {
                    $result[] = [
                        'type' => 'added',
                        'old_line' => null,
                        'new_line' => $prefix + $j + 1,
                        'text' => $newMid[$j],
                    ];
                }
            } else {
                $dp = array_fill(0, $m + 1, array_fill(0, $n + 1, 0));
                for ($i = $m - 1; $i >= 0; $i--) {
                    for ($j = $n - 1; $j >= 0; $j--) {
                        $dp[$i][$j] = $oldMid[$i] === $newMid[$j]
                            ? $dp[$i + 1][$j + 1] + 1
                            : max($dp[$i + 1][$j], $dp[$i][$j + 1]);
                    }
                }

                $i = 0;
                $j = 0;
                while ($i < $m && $j < $n) {
                    if ($oldMid[$i] === $newMid[$j]) {
                        $result[] = [
                            'type' => 'same',
                            'old_line' => $prefix + $i + 1,
                            'new_line' => $prefix + $j + 1,
                            'text' => $oldMid[$i],
                        ];
                        $i++;
                        $j++;
                    } elseif ($dp[$i + 1][$j] >= $dp[$i][$j + 1]) {
                        $result[] = [
                            'type' => 'removed',
                            'old_line' => $prefix + $i + 1,
                            'new_line' => null,
                            'text' => $oldMid[$i],
                        ];
                        $i++;
                    } else {
                        $result[] = [
                            'type' => 'added',
                            'old_line' => null,
                            'new_line' => $prefix + $j + 1,
                            'text' => $newMid[$j],
                        ];
                        $j++;
                    }
                }
                while ($i < $m) {
                    $result[] = [
                        'type' => 'removed',
                        'old_line' => $prefix + $i + 1,
                        'new_line' => null,
                        'text' => $oldMid[$i],
                    ];
                    $i++;
                }
                while ($j < $n) {
                    $result[] = [
                        'type' => 'added',
                        'old_line' => null,
                        'new_line' => $prefix + $j + 1,
                        'text' => $newMid[$j],
                    ];
                    $j++;
                }
            }
        }

        for ($k = 0; $k < $suffix; $k++) {
            $oldIndex = $oldCount - $suffix + $k;
            $newIndex = $newCount - $suffix + $k;
            $result[] = [
                'type' => 'same',
                'old_line' => $oldIndex + 1,
                'new_line' => $newIndex + 1,
                'text' => $old[$oldIndex],
            ];
        }

        return $result;
    }

    private function diffSources(array $fromSources, array $toSources): array
    {
        $fromLinks = array_values($fromSources['links'] ?? []);
        $toLinks = array_values($toSources['links'] ?? []);

        $indexFiles = static function (array $files): array {
            $map = [];
            foreach ($files as $file) {
                $sig = ($file['filename'] ?? '').'|'.($file['sha256'] ?? '');
                $map[$sig] = $file;
            }
            return $map;
        };

        $fromFiles = $indexFiles($fromSources['files'] ?? []);
        $toFiles = $indexFiles($toSources['files'] ?? []);

        return [
            'links' => [
                'added' => array_values(array_diff($toLinks, $fromLinks)),
                'removed' => array_values(array_diff($fromLinks, $toLinks)),
                'unchanged' => array_values(array_intersect($fromLinks, $toLinks)),
            ],
            'files' => [
                'added' => array_values(array_diff_key($toFiles, $fromFiles)),
                'removed' => array_values(array_diff_key($fromFiles, $toFiles)),
                'unchanged' => array_values(array_intersect_key($toFiles, $fromFiles)),
            ],
        ];
    }
}