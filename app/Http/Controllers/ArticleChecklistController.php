<?php

namespace App\Http\Controllers;

use App\Enums\ConsultationEvent;
use App\Enums\ConsultationRequestType;
use App\Http\Requests\StoreArticleChecklistRequest;
use App\Mail\ArticleChecklistMail;
use App\Models\Post;
use App\Support\ArticleChecklist;
use App\Support\LeadIntake;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

/**
 * The checklist offered inside an article: a lead in the pipeline and a
 * download in the reader's inbox.
 *
 * Scoped to the post so the lead records which article earned it -- which is
 * the whole reason for putting the offer inside an article rather than on the
 * contact page.
 */
class ArticleChecklistController extends Controller
{
    public function store(StoreArticleChecklistRequest $request, Post $post): RedirectResponse
    {
        // An article nobody can read cannot be offering anything, and a post
        // whose checklist has been cleared is no longer making this offer.
        abort_unless($post->isLive(), 404);

        $checklist = ArticleChecklist::find($post->checklist_key);

        abort_if($checklist === null, 404);

        $consultation = LeadIntake::record(
            $request,
            [
                ...$request->validated(),
                'name' => $request->displayName(),
                // What sales needs to open the conversation: the thing asked
                // for, and what the reader was reading when they asked.
                'message' => sprintf(
                    'Requested "%s" from the article "%s".',
                    $checklist['title'],
                    $post->title,
                ),
            ],
            ConsultationRequestType::ArticleChecklist,
        );

        Mail::to($consultation->email, $consultation->name)
            ->send(new ArticleChecklistMail($consultation, $checklist['key']));

        $consultation->recordActivity(ConsultationEvent::AcknowledgementSent, [
            'notified' => true,
            'to' => $consultation->email,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Check your email — :title is on its way.', ['title' => $checklist['title']]),
        ]);

        return back();
    }
}
