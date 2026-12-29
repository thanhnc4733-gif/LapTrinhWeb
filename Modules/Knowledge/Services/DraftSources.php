<?php

namespace Modules\Knowledge\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Knowledge\Models\Article;

final class DraftSources
{
    // Chỉ gọi sau DraftWorkflow::own(). Không lấy nội dung nhị phân khi hiển thị.
    public static function current(?Article $article): array
    {
        $out = ['links' => [], 'files' => []];
        if (!$article) {
            return $out;
        }
        $rows = DB::table('knowledge_version_sources as s')
            ->leftJoin('knowledge_draft_files as f', function ($join) {
                $join->on('s.file_id', '=', 'f.id')->on('s.article_id', '=', 'f.article_id');
            })
            ->where('s.article_id', $article->id)->where('s.version_id', $article->draft_version_id)
            ->orderBy('s.id')->get(['s.id', 's.url', 'f.id as file_id', 'f.filename', 'f.bytes', 'f.sha256']);
        foreach ($rows as $row) {
            if ($row->file_id !== null) {
                $out['files'][] = (array) $row;
            } elseif (is_string($row->url) && self::validLink($row->url)) {
                $out['links'][] = $row->url;
            } else {
                throw new \RuntimeException('Dữ liệu nguồn không hợp lệ.');
            }
        }
        return $out;
    }

    // Không gửi yêu cầu HTTP từ máy chủ. Chỉ chấp nhận liên kết HTTPS không kèm thông tin đăng nhập.
    private static function validLink(string $url): bool
    {
        return strlen($url) <= 2048 && str_starts_with($url, 'https://')
            && !preg_match('/[\x00-\x20\x7f\\\\]/', $url)
            && filter_var($url, FILTER_VALIDATE_URL) !== false
            && parse_url($url, PHP_URL_USER) === null && parse_url($url, PHP_URL_PASS) === null;
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['source_urls' => $message]);
    }

    // Dữ liệu dùng tính mã yêu cầu chỉ chứa mô tả và mã băm, không chứa nội dung tệp.
    public static function parse(array $input): array
    {
        $text = $input['source_urls'] ?? '';
        $remove = $input['remove_sources'] ?? [];
        $uploads = $input['attachments'] ?? [];
        if (!is_string($text) || strlen($text) > 21000 || !is_array($remove) || count($remove) > 3
            || !is_array($uploads) || count($uploads) > 3) {
            self::fail('Tối đa 10 liên kết và 3 tệp. Kiểm tra lại dữ liệu nguồn.');
        }
        $links = [];
        foreach (preg_split('/\r\n|\n|\r/', $text) as $line) {
            $url = trim($line);
            if ($url === '') {
                continue;
            }
            if (!self::validLink($url)) {
                self::fail('Mỗi dòng cần một địa chỉ https:// hợp lệ, không kèm thông tin đăng nhập.');
            }
            if (in_array($url, $links, true) || count($links) >= 10) {
                self::fail('Chỉ nhập tối đa 10 liên kết khác nhau.');
            }
            $links[] = $url;
        }
        $ids = [];
        foreach ($remove as $value) {
            if ((!is_int($value) && !is_string($value)) || !ctype_digit((string) $value) || (int) $value < 1) {
                self::fail('Mã nguồn cần gỡ không hợp lệ.');
            }
            $ids[] = (int) $value;
        }
        sort($ids);
        $files = [];
        foreach (array_values($uploads) as $upload) {
            if (!$upload instanceof UploadedFile || !$upload->isValid()
                || $upload->getSize() < 1 || $upload->getSize() > 524288) {
                self::fail('Tệp lỗi, rỗng hoặc vượt quá 512 KiB. Hãy chọn lại tệp.');
            }
            $name = $upload->getClientOriginalName();
            if (!preg_match('/\A[\pL\pM\pN _().-]{1,140}\.(pdf|txt)\z/iu', $name, $match)) {
                self::fail('Tên tệp không hợp lệ. Chỉ nhận PDF hoặc TXT.');
            }
            // Đối chiếu phần mở rộng với nội dung thực thay vì tin MIME do trình duyệt gửi.
            $bytes = $upload->getContent();
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
            $ok = strtolower($match[1]) === 'pdf'
                ? ($mime === 'application/pdf' && str_starts_with($bytes, '%PDF-')
                    && str_contains(substr($bytes, -1024), '%%EOF'))
                : ($mime === 'text/plain' && preg_match('//u', $bytes) && !str_contains($bytes, "\0"));
            if (!$ok) {
                self::fail('Nội dung tệp phải là PDF hoặc văn bản TXT mã UTF-8.');
            }
            $files[] = ['filename' => $name, 'bytes' => strlen($bytes), 'sha256' => hash('sha256', $bytes)];
        }
        return ['links' => $links, 'replace' => array_key_exists('source_urls', $input),
            'remove' => $ids, 'files' => $files];
    }

    // Chỉ dùng danh sách tệp lấy từ phiên bản hiện hành, không chấp nhận file_id từ form.
    public static function merge(array $current, array $change): array
    {
        if (array_diff($change['remove'], array_column($current['files'], 'id'))) {
            self::fail('Tệp cần gỡ không thuộc bản nháp đang sửa.');
        }
        $files = array_values(array_filter($current['files'],
            fn ($row) => !in_array((int) $row['id'], $change['remove'], true)));
        foreach ($change['files'] as $index => $file) {
            $files[] = $file + ['upload_index' => $index];
        }
        if (count($files) > 3) {
            self::fail('Tổng cộng tối đa 3 tệp. Hãy gỡ bớt tệp cũ.');
        }
        return ['links' => $change['replace'] ? $change['links'] : $current['links'], 'files' => $files];
    }

    public static function snapshot(array $data, array $sources): string
    {
        // Bản không có nguồn vẫn dùng cấu trúc mã băm trước bước 12.
        $parts = [$data['category_id'], $data['title'], $data['content']];
        if ($sources['links'] || $sources['files']) {
            $parts[] = $sources['links'];
            $parts[] = array_map(fn ($file) => [$file['filename'], $file['sha256']], $sources['files']);
        }
        return hash('sha256', json_encode($parts, JSON_THROW_ON_ERROR));
    }

    public static function store(int $article, int $version, int $actor, array $sources, array $uploads): void
    {
        // Ghi chung giao dịch với phiên bản. Lỗi sẽ hoàn tác cả liên kết lẫn tệp.
        $base = ['article_id' => $article, 'version_id' => $version, 'created_at' => now()];
        foreach ($sources['links'] as $url) {
            DB::table('knowledge_version_sources')->insert($base + ['url' => $url]);
        }
        foreach ($sources['files'] as $file) {
            if (isset($file['upload_index'])) {
                $bytes = $uploads[$file['upload_index']]->getContent();
                if (!hash_equals($file['sha256'], hash('sha256', $bytes))) {
                    self::fail('Tệp đã thay đổi. Hãy chọn lại tệp.');
                }
                $fileId = DB::table('knowledge_draft_files')->insertGetId([
                    'uploaded_by' => $actor, 'article_id' => $article, 'filename' => $file['filename'],
                    'bytes' => $file['bytes'], 'sha256' => $file['sha256'],
                    'body_b64' => base64_encode($bytes), 'created_at' => now(),
                ]);
            } else {
                $fileId = $file['file_id'];
            }
            DB::table('knowledge_version_sources')->insert($base + ['file_id' => $fileId]);
        }
    }
}
