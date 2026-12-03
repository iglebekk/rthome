<?php

namespace App\Http\Controllers;

use App\Actions\BuildHandbookContentsAction;
use App\Actions\SaveClubHandbookAction;
use App\Http\Requests\RestoreClubHandbookRequest;
use App\Http\Requests\UpdateClubHandbookRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use League\CommonMark\Util\HtmlFilter;
use Spatie\LaravelMarkdown\MarkdownRenderer;

class ClubHandbookController extends Controller
{
    public function show(Request $request, MarkdownRenderer $renderer, BuildHandbookContentsAction $buildContents, int $club): View
    {
        $clubModel = $request->user()->clubs()->findOrFail($club);

        return view('handbook.show', [
            'club' => $clubModel,
            ...$this->render($clubModel->handbook_markdown, $renderer, $buildContents),
        ]);
    }

    public function versions(Request $request, int $club): View
    {
        $clubModel = $request->user()->clubs()->findOrFail($club);

        return view('handbook.history', [
            'club' => $clubModel,
            'versions' => $clubModel->handbookVersions()->with('editor')->orderByDesc('version')->paginate(20),
        ]);
    }

    public function version(Request $request, MarkdownRenderer $renderer, BuildHandbookContentsAction $buildContents, int $club, int $version): View
    {
        $clubModel = $request->user()->clubs()->findOrFail($club);
        $versionModel = $clubModel->handbookVersions()->with('editor')->findOrFail($version);

        return view('handbook.version', [
            'club' => $clubModel,
            'version' => $versionModel,
            'currentVersion' => $clubModel->handbookVersions()->max('version') ?? 0,
            'isCurrentVersion' => $clubModel->handbook_markdown === $versionModel->markdown,
            'versionDescription' => $versionModel->is_imported
                ? __('handbook.history.imported_on', ['date' => $versionModel->created_at->translatedFormat('j. M Y H:i')])
                : __('handbook.history.edited_by', [
                    'name' => $versionModel->editor?->name ?? __('handbook.history.unknown_editor'),
                    'date' => $versionModel->created_at->translatedFormat('j. M Y H:i'),
                ]),
            ...$this->render($versionModel->markdown, $renderer, $buildContents),
        ]);
    }

    public function restore(RestoreClubHandbookRequest $request, SaveClubHandbookAction $saveHandbook, int $club, int $version): RedirectResponse
    {
        $clubModel = $request->user()->clubs()->findOrFail($club);
        $versionModel = $clubModel->handbookVersions()->findOrFail($version);
        $saveHandbook->handle($request->user(), $club, $versionModel->markdown, (int) $request->validated('handbook_version'));

        return redirect()->route('clubs.handbook.show', $clubModel)
            ->with('status', __('handbook.messages.restored'));
    }

    public function edit(Request $request, int $club): View
    {
        $clubModel = $request->user()->clubs()->findOrFail($club);

        return view('handbook.edit', [
            'club' => $clubModel,
            'currentVersion' => $clubModel->handbookVersions()->max('version') ?? 0,
        ]);
    }

    public function update(UpdateClubHandbookRequest $request, SaveClubHandbookAction $saveHandbook, int $club): RedirectResponse
    {
        $clubModel = $saveHandbook->handle(
            $request->user(),
            $club,
            $request->validated('handbook_markdown'),
            (int) $request->validated('handbook_version'),
        );

        return redirect()->route('clubs.handbook.show', $clubModel)
            ->with('status', __('handbook.messages.updated'));
    }

    /**
     * @return array{html: string, headings: list<array{id: string, text: string, level: int}>}
     */
    private function render(?string $markdown, MarkdownRenderer $renderer, BuildHandbookContentsAction $buildContents): array
    {
        if ($markdown === null || $markdown === '') {
            return ['html' => '', 'headings' => []];
        }

        $html = $renderer
            ->disableAnchors()
            ->disableHighlighting()
            ->commonmarkOptions([
                'html_input' => HtmlFilter::STRIP,
                'allow_unsafe_links' => false,
            ])
            ->toHtml($markdown);

        return $buildContents->handle($html);
    }
}
