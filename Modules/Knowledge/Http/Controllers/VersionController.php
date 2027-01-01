<?php

namespace Modules\Knowledge\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Knowledge\Services\ApprovalWorkflow;
use Modules\Knowledge\Services\DraftWorkflow;
use Modules\Knowledge\Services\VersionWorkflow;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class VersionController
{
    public function __construct(private VersionWorkflow $workflow) {}

    public function index(Request $request, int $id): Response
    {
        $user = $request->user();
        $data = $this->workflow->history($user, $id);
        $article = $data['article'];

        $isOwnAuthor = DraftWorkflow::allowed($user) && (int) $article->author_id === (int) $user->getKey();
        $canRestore = $isOwnAuthor && $data['pendingApproval'] === null;
        $canPublish = ApprovalWorkflow::canPublish($user);
        $submitKey = (string) Str::uuid();

        return response()->view('knowledge::articles.versions-index', $data + compact(
            'isOwnAuthor',
            'canRestore',
            'canPublish',
            'submitKey'
        ))->header('Cache-Control', 'private, no-store');
    }

    public function compare(Request $request, int $id): Response
    {
        $user = $request->user();
        $history = $this->workflow->history($user, $id);
        $versions = $history['versions'];

        $fromId = $request->integer('from');
        $toId = $request->integer('to');

        if ($fromId === 0 && $toId === 0 && $versions->count() >= 2) {
            $toId = (int) $versions->get(0)->id;
            $fromId = (int) $versions->get(1)->id;
        }

        $comparison = ($fromId > 0 && $toId > 0)
            ? $this->workflow->compare($user, $id, $fromId, $toId)
            : null;

        return response()->view('knowledge::articles.versions-compare', [
            'article' => $history['article'],
            'category' => $history['category'],
            'versions' => $versions,
            'fromId' => $fromId,
            'toId' => $toId,
            'comparison' => $comparison,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function restore(Request $request, int $id, int $version): Response
    {
        try {
            $restored = $this->workflow->restore($request->user(), $id, $version, $request->all());
        } catch (HttpExceptionInterface $error) {
            if ($error->getStatusCode() !== 409 || $request->expectsJson()) {
                throw $error;
            }

            $message = $error->getMessage() !== ''
                ? $error->getMessage()
                : 'Không thể khôi phục phiên bản do trạng thái bài viết đã thay đổi.';
            $backUrl = route('knowledge.versions.index', ['id' => $id]);
            $backLabel = 'Quay lại lịch sử phiên bản';

            return response()->view('knowledge::articles.workflow-conflict', compact('message', 'backUrl', 'backLabel'), 409)
                ->header('Cache-Control', 'private, no-store');
        }

        return redirect()->route('knowledge.versions.index', ['id' => $id], 303)
            ->with(
                'version_notice',
                'Đã khôi phục nội dung từ phiên bản cũ sang bản nháp mới v'.$restored->version_number.'.'
            );
    }
}